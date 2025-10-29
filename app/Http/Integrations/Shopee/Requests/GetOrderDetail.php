<?php

declare(strict_types=1);

namespace App\Http\Integrations\Shopee\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetOrderDetail extends Request
{
    protected Method $method = Method::GET;

    private int $timestamp;

    public function __construct(
        private string $accessToken,
        private array $orderSns,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/api/v2/order/get_order_detail';
    }

    private function timestamp(): int
    {
        return $this->timestamp ??= time();
    }

    private function signature(): string
    {
        $base = sprintf(
            '%s%s%s%s%s',
            config('shopee.partner_id'),
            $this->resolveEndpoint(),
            $this->timestamp(),
            $this->accessToken,
            config('shopee.shop_id')
        );

        $sign = hash_hmac('sha256', $base, config('shopee.partner_key'));

        return $sign;
    }

    public function defaultQuery(): array
    {
        return [
            'order_sn_list' => implode(',', $this->orderSns),
            'partner_id' => config('shopee.partner_id'),
            'shop_id' => config('shopee.shop_id'),
            'timestamp' => time(),
            'sign' => $this->signature(),
            'access_token' => $this->accessToken,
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
        ];
    }
}
