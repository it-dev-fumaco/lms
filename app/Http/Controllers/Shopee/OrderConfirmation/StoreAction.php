<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderConfirmation;

use App\Services\ERPService;
use App\Shopee;
use Carbon\Carbon;

class StoreAction
{
    public function __invoke(Shopee\Orders $orders, ERPService $erp, $id)
    {
        try {
            $order = $orders->findById($id);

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
            $erpResponse = $erp->erpCreateSalesOrder('shopee', $id, $orderData, $orderItems);

            // dd($erpResponse);

            if (! isset($erpResponse['data'])) {
                throw new \Exception('Failed to create sales order in ERP');
            }

            $salesOrderNo = $erpResponse['data']['name'];

            // Create delivery note
            $erp->erpCreateDeliveryNote($salesOrderNo, true);

            return redirect()->back()->with('success', 'Order confirmed and synced to ERP!');
        } catch (\Throwable $th) {
            throw $th;

            return redirect()->back()->with('error', $th->getMessage());
        }
    }
}
