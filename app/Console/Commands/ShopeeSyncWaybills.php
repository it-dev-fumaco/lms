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

    protected $description = 'Check waybill statuses and download ready PDFs for processed Shopee orders';

    public function handle(Orders $orders, ShippingDocument $shippingDocument, ShopeeConnector $shopee): int
    {
        $from = now()->subDays(3);
        $to = now();

        // Step 1: Get all processed order SNs from Shopee
        $allOrderSns = collect($orders->fetchAllOrderSns(OrderStatus::Processed, $from, $to))
            ->unique()
            ->values();

        $this->info("Found {$allOrderSns->count()} processed orders.");

        if ($allOrderSns->isEmpty()) {
            return self::SUCCESS;
        }

        // Step 2: Find orders that have a local record but no file yet
        $docs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $allOrderSns->toArray())
            ->get()
            ->keyBy('order_sn');

        $needsSync = $docs->filter(fn ($doc) => ! $doc->file_path);

        $skipped = $docs->count() - $needsSync->count();
        $this->info("Skipping {$skipped} already downloaded.");
        $this->info("{$needsSync->count()} need status check / download.");

        if ($needsSync->isEmpty()) {
            $this->info('Nothing to sync.');

            return self::SUCCESS;
        }

        // Step 3: Batch fetch order details
        $ordersByOrderSn = collect();

        foreach ($needsSync->keys()->chunk(50) as $chunk) {
            $response = $shopee->send(
                new GetOrderDetail(Tokens::accessToken(), $chunk->values()->toArray())
            );

            foreach ($response->json('response.order_list', []) as $order) {
                $ordersByOrderSn[$order['order_sn']] = $order;
            }
        }

        $this->info("Fetched details for {$ordersByOrderSn->count()} orders.");

        // Step 4: Check status and download (sequentially to avoid bulk API errors)
        $ready = 0;
        $processing = 0;
        $failed = 0;
        $errors = 0;

        foreach ($needsSync as $orderSn => $doc) {
            $order = $ordersByOrderSn[$orderSn] ?? null;

            if (! $order) {
                $this->warn("  {$orderSn}: order details not found, skipping");
                $errors++;

                continue;
            }

            try {
                $status = $shippingDocument->getStatus($order);
            } catch (\Throwable $e) {
                $this->error("  {$orderSn}: {$e->getMessage()}");
                $errors++;

                continue;
            }

            if ($status['status'] !== 'READY') {
                $label = $status['status'] ?? 'UNKNOWN';
                $detail = $status['error'] ? " ({$status['error']})" : '';
                $this->line("  {$orderSn}: {$label}{$detail}");
                $status['status'] === 'FAILED' ? $failed++ : $processing++;

                continue;
            }

            try {
                $result = $shippingDocument->download($order);

                if (! $result['success']) {
                    $this->error("  {$orderSn}: download failed — {$result['message']}");
                    $errors++;

                    continue;
                }

                $filename = "waybills/waybill-{$orderSn}.pdf";
                Storage::disk('public')->put($filename, $result['content']);

                $doc->update(['file_path' => $filename]);

                $this->info("  {$orderSn}: downloaded");
                $ready++;
            } catch (\Throwable $e) {
                $this->error("  {$orderSn}: download error — {$e->getMessage()}");
                $errors++;
            }
        }

        $this->newLine();
        $this->info("Done. Downloaded: {$ready}, Processing: {$processing}, Failed: {$failed}, Errors: {$errors}");

        return self::SUCCESS;
    }
}
