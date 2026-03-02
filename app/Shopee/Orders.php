<?php

declare(strict_types=1);

namespace App\Shopee;

use App\Http\Integrations\Shopee\Requests\GetOrderDetail;
use App\Http\Integrations\Shopee\Requests\GetOrderList;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\OrderStatusChange;
use App\Shopee\Data\OrderData;
use App\Shopee\Enums\OrderStatus;
use App\Shopee\Facades\Tokens;
use DateTimeInterface;
use App\Shopee\Services\ShippingDocument;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Orders
{
    public function __construct(
        private ShopeeConnector $shopee = new ShopeeConnector,
        private ShippingDocument $shippingDocument = new ShippingDocument,
    ) {}

    public function all(OrderStatus $status, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null, string $cursor = '')
    {
        $result = match ($status) {
            OrderStatus::ReadyToShip => $this->readyToShip($from, $to, $cursor),
            OrderStatus::Confirmed => $this->confirmed($from, $to, $cursor),
            default => $this->allWithoutCustomLogic($status, $from, $to, $cursor),
        };

        $waybillStatuses = in_array($status, [OrderStatus::Shipped, OrderStatus::Completed]) && ! empty($result['orders'])
            ? $this->shippingDocument->getBulkStatus($result['orders'])
            : [];

        $orders = array_map(fn ($order) => match ($status) {
            OrderStatus::Confirmed => OrderData::fromArray($order, OrderStatus::Confirmed),
            default => OrderData::fromArray($order, waybillStatus: $waybillStatuses[$order['order_sn']] ?? null),
        }, $result['orders']);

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

        info('shopee:ready-to-ship:order-list', [
            'response' => $response->json(),
        ]);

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

        $orders = $ids->chunk(50)->flatMap(fn ($chunk) => $this->shopee->send(
            new GetOrderDetail(
                Tokens::accessToken(),
                $chunk->values()->toArray(),
            )
        )->json('response.order_list', []))->all();

        return [
            'orders' => $orders,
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

        $orders = $ids->chunk(50)->flatMap(fn ($chunk) => $this->shopee->send(
            new GetOrderDetail(
                Tokens::accessToken(),
                $chunk->values()->toArray(),
            )
        )->json('response.order_list', []))->all();

        return [
            'orders' => $orders,
            ...$pagination,
        ];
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

        info('shopee:order-list', [
            'status' => $status->value,
            'response' => $response->json(),
        ]);

        $ids = Collection::make($response->json('response.order_list'))
            ->pluck('order_sn');

        $pagination = [
            'more' => $response->json('response.more', false),
            'next_cursor' => $response->json('response.next_cursor', ''),
        ];

        if ($ids->isEmpty()) {
            return ['orders' => [], ...$pagination];
        }

        $orders = $ids->chunk(50)->flatMap(fn ($chunk) => $this->shopee->send(
            new GetOrderDetail(
                Tokens::accessToken(),
                $chunk->values()->toArray(),
            )
        )->json('response.order_list', []))->all();

        return [
            'orders' => $orders,
            ...$pagination,
        ];
    }

    public function count(OrderStatus $status, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null): int
    {
        return Cache::remember(
            "shopee:order-count:{$status->value}",
            now()->addHour(),
            fn () => match ($status) {
                OrderStatus::ReadyToShip => $this->countReadyToShip($from, $to),
                OrderStatus::Confirmed => $this->countConfirmed($from, $to),
                default => $this->countByStatus($status, $from, $to),
            },
        );
    }

    public static function clearCountCache(): void
    {
        foreach (OrderStatus::cases() as $status) {
            Cache::forget("shopee:order-count:{$status->value}");
        }
    }

    private function countReadyToShip(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): int
    {
        $confirmedOrders = OrderStatusChange::query()
            ->where('provider', 'shopee')
            ->get();

        return $this->fetchAllOrderSns(OrderStatus::ReadyToShip, $from, $to)
            ->reject(fn ($id) => $confirmedOrders->contains('order_number', $id))
            ->count();
    }

    private function countConfirmed(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): int
    {
        $orderNumbers = $this->fetchAllOrderSns(OrderStatus::ReadyToShip, $from, $to);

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
        return $this->fetchAllOrderSns($status, $from, $to)->count();
    }

    public function fetchAllOrderSns(OrderStatus $status, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Collection
    {
        $allSns = Collection::make();
        $cursor = '';

        do {
            $response = $this->shopee->send(
                new GetOrderList(
                    Tokens::accessToken(),
                    $status,
                    $from,
                    $to,
                    $cursor,
                    pageSize: 100,
                )
            );

            $orderSns = Collection::make($response->json('response.order_list'))
                ->pluck('order_sn');

            $allSns = $allSns->merge($orderSns);

            $more = $response->json('response.more', false);
            $cursor = $response->json('response.next_cursor', '');
        } while ($more);

        return $allSns;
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

    /**
     * Fetch full order details for multiple order SNs.
     *
     * @param  string[]  $ids
     * @return array[]  Raw order arrays keyed by order_sn
     */
    public function findByIds(array $ids): array
    {
        return Collection::make($ids)
            ->chunk(50)
            ->flatMap(fn ($chunk) => $this->shopee->send(
                new GetOrderDetail(
                    Tokens::accessToken(),
                    $chunk->values()->toArray(),
                )
            )->json('response.order_list', []))
            ->keyBy('order_sn')
            ->all();
    }
}
