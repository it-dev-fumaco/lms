<?php

declare(strict_types=1);

return [
    'base_url' => env('TIKTOK_BASE_URL', ''),
    'auth_url' => env('TIKTOK_AUTH_URL', ''),
    'callback_url' => env('TIKTOK_CALLBACK_URL', ''),
    'client_id' => env('TIKTOK_CLIENT_ID', ''),
    'app_key' => env('TIKTOK_API_KEY', ''),
    'secret_key' => env('TIKTOK_SECRET_KEY', ''),
    'access_token' => env('TIKTOK_ACCESS_TOKEN', ''),
    'token_expiry' => env('TIKTOK_TOKEN_EXPIRY', ''),
    'refresh_token' => env('TIKTOK_REFRESH_TOKEN', ''),
    'refresh_expires_in' => env('TIKTOK_REFRESH_TOKEN_EXPIRY', ''),
    'last_updated' => env('TIKTOK_TOKEN_LAST_UPDATE', ''),
    'enable_sandbox' => env('TIKTOK_ENABLE_SANDBOX', 1),
    'shop_cipher' => env('TIKTOK_SHOP_CIPHER', ''),
    'auto_confirm' => env('TIKTOK_AUTO_CONFIRM', ''),
    'confirmation_delay' => env('TIKTOK_CONFIRMATION_DELAY', ''),
    'auto_cancel' => env('TIKTOK_AUTO_CANCEL', ''),
];
