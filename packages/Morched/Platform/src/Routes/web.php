<?php

use Illuminate\Support\Facades\Route;
use Morched\Platform\Http\Controllers\Central\ApiController;
use Morched\Platform\Http\Controllers\Central\CloneController;
use Morched\Platform\Http\Controllers\Central\LicenseController;
use Morched\Platform\Http\Controllers\Tenant\AdminController;

$subdomain = '[a-z0-9](?:[a-z0-9-]{0,28}[a-z0-9])?';

if (config('morched.mode') === 'central') {
    // Flouci webhook (GET with payment_id). Always confirmed with verify_payment.
    Route::get('license/webhook', [LicenseController::class, 'webhook'])->middleware('throttle:60,1')->name('morched.license.webhook');

    Route::middleware('web')->group(function () use ($subdomain) {
        Route::get('clone', [CloneController::class, 'create'])->name('morched.clone.create');
        Route::post('clone', [CloneController::class, 'store'])->middleware('throttle:morched-clone')->name('morched.clone.store');
        Route::get('clone/check/{subdomain}', [CloneController::class, 'check'])->where('subdomain', '.*')->middleware('throttle:30,1')->name('morched.clone.check');
        Route::get('clone/{subdomain}/progress', [CloneController::class, 'progress'])->where('subdomain', $subdomain)->name('morched.clone.progress');
        Route::get('clone/{subdomain}/progress.json', [CloneController::class, 'progressJson'])->where('subdomain', $subdomain)->middleware('throttle:60,1')->name('morched.clone.progress.json');
        Route::get('clone/{subdomain}/manual.pdf', [CloneController::class, 'manual'])->where('subdomain', $subdomain)->name('morched.clone.manual');
        Route::get('terms', [CloneController::class, 'terms'])->name('morched.terms');

        Route::get('license/return', [LicenseController::class, 'return'])->name('morched.license.return');
        Route::get('license/{subdomain}', [LicenseController::class, 'show'])->where('subdomain', $subdomain)->name('morched.license.show');
        Route::post('license/{subdomain}', [LicenseController::class, 'pay'])->where('subdomain', $subdomain)->middleware('throttle:morched-pay')->name('morched.license.pay');
    });

    // Shop -> central API (authenticated with the shop's X-Morched-Key).
    Route::prefix('api/morched/tenants/{subdomain}')
        ->where(['subdomain' => $subdomain])
        ->middleware('throttle:morched-api')
        ->group(function () {
            Route::get('status', [ApiController::class, 'status']);
            Route::put('ai/documents/{ref}', [ApiController::class, 'putDocument'])->where('ref', '[a-z0-9:_-]{1,64}');
            Route::delete('ai/documents/{ref}', [ApiController::class, 'deleteDocument'])->where('ref', '[a-z0-9:_-]{1,64}');
        });
}

if (config('morched.mode') === 'tenant') {
    Route::middleware(['web', 'admin'])
        ->prefix(config('app.admin_url', 'admin').'/morched')
        ->group(function () {
            Route::get('manual', [AdminController::class, 'manual'])->name('morched.admin.manual');
            Route::post('setup-done', [AdminController::class, 'setupDone'])->name('morched.admin.setup-done');
            Route::post('setup-reopen', [AdminController::class, 'setupReopen'])->name('morched.admin.setup-reopen');
            Route::post('sync-catalog', [AdminController::class, 'syncCatalog'])->name('morched.admin.sync-catalog');
        });
}

if (in_array(config('morched.mode'), ['central', 'tenant'], true)) {
    // Replace the admin "Help" page (Bagisto marketing links) with the shop manual / dashboard.
    Route::middleware(['web', 'admin'])->get(config('app.admin_url', 'admin').'/help', function () {
        return config('morched.mode') === 'tenant'
            ? redirect()->route('morched.admin.manual')
            : redirect()->route('admin.dashboard.index');
    })->name('admin.help.index');
}
