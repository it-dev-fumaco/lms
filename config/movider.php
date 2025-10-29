<?php

declare(strict_types=1);

return [
    'base_url' => env('MOVIDER_BASE_URL', ''),
    'callback_url' => env('MOVIDER_CALLBACK_URL', ''),
    'app_key' => env('MOVIDER_API_KEY', ''),
    'secret_key' => env('MOVIDER_CLIENT_ID', ''),
];
