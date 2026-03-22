<?php

declare(strict_types=1);

namespace App\Http\Integrations\Shopee\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class GetMassShippingParameter extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    private int $timestamp;

    public function __construct(
        private string $accessToken,
        private array $packageList,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/api/v2/logistics/get_mass_shipping_parameter';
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
        return [
            'partner_id' => config('shopee.partner_id'),
            'shop_id' => config('shopee.shop_id'),
            'timestamp' => $this->timestamp(),
            'sign' => $this->signature(),
            'access_token' => $this->accessToken,
        ];
    }

    protected function defaultBody(): array
    {
        return [
            'package_list' => $this->packageList,
        ];
    }
}
