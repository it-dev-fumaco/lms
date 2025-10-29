<?php

declare(strict_types=1);

namespace App\Shopee;

use App\Http\Integrations\Shopee\Requests\GetAccessTokenRequest;
use App\Http\Integrations\Shopee\Requests\RefreshAccessTokenRequest;
use App\Http\Integrations\ShopeeConnector\ShopeeConnector;
use App\Models\Settings;
use Illuminate\Support\Facades\App;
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
            ->table('settings')
            ->where('key', 'shopee:access-token')
            ->value('value');
    }

    public function refreshToken()
    {
        return $this->refreshToken ??= DB::connection('local')
            ->table('settings')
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

        // array:10 [
        //   "refresh_token" => "715769616c7171716b78647455544a71"
        //   "access_token" => "56776d636571634c554d5577747a784a"
        //   "expire_in" => 14226
        //   "request_id" => "e3e3e7f3424f36a748a6144f9c946901"
        //   "merchant_id_list" => []
        //   "shop_id_list" => array:1 [
        //     0 => 225708629
        //   ]
        //   "supplier_id_list" => []
        //   "user_id_list" => []
        //   "error" => ""
        //   "message" => ""
        // ] // app/Console/Commands/ShopeeFetchAccessTokenCommand.php:28
        //

        if ($response->json('error')) {
            throw new \Exception($response->json('message'));
        }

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

        // array:8 [
        //     "partner_id" => 1186930
        //     "refresh_token" => "eyJhbGciOiJIUzI1NiJ9.CPK4SBABGNWU0GsgAijmnYnIBjCU0_mTBzgBQAE.eYAVfEaN2ONRi9jMZx9qSFPIAL7LNtropZnz_yzj76I"
        //     "access_token" => "eyJhbGciOiJIUzI1NiJ9.CPK4SBABGNWU0GsgASjmnYnIBjDh7eieDzgBQAE.wyPYV_cszZstkVLdlbkUCGzU3OamP6Jo-ucaZ8OieNU"
        //     "expire_in" => 14400
        //     "request_id" => "e3e3e7f3424f7867cf11769fb3e88601"
        //     "error" => ""
        //     "message" => ""
        //     "shop_id" => 225708629
        // ] // app/Console/Commands/ShopeeRefreshAccessTokenCommand.php:52

        if ($response->json('error')) {
            throw new \Exception($response->json('message'));
        }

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
