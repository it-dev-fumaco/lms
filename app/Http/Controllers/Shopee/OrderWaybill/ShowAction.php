<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderWaybill;

use App\Shopee\Facades\Tokens;
use Facades\App\Shopee\Orders;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class ShowAction
{
    public function __invoke(string $id)
    {
        $order = Orders::findById($id);

        $this->createShippingDocument($order);

        return $this->downloadShippingDocument($id);
    }

    private function getTrackingNumber(string $orderSn, ?string $packageNumber = null): ?string
    {
        $accessToken = Tokens::accessToken();
        $timestamp = time();

        $partnerId = config('shopee.partner_id');
        $shopId = config('shopee.shop_id');
        $partnerKey = config('shopee.partner_key');

        $endpoint = '/api/v2/logistics/get_tracking_number';
        $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
        $sign = hash_hmac('sha256', $base, $partnerKey);

        $query = [
            'partner_id' => $partnerId,
            'timestamp' => $timestamp,
            'sign' => $sign,
            'shop_id' => $shopId,
            'access_token' => $accessToken,
            'order_sn' => $orderSn,
        ];

        if ($packageNumber) {
            $query['package_number'] = $packageNumber;
        }

        $path = $endpoint.'?'.http_build_query($query);

        $response = Http::baseUrl(config('shopee.base_url'))->get($path);

        return $response->json('response.tracking_number');
    }

    private function buildCreateShippingDocumentPayload(array $order): array
    {
        $packageNumbers = Arr::pluck($order['package_list'], 'package_number');

        return [
            'order_list' => array_map(fn ($packageNumber) => [
                'order_sn' => $order['order_sn'],
                'package_number' => $packageNumber,
                'tracking_number' => $this->getTrackingNumber($order['order_sn'], $packageNumber),
                // 'shipping_document_type' => 'THERMAL_JOB_AIR_WAYBILL',
            ], $packageNumbers),
        ];
    }

    private function createShippingDocument(array $order): void
    {
        $accessToken = Tokens::accessToken();
        $timestamp = time();

        $partnerId = config('shopee.partner_id');
        $shopId = config('shopee.shop_id');
        $partnerKey = config('shopee.partner_key');

        $endpoint = '/api/v2/logistics/create_shipping_document';
        $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
        $sign = hash_hmac('sha256', $base, $partnerKey);

        $body = $this->buildCreateShippingDocumentPayload($order);

        $path = $endpoint.'?'.http_build_query([
            'partner_id' => $partnerId,
            'timestamp' => $timestamp,
            'sign' => $sign,
            'shop_id' => $shopId,
            'access_token' => $accessToken,
        ]);

        $response = Http::baseUrl(config('shopee.base_url'))->post($path, $body);

        dd($response->body());
    }

    private function downloadShippingDocument(string $id)
    {
        $accessToken = Tokens::accessToken();
        $timestamp = time();

        $partnerId = config('shopee.partner_id');
        $shopId = config('shopee.shop_id');
        $partnerKey = config('shopee.partner_key');

        $endpoint = '/api/v2/logistics/download_shipping_document';
        $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
        $sign = hash_hmac('sha256', $base, $partnerKey);

        $body = [
            'shipping_document_type' => 'NORMAL_AIR_WAYBILL',
            'order_list' => [
                [
                    'order_sn' => $id,
                    'package_number' => '',
                ],
            ],
        ];

        $path = $endpoint.'?'.http_build_query([
            'partner_id' => $partnerId,
            'timestamp' => $timestamp,
            'sign' => $sign,
            'shop_id' => $shopId,
            'access_token' => $accessToken,
        ]);

        $response = Http::baseUrl(config('shopee.base_url'))->post($path, $body);

        $contentType = $response->header('Content-Type');

        if (str_contains($contentType, 'application/json')) {
            $json = $response->json();
            $message = $json['message'] ?? 'Failed to download waybill';

            return redirect()->back()->with('error', $message);
        }

        return response($response->body(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"waybill-{$id}.pdf\"",
        ]);
    }
}
