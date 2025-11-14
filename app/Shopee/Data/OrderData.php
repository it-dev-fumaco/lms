<?php

declare(strict_types=1);

namespace App\Shopee\Data;

use App\Shopee\Enums\OrderStatus;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Livewire\Wireable;
use Spatie\LaravelData\Concerns\WireableData;
use Spatie\LaravelData\Data;

class OrderData extends Data implements Wireable
{
    use WireableData;

    public function __construct(
        public string $orderSn,
        public int $buyerUserId,
        public string $buyerUsername,
        public OrderStatus $orderStatus,
        public string $paymentMethod,
        public string $note,
        public string $messageToSeller,
        public string $shippingCarrier,
        public int $daysToShip,
        public int $shipByDate,
        public int $totalAmount,
        /** @var OrderItemData[] */
        public array $items,
        public DateTimeInterface $createTime,
        public DateTimeInterface $updateTime,
    ) {}

    public static function fromArray(array $order): self
    {
        $order = collect($order)->mapWithKeys(fn ($value, $key) => [
            Str::snake($key) => $value,
        ])->toArray();

        return new self(
            orderSn: $order['order_sn'],
            buyerUserId: $order['buyer_user_id'],
            buyerUsername: $order['buyer_username'],
            orderStatus: OrderStatus::tryFrom($order['order_status']),
            paymentMethod: $order['payment_method'],
            note: $order['note'],
            messageToSeller: $order['message_to_seller'],
            shippingCarrier: $order['shipping_carrier'],
            daysToShip: $order['days_to_ship'],
            shipByDate: $order['ship_by_date'],
            totalAmount: $order['total_amount'],
            items: array_map(fn ($attrs) => OrderItemData::fromArray($attrs), $order['item_list'] ?? $order['items']),
            createTime: Date::createFromTimestamp($order['create_time'] ?? null),
            updateTime: Date::createFromTimestamp($order['update_time'] ?? null),
        );
    }
}
