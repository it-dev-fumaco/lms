<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderShippingDocumentStatus;

use App\Models\ShippingDocument;

class ShowAction
{
    public function __invoke(string $order)
    {
        $doc = ShippingDocument::query()
            ->where('provider', 'shopee')
            ->where('order_sn', $order)
            ->first();

        if (! $doc) {
            return response()->json([
                'status' => 'PENDING',
                'error' => null,
                'message' => 'No shipping document record. Will be created on next sync.',
            ]);
        }

        if ($doc->file_path) {
            return response()->json([
                'status' => 'READY',
                'error' => null,
                'message' => null,
            ]);
        }

        return response()->json([
            'status' => strtoupper($doc->status),
            'error' => null,
            'message' => null,
        ]);
    }
}
