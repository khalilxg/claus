<?php

namespace Morched\Platform\Console;

use Illuminate\Console\Command;
use Morched\Platform\Models\Tenant;
use Morched\Platform\Services\Coolify;

/**
 * Central: restart every shop so it pulls the newest image (after a new release).
 */
class RedeployShopsCommand extends Command
{
    protected $signature = 'morched:redeploy-shops {--only= : One subdomain}';

    protected $description = 'Restart all shops on Coolify so they pull the latest image.';

    public function handle(Coolify $coolify): int
    {
        $query = Tenant::where('status', 'ready')->whereNotNull('coolify_app_uuid');

        if ($only = $this->option('only')) {
            $query->where('subdomain', $only);
        }

        foreach ($query->cursor() as $tenant) {
            try {
                $coolify->redeploy($tenant->coolify_app_uuid);
                $this->info("Redeploy queued for {$tenant->subdomain}");
            } catch (\Throwable $e) {
                $this->error("{$tenant->subdomain}: ".$e->getMessage());
            }

            usleep(300_000);
        }

        return self::SUCCESS;
    }
}
