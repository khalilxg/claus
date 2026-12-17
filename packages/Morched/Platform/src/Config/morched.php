<?php

/*
|--------------------------------------------------------------------------
| Morched platform settings (ltd.morched.tn)
|--------------------------------------------------------------------------
| Every value comes from .env. See .env.morched.example in the project root.
|
| MORCHED_MODE:
|   central = legal.morched.tn: Clone Me form, provisioning, license payments (Flouci)
|   tenant  = a seller's shop (xxx.ltd.morched.tn): paywall, AI widget, product sync
|   off     = plain shop with only the branding
*/

return [

    'mode' => env('MORCHED_MODE', 'off'),

    'brand' => [
        'name'     => env('MORCHED_BRAND_NAME', 'ltd.morched.tn'),
        'logo_url' => env('MORCHED_LOGO_URL'),
        'primary'  => env('MORCHED_PRIMARY_COLOR', '#111111'),
        'accent'   => env('MORCHED_ACCENT_COLOR', '#FFD400'),
        'support_email' => env('MORCHED_SUPPORT_EMAIL', 'support@morched.tn'),
    ],

    'base_domain' => env('MORCHED_BASE_DOMAIN', 'ltd.morched.tn'),

    'central_url' => rtrim((string) env('MORCHED_CENTRAL_URL', 'https://legal.morched.tn'), '/'),

    // Address a shop uses to call legal.morched.tn's API (server to server). Defaults to central_url.
    'central_api_url' => rtrim((string) env('MORCHED_CENTRAL_API_URL', env('MORCHED_CENTRAL_URL', 'https://legal.morched.tn')), '/'),

    'clone_banner' => (bool) env('MORCHED_CLONE_BANNER', true),

    'license' => [
        // 1 year = 1012 DT. Prices are integers in millimes (1 DT = 1000 millimes).
        'year_price_millimes' => (int) env('MORCHED_YEAR_PRICE_MILLIMES', 1012000),
        'min_days'            => 1,
        'max_days'            => 365,
        'default_days'        => 30,
        'reminder_days'       => [7, 3, 1],
        'delete_after_days'   => (int) env('MORCHED_DELETE_AFTER_DAYS', 60),
        'delete_warning_days' => [30, 7, 1],
        'status_cache_seconds'=> 300,
    ],

    // Only used in tenant mode. Filled in automatically by the provisioner.
    'tenant' => [
        'subdomain'           => env('MORCHED_TENANT_SUBDOMAIN'),
        'key'                 => env('MORCHED_TENANT_KEY'),
        'shop_name'           => env('MORCHED_SHOP_NAME'),
        'admin_name'          => env('MORCHED_ADMIN_NAME'),
        'admin_email'         => env('MORCHED_ADMIN_EMAIL'),
        'admin_password_hash' => env('MORCHED_ADMIN_PASSWORD_HASH'),
    ],

    'flouci' => [
        'base_url'    => rtrim((string) env('FLOUCI_BASE_URL', 'https://developers.flouci.com/api/v2'), '/'),
        'public_key'  => env('FLOUCI_PUBLIC_KEY'),
        'private_key' => env('FLOUCI_PRIVATE_KEY'),
        'accept_card' => (bool) env('FLOUCI_ACCEPT_CARD', true),
    ],

    'coolify' => [
        'url'              => rtrim((string) env('COOLIFY_URL'), '/'),
        'token'            => env('COOLIFY_API_TOKEN'),
        'project_uuid'     => env('COOLIFY_PROJECT_UUID'),
        'server_uuid'      => env('COOLIFY_SERVER_UUID'),
        'environment_name' => env('COOLIFY_ENVIRONMENT_NAME', 'production'),
        'image'            => env('MORCHED_TENANT_IMAGE', 'ghcr.io/morched/ltd-shop'),
        'image_tag'        => env('MORCHED_TENANT_IMAGE_TAG', 'latest'),
        'port'             => env('MORCHED_TENANT_PORT', '8080'),
    ],

    // Shared MySQL server that holds one database per shop.
    'tenant_db' => [
        'host'           => env('MORCHED_TENANT_DB_HOST', env('DB_HOST', '127.0.0.1')),
        'port'           => (int) env('MORCHED_TENANT_DB_PORT', env('DB_PORT', 3306)),
        'admin_username' => env('MORCHED_TENANT_DB_ADMIN_USERNAME', 'root'),
        'admin_password' => env('MORCHED_TENANT_DB_ADMIN_PASSWORD'),
        // Host name the shop containers use to reach that server (often a Docker network name).
        'host_for_shops' => env('MORCHED_TENANT_DB_HOST_FOR_SHOPS', env('MORCHED_TENANT_DB_HOST', env('DB_HOST'))),
    ],

    'anythingllm' => [
        'url'        => rtrim((string) env('ANYTHINGLLM_URL'), '/'),
        'public_url' => rtrim((string) env('ANYTHINGLLM_PUBLIC_URL', env('ANYTHINGLLM_URL')), '/'),
        'api_key'    => env('ANYTHINGLLM_API_KEY'),   // central only, never given to shops
        'embed_id'   => env('ANYTHINGLLM_EMBED_ID'),  // tenant: public widget id
        'max_chats_per_day'     => (int) env('ANYTHINGLLM_MAX_CHATS_PER_DAY', 500),
        'max_chats_per_session' => (int) env('ANYTHINGLLM_MAX_CHATS_PER_SESSION', 60),
    ],

    // Env values copied from legal.morched.tn into every new shop (mail etc.).
    'tenant_env_passthrough' => collect(explode(',', (string) env(
        'MORCHED_TENANT_ENV_PASSTHROUGH',
        'MAIL_MAILER,MAIL_HOST,MAIL_PORT,MAIL_USERNAME,MAIL_PASSWORD,MAIL_ENCRYPTION,MAIL_SCHEME,MAIL_FROM_ADDRESS,APP_TIMEZONE,APP_LOCALE,APP_CURRENCY'
    )))->map(fn ($k) => trim($k))->filter()->mapWithKeys(fn ($k) => [$k => env($k)])->filter(fn ($v) => $v !== null)->all(),

    'cin_retention_days' => (int) env('MORCHED_CIN_RETENTION_DAYS', 400),

    'terms_version' => env('MORCHED_TERMS_VERSION', '2026-12-v1'),

    // Simplified admin: these menu entries (and their children) are hidden unless advanced mode is on.
    'advanced_admin' => (bool) env('MORCHED_ADVANCED_ADMIN', false),

    'hidden_menu' => [
        'sales.transactions',
        'sales.bookings',
        'sales.rma',
        'sales.eu_withdrawals',
        'catalog.attributes',
        'catalog.families',
        'customers.gdpr_requests',
        'marketing.communications.events',
        'marketing.search_seo',
        'reporting',
        'settings.locales',
        'settings.currencies',
        'settings.exchange_rates',
        'settings.inventory_sources',
        'settings.channels',
        'settings.roles',
        'settings.taxes',
        'settings.data_transfer',
    ],

    'reserved_subdomains' => [
        'www', 'mail', 'smtp', 'imap', 'pop', 'ftp', 'api', 'admin', 'legal', 'app', 'apps', 'ltd',
        'morched', 'support', 'help', 'status', 'billing', 'pay', 'payment', 'license', 'shop',
        'store', 'static', 'cdn', 'assets', 'media', 'img', 'ai', 'llm', 'coolify', 'dashboard',
        'root', 'test', 'demo', 'dev', 'staging', 'ns1', 'ns2', 'return', 'webhook', 'clone', 'terms',
    ],
];
