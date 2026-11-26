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

    'adms' => [
        'dashboard_timezone' => env('ADMS_DASHBOARD_TIMEZONE', 'Asia/Riyadh'),
        'pending_upload_warning_minutes' => (int) env('ADMS_PENDING_UPLOAD_WARNING_MINUTES', 5),
        'device_online_window_minutes' => (int) env('ADMS_DEVICE_ONLINE_WINDOW_MINUTES', 5),
        'device_command_ttl_minutes' => (int) env('ADMS_DEVICE_COMMAND_TTL_MINUTES', 1440),
        'zk_sdk_port' => (int) env('ZK_SDK_PORT', 4370),
        'zk_sdk_timeout_seconds' => (int) env('ZK_SDK_TIMEOUT_SECONDS', 3),
        'zk_comm_key' => (int) env('ZK_COMM_KEY', 0),
    ],

    'camera' => [
        'subscribe_address' => env('CAMERA_SUBSCRIBE_ADDRESS'),
        'http_port' => (int) env('CAMERA_HTTP_PORT', 8080),
        'timeout_seconds' => (int) env('CAMERA_TIMEOUT_SECONDS', 5),
    ],

];
