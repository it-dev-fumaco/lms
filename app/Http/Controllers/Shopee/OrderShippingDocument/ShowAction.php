<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderShippingDocument;

use App\Shopee\Services\ShippingDocument;

class ShowAction
{
    public function __construct(
        private ShippingDocument $shippingDocument,
    ) {}

    public function __invoke(string $order)
    {
        $result = $this->shippingDocument->getStatus($order);

        return response()->json($result);
    }
}
