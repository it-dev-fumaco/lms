<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Api\OrdersCount;

use App\Shopee\Enums\OrderStatus;
use Facades\App\Shopee\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

class ShowAction
{
    public function __invoke(Request $request)
    {
        info('GET /api/shopee/orders-count', ['status' => $request->query('status')]);

        $status = $request->query('status', OrderStatus::ReadyToShip->query());

        return response()->json([
            'count' => Orders::count(
                OrderStatus::tryFromQuery($status),
                Date::now()->subDays(14),
                Date::now(),
            ),
        ]);
    }
}
