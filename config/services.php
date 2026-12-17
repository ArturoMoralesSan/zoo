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

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'timeout' => env('GEMINI_TIMEOUT', 45),
    ],

    /*
    | Inicio de sesión con Google y Apple. La app manda el id_token de su SDK
    | nativo y se valida contra app_client_ids (separados por comas). El panel
    | usa el flujo web de OAuth con client_id y su secreto. Cada lado se activa
    | solo si su configuración está completa (App\Enums\SocialProvider).
    */

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'app_client_ids' => env('GOOGLE_APP_CLIENT_IDS'),
    ],

    'apple' => [
        // Services ID del flujo web (panel).
        'client_id' => env('APPLE_CLIENT_ID'),
        'team_id' => env('APPLE_TEAM_ID'),
        'key_id' => env('APPLE_KEY_ID'),
        // Ruta al archivo .p8 de la llave de "Sign in with Apple".
        'private_key' => env('APPLE_PRIVATE_KEY_PATH'),
        // Bundle ID de la app iOS (y el Services ID si Android usa el flujo web).
        'app_client_ids' => env('APPLE_APP_CLIENT_IDS'),
    ],

];
