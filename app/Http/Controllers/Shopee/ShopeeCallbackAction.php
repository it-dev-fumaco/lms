<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee;

use App\Models\Settings;
use App\Shopee\Facades\Tokens;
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

        Tokens::get();

        return redirect()->to('/shopee')->with([
            'message' => 'Shopee authorization code saved.',
        ]);
    }
}
