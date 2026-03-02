<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\MassWaybill;

use App\Models\ShippingDocument as ShippingDocumentModel;
use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument;
use Illuminate\Http\Request;

class IndexAction
{
    public function __invoke(Request $request, Orders $orders, ShippingDocument $shippingDocument)
    {
        $request->validate([
            'order_sns' => ['required', 'array', 'min:1'],
            'order_sns.*' => ['required', 'string'],
        ]);

        $orderSns = $request->input('order_sns');

        $localDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $orderSns)
            ->get()
            ->keyBy('order_sn');

        $ready = [];
        $processing = [];
        $noRecord = [];

        foreach ($orderSns as $sn) {
            $doc = $localDocs[$sn] ?? null;

            if (! $doc) {
                $noRecord[] = $sn;
            } elseif ($doc->status === 'ready') {
                $ready[] = $sn;
            } else {
                $processing[] = $sn;
            }
        }

        $triggered = [];

        if (! empty($noRecord)) {
            $rawOrders = $orders->findByIds($noRecord);

            $ordersToCreate = array_values(
                array_filter(
                    array_map(fn ($sn) => $rawOrders[$sn] ?? null, $noRecord)
                )
            );

            if (! empty($ordersToCreate)) {
                try {
                    $shippingDocument->bulkCreate($ordersToCreate);
                    $triggered = array_map(fn ($o) => $o['order_sn'], $ordersToCreate);
                } catch (\Throwable $e) {
                    info('shopee:mass-waybill:bulk-create-failed', [
                        'error' => $e->getMessage(),
                        'order_sns' => array_map(fn ($o) => $o['order_sn'], $ordersToCreate),
                    ]);
                }
            }
        }

        return response()->json([
            'ready' => $ready,
            'processing' => $processing,
            'triggered' => $triggered,
        ]);
    }
}
