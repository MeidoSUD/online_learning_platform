<?php

return [
    'default_currency' => env('IAP_DEFAULT_CURRENCY', 'USD'),
    'sandbox' => env('IAP_SANDBOX', false),
    'rate_limit_per_minute' => (int) env('IAP_RATE_LIMIT_PER_MINUTE', 60),
    'google' => [
        'package_name' => env('GOOGLE_PLAY_PACKAGE_NAME', 'com.ewan_mobile_app'),
        'application_id' => env('GOOGLE_PLAY_APPLICATION_ID', 'com.ewan_mobile_app'),
        'service_account_json' => env('GOOGLE_PLAY_SERVICE_ACCOUNT_JSON'),
        'service_account_path' => env('GOOGLE_PLAY_SERVICE_ACCOUNT_PATH'),
        'rtdn_verification_token' => env('GOOGLE_PLAY_RTDN_TOKEN'),
        'rtdn_pubsub_audience' => env('GOOGLE_PLAY_PUBSUB_AUDIENCE'),
        'rtdn_pubsub_service_account_email' => env('GOOGLE_PLAY_PUBSUB_SERVICE_ACCOUNT_EMAIL'),
        'api_base_url' => env('GOOGLE_PLAY_API_BASE_URL', 'https://androidpublisher.googleapis.com/androidpublisher/v3'),
        'oauth_token_url' => env('GOOGLE_PLAY_OAUTH_TOKEN_URL', 'https://oauth2.googleapis.com/token'),
        'timeout' => (int) env('GOOGLE_PLAY_HTTP_TIMEOUT', 15),
        'retry_times' => (int) env('GOOGLE_PLAY_HTTP_RETRY_TIMES', 2),
    ],
    'apple' => [
        'app_id' => env('APPLE_APP_ID'),
        'bundle_id' => env('APPLE_BUNDLE_ID', 'com.ewangeniuses.ewanapp'),
        'issuer_id' => env('APPLE_ISSUER_ID'),
        'key_id' => env('APPLE_KEY_ID'),
        'private_key' => env('APPLE_PRIVATE_KEY'),
        'private_key_path' => env('APPLE_PRIVATE_KEY_PATH'),
        'environment' => env('APPLE_ENVIRONMENT', 'Production'),
        'production_api_url' => env('APPLE_PRODUCTION_API_URL', 'https://api.storekit.itunes.apple.com'),
        'sandbox_api_url' => env('APPLE_SANDBOX_API_URL', 'https://api.storekit-sandbox.itunes.apple.com'),
        'root_ca_paths' => array_filter(explode(',', (string) env('APPLE_ROOT_CA_PATHS', ''))),
        'enforce_x5c_verification' => env('APPLE_ENFORCE_X5C_VERIFICATION', true),
        'timeout' => (int) env('APPLE_HTTP_TIMEOUT', 15),
        'retry_times' => (int) env('APPLE_HTTP_RETRY_TIMES', 2),
    ],
    'webhooks' => [
        'queue' => env('IAP_WEBHOOK_QUEUE', 'default'),
        'async' => env('IAP_WEBHOOK_ASYNC', false),
    ],
];
