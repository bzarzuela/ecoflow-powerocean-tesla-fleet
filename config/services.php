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

    'ecoflow' => [
        'host' => env('ECOFLOW_API_HOST', 'https://api.ecoflow.com'),
        'access_key' => env('ECOFLOW_ACCESS_KEY'),
        'secret_key' => env('ECOFLOW_SECRET_KEY'),
        'timeout' => env('ECOFLOW_HTTP_TIMEOUT', 10),
        'connect_timeout' => env('ECOFLOW_HTTP_CONNECT_TIMEOUT', 3),
    ],

    'ecoflow_app' => [
        'api_host' => env('ECOFLOW_APP_API_HOST', 'https://api.ecoflow.com'),
        'mqtt_host' => env('ECOFLOW_APP_MQTT_HOST', 'mqtt-e.ecoflow.com'),
        'mqtt_port' => env('ECOFLOW_APP_MQTT_PORT', 8883),
        'email' => env('ECOFLOW_EMAIL'),
        'password' => env('ECOFLOW_PASSWORD'),
        'timeout' => env('ECOFLOW_APP_HTTP_TIMEOUT', 15),
        'mqtt_timeout' => env('ECOFLOW_APP_MQTT_TIMEOUT', 20),
    ],

];
