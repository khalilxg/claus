<?php

namespace Morched\Platform\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\ServiceProvider;
use Morched\Platform\Console\CleanupCommand;
use Morched\Platform\Console\LicenseRemindersCommand;
use Morched\Platform\Console\RedeployShopsCommand;
use Morched\Platform\Console\SetupCommand;
use Morched\Platform\Console\SyncCatalogCommand;
use Morched\Platform\Http\Middleware\LicenseGate;
use Morched\Platform\Listeners\ProductAiSync;

class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/morched.php', 'morched');
    }

    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/Database/Migrations');
        $this->loadViewsFrom(dirname(__DIR__).'/Resources/views', 'morched');
        $this->loadRoutesFrom(dirname(__DIR__).'/Routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SetupCommand::class,
                LicenseRemindersCommand::class,
                CleanupCommand::class,
                SyncCatalogCommand::class,
                RedeployShopsCommand::class,
            ]);
        }

        RateLimiter::for('morched-clone', fn ($request) => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('morched-pay', fn ($request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('morched-api', fn ($request) => Limit::perMinute(120)->by($request->route('subdomain').'|'.$request->ip()));

        $this->simplifyAdminMenu();
        $this->registerViewHooks();

        $mode = config('morched.mode');

        if ($mode === 'tenant') {
            $router->pushMiddlewareToGroup('shop', LicenseGate::class);

            Event::listen('catalog.product.create.after', [ProductAiSync::class, 'saved']);
            Event::listen('catalog.product.update.after', [ProductAiSync::class, 'saved']);
            Event::listen('catalog.product.delete.before', [ProductAiSync::class, 'deleting']);
        }

        if ($mode === 'central') {
            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
                $schedule->command('morched:license-reminders')->dailyAt('09:00');
                $schedule->command('morched:cleanup')->dailyAt('03:30');
            });
        }
    }

    /**
     * Hide advanced menu entries for a simpler admin (MORCHED_ADVANCED_ADMIN=true shows everything).
     */
    protected function simplifyAdminMenu(): void
    {
        if (config('morched.advanced_admin') || config('morched.mode') === 'off') {
            return;
        }

        $hidden = config('morched.hidden_menu', []);

        $menu = collect(config('menu.admin', []))->reject(function ($item) use ($hidden) {
            $key = $item['key'] ?? '';

            foreach ($hidden as $prefix) {
                if ($key === $prefix || str_starts_with($key, $prefix.'.')) {
                    return true;
                }
            }

            return false;
        })->values()->all();

        config(['menu.admin' => $menu]);
    }

    protected function registerViewHooks(): void
    {
        $mode = config('morched.mode');

        // Brand colors + friendlier storefront styles.
        Event::listen('bagisto.shop.layout.head.after', fn ($e) => $e->addTemplate('morched::tenant.styles'));

        if ($mode === 'off') {
            return;
        }

        // Yellow "Clone Me" banner on top of every storefront page.
        if (config('morched.clone_banner')) {
            Event::listen('bagisto.shop.layout.body.before', fn ($e) => $e->addTemplate('morched::tenant.clone-banner'));
        }

        if ($mode === 'tenant') {
            // AI assistant for visitors on the storefront.
            Event::listen('bagisto.shop.layout.body.after', fn ($e) => $e->addTemplate('morched::tenant.ai-widget', ['morchedContext' => 'shop']));

            // Admin: license bar, setup assistant, manual download.
            Event::listen('bagisto.admin.layout.content.before', fn ($e) => $e->addTemplate('morched::tenant.admin-bar'));
            Event::listen('bagisto.admin.layout.body.after', fn ($e) => $e->addTemplate('morched::tenant.ai-widget', ['morchedContext' => 'admin']));
        }
    }
}
