<?php

declare(strict_types=1);

return [
    'app_key' => env('LAZADA_API_KEY', ''),
    'secret_key' => env('LAZADA_SECRET_KEY', ''),
    'base_url' => env('LAZADA_BASE_URL', ''),
    'base_url_all' => env('LAZADA_BASE_URL_ALL', ''),
    'callback_url' => env('LAZADA_CALLBACK_URL', ''),
    'access_token' => env('LAZADA_ACCESS_TOKEN', ''),
    'refresh_token' => env('LAZADA_REFRESH_TOKEN', ''),
    'refresh_expires_in' => env('LAZADA_TOKEN_EXPIRY', ''),
    'last_updated' => env('LAZADA_TOKEN_LAST_UPDATE', ''),
    'auto_confirm' => env('LAZADA_AUTO_CONFIRM', ''),
    'confirmation_delay' => env('LAZADA_CONFIRMATION_DELAY', ''),
    'auto_cancel' => env('LAZADA_AUTO_CANCEL', ''),
];
