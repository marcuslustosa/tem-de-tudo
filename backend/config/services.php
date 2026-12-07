<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'firebase' => [
        'server_key' => env('FIREBASE_SERVER_KEY'),
        'sender_id' => env('FIREBASE_SENDER_ID'),
        'api_key' => env('FIREBASE_API_KEY'),
        'project_id' => env('FIREBASE_PROJECT_ID'),
    ],

    'mercadopago' => [
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'public_key' => env('MERCADOPAGO_PUBLIC_KEY'),
        'sandbox' => env('MERCADOPAGO_SANDBOX', true),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT'),
    ],

    'wallet' => [
        'google_add_url' => env('GOOGLE_WALLET_ADD_URL'),
        'apple_download_url' => env('APPLE_WALLET_DOWNLOAD_URL'),
        'client_qr_ttl' => env('CLIENT_QR_CODE_TTL', 3600),
    ],

    'mapas' => [
        'tiles_url' => env('MAPA_TILES_URL'),
        'attribution' => env('MAPA_TILES_ATTRIBUTION', '© OpenStreetMap contributors'),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI', rtrim((string) env('APP_URL', ''), '/') . '/api/auth/facebook/callback'),
        'graph_version' => env('FACEBOOK_GRAPH_VERSION', 'v21.0'),
    ],

    'geocoder' => [
        'enabled' => (bool) env('GEOCODER_ENABLED', true),
        'url' => env('GEOCODER_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('GEOCODER_USER_AGENT', 'WinvoGeocoder/1.0'),
    ],

    // Empresa só é criada pelo admin; o interessado fala pelo WhatsApp.
    'cadastro_empresa_publico' => (bool) env('CADASTRO_EMPRESA_PUBLICO', false),
    'contato_whatsapp' => env('CONTATO_WHATSAPP'),

];
