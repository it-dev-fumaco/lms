<?php

declare(strict_types=1);

namespace App\Shopee\Services;

use App\Models\OrderStatusChange;
use App\Services\ERPService;
use App\Shopee;
use Carbon\Carbon;

class OrderConfirmation
{
    public function __construct(private Shopee\Orders $orders, private ERPService $erp) {}

    public function __invoke(string $id)
    {
        $order = $this->orders->findById($id);

        $orderData = [
            'created_at' => Carbon::createFromTimestamp($order['create_time'])->format('Y-m-d'),
            'customer_information' => [
                'username' => $order['buyer_username'] ?? '',
                'user_id' => $order['buyer_user_id'] ?? '',
                'shipping_address' => $order['recipient_address'] ?? [],
            ],
        ];

        $orderItems = [];

        foreach ($order['item_list'] as $item) {
            $orderItems[] = [
                'sku' => $item['model_sku'] ? $item['model_sku'] : $item['item_sku'],
                'price' => $item['model_discounted_price'] ?? 0,
                'qty' => $item['model_quantity_purchased'] ?? 1,
            ];
        }

        // Create sales order in ERP
        $erpResponse = $this->erp->erpCreateSalesOrder('shopee', $id, $orderData, $orderItems);

        if (! isset($erpResponse['data'])) {
            throw new \Exception('Failed to create sales order in ERP');
        }

        $salesOrderData = $erpResponse['data'];
        $salesOrderNo = $erpResponse['data']['name'];

        $this->erp->updateSalesOrderWithCustomFormatting($salesOrderData, $orderItems);

        OrderStatusChange::create([
            'provider' => 'shopee',
            'order_number' => $id,
            'status' => 'confirmed',
        ]);

        // Create delivery note
        $this->erp->erpCreateDeliveryNote($salesOrderNo, true);
    }
}
