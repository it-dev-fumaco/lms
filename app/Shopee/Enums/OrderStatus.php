<?php

declare(strict_types=1);

namespace App\Shopee\Enums;

use Illuminate\Support\Str;

/**
 * @see https://open.shopee.com/documents/v2/v2.order.get_order_list?module=94&type=1
 */
enum OrderStatus: string
{
    case Unpaid = 'UNPAID';

    case ReadyToShip = 'READY_TO_SHIP';

    /**
     * This status doesn't exist in Shopee. This is our internal state that indicates that
     * the order has been added inside ERPNExt.
     */
    case Confirmed = 'CONFIRMED';

    case Processed = 'PROCESSED';

    case Shipped = 'SHIPPED';

    case Completed = 'COMPLETED';

    case InCancel = 'IN_CANCEL';

    case Cancelled = 'CANCELLED';

    case InvoicePending = 'INVOICE_PENDING';

    public static function tryFromQuery(string $query): self
    {
        return self::tryFrom(
            Str::of($query)->replace('-', '_')->upper()->toString(),
        );
    }

    public function query()
    {
        return Str::kebab($this->name);
    }
}
