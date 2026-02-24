<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderWaybill;

use App\Models\ShippingDocument as ShippingDocumentModel;
use Illuminate\Support\Facades\Storage;

class ShowAction
{
    public function __invoke(string $id)
    {
        $doc = ShippingDocumentModel::query()
            ->where('provider', 'shopee')
            ->where('order_sn', $id)
            ->first();

        if (! $doc || ! $doc->file_path) {
            return redirect()->back()->with(
                'error',
                'Waybill is not yet available. It will be downloaded automatically.',
            );
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($doc->file_path)) {
            return redirect()->back()->with('error', 'Waybill file not found on disk.');
        }

        return response()->file(
            $disk->path($doc->file_path),
            ['Content-Type' => 'application/pdf'],
        );
    }
}
