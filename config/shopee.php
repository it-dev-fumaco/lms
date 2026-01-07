<?php

declare(strict_types=1);

return [
    'base_url' => env('SHOPEE_BASE_URL'),
    'shop_id' => env('SHOPEE_SHOP_ID'),
    'partner_id' => env('SHOPEE_PARTNER_ID'),
    'partner_key' => env('SHOPEE_PARTNER_KEY'),

    'tin_name' => env('SHOPEE_TIN_NAME', ''),
    'tin_no' => env('SHOPEE_TIN_NO', ''),
];
