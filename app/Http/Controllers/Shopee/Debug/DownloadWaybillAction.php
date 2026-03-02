<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Debug;

use App\Models\ShippingDocument\ShippingDocumentType;
use App\Shopee\Orders;
use App\Shopee\Services\ShippingDocument;
use Illuminate\Http\Request;

class DownloadWaybillAction
{
    public function __invoke(Request $request, string $order, Orders $orders, ShippingDocument $shippingDocument)
    {
        abort_unless(session('is_developer'), 403);

        $type = $request->input('type')
            ? ShippingDocumentType::from($request->input('type'))
            : null;

        $raw = $orders->findById($order);

        return response()->json($shippingDocument->download($raw, $type));
    }
}
