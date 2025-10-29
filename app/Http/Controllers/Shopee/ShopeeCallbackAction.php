<?php

namespace App\Http\Controllers\Shopee;

use Illuminate\Http\Request;

class ShopeeCallbackAction
{
    public function __invoke(Request $request)
    {
        dd('test');
    }
}
