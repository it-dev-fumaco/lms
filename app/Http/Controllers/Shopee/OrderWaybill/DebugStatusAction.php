<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderWaybill;

use App\Http\Integrations\Shopee\Requests\GetShippingDocumentResult;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\ShippingDocument;
use App\Shopee\Facades\Tokens;
use App\Shopee\Orders;
use Illuminate\Support\Arr;

class DebugStatusAction
{
    public function __invoke(string $id)
    {
        $orders = app(Orders::class);
        $shopee = new ShopeeConnector;
        $order = $orders->findById($id);

        $packageNumbers = Arr::pluck($order['package_list'], 'package_number');

        $orderList = array_map(fn ($packageNumber) => [
            'order_sn' => $order['order_sn'],
            'package_number' => $packageNumber,
        ], $packageNumbers);

        $response = $shopee->send(
            new GetShippingDocumentResult(
                Tokens::accessToken(),
                $orderList,
            )
        );

        $local = ShippingDocument::query()
            ->where('provider', 'shopee')
            ->where('order_sn', $id)
            ->first();

        dd([
            'action' => 'get_shipping_document_result',
            'order_sn' => $order['order_sn'],
            'sent_order_list' => $orderList,
            'response_status' => $response->status(),
            'response_body' => $response->json(),
            'local_record' => $local?->toArray(),
        ]);
    }
}
