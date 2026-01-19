<?php

declare(strict_types=1);

namespace App\Shopee\Services;

use App\Http\Integrations\Shopee\Requests\CreateShippingDocument;
use App\Http\Integrations\Shopee\Requests\DownloadShippingDocument;
use App\Http\Integrations\Shopee\Requests\GetShippingDocumentResult;
use App\Http\Integrations\Shopee\Requests\GetTrackingNumber;
use App\Http\Integrations\Shopee\ShopeeConnector;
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
        $orderList = $this->buildOrderList($order);

        $response = $this->shopee->send(
            new CreateShippingDocument(
                Tokens::accessToken(),
                $orderList,
            )
        );

        return $response->json();
    }

    public function getStatus(string $orderSn, ?string $packageNumber = null): array
    {
        $orderList = [
            ['order_sn' => $orderSn],
        ];

        if ($packageNumber) {
            $orderList[0]['package_number'] = $packageNumber;
        }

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

        $result = $resultList[0];

        return [
            'status' => $result['status'] ?? null,
            'error' => $result['fail_error'] ?? null,
            'message' => $result['fail_message'] ?? null,
        ];
    }

    public function download(string $orderSn, string $packageNumber = ''): array
    {
        $response = $this->shopee->send(
            new DownloadShippingDocument(
                Tokens::accessToken(),
                $orderSn,
                $packageNumber,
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
            'filename' => "waybill-{$orderSn}.pdf",
        ];
    }

    private function buildOrderList(array $order): array
    {
        $packageNumbers = Arr::pluck($order['package_list'], 'package_number');

        return array_map(fn ($packageNumber) => [
            'order_sn' => $order['order_sn'],
            'package_number' => $packageNumber,
            'tracking_number' => $this->getTrackingNumber($order['order_sn'], $packageNumber),
        ], $packageNumbers);
    }
}
