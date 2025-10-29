<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee;

use Illuminate\Http\Request;

class ShopeeCallbackAction
{
    public function __invoke(Request $request)
    {
        dd('test');
    }
}
