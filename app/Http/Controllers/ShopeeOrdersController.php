<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Shopee\Shopee;
use Illuminate\Support\Arr;
use Illuminate\Support\Fluent;

class ShopeeOrdersController
{
    public function index(Shopee $shopee)
    {
        // $items = collect();
        //
        // foreach ($shopee->getOrders() as $order) {
        //     foreach ($order['item_list'] as $item) {
        //         $items->push(new Fluent([
        //             ...$item,
        //             'order' => new Fluent(Arr::except($order, ['item_list', 'package_list'])),
        //         ]));
        //     }
        // }
        //
        return view('shopee.orders.index', [
            'orders' => $shopee->getOrders(),
            // 'items' => $items,
        ]);
    }
}
