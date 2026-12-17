<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#111">
    <div style="background:{{ config('morched.brand.accent') }};border:2px solid #111;border-radius:14px;padding:18px 22px">
        <h1 style="margin:0;font-size:22px">Your shop {{ $tenant->shop_name }} is ready 🎉</h1>
    </div>
    <p>Hello {{ $tenant->owner_name }},</p>
    <p>Your shop is online at <a href="{{ $tenant->url() }}">{{ $tenant->url() }}</a>.</p>
    <p>Log in to your admin: <a href="{{ $tenant->adminUrl() }}">{{ $tenant->adminUrl() }}</a><br>
       Email: <strong>{{ $tenant->email }}</strong><br>
       Password: the one shown on the screen when you created the shop. Forgot it? Use "Forgot password" on the login page.</p>
    <p>The setup assistant opens when you log in: tell it about your project and it will guide you. Your shop is visible to customers once you activate your license.</p>
    <p style="color:#777;font-size:12px">{{ config('morched.brand.name') }} &middot; {{ config('morched.brand.support_email') }}</p>
</div>
