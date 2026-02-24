<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Integrations\Shopee\Requests\GetOrderDetail;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\ShippingDocument as ShippingDocumentModel;
use App\Shopee\Facades\Tokens;
use App\Shopee\Services\ShippingDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ShopeeSyncWaybills extends Command
{
    protected $signature = 'shopee:sync-waybills';

    protected $description = 'Check waybill statuses and download ready PDFs from Shopee';

    public function handle(ShippingDocument $shippingDocument, ShopeeConnector $shopee): int
    {
        // Step 1: Find shipping documents that need status check or download
        $pendingDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->where(function ($query) {
                $query->where(function ($q) {
                    // Not yet ready
                    $q->where('status', '!=', 'ready');
                })->orWhere(function ($q) {
                    // Ready but missing file
                    $q->where('status', 'ready')
                        ->whereNull('file_path');
                });
            })
            ->get();

        if ($pendingDocs->isEmpty()) {
            $this->info('Nothing to process.');

            return self::SUCCESS;
        }

        $needsStatusCheck = $pendingDocs->where('status', '!=', 'ready');
        $readyToDownload = $pendingDocs->where('status', 'ready')->whereNull('file_path');

        $this->info("Found {$needsStatusCheck->count()} needing status check, {$readyToDownload->count()} ready to download.");

        // Step 2: Batch fetch order details for all pending orders
        $allOrderSns = $pendingDocs->pluck('order_sn')->unique()->values();
        $ordersByOrderSn = collect();

        foreach ($allOrderSns->chunk(50) as $chunk) {
            $response = $shopee->send(
                new GetOrderDetail(Tokens::accessToken(), $chunk->values()->toArray())
            );

            $orderList = $response->json('response.order_list', []);

            foreach ($orderList as $order) {
                $ordersByOrderSn[$order['order_sn']] = $order;
            }
        }

        $this->info("Fetched details for {$ordersByOrderSn->count()} orders.");

        // Step 3: Bulk status check (single API call)
        if ($needsStatusCheck->isNotEmpty()) {
            $ordersForStatusCheck = $needsStatusCheck
                ->map(fn ($doc) => $ordersByOrderSn[$doc->order_sn] ?? null)
                ->filter()
                ->values()
                ->toArray();

            if (! empty($ordersForStatusCheck)) {
                $this->line("  Checking status for ".count($ordersForStatusCheck)." orders...");

                try {
                    $statuses = $shippingDocument->getBulkStatus($ordersForStatusCheck);

                    foreach ($statuses as $orderSn => $status) {
                        if ($status === 'READY' && isset($ordersByOrderSn[$orderSn])) {
                            $readyToDownload[$orderSn] = $pendingDocs->firstWhere('order_sn', $orderSn);
                        } else {
                            $this->warn("  {$orderSn}: {$status}");
                        }
                    }
                } catch (\Throwable $e) {
                    $this->error("  Bulk status check failed: {$e->getMessage()}");
                }
            }
        }

        // Step 4: Download ready waybills (per-order with 10s delay)
        $downloadable = $readyToDownload->filter(fn ($doc) => isset($ordersByOrderSn[$doc->order_sn]));

        $this->info("Downloading {$downloadable->count()} waybills...");

        $isFirstDownload = true;

        foreach ($downloadable as $doc) {
            $orderSn = $doc->order_sn;
            $order = $ordersByOrderSn[$orderSn];

            if (! $isFirstDownload) {
                $this->line('  Waiting 10 seconds before next download...');
                sleep(10);
            }

            $isFirstDownload = false;

            try {
                $result = $shippingDocument->download($order);

                if (! $result['success']) {
                    $this->error("  Failed to download {$orderSn}: {$result['message']}");

                    continue;
                }

                $filename = "waybills/waybill-{$orderSn}.pdf";
                Storage::disk('public')->put($filename, $result['content']);

                ShippingDocumentModel::query()
                    ->where('provider', 'shopee')
                    ->where('order_sn', $orderSn)
                    ->update(['file_path' => $filename]);

                $this->info("  Saved {$orderSn}");
            } catch (\Throwable $e) {
                $this->error("  Error downloading {$orderSn}: {$e->getMessage()}");
                info("shopee:sync-waybills download error for {$orderSn}", [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info('Waybill sync complete.');

        return self::SUCCESS;
    }
}
