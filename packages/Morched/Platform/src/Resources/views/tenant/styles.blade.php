{{-- Morched storefront touch: bolder type, rounder buttons, brand accent. Loaded after Bagisto's CSS. --}}
<style id="morched-styles">
    :root { --morched-primary: {{ config('morched.brand.primary') }}; --morched-accent: {{ config('morched.brand.accent') }}; }
    body { -webkit-font-smoothing: antialiased; }
    h1, h2, h3, .font-dmserif { letter-spacing: -0.02em; }
    .primary-button { border-radius: 14px !important; font-weight: 800 !important; letter-spacing: .2px; box-shadow: 0 3px 0 #000; }
    .primary-button:active { transform: translateY(2px); box-shadow: 0 1px 0 #000; }
    .secondary-button { border-radius: 14px !important; font-weight: 700 !important; border-width: 2px !important; }
    img { border-radius: 4px; }
    ::selection { background: var(--morched-accent); color: #000; }
    @media (max-width: 768px) { #morched-clone-banner { font-size: 13px; padding: 7px 10px; } }
</style>
