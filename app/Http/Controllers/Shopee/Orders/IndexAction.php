<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Orders;

use App\Shopee;

class IndexAction
{
    public function __invoke(Shopee\Orders $orders)
    {
        return view('shopee.orders.index', [
            'orders' => $orders->all(),
        ]);
    }
}
