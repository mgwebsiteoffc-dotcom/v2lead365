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
    
    'exotel' => [
        'api_key' => env('EXOTEL_API_KEY'),
        'api_token' => env('EXOTEL_API_TOKEN'),
        'sid' => env('EXOTEL_SID'),
        'caller_id' => env('EXOTEL_CALLER_ID'),
    ],

    'knowlarity' => [
        'api_key' => env('KNOWLARITY_API_KEY'),
        'account_id' => env('KNOWLARITY_ACCOUNT_ID'),
        'sr_number' => env('KNOWLARITY_SR_NUMBER'),
    ],

    'mcube' => [
        'api_key' => env('MCUBE_API_KEY'),
        'caller_number' => env('MCUBE_CALLER_NUMBER'),
    ],

    // SMS for bulk campaigns (MSG91). Leave the key empty to hide the SMS channel.
    'msg91' => [
        'key' => env('MSG91_AUTH_KEY'),
        'sender' => env('MSG91_SENDER_ID', 'LEAD365'),
        'route' => env('MSG91_ROUTE', '4'),
        'country' => env('MSG91_COUNTRY', '91'),
    ],
    
      'razorpay' => [
        'key' => env('RAZORPAY_KEY'),
        'secret' => env('RAZORPAY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

];
