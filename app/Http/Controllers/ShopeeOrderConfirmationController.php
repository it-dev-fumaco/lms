<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ERPService;
use App\Shopee\Shopee;
use Carbon\Carbon;

class ShopeeOrderConfirmationController
{
    public function store($order, Shopee $shopee, ERPService $erpService)
    {
        try {
            $orderId = $order;

            // Get detailed order data
            $orderResponse = $shopee->getDetailedOrdersList([$orderId]);

            if (empty($orderResponse) || ! isset($orderResponse[0])) {
                throw new \Exception('Order not found');
            }

            $order = $orderResponse[0];

            // Format order data for ERP
            $orderData = [
                'created_at' => Carbon::createFromTimestamp($order['create_time'])->format('Y-m-d'),
                'customer_information' => [
                    'username' => $order['buyer_username'] ?? '',
                    'user_id' => $order['buyer_user_id'] ?? '',
                    'shipping_address' => $order['recipient_address'] ?? [],
                ],
            ];

            // Format items for ERP
            $orderItems = [];
            foreach ($order['item_list'] as $item) {
                $orderItems[] = [
                    'sku' => $item['model_sku'] ?? '',
                    'price' => $item['model_discounted_price'] ?? 0,
                    'qty' => $item['model_quantity_purchased'] ?? 1,
                ];
            }

            // Create sales order in ERP
            $erpResponse = $erpService->erpCreateSalesOrder('shopee', $orderId, $orderData, $orderItems);

            // dd($erpResponse);

            if (! isset($erpResponse['data'])) {
                throw new \Exception('Failed to create sales order in ERP');
            }

            $salesOrderNo = $erpResponse['data']['name'];

            // Create delivery note
            $erpService->erpCreateDeliveryNote($salesOrderNo, true);

            return redirect()->back()->with('success', 'Order confirmed and synced to ERP!');
        } catch (\Throwable $th) {
            dd($th->getMessage());

            return redirect()->back()->with('error', $th->getMessage());
        }
    }
}
