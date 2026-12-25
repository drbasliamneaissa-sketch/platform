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

    'chargily' => [
        'mode' => env('CHARGILY_MODE', 'test'),
        'base_url' => env('CHARGILY_BASE_URL', 'https://pay.chargily.net/test/api/v2'),
        'public' => env('CHARGILY_PUBLIC_KEY'),
        'secret' => env('CHARGILY_SECRET_KEY'),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET', env('STRIPE_SECRET_KEY')),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'base_url' => env('PAYPAL_BASE_URL', 'https://api-m.sandbox.paypal.com'),
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'secret' => env('PAYPAL_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
    ],

    'medical_desk' => [
        'email' => env('MEDICAL_DESK_EMAIL', 'dr.baslimane.aissa@gmail.com'),
        'whatsapp_url' => env('MEDICAL_WHATSAPP_URL', 'https://wa.me/213799881437'),
        'telephone' => env('MEDICAL_DESK_PHONE', '+213799881437'),
        'address_locality' => env('CLINIC_ADDRESS_LOCALITY', 'El Guerrara'),
        'address_region' => env('CLINIC_ADDRESS_REGION', 'Ghardaia'),
        'address_country' => env('CLINIC_ADDRESS_COUNTRY', 'DZ'),
        'order_number' => env('DOCTOR_ORDER_NUMBER', '47/2016-DZ'),
        'signature_path' => env('DOCTOR_SIGNATURE_PATH', storage_path('app/private/branding/doctor_signature.png')),
        'same_as' => array_values(array_filter([
            env('CLINIC_FACEBOOK_URL', 'https://www.facebook.com/draissabaslimane'),
            env('CLINIC_GBP_URL'),
            env('CLINIC_DIRECTORY_URL'),
        ])),
    ],

];
