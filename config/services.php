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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'whatsapp' => [
        'url' => env('WHATSAPP_API_URL'),
        'session' => env('WHATSAPP_API_SESSION'),
        'secret' => env('WHATSAPP_API_SECRET'),
        'chatery_url' => env('CHATERY_WHATSAPP_API_URL'),
        'chatery_session' => env('CHATERY_WHATSAPP_API_SESSION'),
        'chatery_secret' => env('CHATERY_WHATSAPP_API_SECRET'),
    ],

    'turnstile' => [
        'enabled' => env('TURNSTILE_ENABLED', true),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => env('TURNSTILE_VERIFY_URL', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
        'verify_hostname' => env('TURNSTILE_VERIFY_HOSTNAME', true),
        'timeout' => (int) env('TURNSTILE_TIMEOUT', 10),
    ],

    'bot_protection' => [
        'enabled' => env('BOT_PROTECTION_ENABLED', true),
        'min_seconds' => (int) env('BOT_PROTECTION_MIN_SECONDS', 2),
    ],

];
