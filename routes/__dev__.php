<?php

declare(strict_types=1);

Route::get('signin', function () {
    session()->put('logged_user', [
        'name' => 'Fred Chua',
        'username' => 'fred.chua@fumaco.com',
        'last_login' => now()->toDateTimeString(),
        'user_group' => 'Sales - FI',
        'verified' => true,
    ]);

    return session()->all();
});

Route::get('whoami', function () {
    return session()->get('logged_user');
});

Route::get('shopee-create-authorization-link', function () {
    $path = '/api/v2/shop/auth_partner';
    $redirectUrl = config('app.url').'/callbacks/shopee';
    $time = time();

    $signature = hash_hmac(
        'sha256',
        sprintf('%s%s%s', config('shopee.partner_id'), $path, $time),
        config('shopee.partner_key')
    );

    dd(
        sprintf(
            '%s%s?partner_id=%s&timestamp=%s&sign=%s&redirect=%s',
            config('shopee.base_url'),
            $path,
            config('shopee.partner_id'),
            $time,
            $signature,
            $redirectUrl
        ),
    );
});

Route::get('new-shopee-mark-pack', function (Tokens $tokens) {

    $accessToken = '594f765175616e4f704b4e4d514e6655';
    $orderSn = '2511076JK9DNRJ';
    $timestamp = time();

    $partnerId = config('shopee.partner_id');
    $shopId = config('shopee.shop_id');
    $partnerKey = config('shopee.partner_key');

    // Generate signature
    $endpoint = '/api/v2/logistics/ship_order';
    $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
    $sign = hash_hmac('sha256', $base, $partnerKey);

    // Shopee API URL with query parameters
    $url = 'https://openplatform.sandbox.test-stable.shopee.sg'.$endpoint
        .'?partner_id='.$partnerId
        .'&shop_id='.$shopId
        .'&timestamp='.$timestamp
        .'&sign='.$sign
        .'&access_token='.$accessToken;

    // Request body (JSON)
    $body = [

        'order_sn' => $orderSn,
        'package_number' => '',
        'pickup' => [
            'address_id' => 0,
            'pickup_time_id' => '',
            'tracking_number' => '',
        ],
    ];

    // Call API
    $response = Http::withHeaders([
        'Content-Type' => 'application/json',
    ])->post($url, $body);

    return $response->json();
});
