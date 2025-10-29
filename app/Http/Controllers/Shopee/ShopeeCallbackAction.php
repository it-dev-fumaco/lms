<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee;

use App\Models\Settings;
use Illuminate\Http\Request;

class ShopeeCallbackAction
{
    public function __invoke(Request $request)
    {
        Settings::updateOrCreate([
            'key' => 'shopee:shop-authorization-code',
        ], [
            'value' => $request->query('code'),
        ]);
    }
}
