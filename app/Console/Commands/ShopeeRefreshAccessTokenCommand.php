<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Integrations\Shopee\Requests\RefreshAccessTokenRequest;
use App\Http\Integrations\ShopeeConnector\ShopeeConnector;
use App\Models\Settings;
use Illuminate\Console\Command;

class ShopeeRefreshAccessTokenCommand extends Command
{
    protected $signature = 'shopee:access-token:refresh';

    protected $description = 'Command description';

    public function handle()
    {
        $authorizationCode = Settings::query()
            ->where('key', 'shopee:shop-authorization-code')
            ->firstOrFail();

        $refreshToken = Settings::query()
            ->where('key', 'shopee:refresh-token')
            ->firstOrFail();

        $shopee = new ShopeeConnector;

        $response = $shopee->send(
            new RefreshAccessTokenRequest(
                $authorizationCode->value,
                $refreshToken->value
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
