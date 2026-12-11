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
    'neofeeder' => [
        'url' => env('NEOFEEDER_URL', 'https://api-feeder.example.com'),
        'username' => env('NEOFEEDER_USERNAME'),
        'password' => env('NEOFEEDER_PASSWORD'),
    ],

    'api' => [
        'base_url' => env('API_BASE_URL'),
        'client_id' => env('API_CLIENT_ID'),
        'client_secret' => env('API_CLIENT_SECRET'),
    ],

    // OPAC perpustakaan (SLiMS) — endpoint penerima data anggota mahasiswa
    'slims' => [
        'url' => env('SLIMS_URL'),
        'key' => env('SLIMS_KEY'),
    ],
];
