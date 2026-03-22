<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\MassShipping;

use App\Http\Integrations\Shopee\Requests\GetMassShippingParameter;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Shopee\Facades\Tokens;
use Facades\App\Shopee\Orders;
use Illuminate\Http\Request;

class ParametersAction
{
    public function __invoke(Request $request)
    {
        $orderSns = $request->input('order_sns', []);

        if (empty($orderSns)) {
            return response()->json(['error' => 'No orders provided'], 422);
        }

        $orders = Orders::findByIds($orderSns);

        // Extract package numbers from order details
        $packageList = [];
        foreach ($orders as $order) {
            foreach ($order['package_list'] ?? [] as $package) {
                if (! empty($package['package_number'])) {
                    $packageList[] = ['package_number' => $package['package_number']];
                }
            }
        }

        // If no packages found, the orders may not have package numbers yet
        // In that case, we use empty package_number like the single ship flow
        if (empty($packageList)) {
            return response()->json([
                'error' => 'No packages found for these orders. They may not be ready to ship yet.',
            ], 422);
        }

        $shopee = new ShopeeConnector;
        $response = $shopee->send(
            new GetMassShippingParameter(
                Tokens::accessToken(),
                $packageList,
            )
        );

        $data = $response->json();

        if (! empty($data['error'])) {
            return response()->json([
                'error' => $data['message'] ?? $data['error'],
            ], 422);
        }

        return response()->json([
            'parameters' => $data['response'] ?? null,
            'package_list' => $packageList,
        ]);
    }
}
