<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\MassWaybill;

use App\Http\Integrations\Shopee\Requests\DownloadShippingDocument;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\ShippingDocument\ShippingDocumentType;
use App\Shopee\Facades\Tokens;
use App\Shopee\Orders;
use Illuminate\Http\Request;

class DownloadAction
{
    public function __invoke(Request $request, Orders $orders, ShopeeConnector $shopee)
    {
        $request->validate([
            'order_sns' => ['required', 'array', 'min:1', 'max:50'],
            'order_sns.*' => ['required', 'string'],
        ]);

        $rawOrders = $orders->findByIds($request->input('order_sns'));

        $orderList = [];

        foreach ($rawOrders as $order) {
            foreach ($order['package_list'] as $package) {
                $orderList[] = [
                    'order_sn' => $order['order_sn'],
                    'package_number' => $package['package_number'],
                ];
            }
        }

        if (empty($orderList)) {
            return response()->json(['message' => 'No packages found for the given orders.'], 422);
        }

        $response = $shopee->send(
            new DownloadShippingDocument(
                Tokens::accessToken(),
                $orderList,
                ShippingDocumentType::ThermalAirWaybill,
            )
        );

        $contentType = $response->header('Content-Type') ?? '';

        if (str_contains($contentType, 'application/json')) {
            return response()->json([
                'message' => $response->json('message') ?? 'Failed to download waybills',
            ], 422);
        }

        return response($response->body(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="waybills.pdf"',
        ]);
    }
}
