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

    'sunat' => [
        'ruc_url' => env('API_RUC'),
        'dni_url' => env('API_DNI'),
        'token' => env('API_TOKEN'),
        'timeout' => env('API_TIMEOUT', 8),
    ],

    /*
     * The monitoring platform of the GPS devices (E10). Its SOAP service is called by its https address, because its
     * WSDL announces http. The credentials only live in .env.
     */
    'gps_24hm' => [
        'url' => env('GPS_24HM_URL', 'https://xservice.24hm.net/xws/wsService'),
        'user' => env('GPS_24HM_USER'),
        'password' => env('GPS_24HM_PASSWORD'),
        'timeout' => env('GPS_24HM_TIMEOUT', 15),
        // A day of positions takes up to half a minute (H50).
        'history_timeout' => env('GPS_24HM_HISTORY_TIMEOUT', 40),
    ],

    // The streets of the maps (H51): OpenStreetMap, without a key, with the credit its licence asks for.
    'map_tiles' => [
        'url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_TILE_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">colaboradores de OpenStreetMap</a>'),
    ],

    'sigla1' => [
        'url' => env('SIGLA1_API_URL'),
        'token' => env('SIGLA1_API_TOKEN'),
        'timeout' => env('SIGLA1_API_TIMEOUT', 8),
    ],

];
