<?php

declare(strict_types=1);

namespace App\Shopee\Data;

use App\Shopee\Enums\OrderStatus;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapOutputName(SnakeCaseMapper::class)]
class OrderData extends Data
{
    public function __construct(
        public string $orderSn,
        public int $buyerUserId,
        public string $buyerUsername,
        public ?OrderStatus $orderStatus,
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
        public ?string $waybillStatus = null,
    ) {}

    public static function fromArray(array $order, ?OrderStatus $status = null, ?string $waybillStatus = null): self
    {
        return new self(
            orderSn: $order['order_sn'],
            buyerUserId: $order['buyer_user_id'],
            buyerUsername: $order['buyer_username'],
            orderStatus: $status ?? OrderStatus::tryFrom($order['order_status']),
            paymentMethod: $order['payment_method'],
            note: $order['note'],
            messageToSeller: $order['message_to_seller'],
            shippingCarrier: $order['shipping_carrier'],
            daysToShip: $order['days_to_ship'],
            shipByDate: $order['ship_by_date'],
            totalAmount: $order['total_amount'],
            items: array_map(fn ($attrs) => OrderItemData::fromArray($attrs), $order['item_list']),
            createTime: Date::createFromTimestamp($order['create_time'] ?? null),
            updateTime: Date::createFromTimestamp($order['update_time'] ?? null),
            waybillStatus: $waybillStatus,
        );
    }
}
