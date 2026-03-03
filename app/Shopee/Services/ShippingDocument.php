<?php

declare(strict_types=1);

namespace App\Shopee\Services;

use App\Http\Integrations\Shopee\Requests\CreateShippingDocument;
use App\Http\Integrations\Shopee\Requests\DownloadShippingDocument;
use App\Http\Integrations\Shopee\Requests\GetMassTrackingNumber;
use App\Http\Integrations\Shopee\Requests\GetShippingDocumentResult;
use App\Http\Integrations\Shopee\Requests\GetTrackingNumber;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\ShippingDocument as ShippingDocumentModel;
use App\Shopee\Facades\Tokens;
use Illuminate\Support\Arr;

class ShippingDocument
{
    public function __construct(
        private ShopeeConnector $shopee = new ShopeeConnector,
    ) {}

    public function getTrackingNumber(string $orderSn, ?string $packageNumber = null): ?string
    {
        $response = $this->shopee->send(
            new GetTrackingNumber(
                Tokens::accessToken(),
                $orderSn,
                $packageNumber,
            )
        );

        return $response->json('response.tracking_number');
    }

    public function create(array $order): array
    {
        $orderList = $this->buildCreateShippingDocumentPackageList($order);

        $response = $this->shopee->send(
            new CreateShippingDocument(
                Tokens::accessToken(),
                $orderList,
            )
        );

        ShippingDocumentModel::updateOrCreate(
            ['provider' => 'shopee', 'order_sn' => $order['order_sn']],
            ['status' => 'processing'],
        );

        return $response->json();
    }

    public function getStatus(array $order): array
    {
        $local = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->where('order_sn', $order['order_sn'])
            ->first();

        if ($local?->status === 'ready') {
            return [
                'status' => 'READY',
                'error' => null,
                'message' => null,
            ];
        }

        $orderList = $this->buildDownloadShippingDocumentPackageList($order);

        $response = $this->shopee->send(
            new GetShippingDocumentResult(
                Tokens::accessToken(),
                $orderList,
            )
        );

        $resultList = $response->json('response.result_list', []);

        if (empty($resultList)) {
            return [
                'status' => null,
                'error' => $response->json('error'),
                'message' => $response->json('message'),
            ];
        }

        $failed = collect($resultList)->first(fn ($r) => ! empty($r['fail_error']));

        if ($failed) {
            return [
                'status' => 'FAILED',
                'error' => $failed['fail_error'],
                'message' => $failed['fail_message'] ?? null,
            ];
        }

        $allReady = collect($resultList)->every(fn ($r) => ($r['status'] ?? null) === 'READY');

        if ($allReady && $local) {
            $local->update([
                'status' => 'ready',
                'ready_at' => now(),
            ]);
        }

        return [
            'status' => $allReady ? 'READY' : 'PROCESSING',
            'error' => null,
            'message' => null,
        ];
    }

    /**
     * Check the status of multiple orders in a single API call.
     *
     * @param  array[]  $orders  Raw order arrays, each with 'order_sn' and 'package_list'
     * @return array<string, string>  Map of order_sn => status (READY, PROCESSING, FAILED)
     */
    public function getBulkStatus(array $orders): array
    {
        $localDocs = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', array_column($orders, 'order_sn'))
            ->get()
            ->keyBy('order_sn');

        $statuses = [];
        $orderList = [];

        foreach ($orders as $order) {
            $doc = $localDocs[$order['order_sn']] ?? null;

            if (! $doc) {
                continue;
            }

            // Already ready locally — no need to ask the API
            if ($doc->status === 'ready') {
                $statuses[$order['order_sn']] = 'READY';

                continue;
            }

            foreach ($order['package_list'] as $package) {
                $orderList[] = [
                    'order_sn' => $order['order_sn'],
                    'package_number' => $package['package_number'],
                ];
            }
        }

        if (empty($orderList)) {
            return $statuses;
        }

        foreach (array_chunk($orderList, 50) as $chunk) {
            $response = $this->shopee->send(
                new GetShippingDocumentResult(
                    Tokens::accessToken(),
                    $chunk,
                )
            );

            if ($response->json('error')) {
                info('shopee:bulk-status:error', [
                    'error' => $response->json('error'),
                    'message' => $response->json('message'),
                    'order_sns' => array_column($chunk, 'order_sn'),
                ]);

                foreach ($chunk as $item) {
                    if (! isset($statuses[$item['order_sn']])) {
                        $statuses[$item['order_sn']] = 'PROCESSING';
                    }
                }

                continue;
            }

            $resultList = $response->json('response.result_list', []);

            foreach ($resultList as $result) {
                $orderSn = $result['order_sn'];

                if (! empty($result['fail_error'])) {
                    $statuses[$orderSn] = 'FAILED';
                } elseif (($result['status'] ?? null) === 'READY') {
                    $statuses[$orderSn] = $statuses[$orderSn] ?? 'READY';
                } else {
                    $statuses[$orderSn] = 'PROCESSING';
                }
            }
        }

        // Update local DB records for orders that are now ready
        $readyOrderSns = array_keys(array_filter($statuses, fn ($s) => $s === 'READY'));

        if (! empty($readyOrderSns)) {
            ShippingDocumentModel::query()
                ->where('provider', 'shopee')
                ->whereIn('order_sn', $readyOrderSns)
                ->where('status', '!=', 'ready')
                ->update([
                    'status' => 'ready',
                    'ready_at' => now(),
                ]);
        }

        return $statuses;
    }

