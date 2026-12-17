<?php

namespace Morched\Platform\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Morched\Platform\Mail\Notice;
use Morched\Platform\Models\Tenant;
use Morched\Platform\Services\AnythingLlm;
use Morched\Platform\Services\Coolify;
use Morched\Platform\Services\TenantDatabase;

/**
 * Daily (central):
 *  - warns owners 30, 7 and 1 days before an unpaid shop is deleted
 *  - deletes shops unpaid for MORCHED_DELETE_AFTER_DAYS (default 60) after expiry
 *  - deletes CIN copies past their retention date
 * Use --dry-run to see what would happen.
 */
class CleanupCommand extends Command
{
    protected $signature = 'morched:cleanup {--dry-run}';

    protected $description = 'Deletion warnings, deletion of long-expired shops, CIN retention.';

    public function handle(Coolify $coolify, TenantDatabase $db, AnythingLlm $llm): int
    {
        $dry = (bool) $this->option('dry-run');
        $graceDays = (int) config('morched.license.delete_after_days', 60);
        $warnings = collect(config('morched.license.delete_warning_days', [30, 7, 1]))->sortDesc()->values();

        // 1. Warnings
        Tenant::where('status', 'ready')
            ->whereNotNull('license_expires_at')
            ->where('license_expires_at', '<=', now())
            ->chunkById(100, function ($tenants) use ($graceDays, $warnings, $dry) {
                foreach ($tenants as $tenant) {
                    $deleteOn = $tenant->license_expires_at->copy()->addDays($graceDays);
                    $daysToDelete = (int) ceil(now()->diffInSeconds($deleteOn, false) / 86400);
                    $threshold = $warnings->filter(fn ($w) => $daysToDelete <= $w && $daysToDelete > 0)->min();

                    if ($threshold === null || ($tenant->last_delete_warning_days !== null && $tenant->last_delete_warning_days <= $threshold)) {
                        continue;
                    }

                    $this->line("Warn {$tenant->subdomain}: deletion in {$daysToDelete} days");

                    if ($dry) {
                        continue;
                    }

                    try {
                        Mail::to($tenant->email)->send(new Notice(
                            $tenant,
                            "Your shop {$tenant->shop_name} will be deleted in {$daysToDelete} day".($daysToDelete > 1 ? 's' : ''),
                            "Your license ended on {$tenant->license_expires_at->format('d/m/Y')}. If it is not renewed, the shop and all its data (products, orders, images) will be permanently deleted on {$deleteOn->format('d/m/Y')}.",
                            $tenant->payUrl(),
                            'Renew and keep my shop',
                        ));

                        $tenant->update(['last_delete_warning_days' => $threshold]);
                    } catch (\Throwable $e) {
                        Log::warning("Morched: deletion warning failed for {$tenant->subdomain}: ".$e->getMessage());
                    }
                }
            });

        // 2. Deletion
        Tenant::whereIn('status', ['ready', 'failed'])
            ->whereNotNull('license_expires_at')
            ->where('license_expires_at', '<=', now()->subDays($graceDays))
            ->chunkById(50, function ($tenants) use ($coolify, $db, $llm, $dry) {
                foreach ($tenants as $tenant) {
                    $this->warn("Delete {$tenant->subdomain}");

                    if ($dry) {
                        continue;
                    }

                    try {
                        if ($tenant->coolify_app_uuid && $coolify->isConfigured()) {
                            $coolify->delete($tenant->coolify_app_uuid);
                        }

                        if ($tenant->db_name && $db->isConfigured()) {
                            $db->drop($tenant->db_name, $tenant->db_username);
                        }

                        if ($tenant->llm_workspace_slug && $llm->isConfigured()) {
                            $llm->deleteWorkspace($tenant->llm_workspace_slug);
                        }

                        if ($tenant->cin_path) {
                            Storage::disk('local')->delete($tenant->cin_path);
                        }

                        $tenant->aiDocuments()->delete();

                        $tenant->update([
                            'status'          => 'deleted',
                            'deleted_data_at' => now(),
                            'cin_path'        => null,
                        ]);
                    } catch (\Throwable $e) {
                        Log::error("Morched: deleting {$tenant->subdomain} failed: ".$e->getMessage());
                    }
                }
            });

        // 3. CIN retention
        Tenant::whereNotNull('cin_path')
            ->whereNotNull('cin_delete_after')
            ->whereDate('cin_delete_after', '<=', today())
            ->chunkById(100, function ($tenants) use ($dry) {
                foreach ($tenants as $tenant) {
                    $this->line("Delete CIN copy of {$tenant->subdomain}");

                    if (! $dry) {
                        Storage::disk('local')->delete($tenant->cin_path);
                        $tenant->update(['cin_path' => null]);
                    }
                }
            });

        return self::SUCCESS;
    }
}
