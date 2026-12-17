@php
    $embedId = config('morched.anythingllm.embed_id');
    $base = config('morched.anythingllm.public_url');
    $isAdmin = ($morchedContext ?? 'shop') === 'admin';
    $firstRun = $isAdmin && ! \Morched\Platform\Http\Controllers\Tenant\AdminController::isSetupDone();
    $shopName = config('morched.tenant.shop_name') ?: config('app.name');
@endphp

@if ($embedId && $base && (! $isAdmin || auth()->guard('admin')->check()))
    <script
        data-embed-id="{{ $embedId }}"
        data-base-api-url="{{ $base }}/api/embed"
        src="{{ $base }}/embed/anythingllm-chat-widget.min.js"
        data-assistant-name="{{ $isAdmin ? 'Setup assistant' : $shopName.' assistant' }}"
        data-button-color="{{ config('morched.brand.primary') }}"
        data-user-bg-color="{{ config('morched.brand.primary') }}"
        data-assistant-bg-color="#f2f2f2"
        data-chat-icon="{{ $isAdmin ? 'magic' : 'chatBubble' }}"
        data-no-sponsor="true"
        data-position="bottom-right"
        @if ($isAdmin)
            data-greeting="Welcome to {{ $shopName }}! 👋 Tell me about your project: what do you sell, who are your customers, what style do you like? I'll guide you step by step to design your shop and add your first products."
            data-default-messages="How do I change the home page banners?,How do I add a product with sizes?,How do I set up cash on delivery?"
            @if ($firstRun)
                data-open-on-load="on"
                data-window-width="560px"
                data-window-height="85%"
            @endif
        @else
            data-greeting="Hi! Looking for something? Ask me about our products, sizes or prices."
        @endif
    ></script>
@endif
