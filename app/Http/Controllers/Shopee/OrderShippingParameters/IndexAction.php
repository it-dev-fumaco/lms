<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderShippingParameters;

use Illuminate\Support\Facades\Http;

class IndexAction
{
    public function __invoke(string $id)
    {
        info('GET /shopee/orders/{order}/shipping-parameters', ['order' => $id]);

        try {
            $accessToken = \App\Shopee\Facades\Tokens::accessToken();
            $timestamp = time();

            $partnerId = config('shopee.partner_id');
            $shopId = config('shopee.shop_id');
            $partnerKey = config('shopee.partner_key');

            $endpoint = '/api/v2/logistics/get_shipping_parameter';
            $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
            $sign = hash_hmac('sha256', $base, $partnerKey);

            $response = Http::throw()
                ->baseUrl(config('shopee.base_url'))
                ->get($endpoint, [
                    'order_sn' => $id,
                    'partner_id' => $partnerId,
                    'timestamp' => $timestamp,
                    'sign' => $sign,
                    'shop_id' => $shopId,
                    'access_token' => $accessToken,
                ])
                ->json('response');

            return $response;
        } catch (\Throwable $th) {
            return response()->json([
                'error' => $th->getMessage(),
            ], 500);
        }
    }
}
