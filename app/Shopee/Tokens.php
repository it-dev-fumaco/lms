<?php

declare(strict_types=1);

namespace App\Shopee;

use App\Contexts\Facades\Settings;
use App\Http\Integrations\Shopee\Requests\GetAccessTokenRequest;
use App\Http\Integrations\Shopee\Requests\RefreshAccessTokenRequest;
use App\Http\Integrations\Shopee\ShopeeConnector;

class Tokens
{
    private ?string $accessToken;

    private ?string $refreshToken;

    public function __construct(
        private ShopeeConnector $shopee = new ShopeeConnector
    ) {}

    public function accessToken()
    {
        return Settings::get('shopee:access-token');
    }

    public function refreshToken()
    {
        return Settings::get('shopee:refresh-token');
    }

    public function get()
    {
        $response = $this->shopee->send(
            new GetAccessTokenRequest(
                Facades\AuthorizationCode::value()
            )
        );

        Settings::set('shopee:access-token', $response->json('access_token'));

        Settings::set('shopee:refresh-token', $response->json('refresh_token'));
    }

    public function refresh()
    {
        $response = $this->shopee->send(
            new RefreshAccessTokenRequest(
                $this->refreshToken(),
            )
        );

        Settings::set('shopee:access-token', $response->json('access_token'));

        Settings::set('shopee:refresh-token', $response->json('refresh_token'));
    }
}
