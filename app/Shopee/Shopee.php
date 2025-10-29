<?php

declare(strict_types=1);

namespace App\Shopee;

use Illuminate\Support\Facades\Http;

class Shopee
{
    private const ShopAuthorizationCode = '6f6c7371636e5776776e624d496b7572';

    private const AccessToken = '7454666e4c42484f51626d694c685279';

    private const RefreshToken = '52766d74415463516c4a624e6f755543';

    public function refreshAccessToken()
    {
        $partnerId = config('shopee.partner_id');
        $partnerSecret = config('shopee.partner_key');
        $now = time();
        $shopId = config('shopee.shop_id');
        $path = '/api/v2/auth/access_token/get';
        $code = '4350514d624a464b6d6d707955466a6c';

    }

    public function getOrders()
    {
        $partnerId = config('shopee.partner_id');
        $partnerSecret = config('shopee.partner_key');
        $shopId = config('shopee.shop_id');
        // $accessToken = '756b797854784c5462785a574f454c4f';
        $now = time();
        $path = '/api/v2/order/get_order_list';

        $base = sprintf('%s%s%s%s%s', $partnerId, $path, $now, self::AccessToken, $shopId);
        $sign = hash_hmac('sha256', $base, $partnerSecret);

        $ids = Http::throw()->baseUrl(
            config('shopee.base_url')
        )->get($path, [
            'partner_id' => $partnerId,
            'shop_id' => $shopId,
            'timestamp' => $now,
            'sign' => $sign,
            'access_token' => self::AccessToken,
            'time_range_field' => 'create_time',
            'time_from' => now()->subDays(14)->startOfDay()->timestamp,
            'time_to' => now()->endOfDay()->timestamp,
            'page_size' => 20,
            'order_status' => 'READY_TO_SHIP',
        ])->json('response.order_list.*.order_sn');

        return $this->getDetailedOrdersList($ids);
    }

    public function getDetailedOrdersList(array $ids)
    {
        $partnerId = config('shopee.partner_id');
        $partnerSecret = config('shopee.partner_key');
        $shopId = config('shopee.shop_id');
        // $accessToken = '756b797854784c5462785a574f454c4f';
        $now = time();
        $path = '/api/v2/order/get_order_detail';

        $base = sprintf('%s%s%s%s%s', $partnerId, $path, $now, self::AccessToken, $shopId);
        $sign = hash_hmac(
            'sha256',
            sprintf('%s%s%s%s%s', $partnerId, $path, $now, self::AccessToken, $shopId),
            config('shopee.partner_key')
        );

        return Http::throw()->baseUrl(
            config('shopee.base_url')
        )->get($path, [
            'order_sn_list' => implode(',', $ids),
            'partner_id' => $partnerId,
            'shop_id' => $shopId,
            'timestamp' => $now,
            'sign' => $sign,
            'access_token' => self::AccessToken,
            'response_optional_fields' => implode(',', [
                'buyer_user_id',
                'buyer_username',
                'estimated_shipping_fee',
                'recipient_address',
                'actual_shipping_fee ',
                'goods_to_declare',
                'note',
                'note_update_time',
                'item_list',
                'pay_time',
                'dropshipper',
                'dropshipper_phone',
                'split_up',
                'buyer_cancel_reason',
                'cancel_by',
                'cancel_reason',
                'actual_shipping_fee_confirmed',
                'buyer_cpf_id',
                'fulfillment_flag',
                'pickup_done_time',
                'package_list',
                'shipping_carrier',
                'payment_method',
                'total_amount',
                'buyer_username',
                'invoice_data',
                'order_chargeable_weight_gram',
                'return_request_due_date',
                'edt',
                'payment_info',
            ]),
        ])->json('response.order_list');
    }
}
