<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderWaybill;

use App\Http\Integrations\Shopee\Requests\DownloadShippingDocument;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Shopee\Facades\Tokens;
use App\Shopee\Orders;
use Illuminate\Support\Arr;

class DebugDownloadAction
{
    public function __invoke(string $id)
    {
        $orders = app(Orders::class);
        $shopee = new ShopeeConnector;
        $order = $orders->findById($id);
        $type = request('type', 'NORMAL_AIR_WAYBILL');

        $packageNumbers = Arr::pluck($order['package_list'], 'package_number');

        $orderList = array_map(fn ($packageNumber) => [
            'order_sn' => $order['order_sn'],
            'package_number' => $packageNumber,
        ], $packageNumbers);

        $response = $shopee->send(
            new DownloadShippingDocument(
                Tokens::accessToken(),
                $orderList,
                $type,
            )
        );

        $contentType = $response->header('Content-Type');

        if (! str_contains($contentType, 'application/json')) {
            return response($response->body(), 200, [
                'Content-Type' => $contentType,
                'Content-Disposition' => "inline; filename=\"waybill-{$id}-{$type}\"",
            ]);
        }

        dd([
            'action' => 'download_shipping_document',
            'order_sn' => $order['order_sn'],
            'shipping_document_type' => $type,
            'sent_order_list' => $orderList,
            'response_status' => $response->status(),
            'response_content_type' => $contentType,
            'response_body' => $response->json(),
        ]);
    }
}
