<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee;

use App\Shopee\Facades\AuthorizationLink;
use Illuminate\Http\Request;

class IndexAction
{
    public function __invoke(Request $request)
    {
        return view('shopee.index', [
            'authorizationLink' => AuthorizationLink::make(),
        ]);
    }
}
