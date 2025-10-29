<?php

declare(strict_types=1);

return [
    'app_key' => env('ERP_API_KEY', ''),
    'secret_key' => env('ERP_API_SECRET', ''),
    'base_url' => env('ERP_API_URL', ''),
    'enable_payment_entry' => env('ERP_ENABLE_PAYMENT_ENTRY', ''),
    'payment_entry_frequency' => env('ERP_PAYMENT_ENTRY_FREQUENCY', ''),
    'custom_frequency' => env('ERP_CUSTOM_FREQUENCY', ''),
];
