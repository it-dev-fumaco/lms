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

    protected $description = 'Create shipping documents for Shopee orders that don\'t have one yet';

    public function handle(Orders $orders, ShippingDocument $shippingDocument, ShopeeConnector $shopee): int
    {
        $from = now()->subDays(15);
        $to = now();

        // Step 1: Gather all order SNs from Shopee API (paginate through all results)
        $allOrderSns = collect();

        foreach ([OrderStatus::Shipped, OrderStatus::Completed] as $status) {
            $cursor = '';

            do {
                $result = $orders->all($status, $from, $to, $cursor);

                $allOrderSns = $allOrderSns->merge(
                    collect($result['orders'])->map(fn ($o) => $o->orderSn)
                );

                $cursor = $result['next_cursor'] ?? '';
            } while (! empty($result['more']));
        }

        $allOrderSns = $allOrderSns->unique()->values();

        $this->info("Found {$allOrderSns->count()} orders total.");

        // Step 2: Filter to orders without a shipping document record
        $existingDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $allOrderSns->toArray())
            ->pluck('order_sn')
            ->flip();

        $needsCreation = $allOrderSns->reject(fn ($sn) => $existingDocs->has($sn));

        $this->info("Skipping {$existingDocs->count()} with existing documents.");
        $this->info("{$needsCreation->count()} orders need shipping documents.");

        if ($needsCreation->isEmpty()) {
            $this->info('Nothing to create.');

            return self::SUCCESS;
        }

        // Step 3: Batch fetch order details (up to 50 at once)
        $ordersToCreate = [];

        foreach ($needsCreation->chunk(50) as $chunk) {
            $response = $shopee->send(
                new GetOrderDetail(Tokens::accessToken(), $chunk->values()->toArray())
            );

            $orderList = $response->json('response.order_list', []);

            foreach ($orderList as $order) {
                $ordersToCreate[] = $order;
            }
        }

        $this->info("Fetched details for ".count($ordersToCreate)." orders.");

        // Step 4: Bulk create shipping documents (chunks of 50)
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