    /**
     * Get tracking numbers for multiple packages in a single API call.
     *
     * @param  array[]  $orders  Raw order arrays, each with 'order_sn' and 'package_list'
     * @return array<string, string>  Map of "order_sn:package_number" => tracking_number
     */
    public function getMassTrackingNumbers(array $orders): array
    {
        $packageList = [];

        foreach ($orders as $order) {
            foreach ($order['package_list'] as $package) {
                $packageList[] = [
                    'order_sn' => $order['order_sn'],
                    'package_number' => $package['package_number'],
                ];
            }
        }

        $trackingNumbers = [];

        foreach (array_chunk($packageList, 50) as $chunk) {
            $response = $this->shopee->send(
                new GetMassTrackingNumber(
                    Tokens::accessToken(),
                    $chunk,
                )
            );

            $list = $response->json('response.mass_tracking_number_list', []);

            foreach ($list as $item) {
                $key = $item['order_sn'].':'.$item['package_number'];
                $trackingNumbers[$key] = $item['tracking_number'] ?? null;
            }
        }

        return $trackingNumbers;
    }

    /**
     * Bulk create shipping documents for multiple orders.
     * Uses mass tracking number lookup + single create call.
     *
     * @param  array[]  $orders  Raw order arrays, each with 'order_sn' and 'package_list'
     * @return array  API response
     */
    public function bulkCreate(array $orders): array
    {
        $trackingNumbers = $this->getMassTrackingNumbers($orders);

        $orderList = [];

        foreach ($orders as $order) {
            foreach ($order['package_list'] as $package) {
                $key = $order['order_sn'].':'.$package['package_number'];

                $orderList[] = [
                    'order_sn' => $order['order_sn'],
                    'package_number' => $package['package_number'],
                    'tracking_number' => $trackingNumbers[$key] ?? '',
                ];
            }
        }

        $response = $this->shopee->send(
            new CreateShippingDocument(
                Tokens::accessToken(),
                $orderList,
            )
        );

        foreach ($orders as $order) {
            ShippingDocumentModel::updateOrCreate(
                ['provider' => 'shopee', 'order_sn' => $order['order_sn']],
                ['status' => 'processing'],
            );
        }

        return $response->json();
    }

    public function download(array $order, ?ShippingDocumentModel\ShippingDocumentType $type = null): array
    {
        $orderList = $this->buildDownloadShippingDocumentPackageList($order);

        $type ??= ShippingDocumentModel\ShippingDocumentType::ThermalAirWaybill;

        $response = $this->shopee->send(
            new DownloadShippingDocument(
                Tokens::accessToken(),
                $orderList,
                $type,
            )
        );

        $contentType = $response->header('Content-Type');

        if (! str_contains($contentType, 'application/json')) {
            ShippingDocumentModel::query()
                ->where('provider', 'shopee')
                ->where('order_sn', $order['order_sn'])
                ->update(['type' => $type->value]);

            return [
                'success' => true,
                'content' => $response->body(),
                'content_type' => $contentType,
                'filename' => "waybill-{$order['order_sn']}",
                'type' => $type->value,
            ];
        }

        return [
            'success' => false,
            'message' => $response->json('message') ?? 'Failed to download waybill',
        ];
    }

    private function buildDownloadShippingDocumentPackageList(array $order): array
    {
        $packageNumbers = Arr::pluck($order['package_list'], 'package_number');

        return array_map(fn ($packageNumber) => [
            'order_sn' => $order['order_sn'],
            'package_number' => $packageNumber,
        ], $packageNumbers);
    }

    private function buildCreateShippingDocumentPackageList(array $order): array
    {
        $packageNumbers = Arr::pluck($order['package_list'], 'package_number');

        return array_map(fn ($packageNumber) => [
            'order_sn' => $order['order_sn'],
            'package_number' => $packageNumber,
            'tracking_number' => $this->getTrackingNumber($order['order_sn'], $packageNumber),
        ], $packageNumbers);
    }
}
