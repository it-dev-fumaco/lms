<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderWaybill;

use App\Models\ShippingDocument as ShippingDocumentModel;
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
        info('GET /shopee/orders/{order}/waybill', ['order' => $id]);

        $order = $this->orders->findById($id);

        $local = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->where('order_sn', $id)
            ->first();

        if (! $local) {
            $this->shippingDocument->create($order);

            dd('Waybill is being generated. Please wait and try again.');

            return redirect()->back()->with('error', 'Waybill is being generated. Please wait and try again 1.');
        }

        if ($local->status !== 'ready') {
            $status = $this->shippingDocument->getStatus($order);


            if ($status['status'] !== 'READY') {
                dd('Waybill is being generated. Please wait and try again 2.');

                return redirect()->back()->with('error', 'Waybill is still processing. Please wait and try again.');
            }
        }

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
