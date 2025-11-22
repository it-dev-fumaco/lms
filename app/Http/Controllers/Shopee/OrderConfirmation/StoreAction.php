<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderConfirmation;

use App\Shopee\Services\OrderConfirmation;

class StoreAction
{
    public function __invoke(OrderConfirmation $confirmOrder, string $id)
    {
        try {
            $confirmOrder($id);

            return redirect()->back()->with('success', 'Order confirmed');
        } catch (\Throwable $th) {
            throw $th;

            return redirect()->back()->with('error', $th->getMessage());
        }
    }
}
