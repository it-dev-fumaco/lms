<?php

declare(strict_types=1);

namespace App\Http\Integrations\Shopee\Requests;

use App\Shopee\Enums\OrderStatus;
use DateTimeInterface;
use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetOrderList extends Request
{
    protected Method $method = Method::GET;

    private int $timestamp;

    public function __construct(
        private string $accessToken,
        private OrderStatus $status,
        private DateTimeInterface $from,
        private DateTimeInterface $to,
        private string $cursor = '',
        private int $pageSize = 20,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/api/v2/order/get_order_list';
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
            'partner_id' => config('shopee.partner_id'),
            'shop_id' => config('shopee.shop_id'),
            'timestamp' => $this->timestamp(),
            'sign' => $this->signature(),
            'access_token' => $this->accessToken,
            'time_range_field' => 'create_time',
            'time_from' => $this->from->timestamp,
            'time_to' => $this->to->timestamp,
            // 'time_from' => 1757498669,
            // 'time_to' => 1758017071,
            'page_size' => $this->pageSize,
            'cursor' => $this->cursor,
            'order_status' => $this->status->value,
        ];
    }
}
