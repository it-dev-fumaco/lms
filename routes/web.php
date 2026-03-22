<?php

declare(strict_types=1);

use App\Http\Controllers\Shopee;
use App\Http\Middleware\HandleInertiaRequests;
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

Route::prefix('callbacks')->group(function () {
    Route::get('shopee', Shopee\ShopeeCallbackAction::class);
});

Route::middleware(['throttle:global', 'session_auth', HandleInertiaRequests::class])->group(function () {
    Route::get('/shopee/settings', Shopee\Settings\ShowAction::class);
    Route::put('/shopee/settings', Shopee\Settings\UpdateAction::class);
    Route::get('/shopee/orders', Shopee\Orders\IndexAction::class);
    Route::get('/shopee/orders/{order}', Shopee\Orders\ShowAction::class);

    Route::post('/shopee/orders/{order}/confirm', Shopee\OrderConfirmation\StoreAction::class);
    Route::post('/shopee/orders/{order}/ship', Shopee\OrderShipping\StoreAction::class);
    Route::get('/shopee/orders/{order}/shipping-parameters', Shopee\OrderShippingParameters\IndexAction::class);
    Route::get('/shopee/orders/{order}/waybill', Shopee\OrderWaybill\ShowAction::class);

    Route::post('/shopee/mass-waybill', Shopee\MassWaybill\IndexAction::class);
    Route::post('/shopee/mass-waybill/download', Shopee\MassWaybill\DownloadAction::class);

    Route::post('/shopee/mass-confirm', Shopee\MassConfirmation\StoreAction::class);
    Route::post('/shopee/mass-ship/parameters', Shopee\MassShipping\ParametersAction::class);
    Route::post('/shopee/mass-ship', Shopee\MassShipping\StoreAction::class);

    Route::get('/shopee/debug', Shopee\Debug\ShowAction::class);

    Route::get('/shopee/debug/orders/{order}/create-waybill', Shopee\Debug\CreateWaybillAction::class);
    Route::get('/shopee/debug/orders/{order}/get-status', Shopee\Debug\GetWaybillStatusAction::class);
    Route::get('/shopee/debug/orders/{order}/download-waybill', Shopee\Debug\DownloadWaybillAction::class);
});

Route::group(['middleware' => ['throttle:global', 'check_erp_connection']], function () {
    Route::prefix('login')->group(function () {
        Route::get('/', 'LoginController@loginForm');
        Route::post('/', 'LoginController@login');
        Route::get('/verify', function () {
            return redirect('login');
        });
        Route::post('/verify', 'LoginController@verify');
        Route::get('/send_otp/{number}', 'LoginController@sendOTP');
    });

    Route::get('/logout', 'LoginController@logout');
    Route::get('/get_lockout_remaining_time/{lockoutKey}', 'LoginController@checkLockout');
    Route::get('/clear_lockout/{lockoutKey}', 'LoginController@clearLockout');

    Route::group(['middleware' => ['session_auth', 'under_maintenance']], function () {
        Route::get('/', 'MainController@index');
        Route::get('/get_items', 'MainController@getItems');

        Route::post('/save_barcodes', 'MainController@saveBarcodes');

        Route::get('/pending_delivery_note/count', 'MainController@pendingDRCount');
        Route::get('/pending_delivery_notes', 'MainController@getPendingDR');
        Route::get('/payment_entry', 'MainController@view_payment_entry');
        Route::get('/add_payment_entry', 'MainController@add_payment_entry');
        Route::post('/submit_payment_entry/{payment_entry_id}', 'MainController@submit_payment_entry');

        Route::prefix('create')->group(function () {
            Route::post('/sales_order', 'MainController@createSalesOrder');
            Route::post('/sales_invoice', 'OrderController@setOrderAsCompleted');
            Route::post('/delivery_receipt', 'MainController@createDeliveryNote');
        });

        Route::prefix('items')->group(function () {
            Route::get('/list', 'MainController@item_list');
            Route::get('/sync', 'MainController@syncItems');
            Route::post('/allow_sync', 'MainController@allow_sync');
            Route::get('/{id}', 'MainController@item_details_modal');
            Route::post('/barcodes/save', 'MainController@saveSKU');
        });

        Route::prefix('orders')->group(function () {
            Route::get('/', 'OrderController@ordersIndex');
            Route::get('/list', 'OrderController@getOrders');
            Route::get('/unpaid', 'OrderController@getUnpaidOrders');

            Route::get('/get_total_sales', 'OrderController@getTotalSales');
            Route::get('/get_trending_products', 'OrderController@getTrendingProducts');

            Route::get('/track/{platform}/{id}', 'OrderController@trackOrder');
            Route::post('/{platform}/confirm_order', 'OrderController@confirmOrder');
            Route::post('/{platform}/confirm_multiple', 'OrderController@confirmMultipleOrders');
            Route::get('/{platform}/{id}', 'OrderController@getOrder');

            Route::prefix('lazada')->group(function () {
                Route::get('/', 'OrderController@getLazadaOrders');
                // Route::post('/confirm_order', 'OrderController@confirmOrder');
                Route::post('/utils/print', 'OrderController@printAWB');
                Route::post('/utils/print-manifest/{id}', 'OrderController@printManifest');
                Route::get('/utils/print/sales_order/{so}', 'OrderController@printSalesOrder');
                Route::get('/utils/print/manifest/{id}/{tracking_number}', 'OrderController@printManifestManual');
            });

            Route::prefix('tiktok')->group(function () {
                Route::get('/', 'OrderController@getTiktokOrders');
                // Route::post('/confirm_order', 'OrderController@confirmOrder');
                Route::post('/utils/print', 'OrderController@printTiktokAWB');
                Route::get('/utils/print/manifest/{id}', 'OrderController@printTiktokManifestManual');
            });

        });

        Route::prefix('settings')->group(function () {
            Route::get('/api/{platform}', 'SettingsController@viewForm');
            Route::post('/api/{platform}', 'SettingsController@saveForm');
            Route::get('/api/movider/balance', 'SettingsController@getMoviderBalance');

            Route::get('/email/setup', 'SettingsController@emailForm');
            Route::post('/email/setup', 'SettingsController@saveEmail');

            Route::get('/system', 'SettingsController@systemSettings');
            Route::get('/system/login-logs', 'SettingsController@loginLogs');
            Route::get('/system/locked-users', 'SettingsController@lockedUsers');
            Route::post('/system/unlock-account', 'SettingsController@unlockAccount');
        });

        Route::get('/generate_access_token/{platform}', 'SettingsController@generateAccessToken');
        // Route::post('/confirm_order', 'OrderController@confirmOrder');
        Route::post('/ready_to_ship', 'OrderController@readyToShip');

        Route::get('/count_orders/{status?}', 'OrderController@countOrders');

        Route::post('/return_order', 'OrderController@returnOrder');
        Route::post('/cancel_order', 'OrderController@cancelOrder');
        Route::get('/cancel_order/reasons', 'OrderController@cancelOrderReasons');
    });
});
