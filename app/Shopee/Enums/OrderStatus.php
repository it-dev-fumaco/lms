<?php

declare(strict_types=1);

namespace App\Shopee\Enums;

/**
 * @see https://open.shopee.com/documents/v2/v2.order.get_order_list?module=94&type=1
 */
enum OrderStatus: string
{
    case Unpaid = 'UNPAID';

    case ReadyToShip = 'READY_TO_SHIP';

    case Processed = 'PROCESSED';

    case Shipped = 'SHIPPED';

    case Completed = 'COMPLETED';

    case InCancel = 'IN_CANCEL';

    case Cancelled = 'CANCELLED';

    case InvoicePending = 'INVOICE_PENDING';
}
