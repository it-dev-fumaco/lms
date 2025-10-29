<?php

declare(strict_types=1);

namespace App\Http\Controllers;

class ShopeeOrdersController
{
    public function index()
    {
        dd('test');

        return view('shopee.orders.index', [
            // 'items' => $items,
        ]);
    }
}
