<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Settings;

use App\Contexts\Facades\Settings;
use App\Shopee\Facades\AuthorizationLink;
use Illuminate\Http\Request;

class ShowAction
{
    public function __invoke(Request $request)
    {
        info('GET /shopee/settings');

        return inertia('shopee/settings/show', [
            'authorizationLink' => AuthorizationLink::make(),
            'hasAutomaticConfirmationEnabled' => Settings::get('shopee:auto-confirm-orders', false),
        ]);
    }
}
