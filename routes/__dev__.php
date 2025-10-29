<?php

declare(strict_types=1);

use App\Shopee\Shopee;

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

Route::get('shopee/callback/auth', function () {
    dd(request()->all());
});

// Route::get('shopee/get-access-token', function (Shopee $shopee) {
//     return $shopee->getAccessToken();
// });

Route::get('shopee/access-token', function () {
    $partnerId = config('shopee.partner_id');
    $partnerSecret = config('shopee.partner_key');
    $now = time();
    $shopId = config('shopee.shop_id');
    $path = '/api/v2/auth/token/get';
    // $code = '42536467467a7473564349584a4c535a';
    $code = '6f6c7371636e5776776e624d496b7572';
    // auth_link 4350514d624a464b6d6d707955466a6c

    $base = sprintf('%s%s%s', $partnerId, $path, $now);
    $sign = hash_hmac('sha256', $base, $partnerSecret);

    $requestPath = $path.'?'.http_build_query([
        'partner_id' => $partnerId,
        // 'partner_id' => $partnerId,
        // 'shop_id' => $shopId,
        'timestamp' => $now,
        'sign' => $sign,
        'code' => $code,
    ]);

    return Http::throw()->baseUrl(
        config('shopee.base_url')
    )->post($requestPath, [
        'code' => $code,
    ])->json();
});

Route::get('shopee/refresh-access-token', function () {
    $partnerId = config('shopee.partner_id');
    $partnerSecret = config('shopee.partner_key');
    $now = time();
    $shopId = config('shopee.shop_id');
    $path = '/api/v2/auth/access_token/get';
    $code = '63597950414458666f7a71745145424c';
    // eyJhbGciOiJIUzI1NiJ9.CPK4SBABGNWU0GsgAiiCkoXHBjC77YyMAjgBQAE.I2CTPXhi_N1YDeQ7qjAVh1QOUNXZy2a7lzDrJE4ibeM
    // 684b4358596e7352714a6c444f684e61

    $base = sprintf('%s%s%s', $partnerId, $path, $now);
    $sign = hash_hmac('sha256', $base, $partnerSecret);

    $requestPath = $path.'?'.http_build_query([
        'partner_id' => $partnerId,
        // 'shop_id' => $shopId,
        'timestamp' => $now,
        'sign' => $sign,
        'code' => $code,
    ]);

    return Http::throw()->baseUrl(
        config('shopee.base_url'),
    )->post($requestPath, [
        'refresh_token' => '53444679705a54594868706b6644507a',
        'shop_id' => (int) $shopId,
        'code' => $code,
        'partner_id' => (int) $partnerId,
    ])->json();
});

// AUTH  CODE 63597950414458666f7a71745145424c
Route::get('shopee/orders', function () {
    $partnerId = config('shopee.partner_id');
    $partnerSecret = config('shopee.partner_key');
    $shopId = config('shopee.shop_id');
    // $accessToken = '756b797854784c5462785a574f454c4f';
    $accessToken = 'eyJhbGciOiJIUzI1NiJ9.CPK4SBABGNWU0GsgASiVypLHBjCon8WqCjgBQAE._HXMHYhwXEf3oKwBbTDpV3X_3BzT2_TqbML2fT7udZc';
    $now = time();
    $path = '/api/v2/order/get_order_list';

    $base = sprintf('%s%s%s%s%s', $partnerId, $path, $now, $accessToken, $shopId);
    $sign = hash_hmac('sha256', $base, $partnerSecret);

    return Http::baseUrl(
        config('shopee.base_url')
    )->get($path, [
        'partner_id' => $partnerId,
        'shop_id' => $shopId,
        'timestamp' => $now,
        'sign' => $sign,
        'access_token' => $accessToken,
        'time_range_field' => 'create_time',
        'time_from' => 1757498669,
        'time_to' => 1758017071,
        'page_size' => 20,
        'order_status' => 'READY_TO_SHIP',
    ])->json();
});
