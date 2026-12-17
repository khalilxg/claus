<?php

namespace Morched\Platform\Http\Controllers\Central;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Morched\Platform\Models\LicensePayment;
use Morched\Platform\Models\Tenant;
use Morched\Platform\Services\Flouci;
use Morched\Platform\Support\LicensePricing;

/**
 * License purchase on legal.morched.tn. The price is always computed here on the
 * server from the number of days; the browser only sends "days".
 */
class LicenseController extends Controller
{
    public function __construct(protected Flouci $flouci) {}

    protected function findTenant(string $subdomain): Tenant
    {
        return Tenant::where('subdomain', $subdomain)
            ->whereIn('status', ['ready', 'suspended'])
            ->firstOrFail();
    }

    public function show(string $subdomain)
    {
        $tenant = $this->findTenant($subdomain);

        return view('morched::central.license', [
            'tenant'      => $tenant,
            'state'       => $tenant->licenseState(),
            'yearPrice'   => LicensePricing::yearPriceMillimes(),
            'minDays'     => LicensePricing::minDays(),
            'maxDays'     => LicensePricing::maxDays(),
            'defaultDays' => (int) config('morched.license.default_days', 30),
        ]);
    }

    public function pay(Request $request, string $subdomain)
    {
        $tenant = $this->findTenant($subdomain);

        abort_if($tenant->status === 'suspended', 403, 'This shop is suspended. Contact support.');

        $data = $request->validate([
            'days' => ['required', 'integer', 'min:'.LicensePricing::minDays(), 'max:'.LicensePricing::maxDays()],
        ]);

        $days = (int) $data['days'];
        $amount = LicensePricing::priceMillimes($days);

        $payment = LicensePayment::create([
            'tenant_id'       => $tenant->id,
            'days'            => $days,
            'amount_millimes' => $amount,
            'tracking_id'     => 'lic_'.Str::lower((string) Str::ulid()),
            'status'          => 'pending',
            'payer_ip'        => $request->ip(),
        ]);

        try {
            $result = $this->flouci->generatePayment(
                $amount,
                $payment->tracking_id,
                route('morched.license.return'),
                route('morched.license.return'),
                route('morched.license.webhook'),
            );
        } catch (\Throwable $e) {
            Log::error('Morched: Flouci generate failed: '.$e->getMessage());
            $payment->update(['status' => 'failed']);

            return back()->withErrors(['days' => 'The payment service is not available right now. Please try again in a few minutes.']);
        }

        $payment->update(['payment_id' => $result['payment_id']]);

        return redirect()->away($result['link']);
    }

    /**
     * Customer comes back from Flouci (success or fail link, both carry payment_id).
     */
    public function return(Request $request)
    {
        $payment = $this->confirm((string) $request->query('payment_id', ''));

        return view('morched::central.license-result', [
            'payment' => $payment,
            'tenant'  => $payment?->tenant,
        ]);
    }

    public function webhook(Request $request)
    {
        $this->confirm((string) $request->query('payment_id', ''));

        return response()->json(['ok' => true]);
    }

    /**
     * Verify with Flouci and extend the license exactly once.
     */
    protected function confirm(string $paymentId): ?LicensePayment
    {
        if ($paymentId === '' || strlen($paymentId) > 100) {
            return null;
        }

        $payment = LicensePayment::where('payment_id', $paymentId)->first();

        if (! $payment || $payment->status !== 'pending') {
            return $payment;
        }

        try {
            $check = $this->flouci->verifyPayment($paymentId);
        } catch (\Throwable $e) {
            Log::error('Morched: Flouci verify failed: '.$e->getMessage());

            return $payment;
        }

        $valid = $check['paid']
            && $check['amount'] === (int) $payment->amount_millimes
            && ($check['tracking_id'] === null || $check['tracking_id'] === $payment->tracking_id);

        DB::transaction(function () use ($payment, $valid, $check) {
            $locked = LicensePayment::whereKey($payment->id)->lockForUpdate()->first();

            if ($locked->status !== 'pending') {
                return;
            }

            if (! $valid) {
                if ($check['status'] !== null && $check['status'] !== 'PENDING') {
                    $locked->update(['status' => 'failed']);
                }

                return;
            }

            $tenant = Tenant::whereKey($locked->tenant_id)->lockForUpdate()->first();

            $tenant->update([
                'license_expires_at' => LicensePricing::newExpiry($tenant->license_expires_at, (int) $locked->days),
                'last_reminder_days' => null,
                'last_delete_warning_days' => null,
            ]);

            $locked->update(['status' => 'paid', 'paid_at' => now()]);
        });

        return $payment->fresh();
    }
}
