<?php

namespace Morched\Platform\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Webkul\Installer\Helpers\DatabaseManager;

/**
 * Runs on every container start (see docker/morched/entrypoint.d/60-morched.sh).
 * First start on an empty database: installs Bagisto without wiping anything.
 * Every start: migrations, owner account, branding. Safe to run again.
 */
class SetupCommand extends Command
{
    protected $signature = 'morched:setup {--skip-brand : Do not download the logo}';

    protected $description = 'Install (first run), migrate, set the owner account and apply the Morched branding.';

    public function handle(DatabaseManager $installer): int
    {
        $fresh = ! Schema::hasTable('admins') || DB::table('admins')->count() === 0;

        if ($fresh) {
            $this->info('Empty database: installing the shop...');

            $this->call('migrate', ['--force' => true]);

            $locale = config('app.locale', 'fr');
            $currency = config('app.currency', 'TND');

            if (! $installer->seed([
                'default_locale'      => $locale,
                'allowed_locales'     => array_values(array_unique([$locale, 'fr', 'ar', 'en'])),
                'default_currency'    => $currency,
                'allowed_currencies'  => [$currency],
                'skip_admin_creation' => true,
            ])) {
                $this->error('Seeding failed, see storage/logs.');

                return self::FAILURE;
            }

            $installer->createAdminUser([
                'name'     => config('morched.tenant.admin_name') ?: 'Admin',
                'email'    => config('morched.tenant.admin_email') ?: DatabaseManager::DEFAULT_ADMIN_EMAIL,
                'password' => str()->random(40), // replaced by the owner's hash just below
            ]);

            @touch(storage_path('installed'));
        } else {
            $this->call('migrate', ['--force' => true]);
        }

        @touch(storage_path('installed'));

        $this->syncOwner($fresh);
        $this->syncShopName();

        if (! $this->option('skip-brand')) {
            $this->brand();
        }

        $this->info('Morched setup done.');

        return self::SUCCESS;
    }

    /**
     * The owner's email and password come from the provisioner (hash only).
     * After the first start the owner manages them in the admin, so we only set them once.
     */
    protected function syncOwner(bool $fresh): void
    {
        $email = config('morched.tenant.admin_email');
        $hash = config('morched.tenant.admin_password_hash');

        if (! $email || ! $hash || ! $fresh) {
            return;
        }

        DB::table('admins')->where('id', DatabaseManager::USER_ID)->update([
            'email'    => strtolower($email),
            'name'     => config('morched.tenant.admin_name') ?: 'Admin',
            'password' => $hash,
            'updated_at' => now(),
        ]);

        $this->info('Owner account set.');
    }

    protected function syncShopName(): void
    {
        $name = config('morched.tenant.shop_name');

        if (! $name || ! Schema::hasTable('channel_translations')) {
            return;
        }

        // Only rename the default channel while it still has the installer's default name.
        DB::table('channel_translations')
            ->whereIn('name', ['Default', 'default'])
            ->update(['name' => $name]);
    }

    /**
     * Download the Morched logo once and use it as admin logo and default shop logo.
     */
    protected function brand(): void
    {
        $url = config('morched.brand.logo_url');

        if (! $url) {
            $this->warn('MORCHED_LOGO_URL is not set: keeping the default logo.');

            return;
        }

        $disk = Storage::disk('public');
        $existing = collect($disk->files('morched/brand'))->first(fn ($f) => str_starts_with(basename($f), 'logo.'));

        if (! $existing) {
            try {
                $response = Http::timeout(20)->get($url);
                $type = strtolower(explode(';', (string) $response->header('Content-Type'))[0]);
                $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'][$type] ?? null;

                if (! $response->successful() || ! $ext || strlen($response->body()) > 2 * 1024 * 1024) {
                    $this->warn('Could not use the logo at MORCHED_LOGO_URL (needs a PNG, JPG, WEBP or SVG under 2 MB).');

                    return;
                }

                if ($ext === 'svg') {
                    $clean = (new \enshrined\svgSanitize\Sanitizer)->sanitize($response->body());

                    if (! $clean) {
                        $this->warn('The SVG logo was rejected by the sanitizer.');

                        return;
                    }

                    $disk->put('morched/brand/logo.svg', $clean);
                } else {
                    $disk->put("morched/brand/logo.{$ext}", $response->body());
                }

                $existing = "morched/brand/logo.{$ext}";
            } catch (\Throwable $e) {
                $this->warn('Logo download failed: '.$e->getMessage());

                return;
            }
        }

        // Admin logo + favicon (Configuration > General > Design). Only if the owner has not set their own.
        foreach (['general.design.admin_logo.logo_image', 'general.design.admin_logo.favicon'] as $code) {
            $exists = DB::table('core_config')->where('code', $code)->exists();

            if (! $exists) {
                DB::table('core_config')->insert([
                    'code'         => $code,
                    'value'        => $existing,
                    'channel_code' => null,
                    'locale_code'  => null,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }

        // Default storefront logo until the owner uploads their own.
        DB::table('channels')->whereNull('logo')->update(['logo' => $existing]);
        DB::table('channels')->whereNull('favicon')->update(['favicon' => $existing]);

        $this->info('Branding applied.');
    }
}
