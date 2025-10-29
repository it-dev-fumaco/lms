<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderConfirmation;

use App\Shopee;

class StoreAction
{
    public function __invoke()
    {
        dd('test');
        // return view('shopee.orders.confirmation.store', [
        //     'order' => $orderConfirmation->order(),
        // ]);
    }
}
