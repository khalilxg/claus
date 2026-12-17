@php
    $status = app(\Morched\Platform\Services\CentralClient::class)->licenseStatus();
    $state = $status['state'];
    $setupDone = \Morched\Platform\Http\Controllers\Tenant\AdminController::isSetupDone();
    $colors = [
        'active'    => ['#e8f5e9', '#0a7a3d'],
        'inactive'  => [config('morched.brand.accent'), '#111'],
        'expired'   => ['#fdecea', '#c62828'],
        'suspended' => ['#fdecea', '#c62828'],
        'unknown'   => ['#f2f2f2', '#444'],
    ][$state] ?? ['#f2f2f2', '#444'];
@endphp

<div style="margin:0 0 16px;border:2px solid #111;border-radius:14px;background:{{ $colors[0] }};color:#111;padding:12px 16px;display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;font-size:14px">
    <strong style="color:{{ $colors[1] }}">
        @switch ($state)
            @case('active')
                ✓ Shop live: {{ $status['days_left'] }} day{{ $status['days_left'] == 1 ? '' : 's' }} left
                @break
            @case('inactive')
                Your shop is not visible to customers yet. Activate it when you are ready.
                @break
            @case('expired')
                ⏸ License ended: customers see a "paused" page.
                @break
            @case('suspended')
                Shop suspended. Contact {{ config('morched.brand.support_email') }}.
                @break
            @default
                License status unavailable right now.
        @endswitch
    </strong>

    <span style="flex:1"></span>

    @if (in_array($state, ['active', 'inactive', 'expired'], true))
        <a href="{{ $status['pay_url'] }}" target="_blank" rel="noopener"
           style="background:{{ config('morched.brand.accent') }};border:2px solid #111;border-radius:10px;padding:6px 14px;font-weight:800;color:#111;text-decoration:none">
            {{ $state === 'active' ? 'Add days' : ($state === 'inactive' ? 'Activate my shop' : 'Renew now') }}
        </a>
    @endif

    <a href="{{ route('morched.admin.manual') }}" style="border:2px solid #111;border-radius:10px;padding:6px 14px;font-weight:700;color:#111;text-decoration:none;background:#fff">📄 Manual + QR</a>

    @if (! $setupDone)
        <form method="POST" action="{{ route('morched.admin.setup-done') }}" style="margin:0">
            @csrf
            <button type="submit" style="border:2px solid #111;border-radius:10px;padding:6px 14px;font-weight:700;background:#111;color:#fff;cursor:pointer">✓ I finished my setup</button>
        </form>
    @else
        <form method="POST" action="{{ route('morched.admin.setup-reopen') }}" style="margin:0">
            @csrf
            <button type="submit" style="border:0;background:none;text-decoration:underline;cursor:pointer;color:#111">Open setup assistant</button>
        </form>
    @endif

    <form method="POST" action="{{ route('morched.admin.sync-catalog') }}" style="margin:0" title="Send all products to the AI assistant">
        @csrf
        <button type="submit" style="border:0;background:none;text-decoration:underline;cursor:pointer;color:#111">Sync assistant</button>
    </form>
</div>
