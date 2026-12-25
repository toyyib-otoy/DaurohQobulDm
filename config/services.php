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

    'whatsapp' => [
        'url'   => env('WA_API_URL', 'https://api.fonnte.com/send'),
        'token' => env('WA_API_TOKEN'),
    ],
    // Koreksi dengan Scan: alat baca di laptop (baca-scan.bat) mengambil foto lembar dari website. Kuncinya sama di laptop & server (dikirim deploy.sh).
    'pembaca' => [
        'website' => env('PEMBACA_WEBSITE'), // hanya diisi di laptop
        'kunci'   => env('PEMBACA_KUNCI'),
    ],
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

];
