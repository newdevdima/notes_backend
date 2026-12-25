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
    'penalites' => [
        'url'   => env('PENALITES_API_URL'),
    ],

     'keycloak' => [
        'public_key' => env('KEYCLOAK_PUBLIC_KEY'),
        'role_prof'  => env('KEYCLOAK_ROLE_PROF', 'prof'), // nom exact du rôle dans Keycloak
        'client_id'  => env('KEYCLOAK_CLIENT_ID'),         // seulement si le rôle est un rôle de client
    ],
    
    'notes' => ['hmac_key' => env('NOTES_HMAC_KEY')],
    'poids' => ['url' => env('POIDS_API_URL')],
    'periodes' => ['url' => env('PERIODES_API_URL')],
    'affectations' => ['url' => env('AFFECTATIONS_API_URL')],

    
];
