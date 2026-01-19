<?php

declare(strict_types=1);

namespace App\Listeners\Shopee;

use App\Events\Shopee\OrderShipped;
use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument;
use Illuminate\Contracts\Queue\ShouldQueue;

class CreateShippingDocument implements ShouldQueue
{
    public function __construct(
        private Orders $orders,
        private ShippingDocument $shippingDocument,
    ) {}

    public function handle(OrderShipped $event): void
    {
        $order = $this->orders->findById($event->orderSn);

        $this->shippingDocument->create($order);
    }
}
