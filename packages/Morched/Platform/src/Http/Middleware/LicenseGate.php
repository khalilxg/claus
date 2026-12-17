<?php

namespace Morched\Platform\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Morched\Platform\Services\CentralClient;
use Symfony\Component\HttpFoundation\Response;

/**
 * Storefront gate (tenant mode). The check happens on the server: a blocked shop
 * never sends its pages, so the paywall cannot be removed in the browser.
 * The shop owner (logged in to the admin) can still preview the storefront.
 */
class LicenseGate
{
    public function __construct(protected CentralClient $central) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->ownerIsLoggedIn()) {
            return $next($request);
        }

        $status = $this->central->licenseStatus($request->boolean('morched_refresh'));

        if (in_array($status['state'], ['active', 'unknown'], true)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'This shop is not available right now.',
                'state'   => $status['state'],
                'pay_url' => $status['pay_url'],
            ], 402);
        }

        return response()
            ->view('morched::tenant.paywall', [
                'state'    => $status['state'],
                'payUrl'   => $status['pay_url'],
                'shopName' => config('morched.tenant.shop_name') ?: config('app.name'),
            ], 503)
            ->header('Retry-After', '3600')
            ->header('Cache-Control', 'no-store');
    }

    protected function ownerIsLoggedIn(): bool
    {
        try {
            return auth()->guard('admin')->check();
        } catch (\Throwable) {
            return false;
        }
    }
}
