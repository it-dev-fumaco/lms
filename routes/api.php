<?php

declare(strict_types=1);

use App\Http\Controllers\Shopee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/shopee/orders-count', Shopee\Api\OrdersCount\ShowAction::class);
Route::get('/shopee/orders/{order}/shipping-document-status', Shopee\OrderShippingDocumentStatus\ShowAction::class);

Route::middleware('session_auth')->group(function () {
    Route::post('/shopee/debug/orders/{order}/create-waybill', Shopee\Debug\CreateWaybillAction::class);
    Route::post('/shopee/debug/orders/{order}/get-status', Shopee\Debug\GetWaybillStatusAction::class);
    Route::post('/shopee/debug/orders/{order}/download-waybill', Shopee\Debug\DownloadWaybillAction::class);
});
