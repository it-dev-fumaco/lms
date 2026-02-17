<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee;

use App\Models\Settings;
use App\Shopee\Facades\Tokens;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class ShopeeCallbackAction
{
    public function __invoke(Request $request)
    {
        info('GET /callbacks/shopee');

        Settings::updateOrCreate([
            'key' => 'shopee:shop-authorization-code',
        ], [
            'value' => $request->query('code'),
        ]);

        Tokens::get();

        Session::flash('message', [
            'status' => 'success',
            'title'  => 'Shopee authorization code saved.',
        ]);

        return redirect()->to('/shopee/settings');
    }
}
