<?php

declare(strict_types=1);

namespace App\Http\Integrations\Shopee\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetTrackingNumber extends Request
{
    protected Method $method = Method::GET;

    private int $timestamp;

    public function __construct(
        private string $accessToken,
        private string $orderSn,
        private ?string $packageNumber = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/api/v2/logistics/get_tracking_number';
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

        return hash_hmac('sha256', $base, config('shopee.partner_key'));
    }

    public function defaultQuery(): array
    {
        $query = [
            'partner_id' => config('shopee.partner_id'),
            'shop_id' => config('shopee.shop_id'),
            'timestamp' => $this->timestamp(),
            'sign' => $this->signature(),
            'access_token' => $this->accessToken,
            'order_sn' => $this->orderSn,
        ];

        if ($this->packageNumber) {
            $query['package_number'] = $this->packageNumber;
        }

        return $query;
    }
}
