<?php

namespace Morched\Platform\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Morched\Platform\Mail\ShopReady;
use Morched\Platform\Models\Tenant;
use Morched\Platform\Services\AiKnowledge;
use Morched\Platform\Services\AnythingLlm;
use Morched\Platform\Services\Coolify;
use Morched\Platform\Services\TenantDatabase;
use Morched\Platform\Support\Manual;

/**
 * Creates a shop end to end. Each step is skipped if it was already done,
 * so a retry continues where the last attempt stopped.
 */
class ProvisionTenant implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public int $timeout = 600;

    public function backoff(): array
    {
        return [30, 60, 180, 600];
    }

    public function __construct(public int $tenantId) {}

    public function handle(TenantDatabase $db, AnythingLlm $llm, Coolify $coolify, AiKnowledge $knowledge): void
    {
        $tenant = Tenant::findOrFail($this->tenantId);

        if (in_array($tenant->status, ['ready', 'deleted', 'suspended'], true)) {
            return;
        }

        $secrets = $tenant->provision_secrets ?? [];
        $tenant->update(['status' => 'provisioning', 'provision_error' => null]);

        // 1. Database
        $names = TenantDatabase::namesFor($tenant->subdomain);

        if (! $tenant->db_name) {
            $this->step($tenant, 'database');
            $db->create($names['database'], $names['username'], $secrets['db_password']);
            $tenant->update(['db_name' => $names['database'], 'db_username' => $names['username']]);
        }

        // 2. AI workspace + widget + manual (skipped if AnythingLLM is not configured)
        if ($llm->isConfigured() && ! $tenant->llm_embed_uuid) {
            $this->step($tenant, 'assistant');

            if (! $tenant->llm_workspace_slug) {
                $slug = $llm->createWorkspace('shop-'.$tenant->subdomain, Manual::assistantPrompt($tenant->shop_name));
                $tenant->update(['llm_workspace_slug' => $slug]);
            }

            $embed = $llm->createEmbed($tenant->llm_workspace_slug, [$tenant->url()]);
            $tenant->update(['llm_embed_uuid' => $embed]);

            $knowledge->put($tenant, 'manual', 'Shop manual', Manual::asText($tenant->shop_name, $tenant->url(), $tenant->adminUrl()));
        }

        // 3. Coolify application
        $this->step($tenant, 'server');

        if (! $tenant->coolify_app_uuid) {
            $uuid = $coolify->createShopApplication('shop-'.$tenant->subdomain, $tenant->url());
            $tenant->update(['coolify_app_uuid' => $uuid]);

            $coolify->addPersistentStorage($uuid, 'shop-'.$tenant->subdomain.'-storage', '/var/www/html/storage');
        }

        $coolify->setEnvironment($tenant->coolify_app_uuid, $this->environment($tenant, $secrets, $names));

        $this->step($tenant, 'starting');
        $coolify->start($tenant->coolify_app_uuid);

        // 4. Done. Secrets were handed to Coolify and are no longer needed here.
        $tenant->update([
            'status'            => 'ready',
            'provision_step'    => 'done',
            'provision_secrets' => null,
        ]);

        try {
            Mail::to($tenant->email)->send(new ShopReady($tenant));
        } catch (\Throwable $e) {
            Log::warning('Morched: welcome email failed: '.$e->getMessage());
        }
    }

    /**
     * @return array<string, string>
     */
    protected function environment(Tenant $tenant, array $secrets, array $names): array
    {
        $env = array_merge(config('morched.tenant_env_passthrough', []), [
            'APP_NAME'      => $tenant->shop_name,
            'APP_ENV'       => 'production',
            'APP_DEBUG'     => 'false',
            'APP_KEY'       => $secrets['app_key'],
            'APP_URL'       => $tenant->url(),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST'       => (string) config('morched.tenant_db.host_for_shops'),
            'DB_PORT'       => (string) config('morched.tenant_db.port'),
            'DB_DATABASE'   => $names['database'],
            'DB_USERNAME'   => $names['username'],
            'DB_PASSWORD'   => $secrets['db_password'],
            'QUEUE_CONNECTION' => 'sync',

            'MORCHED_MODE'                => 'tenant',
            'MORCHED_ROLE'                => 'web',
            'MORCHED_CENTRAL_URL'         => config('morched.central_url'),
            'MORCHED_BASE_DOMAIN'         => config('morched.base_domain'),
            'MORCHED_BRAND_NAME'          => config('morched.brand.name'),
            'MORCHED_LOGO_URL'            => (string) config('morched.brand.logo_url'),
            'MORCHED_PRIMARY_COLOR'       => config('morched.brand.primary'),
            'MORCHED_ACCENT_COLOR'        => config('morched.brand.accent'),
            'MORCHED_YEAR_PRICE_MILLIMES' => (string) config('morched.license.year_price_millimes'),
            'MORCHED_TENANT_SUBDOMAIN'    => $tenant->subdomain,
            'MORCHED_TENANT_KEY'          => $secrets['tenant_key'],
            'MORCHED_SHOP_NAME'           => $tenant->shop_name,
            'MORCHED_ADMIN_NAME'          => $tenant->owner_name,
            'MORCHED_ADMIN_EMAIL'         => $tenant->email,
            'MORCHED_ADMIN_PASSWORD_HASH' => $secrets['admin_password_hash'],
            'ANYTHINGLLM_PUBLIC_URL'      => (string) config('morched.anythingllm.public_url'),
            'ANYTHINGLLM_EMBED_ID'        => (string) $tenant->llm_embed_uuid,
        ]);

        return array_map(fn ($v) => (string) $v, $env);
    }

    protected function step(Tenant $tenant, string $step): void
    {
        $tenant->update(['provision_step' => $step]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Morched: provisioning failed for tenant '.$this->tenantId.': '.$e->getMessage());

        Tenant::whereKey($this->tenantId)->update([
            'status'          => 'failed',
            'provision_error' => mb_substr($e->getMessage(), 0, 1000),
        ]);
    }
}
