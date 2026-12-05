<?php

return [
    /*
     * |--------------------------------------------------------------------------
     * | Third Party Services
     * |--------------------------------------------------------------------------
     * |
     * | This file is for storing the credentials for third party services such
     * | as Mailgun, Postmark, AWS and more. This file provides the de facto
     * | location for this type of information, allowing packages to have
     * | a conventional file to locate the various service credentials.
     * |
     */
    // UnicoPEC (email e PEC): UnicoOAM ne legge le email e gli allegati con la chiave condivisa del bridge, per aprire gli audit nati da un'email.
    'unicopec' => [
        'url' => env('UNICOPEC_API_URL'),
        'key' => env('BPM_BRIDGE_API_KEY'),
    ],
    // Organigramma esposto a unicogdpr: chiave dedicata, distinta da quella del bridge.
    'organigramma' => [
        'api_key' => env('ORGANIGRAMMA_API_KEY'),
    ],
    // Nomine privacy: lette da unicogdpr (url e chiave di lettura) e stato esposto a unicogdpr con una chiave dedicata.
    'nomine' => [
        'url' => env('NOMINE_API_URL'),
        'key' => env('NOMINE_API_KEY'),
        'stato_api_key' => env('NOMINE_STATO_API_KEY'),
        'partita_iva' => env('NOMINE_PARTITA_IVA', '10282211001'),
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
    'microsoft' => [
        'client_id' => env('MICROSOFT_CLIENT_ID'),
        'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
        'redirect' => env('MICROSOFT_REDIRECT_URI'),
        'proxy' => env('PROXY'),  // Optional, will be used for all requests
    ],
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],
    'sharepoint' => [
        'tenant_id' => env('SHARE_TENANT_ID'),
        'client_id' => env('SHARE_CLIENT_ID'),
        'client_secret' => env('SHARE_SECRET_ID'),
        'drive_id' => env('SHARE_DRIVE_ID'),
        // Cartella radice del drive in cui finiscono i documenti caricati.
        'upload_root' => env('SHARE_UPLOAD_ROOT', 'Unicooam'),
    ],
    'bpm' => [
        'url' => env('BPM_API_URL', 'https://unicobpm.hassisto.com'), // Il secondo parametro è un fallback
    ],
];
