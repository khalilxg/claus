@php
    $brand = config('morched.brand');
    $logo = collect(\Illuminate\Support\Facades\Storage::disk('public')->files('morched/brand'))
        ->first(fn ($f) => str_starts_with(basename($f), 'logo.'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="{{ $robots ?? 'index,follow' }}">
    <title>{{ $title ?? $brand['name'] }}</title>
    @if ($logo)
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logo) }}">
    @endif
    <style>
        :root { --m-primary: {{ $brand['primary'] }}; --m-accent: {{ $brand['accent'] }}; --m-bg: #fafaf7; --m-muted: #6b6b6b; --m-ok: #0a7a3d; --m-err: #c62828; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: var(--m-bg); color: #111; line-height: 1.5; }
        a { color: inherit; }
        .m-top { background: var(--m-primary); color: #fff; padding: 14px 20px; display: flex; align-items: center; gap: 12px; }
        .m-top img { height: 34px; width: auto; }
        .m-top strong { font-size: 18px; letter-spacing: .3px; }
        .m-wrap { max-width: 720px; margin: 0 auto; padding: 28px 18px 60px; }
        .m-card { background: #fff; border-radius: 18px; padding: 26px; box-shadow: 0 2px 0 #111, 0 8px 30px rgba(0,0,0,.06); border: 2px solid #111; }
        h1 { font-size: clamp(26px, 5vw, 38px); line-height: 1.1; margin: 0 0 8px; letter-spacing: -.5px; }
        h2 { font-size: 20px; margin: 26px 0 10px; }
        .m-lead { color: var(--m-muted); margin: 0 0 22px; font-size: 17px; }
        label { display: block; font-weight: 700; margin: 16px 0 6px; font-size: 14px; }
        input[type=text], input[type=email], input[type=tel], input[type=date], input[type=number], input[type=file] {
            width: 100%; padding: 13px 14px; border-radius: 12px; border: 2px solid #ddd; font-size: 16px; background: #fff;
        }
        input:focus { outline: none; border-color: var(--m-primary); }
        .m-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
        @media (max-width: 560px) { .m-row { grid-template-columns: 1fr; } }
        .m-sub { display: flex; align-items: stretch; }
        .m-sub input { border-radius: 12px 0 0 12px; }
        .m-sub span { background: #eee; border: 2px solid #ddd; border-left: 0; border-radius: 0 12px 12px 0; padding: 13px 12px; font-size: 15px; white-space: nowrap; color: #444; }
        .m-hint { font-size: 13px; color: var(--m-muted); margin-top: 4px; }
        .m-check { display: flex; gap: 10px; align-items: flex-start; font-weight: 400; margin: 12px 0; }
        .m-check input { margin-top: 4px; width: 18px; height: 18px; flex: none; }
        .m-btn { display: inline-block; width: 100%; text-align: center; background: var(--m-accent); color: #111; border: 2px solid #111; border-radius: 14px; padding: 15px 20px; font-size: 18px; font-weight: 800; cursor: pointer; text-decoration: none; box-shadow: 0 4px 0 #111; transition: transform .05s; }
        .m-btn:active { transform: translateY(3px); box-shadow: 0 1px 0 #111; }
        .m-btn.dark { background: var(--m-primary); color: #fff; }
        .m-btn[disabled] { opacity: .5; cursor: not-allowed; }
        .m-errors { background: #fdecea; border: 2px solid var(--m-err); color: var(--m-err); border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; }
        .m-errors ul { margin: 0; padding-left: 18px; }
        .m-field-error { color: var(--m-err); font-size: 13px; margin-top: 4px; }
        .m-ok { color: var(--m-ok); }
        .m-pill { display: inline-block; background: var(--m-accent); border: 2px solid #111; border-radius: 999px; padding: 2px 12px; font-weight: 800; font-size: 13px; }
        .m-foot { text-align: center; color: var(--m-muted); font-size: 13px; margin-top: 30px; }
        .m-price { font-size: 40px; font-weight: 900; letter-spacing: -1px; }
        .m-steps { list-style: none; padding: 0; margin: 18px 0; }
        .m-steps li { padding: 10px 0 10px 36px; position: relative; color: var(--m-muted); }
        .m-steps li::before { content: ""; position: absolute; left: 0; top: 10px; width: 22px; height: 22px; border-radius: 50%; border: 2px solid #ccc; }
        .m-steps li.done { color: #111; }
        .m-steps li.done::before { background: var(--m-ok); border-color: var(--m-ok); }
        .m-steps li.now { color: #111; font-weight: 700; }
        .m-steps li.now::before { border-color: var(--m-primary); border-top-color: transparent; animation: m-spin .8s linear infinite; }
        @keyframes m-spin { to { transform: rotate(360deg); } }
        .m-secret { font-family: ui-monospace, Menlo, Consolas, monospace; background: #111; color: var(--m-accent); padding: 10px 14px; border-radius: 10px; display: inline-block; font-size: 17px; letter-spacing: .5px; }
        .hidden { display: none !important; }
    </style>
</head>
<body>
    <header class="m-top">
        @if ($logo)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logo) }}" alt="{{ $brand['name'] }}">
        @endif
        <strong>{{ $brand['name'] }}</strong>
    </header>

    <main class="m-wrap">
        @yield('content')

        <p class="m-foot">
            &copy; {{ date('Y') }} {{ $brand['name'] }} &middot;
            <a href="{{ route('morched.terms') }}">Terms</a> &middot;
            <a href="mailto:{{ $brand['support_email'] }}">{{ $brand['support_email'] }}</a>
        </p>
    </main>
</body>
</html>
