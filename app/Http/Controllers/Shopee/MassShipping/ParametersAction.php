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

        // Group packages by logistics_channel_id + product_location_id
        $groups = [];

        foreach ($orders as $order) {
            foreach ($order['package_list'] ?? [] as $package) {
                if (empty($package['package_number'])) {
                    continue;
                }

                $channelId = $package['logistics_channel_id'] ?? 0;
                $locationId = $package['product_location_id'] ?? '';
                $carrier = $package['shipping_carrier'] ?? $order['shipping_carrier'] ?? 'Unknown';
                $groupKey = "{$channelId}:{$locationId}";

                if (! isset($groups[$groupKey])) {
                    $groups[$groupKey] = [
                        'logistics_channel_id' => $channelId,
                        'product_location_id' => $locationId,
                        'shipping_carrier' => $carrier,
                        'package_list' => [],
                        'order_sns' => [],
                    ];
                }

                $groups[$groupKey]['package_list'][] = [
                    'package_number' => $package['package_number'],
                ];

                if (! in_array($order['order_sn'], $groups[$groupKey]['order_sns'])) {
                    $groups[$groupKey]['order_sns'][] = $order['order_sn'];
                }
            }
        }

        if (empty($groups)) {
            return response()->json([
                'error' => 'No packages found for these orders. They may not be ready to ship yet.',
            ], 422);
        }

        // Fetch shipping parameters per group
        $shopee = new ShopeeConnector;
        $result = [];

        foreach ($groups as $groupKey => $group) {
            $response = $shopee->send(
                new GetMassShippingParameter(
                    Tokens::accessToken(),
                    $group['package_list'],
                )
            );

            $data = $response->json();

            $result[] = [
                'key' => $groupKey,
                'logistics_channel_id' => $group['logistics_channel_id'],
                'product_location_id' => $group['product_location_id'],
                'shipping_carrier' => $group['shipping_carrier'],
                'package_list' => $group['package_list'],
                'order_sns' => $group['order_sns'],
                'order_count' => count($group['order_sns']),
                'parameters' => $data['response'] ?? null,
                'error' => ! empty($data['error']) ? ($data['message'] ?? $data['error']) : null,
            ];
        }

        return response()->json([
            'groups' => $result,
        ]);
    }
}
