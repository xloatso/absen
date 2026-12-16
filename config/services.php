<?php

return [
    'blob' => ['token' => env('BLOB_READ_WRITE_TOKEN')],
    'geocoding' => [
        'enabled' => env('GEOCODING_ENABLED', true),
    ],
    'notifications' => [
        'email_enabled' => env('NOTIFICATION_EMAIL_ENABLED', false),
        'scheduler_token' => env('CRON_SECRET', env('SCHEDULER_TOKEN')),
    ],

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

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
        'group_id' => env('FONNTE_GROUP_ID'),
        'digest_only' => env('FONNTE_DIGEST_ONLY', false),
        'digest_time' => env('FONNTE_DIGEST_TIME', '16:30'),
        'enabled' => env('FONNTE_ENABLED', false),
        'test_number' => env('FONNTE_TEST_NUMBER'),
        'admin_emails' => array_filter(explode(',', env('NOTIFICATION_ADMIN_EMAILS', ''))),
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
