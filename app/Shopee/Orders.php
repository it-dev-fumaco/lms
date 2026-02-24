<?php

declare(strict_types=1);

namespace App\Shopee;

use App\Http\Integrations\Shopee\Requests\GetOrderDetail;
use App\Http\Integrations\Shopee\Requests\GetOrderList;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\OrderStatusChange;
use App\Models\ShippingDocument;
use App\Shopee\Data\OrderData;
use App\Shopee\Enums\OrderStatus;
use App\Shopee\Facades\Tokens;
use DateTimeInterface;
use Illuminate\Support\Collection;

class Orders
{
    public function __construct(
        private ShopeeConnector $shopee = new ShopeeConnector,
    ) {}

    public function all(OrderStatus $status, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null, string $cursor = '')
    {
        $result = match ($status) {
            OrderStatus::ReadyToShip => $this->readyToShip($from, $to, $cursor),
            OrderStatus::Confirmed => $this->confirmed($from, $to, $cursor),
            default => $this->allWithoutCustomLogic($status, $from, $to, $cursor),
        };

        $orders = array_map(fn ($order) => match ($status) {
            OrderStatus::Confirmed => OrderData::fromArray($order, OrderStatus::Confirmed),
            // OrderStatus::Processed => OrderData::fromArray($order, OrderStatus::Processed),
            default => OrderData::fromArray($order),
        }, $result['orders']);

        if (in_array($status, [OrderStatus::Shipped, OrderStatus::Completed])) {
            $this->appendWaybillStatus($orders);
        }

        return [
            'orders' => $orders,
            'more' => $result['more'],
            'next_cursor' => $result['next_cursor'],
        ];
    }

    private function readyToShip(?DateTimeInterface $from = null, ?DateTimeInterface $to = null, string $cursor = '')
    {
        $confirmedOrders = OrderStatusChange::query()
            ->where('provider', 'shopee')
            ->get();

        $response = $this->shopee->send(
            new GetOrderList(
                Tokens::accessToken(),
                OrderStatus::ReadyToShip,
                $from,
                $to,
                $cursor,
            )
        );

        $ids = Collection::make($response->json('response.order_list'))
            ->pluck('order_sn')
            ->reject(fn ($id) => $confirmedOrders->contains('order_number', $id));

        if ($ids->isEmpty()) {
            return [
                'orders' => [],
                'more' => $response->json('response.more', false),
                'next_cursor' => $response->json('response.next_cursor', ''),
            ];
        }

        return [
            'orders' => $this->shopee->send(
                new GetOrderDetail(
                    Tokens::accessToken(),
                    $ids->toArray(),
                )
            )->json('response.order_list'),
            'more' => $response->json('response.more', false),
            'next_cursor' => $response->json('response.next_cursor', ''),
        ];
    }

    private function confirmed(?DateTimeInterface $from = null, ?DateTimeInterface $to = null, string $cursor = '')
    {
        $response = $this->shopee->send(
            new GetOrderList(
                Tokens::accessToken(),
                OrderStatus::ReadyToShip,
                $from,
                $to,
                $cursor,
            )
        );

        $orderNumbers = Collection::make($response->json('response.order_list'))
            ->pluck('order_sn');

        $pagination = [
            'more' => $response->json('response.more', false),
            'next_cursor' => $response->json('response.next_cursor', ''),
        ];

        if ($orderNumbers->isEmpty()) {
            return ['orders' => [], ...$pagination];
        }

        $ids = OrderStatusChange::query()
            ->where('provider', 'shopee')
            ->whereIn('order_number', $orderNumbers)
            ->latest()
            ->get()
            ->unique('order_number')
            ->where('status', 'confirmed')
            ->pluck('order_number');

        if ($ids->isEmpty()) {
            return ['orders' => [], ...$pagination];
        }

        return [
            'orders' => $this->shopee->send(
                new GetOrderDetail(
                    Tokens::accessToken(),
                    $ids->toArray(),
                )
            )->json('response.order_list'),
            ...$pagination,
        ];
    }

    private function appendWaybillStatus(array &$orders): void
    {
        $orderSns = collect($orders)->map(fn ($o) => $o->orderSn);

        $waybillOrderSns = ShippingDocument::query()
            ->where('provider', 'shopee')
            ->whereIn('order_sn', $orderSns->toArray())
            ->whereNotNull('file_path')
            ->pluck('order_sn')
            ->flip();

        foreach ($orders as $order) {
            $order->hasWaybill = $waybillOrderSns->has($order->orderSn);
        }
    }

    private function allWithoutCustomLogic(OrderStatus $status, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null, string $cursor = '')
    {
        $response = $this->shopee->send(
            new GetOrderList(
                Tokens::accessToken(),
                $status,
                $from,
                $to,
                $cursor,
            )
        );

        $ids = Collection::make($response->json('response.order_list'))
            ->pluck('order_sn');

        $pagination = [
            'more' => $response->json('response.more', false),
            'next_cursor' => $response->json('response.next_cursor', ''),
        ];

        if ($ids->isEmpty()) {
            return ['orders' => [], ...$pagination];
        }

        return [
            'orders' => $this->shopee->send(
                new GetOrderDetail(
                    Tokens::accessToken(),
                    $ids->toArray(),
                )
            )->json('response.order_list'),
            ...$pagination,
        ];
    }

    public function count(OrderStatus $status, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null): int
    {
        return match ($status) {
            OrderStatus::ReadyToShip => $this->countReadyToShip($from, $to),
            OrderStatus::Confirmed => $this->countConfirmed($from, $to),
            default => $this->countByStatus($status, $from, $to),
        };
    }

    private function countReadyToShip(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): int
    {
        $confirmedOrders = OrderStatusChange::query()
            ->where('provider', 'shopee')
            ->get();

        return Collection::make(
            $this->shopee->send(
                new GetOrderList(
                    Tokens::accessToken(),
                    OrderStatus::ReadyToShip,
                    $from,
                    $to,
                )
            )->json('response.order_list')
        )->pluck('order_sn')
            ->reject(fn ($id) => $confirmedOrders->contains('order_number', $id))
            ->count();
    }

    private function countConfirmed(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): int
    {
        $orderNumbers = Collection::make(
            $this->shopee->send(
                new GetOrderList(
                    Tokens::accessToken(),
                    OrderStatus::ReadyToShip,
                    $from,
                    $to,
                )
            )->json('response.order_list')
        )->pluck('order_sn');

        if ($orderNumbers->isEmpty()) {
            return 0;
        }

        return OrderStatusChange::query()
            ->where('provider', 'shopee')
            ->whereIn('order_number', $orderNumbers)
            ->latest()
            ->get()
            ->unique('order_number')
            ->where('status', 'confirmed')
            ->count();
    }

    private function countByStatus(OrderStatus $status, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null): int
    {
        return Collection::make(
            $this->shopee->send(
                new GetOrderList(
                    Tokens::accessToken(),
                    $status,
                    $from,
                    $to,
                )
            )->json('response.order_list')
        )->count();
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
