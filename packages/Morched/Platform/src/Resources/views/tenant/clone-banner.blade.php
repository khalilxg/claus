{{-- Yellow "Clone Me" banner shown on top of every storefront page. --}}
<div id="morched-clone-banner" style="background:{{ config('morched.brand.accent') }};color:#111;border-bottom:2px solid #111;font:600 14px/1.3 ui-sans-serif,system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;text-align:center;padding:9px 14px;position:relative;z-index:50">
    <a href="{{ config('morched.central_url') }}/clone" style="color:#111;text-decoration:none;display:inline-flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:center">
        <span>⚡ Want a shop like this one?</span>
        <span style="background:#111;color:{{ config('morched.brand.accent') }};border-radius:999px;padding:4px 14px;font-weight:800;letter-spacing:.3px">CLONE ME</span>
    </a>
</div>
