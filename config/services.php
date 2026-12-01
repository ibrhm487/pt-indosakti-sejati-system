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

    /*
    |--------------------------------------------------------------------------
    | Dapodik (Kemendikdasmen) school data API
    |--------------------------------------------------------------------------
    |
    | Read-only access to the public "dapo" school database used to look up
    | schools by name / NPSN. The bearer token is served publicly by the
    | portal via /env.js and is shared with the browser, which performs the
    | lookups directly (the API blocks server-side TLS fingerprints).
    |
    */

    'dapo' => [
        'base_url' => env('DAPO_BASE_URL', 'https://dapo.kemendikdasmen.go.id'),
        'token' => env('DAPO_API_TOKEN'),
        'proxy' => env('DAPO_PROXY'),
        'ca_bundle' => env('DAPO_CA_BUNDLE') ?: resource_path('certs/cacert.pem'),
    ],

    'google' => [
        'maps_key' => env('GOOGLE_MAPS_API_KEY'),
    ],

];
