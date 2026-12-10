<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Login social per i commenti (Laravel Socialite). Lasciare vuoto per disattivare.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('APP_URL').'/auth/google/callback',
    ],

    'github' => [
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'redirect' => env('APP_URL').'/auth/github/callback',
    ],

    // Sign in with Apple: il client secret (JWT) viene firmato ad ogni accesso con la chiave .p8.
    'apple' => [
        'client_id' => env('APPLE_CLIENT_ID'),          // Services ID, es. it.iltorrente.web
        'client_secret' => env('APPLE_CLIENT_SECRET'),  // lasciare vuoto se si usa la chiave .p8
        'team_id' => env('APPLE_TEAM_ID'),
        'key_id' => env('APPLE_KEY_ID'),
        // Percorso della chiave .p8: relativo alla cartella del sito (es. storage/app/private/apple.p8) o assoluto.
        'private_key' => ($k = env('APPLE_PRIVATE_KEY')) && ! str_starts_with($k, '/') && ! str_starts_with($k, '-----') ? base_path($k) : $k,
        'redirect' => env('APP_URL').'/auth/apple/callback',
    ],

    'microsoft' => [
        'client_id' => env('MICROSOFT_CLIENT_ID'),
        'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
        'tenant' => env('MICROSOFT_TENANT', 'common'), // common = account personali e aziendali
        'redirect' => env('APP_URL').'/auth/microsoft/callback',
    ],

    'disqus' => [
        'client_id' => env('DISQUS_CLIENT_ID'),          // API Key dell'applicazione Disqus
        'client_secret' => env('DISQUS_CLIENT_SECRET'),  // API Secret
        'redirect' => env('APP_URL').'/auth/disqus/callback',
    ],

];
