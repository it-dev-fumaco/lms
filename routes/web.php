<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use Lazada\LazopClient;
use Lazada\LazopRequest;

Route::get('/login', 'LoginController@loginForm');
Route::post('/login', 'LoginController@login');
Route::get('/logout', 'LoginController@logout');

Route::group(['middleware' => ['session_auth']], function(){
    Route::get('/', 'MainController@index');
    Route::get('/get_items', 'MainController@getItems');
    Route::post('/save_barcodes', 'MainController@saveBarcodes');
    Route::post('/create/sales_order', 'MainController@createSalesOrder');

    Route::prefix('orders')->group(function () {
        Route::get('/lazada', 'OrderController@getLazadaOrders');
        Route::get('/lazada/{id}', 'OrderController@getLazadaOrder');
        Route::post('/lazada/utils/print', 'OrderController@printAWB');

        Route::get('/track/{id}', 'OrderController@trackOrder');
    });
    
    Route::prefix('settings')->group(function () {
        Route::get('/api/{platform}', 'SettingsController@viewForm');
        Route::post('/api/{platform}', 'SettingsController@saveForm');

        Route::post('/generate_access_token/{platform}', 'SettingsController@generateAccessToken');
    });

    Route::post('/confirm_order', 'OrderController@confirmOrder');
});


// For Testing
Route::get('/sign-testing', function () {
    $lazadaUrl = "https://api.lazada.com.ph/rest";
    $apiKey = "126861";
    $apiSecret = "3J56yjLUsKbFlQTh6QTbgUNk2Y9DVWFb";

    $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
    $lazRequest = new LazopRequest('/order/fulfill/pack', 'POST');

// $orderList = [
//     [
//         "order_item_list" => ["[]", "[]"],
//         "order_id" => "23423423"
//     ],
// ];

$packReq = [
    "pack_order_list" => [
        [ 'order_item_list' => [560694402292001], 'order_id' => 1 ]
     ],
    "delivery_type" => "dropship",
    "shipment_provider_code" => "FM49",
    "shipping_allocate_type" => "TFS"
];

$lazRequest->addApiParam('packReq', json_encode($packReq));


    // // Request Params
    // $lazRequest->addApiParam('packReq','{\"pack_order_list\":[{\"order_item_list\":[\"[]\",\"[]\"],\"order_id\":\"23423423\"},{\"order_item_list\":[\"[]\",\"[]\"],\"order_id\":\"23423423\"}],\"delivery_type\":\"dropship\",\"shipment_provider_code\":\"FM49\",\"shipping_allocate_type\":\"TFS\"}');

    // Process API 
    return $response = $lazOp->execute($lazRequest, '50000901407cVHjueKt1754a4e8aWujdGdx6suxGfHOLxHQxmhYHOoCLpygXzYwB');
});
