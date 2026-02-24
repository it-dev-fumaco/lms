<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderConfirmation;

use App\Shopee\Orders;
use App\Shopee\Services\OrderConfirmation;

class StoreAction
{
    public function __invoke(OrderConfirmation $confirmOrder, string $id)
    {
        info('POST /shopee/orders/{order}/confirm', ['order' => $id]);

        \set_time_limit(300);

        try {
            $confirmOrder($id);

            Orders::clearCountCache();

            return redirect()->back()->with('success', 'Order confirmed');
        } catch (\Throwable $th) {
            throw $th;

            return redirect()->back()->with('error', $th->getMessage());
        }
    }
}
