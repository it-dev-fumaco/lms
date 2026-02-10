<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderWaybill;

use App\Http\Integrations\Shopee\Requests\CreateShippingDocument;
use App\Http\Integrations\Shopee\Requests\GetTrackingNumber;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Shopee\Facades\Tokens;
use App\Shopee\Orders;
use Illuminate\Support\Arr;

class DebugPrintAction
{
    public function __invoke(string $id)
    {
        $orders = app(Orders::class);
        $shopee = new ShopeeConnector;
        $order = $orders->findById($id);

        $packageNumbers = Arr::pluck($order['package_list'], 'package_number');

        $orderList = array_map(function ($packageNumber) use ($order, $shopee) {
            $trackingResponse = $shopee->send(
                new GetTrackingNumber(
                    Tokens::accessToken(),
                    $order['order_sn'],
                    $packageNumber,
                )
            );

            return [
                'order_sn' => $order['order_sn'],
                'package_number' => $packageNumber,
                'tracking_number' => $trackingResponse->json('response.tracking_number'),
                '_raw_tracking_response' => $trackingResponse->json(),
            ];
        }, $packageNumbers);

        $response = $shopee->send(
            new CreateShippingDocument(
                Tokens::accessToken(),
                array_map(fn ($item) => Arr::except($item, '_raw_tracking_response'), $orderList),
            )
        );

        dd([
            'action' => 'create_shipping_document',
            'order_sn' => $order['order_sn'],
            'sent_order_list' => $orderList,
            'response_status' => $response->status(),
            'response_body' => $response->json(),
        ]);
    }
}
