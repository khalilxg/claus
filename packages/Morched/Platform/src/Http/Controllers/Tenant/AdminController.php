<?php

namespace Morched\Platform\Http\Controllers\Tenant;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Morched\Platform\Services\ManualPdf;

class AdminController extends Controller
{
    public const SETUP_FLAG = 'morched/setup-done';

    public static function isSetupDone(): bool
    {
        return Storage::disk('local')->exists(self::SETUP_FLAG);
    }

    public function manual(ManualPdf $pdf)
    {
        $shopName = config('morched.tenant.shop_name') ?: config('app.name');
        $shopUrl = rtrim((string) config('app.url'), '/');
        $adminUrl = $shopUrl.'/'.trim((string) config('app.admin_url', 'admin'), '/');

        return response($pdf->render($shopName, $shopUrl, $adminUrl), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf->filename($shopName).'"',
        ]);
    }

    public function setupDone()
    {
        Storage::disk('local')->put(self::SETUP_FLAG, now()->toIso8601String());

        session()->flash('success', 'Setup finished. Download your manual anytime from the top bar.');

        return redirect()->route('morched.admin.manual');
    }

    public function setupReopen()
    {
        Storage::disk('local')->delete(self::SETUP_FLAG);

        return back();
    }

    public function syncCatalog()
    {
        Artisan::call('morched:sync-catalog');

        session()->flash('success', 'Your catalog was sent to the assistant.');

        return back();
    }
}
