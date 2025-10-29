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
