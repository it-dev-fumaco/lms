<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Orders;

use App\Models\ShippingDocument;
use App\Shopee\Enums\OrderStatus;
use Facades\App\Shopee\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;

class IndexAction
{
    public function __invoke(Request $request)
    {
        info('GET /shopee/orders', ['status' => $request->query('status')]);

        $status = $request->query('status', OrderStatus::ReadyToShip->query());

        return inertia('shopee/orders/index', [
            'status' => $status,

            'orders' => Inertia::defer(function () use ($status) {
                $orders = Orders::all(
                    OrderStatus::tryFromQuery($status),
                    Date::now()->subDays(14),
                    Date::now(),
                );

                $orderSns = collect($orders)->map(fn ($o) => $o->orderSn);

                $waybillOrderSns = ShippingDocument::query()
                    ->where('provider', 'shopee')
                    ->whereIn('order_sn', $orderSns->toArray())
                    ->whereNotNull('file_path')
                    ->pluck('order_sn')
                    ->flip();

                foreach ($orders as $order) {
                    $order->hasWaybill = $waybillOrderSns->has($order->orderSn);
                }

                return $orders;
            }),
        ]);
    }
}
