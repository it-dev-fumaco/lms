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

class ShopeeSyncWaybillsSequential extends Command
{
    protected $signature = 'shopee:sync-waybills-sequential';

    protected $description = 'Check waybill statuses and download ready PDFs one order at a time';

    public function handle(ShippingDocument $shippingDocument, ShopeeConnector $shopee): int
    {
        $pendingDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->where('status', 'processing')
            ->where('created_at', '>=', now()->subDays(3))
            ->get();

        if ($pendingDocs->isEmpty()) {
            $this->info('Nothing to process.');

            return self::SUCCESS;
        }

        $this->info("Found {$pendingDocs->count()} pending documents.");

        // Batch fetch order details
        $allOrderSns = $pendingDocs->pluck('order_sn')->unique()->values();
        $ordersByOrderSn = collect();

        foreach ($allOrderSns->chunk(50) as $chunk) {
            $response = $shopee->send(
                new GetOrderDetail(Tokens::accessToken(), $chunk->values()->toArray())
            );

            foreach ($response->json('response.order_list', []) as $order) {
                $ordersByOrderSn[$order['order_sn']] = $order;
            }
        }

        $this->info("Fetched details for {$ordersByOrderSn->count()} orders.");

        $ready = 0;
        $processing = 0;
        $failed = 0;
        $errors = 0;

        foreach ($pendingDocs as $doc) {
            $order = $ordersByOrderSn[$doc->order_sn] ?? null;

            if (! $order) {
                $this->warn("  {$doc->order_sn}: order not found, skipping");
                $errors++;

                continue;
            }

            // Check status one at a time
            try {
                $status = $shippingDocument->getStatus($order);
            } catch (\Throwable $e) {
                $this->error("  {$doc->order_sn}: {$e->getMessage()}");
                $errors++;

                continue;
            }

            if ($status['status'] !== 'READY') {
                $label = $status['status'] ?? 'UNKNOWN';
                $detail = $status['error'] ? " ({$status['error']})" : '';
                $this->line("  {$doc->order_sn}: {$label}{$detail}");

                if ($status['status'] === 'FAILED') {
                    $failed++;
                } else {
                    $processing++;
                }

                continue;
            }

            // Download
            try {
                $result = $shippingDocument->download($order);

                if (! $result['success']) {
                    $this->error("  {$doc->order_sn}: download failed — {$result['message']}");
                    $errors++;

                    continue;
                }

                $filename = "waybills/waybill-{$doc->order_sn}.pdf";
                Storage::disk('public')->put($filename, $result['content']);

                $doc->update(['file_path' => $filename]);

                $this->info("  {$doc->order_sn}: downloaded");
                $ready++;
            } catch (\Throwable $e) {
                $this->error("  {$doc->order_sn}: download error — {$e->getMessage()}");
                $errors++;
            }
        }

        $this->newLine();
        $this->info("Done. Ready: {$ready}, Processing: {$processing}, Failed: {$failed}, Errors: {$errors}");

        return self::SUCCESS;
    }
}
