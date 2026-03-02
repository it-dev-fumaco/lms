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

        // Single GetOrderDetail call for everything that needs Shopee data
        $needsDetails = array_merge($processing, $noRecord);
        $rawOrders = ! empty($needsDetails) ? $orders->findByIds($needsDetails) : [];

        // Re-check "processing" orders with Shopee to get live status.
        // Without this, orders stay stuck as "processing" until a page
        // refresh or the 15-minute cron runs.
        if (! empty($processing)) {
            $ordersForCheck = array_values(array_filter(
                array_map(fn ($sn) => $rawOrders[$sn] ?? null, $processing)
            ));

            if (! empty($ordersForCheck)) {
                try {
                    $freshStatuses = $shippingDocument->getBulkStatus($ordersForCheck);

                    $stillProcessing = [];

                    foreach ($processing as $sn) {
                        if (($freshStatuses[$sn] ?? null) === 'READY') {
                            $ready[] = $sn;
                        } else {
                            $stillProcessing[] = $sn;
                        }
                    }

                    $processing = $stillProcessing;
                } catch (\Throwable $e) {
                    info('shopee:mass-waybill:status-check-failed', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        // Trigger waybill creation for orders with no local record
        $triggered = [];

        if (! empty($noRecord)) {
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
