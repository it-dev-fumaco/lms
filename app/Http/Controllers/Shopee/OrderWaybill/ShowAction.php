<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderWaybill;

use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument;

class ShowAction
{
    public function __construct(
        private Orders $orders,
        private ShippingDocument $shippingDocument,
    ) {}

    public function __invoke(string $id)
    {
        $order = $this->orders->findById($id);

        $this->shippingDocument->create($order);

        $result = $this->shippingDocument->download($id);

        if (! $result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return response($result['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$result['filename']}\"",
        ]);
    }
}
