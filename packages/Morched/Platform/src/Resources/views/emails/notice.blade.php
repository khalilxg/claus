<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#111">
    <h1 style="font-size:20px">{{ $title }}</h1>
    <p>Hello {{ $tenant->owner_name }},</p>
    <p>{{ $body }}</p>
    @if ($buttonUrl)
        <p><a href="{{ $buttonUrl }}" style="display:inline-block;background:{{ config('morched.brand.accent') }};color:#111;border:2px solid #111;border-radius:12px;padding:12px 20px;font-weight:bold;text-decoration:none">{{ $buttonText }}</a></p>
    @endif
    <p style="color:#777;font-size:12px">{{ $tenant->subdomain }}.{{ config('morched.base_domain') }} &middot; {{ config('morched.brand.name') }}</p>
</div>
