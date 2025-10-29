<?php

declare(strict_types=1);

namespace App\Http\Integrations\Shopee\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class RefreshAccessTokenRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    private int $timestamp;

    public function __construct(
        // private string $authorizationCode,
        private string $refreshToken,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/api/v2/auth/access_token/get';
    }

    public function defaultBody(): array
    {
        return [
            'refresh_token' => $this->refreshToken,
            // 'code' => $this->authorizationCode,
            'shop_id' => (int) config('shopee.shop_id'),
            'partner_id' => (int) config('shopee.partner_id'),
            // 'partner_id' => (int) config('shopee.partner_id'),
            // 'timestamp' => time(),
            // 'sign' => $this->signature(),
            // 'code' => $this->authorizationCode,
        ];
    }

    public function defaultQuery(): array
    {
        return [
            'partner_id' => config('shopee.partner_id'),
            'timestamp' => time(),
            'sign' => $this->signature(),
            // 'code' => $this->authorizationCode,
        ];
    }

    private function timestamp(): int
    {
        return $this->timestamp ??= time();
    }

    private function signature(): string
    {
        $base = sprintf(
            '%s%s%s',
            config('shopee.partner_id'),
            $this->resolveEndpoint(),
            $this->timestamp()
        );

        $sign = hash_hmac('sha256', $base, config('shopee.partner_key'));

        return $sign;
    }
}
