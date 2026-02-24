<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Orders;

use App\Models\OrderStatusChange;
use App\Models\SalesOrder;
use App\Models\ShippingDocument;
use App\Shopee\Data\OrderData;
use Facades\App\Shopee\Orders;

class ShowAction
{
    public function __invoke(string $order)
    {
        info('GET /shopee/orders/{order}', ['order' => $order]);

        $orderData = Orders::findById($order);

        $statusChange = OrderStatusChange::query()
            ->where('provider', 'shopee')
            ->where('order_number', $order)
            ->first();

        $salesOrder = SalesOrder::with(['delivery_note.packing_slips', 'sales_invoice'])
            ->where('po_no', $order)
            ->where('docstatus', 1)
            ->first();

        $orderDto = OrderData::fromArray($orderData);

        $orderDto->hasWaybill = ShippingDocument::query()
            ->where('provider', 'shopee')
            ->where('order_sn', $order)
            ->whereNotNull('file_path')
            ->exists();

        return inertia('shopee/orders/show', [
            'order' => $orderDto,
            'statusChange' => $statusChange,
            'erpDocuments' => $salesOrder ? [
                'salesOrder' => $salesOrder->name,
                'deliveryNote' => $salesOrder->delivery_note?->name,
                'packingSlip' => $salesOrder->delivery_note?->packing_slips?->first()?->name,
                'salesInvoice' => $salesOrder->sales_invoice?->name,
            ] : null,
        ]);
    }
}
