<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Debug;

use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument;

class GetWaybillStatusAction
{
    public function __invoke(string $order, Orders $orders, ShippingDocument $shippingDocument)
    {
        abort_unless(session('is_developer'), 403);

        $raw = $orders->findById($order);

        return response()->json($shippingDocument->getStatus($raw));
    }
}
