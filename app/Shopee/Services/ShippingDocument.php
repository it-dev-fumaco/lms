<?php

declare(strict_types=1);

namespace App\Shopee\Services;

use App\Http\Integrations\Shopee\Requests\CreateShippingDocument;
use App\Http\Integrations\Shopee\Requests\DownloadShippingDocument;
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

    public function download(array $order): array
    {
        $orderList = $this->buildDownloadShippingDocumentPackageList($order);

        $response = $this->shopee->send(
            new DownloadShippingDocument(
                Tokens::accessToken(),
                $orderList,
                ShippingDocumentModel\ShippingDocumentType::ThermalAirWaybill,
            )
        );

        $contentType = $response->header('Content-Type');

        if (str_contains($contentType, 'application/json')) {
            return [
                'success' => false,
                'message' => $response->json('message') ?? 'Failed to download waybill',
            ];
        }

        return [
            'success' => true,
            'content' => $response->body(),
            'content_type' => $contentType,
            'filename' => "waybill-{$order['order_sn']}",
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
