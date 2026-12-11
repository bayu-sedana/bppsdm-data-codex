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

    'kusuka' => [
        'base_url' => env('KUSUKA_API_BASE_URL', 'https://portaldata.kkp.go.id'),
        'username' => env('KUSUKA_API_USERNAME'),
        'password' => env('KUSUKA_API_PASSWORD'),
        'connect_timeout' => (int) env('KUSUKA_API_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('KUSUKA_API_TIMEOUT', 15),
        'check_enabled' => (bool) env('KUSUKA_CHECK_ENABLED', true),
    ],

    'link_check' => [
        'enabled' => (bool) env('LINK_CHECK_ENABLED', true),
        'connect_timeout' => (int) env('LINK_CHECK_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('LINK_CHECK_TIMEOUT', 10),
        'concurrency' => (int) env('LINK_CHECK_CONCURRENCY', 10),
        'user_agent' => env('LINK_CHECK_USER_AGENT', 'PRADATA-MQ Link Checker'),
        'chunk_size' => (int) env('LINK_CHECK_CHUNK_SIZE', 500),
        'time_budget' => (int) env('LINK_CHECK_TIME_BUDGET', 100),
    ],

];
