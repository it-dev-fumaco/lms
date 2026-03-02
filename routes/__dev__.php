<?php

declare(strict_types=1);

use App\Shopee\Facades\AuthorizationLink;
use App\Shopee\Facades\Tokens;
use App\Shopee\Orders;
use Carbon\CarbonImmutable;

Route::get('signin', function () {
    session()->put('logged_user', [
        'name' => 'Fred Chua',
        'username' => 'fred.chua@fumaco.com',
        'last_login' => now()->toDateTimeString(),
        'user_group' => 'Sales - FI',
        'verified' => true,
    ]);

    session()->put('is_developer', true);

    return redirect()->to('/shopee/settings');
});

Route::get('whoami', function () {
    return session()->get('logged_user');
});

Route::get('shopee-create-authorization-link', function () {
    return AuthorizationLink::make();
});

Route::get('addresses', function (Orders $orders) {
    $accessToken = Tokens::accessToken();
    $timestamp = time();

    $partnerId = config('shopee.partner_id');
    $shopId = config('shopee.shop_id');
    $partnerKey = config('shopee.partner_key');

    // Generate signature
    $endpoint = '/api/v2/logistics/get_address_list';
    $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
    $sign = hash_hmac('sha256', $base, $partnerKey);

    // Request body (JSON)
    $body = [
        // 'package_number' => '',
        // 'pickup' => [
        //     'address_id' => 200000008,
        //     'pickup_time_id' => '',
        //     'tracking_number' => '',
        // ],
    ];

    $path = $endpoint.'?'.http_build_query([
        'partner_id' => $partnerId,
        'timestamp' => $timestamp,
        'sign' => $sign,
        'shop_id' => $shopId,
        'access_token' => $accessToken,
    ]);

    // Call API
    $response = Http::throw()->baseUrl(
        config('shopee.base_url')
    )->get($path, [

        'partner_id' => $partnerId,
        'timestamp' => $timestamp,
        'sign' => $sign,
        'shop_id' => $shopId,
        'access_token' => $accessToken,
    ]);

    dd(
        $response->json()
    );
});

Route::get('shipping-parameter', function () {
    // /api/v2/logistics/get_shipping_parameter

    $accessToken = Tokens::accessToken();
    $timestamp = time();

    $partnerId = config('shopee.partner_id');
    $shopId = config('shopee.shop_id');
    $partnerKey = config('shopee.partner_key');

    // Generate signature
    $endpoint = '/api/v2/logistics/get_shipping_parameter';
    $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
    $sign = hash_hmac('sha256', $base, $partnerKey);

    // Request body (JSON)
    $body = [
        // 'package_number' => '',
        // 'pickup' => [
        //     'address_id' => 200000008,
        //     'pickup_time_id' => '',
        //     'tracking_number' => '',
        // ],
    ];

    $path = $endpoint.'?'.http_build_query([
        // 'partner_id' => $partnerId,
        // 'timestamp' => $timestamp,
        // 'sign' => $sign,
        // 'shop_id' => $shopId,
        // 'access_token' => $accessToken,
    ]);

    // Call API
    $response = Http::throw()->baseUrl(
        config('shopee.base_url')
    )->get($path, [
        'order_sn' => '2511086STWCESK',
        'partner_id' => $partnerId,
        'timestamp' => $timestamp,
        'sign' => $sign,
        'shop_id' => $shopId,
        'access_token' => $accessToken,
    ]);

    dd(
        $response->json()
    );

});

Route::get('new-shopee-mark-pack', function (Orders $orders) {
    $accessToken = Tokens::accessToken();
    $orderSn = '2511086STWCESK';
    $timestamp = time();

    $partnerId = config('shopee.partner_id');
    $shopId = config('shopee.shop_id');
    $partnerKey = config('shopee.partner_key');

    // Generate signature
    $endpoint = '/api/v2/logistics/ship_order';
    $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
    $sign = hash_hmac('sha256', $base, $partnerKey);

    // Shopee API URL with query parameters
    // $url = 'https://openplatform.sandbox.test-stable.shopee.sg'.$endpoint
    //     .'?partner_id='.$partnerId
    //     .'&shop_id='.$shopId
    //     .'&timestamp='.$timestamp
    //     .'&sign='.$sign
    //     .'&access_token='.$accessToken;
    //
    // dd(
    //     $orders->findById($orderSn)
    // );

    // Request body (JSON)
    $body = [
        'order_sn' => $orderSn,
        'package_number' => '',
        'pickup' => [
            'address_id' => 200000008,
            'pickup_time' => CarbonImmutable::now()->addDay()->timestamp,
            'tracking_number' => '',
        ],
    ];

    $path = $endpoint.'?'.http_build_query([
        'partner_id' => $partnerId,
        'timestamp' => $timestamp,
        'sign' => $sign,
        'shop_id' => $shopId,
        'access_token' => $accessToken,
    ]);

    // Call API
    $response = Http::throw()->baseUrl(
        config('shopee.base_url')
    )->post($path, $body);

    dd(
        $response->json()
    );

    return $response->json();
});
