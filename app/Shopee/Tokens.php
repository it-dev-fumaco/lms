<?php

declare(strict_types=1);

namespace App\Shopee;

use App\Http\Integrations\Shopee\Requests\GetAccessTokenRequest;
use App\Http\Integrations\Shopee\Requests\RefreshAccessTokenRequest;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\Settings;
use Illuminate\Support\Facades\DB;

class Tokens
{
    private ?string $accessToken;

    private ?string $refreshToken;

    public function __construct(
        private ShopeeConnector $shopee = new ShopeeConnector
    ) {}

    public function accessToken()
    {
        return $this->accessToken ??= DB::connection('local')
            ->table('tabLMS API Settings')
            ->where('key', 'shopee:access-token')
            ->value('value');
    }

    public function refreshToken()
    {
        return $this->refreshToken ??= DB::connection('local')
            ->table('tabLMS API Settings')
            ->where('key', 'shopee:refresh-token')
            ->value('value');
    }

    public function get()
    {
        $response = $this->shopee->send(
            new GetAccessTokenRequest(
                Facades\AuthorizationCode::value()
            )
        );

        Settings::updateOrCreate([
            'key' => 'shopee:access-token',
        ], [
            'value' => $response->json('access_token'),
        ]);

        Settings::updateOrCreate([
            'key' => 'shopee:refresh-token',
        ], [
            'value' => $response->json('refresh_token'),
        ]);
    }

    public function refresh()
    {
        $response = $this->shopee->send(
            new RefreshAccessTokenRequest(
                $this->refreshToken(),
            )
        );

        Settings::updateOrCreate([
            'key' => 'shopee:access-token',
        ], [
            'value' => $response->json('access_token'),
        ]);

        Settings::updateOrCreate([
            'key' => 'shopee:refresh-token',
        ], [
            'value' => $response->json('refresh_token'),
        ]);
    }
}
