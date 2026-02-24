<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ShippingDocument as ShippingDocumentModel;
use App\Shopee\Enums\OrderStatus;
use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ShopeeSyncWaybills extends Command
{
    protected $signature = 'shopee:sync-waybills';

    protected $description = 'Sync waybills from Shopee: create, check status, and download ready PDFs';

    public function handle(Orders $orders, ShippingDocument $shippingDocument): int
    {
        $from = now()->subDays(15);
        $to = now();

        $allOrderSns = collect();

        foreach ([OrderStatus::Shipped, OrderStatus::Completed] as $status) {
            $orderData = $orders->all($status, $from, $to);
            $allOrderSns = $allOrderSns->merge(
                collect($orderData)->map(fn ($o) => $o->orderSn)
            );
        }

        $allOrderSns = $allOrderSns->unique()->values();

        $this->info("Found {$allOrderSns->count()} orders from Shopee API.");

        // Pick up any records that are ready but never had their file downloaded
        $readyWithoutFile = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->where('status', 'ready')
            ->whereNull('file_path')
            ->pluck('order_sn');

        if ($readyWithoutFile->isNotEmpty()) {
            $this->info("Found {$readyWithoutFile->count()} ready waybills missing files.");
            $allOrderSns = $allOrderSns->merge($readyWithoutFile)->unique()->values();
        }

        $existingDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $allOrderSns->toArray())
            ->get()
            ->keyBy('order_sn');

        $alreadyDownloaded = $existingDocs->filter(fn ($doc) => $doc->file_path !== null);
        $this->info("Skipping {$alreadyDownloaded->count()} already downloaded.");

        $toProcess = $allOrderSns->reject(fn ($sn) => $alreadyDownloaded->has($sn));
        $this->info("Processing {$toProcess->count()} orders.");

        foreach ($toProcess as $orderSn) {
            try {
                $order = $orders->findById($orderSn);
                $doc = $existingDocs->get($orderSn);

                if (! $doc) {
                    $this->line("  Creating shipping document for {$orderSn}...");
                    $shippingDocument->create($order);

                    $doc = ShippingDocumentModel::query()
                        ->where('provider', 'shopee')
                        ->where('order_sn', $orderSn)
                        ->first();
                }

                if (! $doc || $doc->status !== 'ready') {
                    $this->line("  Checking status for {$orderSn}...");
                    $statusResult = $shippingDocument->getStatus($order);

                    if ($statusResult['status'] !== 'READY') {
                        $this->warn("  {$orderSn}: status is {$statusResult['status']}, skipping download.");

                        continue;
                    }

                    $doc = ShippingDocumentModel::query()
                        ->where('provider', 'shopee')
                        ->where('order_sn', $orderSn)
                        ->first();
                }

                $this->line("  Downloading waybill for {$orderSn}...");
                $result = $shippingDocument->download($order);

                if (! $result['success']) {
                    $this->error("  Failed to download {$orderSn}: {$result['message']}");

                    continue;
                }

                $filename = "waybills/waybill-{$orderSn}.pdf";
                Storage::disk('public')->put($filename, $result['content']);

                $doc->update(['file_path' => $filename]);

                $this->info("  Saved {$orderSn} to {$filename}");
            } catch (\Throwable $e) {
                $this->error("  Error processing {$orderSn}: {$e->getMessage()}");
                info("shopee:sync-waybills error for {$orderSn}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        $this->info('Waybill sync complete.');

        return self::SUCCESS;
    }
}
