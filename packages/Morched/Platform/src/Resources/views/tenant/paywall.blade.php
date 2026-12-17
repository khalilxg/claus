@php
    $brand = config('morched.brand');
    $logo = collect(\Illuminate\Support\Facades\Storage::disk('public')->files('morched/brand'))
        ->first(fn ($f) => str_starts_with(basename($f), 'logo.'));
    $comingSoon = $state === 'inactive';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $shopName }}{{ $comingSoon ? ' - Coming soon' : ' - Paused' }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #111; display: grid; place-items: center; padding: 20px;
               background: radial-gradient(circle at 20% 20%, {{ $brand['accent'] }}55, transparent 40%), radial-gradient(circle at 80% 70%, #00000022, transparent 45%), #f4f4f0; }
        .bg { position: fixed; inset: 0; backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px); }
        .card { position: relative; max-width: 460px; width: 100%; background: #fff; border: 2px solid #111; border-radius: 22px; padding: 30px 26px; text-align: center; box-shadow: 0 6px 0 #111; }
        h1 { margin: 10px 0 6px; font-size: 30px; line-height: 1.1; letter-spacing: -.5px; }
        p { color: #555; margin: 0 0 20px; }
        .pill { display: inline-block; background: {{ $brand['accent'] }}; border: 2px solid #111; border-radius: 999px; padding: 3px 14px; font-weight: 800; font-size: 13px; }
        .btn { display: block; background: {{ $brand['accent'] }}; color: #111; border: 2px solid #111; border-radius: 14px; padding: 14px; font-weight: 800; font-size: 17px; text-decoration: none; box-shadow: 0 4px 0 #111; }
        .small { font-size: 12px; color: #888; margin-top: 16px; }
        img { height: 34px; width: auto; }
    </style>
</head>
<body>
    <div class="bg"></div>
    <div class="card">
        @if ($logo)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logo) }}" alt="{{ $brand['name'] }}">
        @endif
        <div style="margin-top:12px"><span class="pill">{{ $comingSoon ? 'Coming soon' : 'Paused' }}</span></div>
        <h1>{{ $shopName }}</h1>

        @if ($state === 'suspended')
            <p>This shop is temporarily unavailable.</p>
        @elseif ($comingSoon)
            <p>This shop is getting ready. Come back soon!</p>
            <a class="btn" href="{{ $payUrl }}">Activate this shop</a>
        @else
            <p>This shop is paused for now. It comes back as soon as its license is renewed.</p>
            <a class="btn" href="{{ $payUrl }}">Renew this shop</a>
        @endif

        <div class="small">Shop owner? <a href="{{ url(config('app.admin_url', 'admin')) }}">Log in to your admin</a></div>
        <div class="small">Powered by {{ $brand['name'] }}</div>
    </div>
</body>
</html>
