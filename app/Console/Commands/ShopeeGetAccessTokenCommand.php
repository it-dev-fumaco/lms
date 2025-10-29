<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Integrations\Shopee\Requests\GetAccessTokenRequest;
use App\Http\Integrations\ShopeeConnector\ShopeeConnector;
use App\Models\Settings;
use App\Shopee\Tokens;
use Illuminate\Console\Command;

class ShopeeGetAccessTokenCommand extends Command
{
    protected $signature = 'shopee:access-token:get';

    protected $description = 'Command description';

    public function handle(Tokens $tokens)
    {
        $shopee = new ShopeeConnector;

        $response = $shopee->send(
            new GetAccessTokenRequest($tokens->shopAuthorization())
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
