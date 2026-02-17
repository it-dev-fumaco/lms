<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderShippingDocumentStatus;

use App\Models\ShippingDocument;
use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument as ShippingDocumentService;

class ShowAction
{
    public function __construct(
        private Orders $orders,
        private ShippingDocumentService $shippingDocument,
    ) {}

    public function __invoke(string $order)
    {
        info('GET /api/shopee/orders/{order}/shipping-document-status', ['order' => $order]);

        $orderData = $this->orders->findById($order);

        $local = ShippingDocument::query()
            ->where('provider', 'shopee')
            ->where('order_sn', $order)
            ->first();

        if (! $local) {
            $this->shippingDocument->create($orderData);

            return response()->json([
                'status' => 'PROCESSING',
                'error' => null,
                'message' => null,
            ]);
        }

        $result = $this->shippingDocument->getStatus($orderData);

        return response()->json($result);
    }
}
