<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Settings;

use Illuminate\Http\Request;

class ShowAction
{
    public function __invoke(Request $request)
    {
        return inertia('shopee/settings/show', [
        ]);
    }
}
