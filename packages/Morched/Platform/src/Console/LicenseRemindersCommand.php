<?php

namespace Morched\Platform\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Morched\Platform\Mail\Notice;
use Morched\Platform\Models\Tenant;

/**
 * Daily (central): emails owners 7, 3 and 1 days before their license ends.
 */
class LicenseRemindersCommand extends Command
{
    protected $signature = 'morched:license-reminders';

    protected $description = 'Send license expiry reminders.';

    public function handle(): int
    {
        $thresholds = collect(config('morched.license.reminder_days', [7, 3, 1]))->sortDesc()->values();
        $sent = 0;

        Tenant::where('status', 'ready')
            ->whereNotNull('license_expires_at')
            ->where('license_expires_at', '>', now())
            ->where('license_expires_at', '<=', now()->addDays($thresholds->max()))
            ->chunkById(100, function ($tenants) use ($thresholds, &$sent) {
                foreach ($tenants as $tenant) {
                    $daysLeft = $tenant->daysLeft();
                    $threshold = $thresholds->filter(fn ($t) => $daysLeft <= $t)->min();

                    if ($threshold === null || ($tenant->last_reminder_days !== null && $tenant->last_reminder_days <= $threshold)) {
                        continue;
                    }

                    try {
                        Mail::to($tenant->email)->send(new Notice(
                            $tenant,
                            "Your shop {$tenant->shop_name}: license ends in {$daysLeft} day".($daysLeft > 1 ? 's' : ''),
                            "Your license ends on {$tenant->license_expires_at->format('d/m/Y')}. After that date customers will see a \"paused\" page instead of your shop. Renew now and the days are added to your current end date.",
                            $tenant->payUrl(),
                            'Renew my license',
                        ));

                        $tenant->update(['last_reminder_days' => $threshold]);
                        $sent++;
                    } catch (\Throwable $e) {
                        Log::warning("Morched: reminder failed for {$tenant->subdomain}: ".$e->getMessage());
                    }
                }
            });

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
