<?php

declare(strict_types=1);

namespace App\Shopee;

use App\Http\Integrations\Shopee\Requests\GetOrderDetail;
use App\Http\Integrations\Shopee\Requests\GetOrderList;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Shopee\Facades\Tokens;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;

class Orders
{
    public function __construct(
        private ShopeeConnector $shopee = new ShopeeConnector,
    ) {}

    public function all()
    {
        $ids = Arr::pluck(
            $this->shopee->send(
                new GetOrderList(
                    Tokens::accessToken(),
                    Date::now()->subDays(14)->startOfDay(),
                    Date::now()->today()
                )
            )->json('response.order_list'),
            'order_sn'
        );

        return $this->shopee->send(
            new GetOrderDetail(Tokens::accessToken(), $ids)
        )->json('response.order_list');
    }

    public function findById(string $id)
    {
        $response = $this->shopee->send(
            new GetOrderDetail(Tokens::accessToken(), [$id])
        )->json('response.order_list');

        if (count($response) === 0) {
            throw new \Exception('Order not found');
        }

        return $response[0];
    }
}
