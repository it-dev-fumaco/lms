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

class ShopeeCreateWaybills extends Command
{
    protected $signature = 'shopee:create-waybills';

    protected $description = 'Create shipping documents for processed Shopee orders that don\'t have one yet';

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

        // Step 2: Skip orders that already have a local record
        $existingDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $allOrderSns->toArray())
            ->pluck('order_sn')
            ->flip();

        $needsCreation = $allOrderSns->reject(fn ($sn) => $existingDocs->has($sn));

        $this->info("Skipping {$existingDocs->count()} with existing records.");
        $this->info("{$needsCreation->count()} need waybill creation.");

        if ($needsCreation->isEmpty()) {
            $this->info('Nothing to create.');

            return self::SUCCESS;
        }

        // Step 3: Batch fetch order details
        $ordersToCreate = [];

        foreach ($needsCreation->chunk(50) as $chunk) {
            $response = $shopee->send(
                new GetOrderDetail(Tokens::accessToken(), $chunk->values()->toArray())
            );

            foreach ($response->json('response.order_list', []) as $order) {
                $ordersToCreate[] = $order;
            }
        }

        $this->info("Fetched details for ".count($ordersToCreate)." orders.");

        // Step 4: Bulk create shipping documents
        foreach (array_chunk($ordersToCreate, 50) as $chunk) {
            try {
                $this->line('  Creating shipping documents for '.count($chunk).' orders...');
                $result = $shippingDocument->bulkCreate($chunk);

                $resultList = $result['response']['result_list'] ?? [];

                foreach ($resultList as $r) {
                    if (! empty($r['fail_error'])) {
                        $this->error("  Failed {$r['order_sn']}: {$r['fail_error']} - ".($r['fail_message'] ?? ''));
                    } else {
                        $this->info("  Created {$r['order_sn']}");
                    }
                }
            } catch (\Throwable $e) {
                $this->error("  Bulk create failed: {$e->getMessage()}");
                info('shopee:create-waybills bulk create error', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info('Waybill creation complete.');

        return self::SUCCESS;
    }
}
