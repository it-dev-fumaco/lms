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

        $orderSns = $request->input('order_sns');

        info('shopee:mass-waybill:download-request', [
            'order_sns' => $orderSns,
        ]);

        try {
            $rawOrders = $orders->findByIds($orderSns);
        } catch (\Throwable $e) {
            info('shopee:mass-waybill:download-find-failed', [
                'error' => $e->getMessage(),
                'order_sns' => $orderSns,
            ]);

            return response()->json(['message' => 'Failed to fetch order details.'], 500);
        }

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

        try {
            $response = $shopee->send(
                new DownloadShippingDocument(
                    Tokens::accessToken(),
                    $orderList,
                    ShippingDocumentType::ThermalAirWaybill,
                )
            );
        } catch (\Throwable $e) {
            info('shopee:mass-waybill:download-api-failed', [
                'error' => $e->getMessage(),
                'order_sns' => $orderSns,
            ]);

            return response()->json(['message' => 'Shopee API error: '.$e->getMessage()], 500);
        }

        $contentType = $response->header('Content-Type') ?? '';

        if (str_contains($contentType, 'application/json')) {
            $error = $response->json('error');
            $message = $response->json('message') ?? 'Failed to download waybills';

            info('shopee:mass-waybill:download-api-error', [
                'error' => $error,
                'message' => $message,
                'order_sns' => $orderSns,
            ]);

            return response()->json(['message' => $message], 422);
        }

        info('shopee:mass-waybill:download-success', [
            'order_count' => count($orderSns),
            'package_count' => count($orderList),
            'content_length' => strlen($response->body()),
        ]);

        return response($response->body(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="waybills.pdf"',
        ]);
    }
}
