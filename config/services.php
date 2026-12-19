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

    'paymob' => [
        'api_key' => env('PAYMOB_API_KEY'),
        'integration_id' => env('PAYMOB_INTEGRATION_ID'),
        'iframe_id' => env('PAYMOB_IFRAME_ID'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
    ],

    'fawry' => [
        'merchant_code' => env('FAWRY_MERCHANT_CODE'),
        'secure_key' => env('FAWRY_SECURE_KEY'),
        'base_url' => env('FAWRY_BASE_URL', 'https://www.atfawry.com'),
    ],

    'payment' => [
        'vodafone_number' => env('VODAFONE_CASH_NUMBER'),
        'instapay_number' => env('INSTAPAY_NUMBER'),
    ],

    'glm' => [
        'api_key' => env('GLM_API_KEY', ''),
        'base_url' => env('GLM_BASE_URL', 'https://open.bigmodel.cn/api/paas/v4/chat/completions'),
        'model' => env('GLM_MODEL', 'glm-4-flash'),
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'glm'),
        'gemini_api_key' => env('GEMINI_API_KEY', ''),
        'gemini_model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'openai_api_key' => env('OPENAI_API_KEY', ''),
        'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'fcm' => [
        'enabled' => (bool) env('FIREBASE_ENABLED', false),
        'credentials' => env('FIREBASE_CREDENTIALS', 'storage/app/private/firebase-service-account.json'),
        'project_id' => env('FIREBASE_PROJECT_ID', ''),
        'web' => [
            'apiKey' => env('FIREBASE_API_KEY', ''),
            'authDomain' => env('FIREBASE_AUTH_DOMAIN', ''),
            'projectId' => env('FIREBASE_PROJECT_ID', ''),
            'storageBucket' => env('FIREBASE_STORAGE_BUCKET', ''),
            'messagingSenderId' => env('FIREBASE_MESSAGING_SENDER_ID', ''),
            'appId' => env('FIREBASE_APP_ID', ''),
            'measurementId' => env('FIREBASE_MEASUREMENT_ID', ''),
            'vapidKey' => env('FIREBASE_VAPID_KEY', ''),
        ],
    ],

];
