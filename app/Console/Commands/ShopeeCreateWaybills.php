<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ShippingDocument as ShippingDocumentModel;
use App\Shopee\Enums\OrderStatus;
use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument;
use Illuminate\Console\Command;

class ShopeeCreateWaybills extends Command
{
    protected $signature = 'shopee:create-waybills';

    protected $description = 'Create shipping documents for processed Shopee orders that don\'t have one yet';

    public function handle(Orders $orders, ShippingDocument $shippingDocument): int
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

        // Step 2: Skip orders that already have a downloaded file
        $existingDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $allOrderSns->toArray())
            ->whereNotNull('file_path')
            ->pluck('order_sn')
            ->flip();

        $needsCreation = $allOrderSns->reject(fn ($sn) => $existingDocs->has($sn));

        $this->info("Skipping {$existingDocs->count()} with existing records.");
        $this->info("{$needsCreation->count()} need waybill creation.");

        if ($needsCreation->isEmpty()) {
            $this->info('Nothing to create.');

            return self::SUCCESS;
        }

        // Step 3: Create one at a time
        $created = 0;
        $failed = 0;

        foreach ($needsCreation as $orderSn) {
            try {
                $order = $orders->findById($orderSn);
                $result = $shippingDocument->create($order);

                $resultList = $result['response']['result_list'] ?? [];
                $error = collect($resultList)->first(fn ($r) => ! empty($r['fail_error']));

                if ($error) {
                    $this->error("  {$orderSn}: {$error['fail_error']} - ".($error['fail_message'] ?? ''));
                    $failed++;
                } else {
                    $this->info("  {$orderSn}: created");
                    $created++;
                }
            } catch (\Throwable $e) {
                $this->error("  {$orderSn}: {$e->getMessage()}");
                $failed++;
            }
        }

        $this->newLine();
        $this->info("Done. Created: {$created}, Failed: {$failed}");

        return self::SUCCESS;
    }
}
