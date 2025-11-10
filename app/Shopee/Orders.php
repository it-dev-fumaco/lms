<?php

declare(strict_types=1);

namespace App\Shopee;

use App\Http\Integrations\Shopee\Requests\GetOrderDetail;
use App\Http\Integrations\Shopee\Requests\GetOrderList;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Shopee\Data\OrderData;
use App\Shopee\Enums\OrderStatus;
use App\Shopee\Facades\Tokens;
use DateTimeInterface;
use Illuminate\Support\Arr;

class Orders
{
    public function __construct(
        private ShopeeConnector $shopee = new ShopeeConnector,
    ) {}

    public function all(OrderStatus $status, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null)
    {
        $ids = Arr::pluck(
            $this->shopee->send(
                new GetOrderList(
                    Tokens::accessToken(),
                    $status,
                    $from,
                    $to,
                )
            )->json('response.order_list'),
            'order_sn'
        );

        if (empty($ids)) {
            return [];
        }

        return array_map(
            fn ($attrs) => OrderData::fromArray($attrs),
            $this->shopee->send(new GetOrderDetail(Tokens::accessToken(), $ids))->json('response.order_list')
        );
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
