<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\MassConfirmation;

use App\Shopee\Orders;
use App\Shopee\Services\OrderConfirmation;
use Illuminate\Http\Request;

class StoreAction
{
    public function __invoke(Request $request, OrderConfirmation $confirmOrder)
    {
        $orderSn = $request->input('order_sn');

        if (empty($orderSn)) {
            return response()->json(['error' => 'No order provided'], 422);
        }

        info('POST /shopee/mass-confirm', ['order_sn' => $orderSn]);

        set_time_limit(120);

        $confirmOrder($orderSn);

        Orders::clearCountCache();

        return response()->json(['success' => true]);
    }
}
