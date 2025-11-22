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
        return inertia('shopee/orders/index', [
            'orders' => Inertia::defer(fn () => Orders::all(
                OrderStatus::tryFrom(
                    $request->query('status', OrderStatus::ReadyToShip->value),
                ),
                Date::now()->subDays(14),
                Date::now(),
            )),
        ]);
    }
}
