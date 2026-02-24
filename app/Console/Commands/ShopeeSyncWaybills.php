<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Integrations\Shopee\Requests\GetOrderDetail;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\ShippingDocument as ShippingDocumentModel;
use App\Shopee\Enums\OrderStatus;
use App\Shopee\Facades\Tokens;
use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ShopeeSyncWaybills extends Command
{
    protected $signature = 'shopee:sync-waybills';

    protected $description = 'Sync waybills from Shopee: create, check status, and download ready PDFs';

    public function handle(Orders $orders, ShippingDocument $shippingDocument, ShopeeConnector $shopee): int
    {
        $from = now()->subDays(15);
        $to = now();

        // Step 1: Gather all order SNs from Shopee API
        $allOrderSns = collect();

        foreach ([OrderStatus::Shipped, OrderStatus::Completed] as $status) {
            $orderData = $orders->all($status, $from, $to);
            $allOrderSns = $allOrderSns->merge(
                collect($orderData)->map(fn ($o) => $o->orderSn)
            );
        }

        // Include any ready records missing their file
        $readyWithoutFile = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->where('status', 'ready')
            ->whereNull('file_path')
            ->pluck('order_sn');

        if ($readyWithoutFile->isNotEmpty()) {
            $this->info("Found {$readyWithoutFile->count()} ready waybills missing files.");
            $allOrderSns = $allOrderSns->merge($readyWithoutFile);
        }

        $allOrderSns = $allOrderSns->unique()->values();

        $this->info("Found {$allOrderSns->count()} orders total.");

        // Step 2: Filter out already-downloaded
        $alreadyDownloaded = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $allOrderSns->toArray())
            ->whereNotNull('file_path')
            ->pluck('order_sn')
            ->flip();

        $toProcess = $allOrderSns->reject(fn ($sn) => $alreadyDownloaded->has($sn));

        $this->info("Skipping {$alreadyDownloaded->count()} already downloaded.");
        $this->info("Processing {$toProcess->count()} orders.");

        if ($toProcess->isEmpty()) {
            $this->info('Nothing to process.');

            return self::SUCCESS;
        }

        // Step 3: Batch fetch order details (GetOrderDetail supports up to 50 at once)
        $ordersByOrderSn = collect();

        foreach ($toProcess->chunk(50) as $chunk) {
            $response = $shopee->send(
                new GetOrderDetail(Tokens::accessToken(), $chunk->values()->toArray())
            );

            $orderList = $response->json('response.order_list', []);

            foreach ($orderList as $order) {
                $ordersByOrderSn[$order['order_sn']] = $order;
            }
        }

        $this->info("Fetched details for {$ordersByOrderSn->count()} orders.");

        // Step 4: Separate into orders that need creation vs status check
        $existingDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $toProcess->toArray())
            ->get()
            ->keyBy('order_sn');

        $needsCreation = $ordersByOrderSn->filter(fn ($order, $sn) => ! $existingDocs->has($sn));
        $needsStatusCheck = $ordersByOrderSn->filter(fn ($order, $sn) => $existingDocs->has($sn) && $existingDocs[$sn]->status !== 'ready');
        $readyToDownload = $ordersByOrderSn->filter(fn ($order, $sn) => $existingDocs->has($sn) && $existingDocs[$sn]->status === 'ready');

        // Step 5: Create shipping documents for new orders (still per-order because of tracking number lookups)
        foreach ($needsCreation as $orderSn => $order) {
            try {
                $this->line("  Creating shipping document for {$orderSn}...");
                $shippingDocument->create($order);
                $needsStatusCheck[$orderSn] = $order;
            } catch (\Throwable $e) {
                $this->error("  Failed to create for {$orderSn}: {$e->getMessage()}");
            }
        }

        // Step 6: Bulk status check (single API call)
        if ($needsStatusCheck->isNotEmpty()) {
            $this->line("  Checking status for {$needsStatusCheck->count()} orders (1 API call)...");

            try {
                $statuses = $shippingDocument->getBulkStatus($needsStatusCheck->values()->toArray());

                foreach ($statuses as $orderSn => $status) {
                    if ($status === 'READY') {
                        $readyToDownload[$orderSn] = $ordersByOrderSn[$orderSn];
                    } else {
                        $this->warn("  {$orderSn}: status is {$status}, skipping download.");
                    }
                }
            } catch (\Throwable $e) {
                $this->error("  Bulk status check failed: {$e->getMessage()}");
            }
        }

        // Step 7: Download ready waybills (per-order since each returns an individual PDF)
        $this->info("Downloading {$readyToDownload->count()} waybills...");

        $isFirstDownload = true;

        foreach ($readyToDownload as $orderSn => $order) {
            if (! $isFirstDownload) {
                $this->line("  Waiting 10 seconds before next download...");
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
