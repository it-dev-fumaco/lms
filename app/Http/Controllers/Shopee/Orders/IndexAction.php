<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Orders;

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
        $cursor = $request->query('cursor', '');

        return inertia('shopee/orders/index', [
            'status' => $status,
            'cursor' => $cursor,

            'paginated_orders' => Inertia::defer(fn () => Orders::all(
                OrderStatus::tryFromQuery($status),
                Date::now()->subDays(14),
                Date::now(),
                $cursor,
            )),
        ]);
    }
}
