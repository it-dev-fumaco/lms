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
        $orderSns = $request->input('order_sns', []);

        if (empty($orderSns)) {
            return response()->json(['error' => 'No orders provided'], 422);
        }

        info('POST /shopee/mass-confirm', [
            'order_sns' => $orderSns,
        ]);

        set_time_limit(300);

        $success = [];
        $failed = [];

        foreach ($orderSns as $orderSn) {
            try {
                $confirmOrder($orderSn);
                $success[] = $orderSn;
            } catch (\Throwable $e) {
                info("Mass confirm: failed for {$orderSn}", ['error' => $e->getMessage()]);
                $failed[] = [
                    'order_sn' => $orderSn,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        Orders::clearCountCache();

        return response()->json([
            'success' => $success,
            'failed' => $failed,
        ]);
    }
}
