<?php

declare(strict_types=1);

use App\Http\Integrations\Shopee\Requests\GetOrderDetail;
use App\Http\Integrations\Shopee\Requests\GetOrderList;
use App\Http\Integrations\ShopeeConnector\ShopeeConnector;
use App\Shopee\Tokens;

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

Route::get('new-shopee-orders', function (Tokens $tokens) {
    // array:4 [▼ // routes/__dev__.php:27
    // "error" => ""
    //   "message" => ""
    //   "response" => array:3 [▼
    //       "more" => false
    //       "next_cursor" => ""
    //       "order_list" => array:5 [▼
    //       0 => array:2 [▼
    //           "order_sn" => "251028A948GCM7"
    //           "booking_sn" => ""
    //       ]
    //       1 => array:2 [▼
    //           "order_sn" => "251028A8RFT1DT"
    //           "booking_sn" => ""
    //       ]
    //       2 => array:2 [▼
    //           "order_sn" => "251028A8KT2UKQ"
    //           "booking_sn" => ""
    //       ]
    //       3 => array:2 [▼
    //           "order_sn" => "251028A8AMBCXC"
    //           "booking_sn" => ""
    //       ]
    //       4 => array:2 [▼
    //           "order_sn" => "251028A7PBUDYF"
    //           "booking_sn" => ""
    //       ]
    //       ]
    //   ]
    //   "request_id" => "e3e3e7f34253f337cd1c5d0da0651401:0100027c4aae7636:000000ea441fd42b"
    //   ]
    return (new ShopeeConnector)->send(
        new GetOrderList(
            $tokens->accessToken(),
            Date::now()->subDays(14)->startOfDay(),
            Date::now()->today()
        )
    )->json();
});

Route::get('new-shopee-detailed-orders', function (Tokens $tokens) {
    return (new ShopeeConnector)->send(
        new GetOrderDetail(
            $tokens->accessToken(),
            ['251028A948GCM7', '251028A8RFT1DT', '251028A8KT2UKQ', '251028A8AMBCXC', '251028A7PBUDYF']
        )
    )->json();
});
