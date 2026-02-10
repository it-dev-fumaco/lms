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

        $result = $this->shippingDocument->download($order);

        if (! $result['success']) {
            dd($result);
            return redirect()->back()->with('error', $result['message']);
        }

        return response($result['content'], 200, [
            'Content-Type' => $result['content_type'],
            'Content-Disposition' => "inline; filename=\"{$result['filename']}\"",
        ]);
    }
}
