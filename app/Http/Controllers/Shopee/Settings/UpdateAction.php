<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Settings;

use App\Contexts\Facades\Settings;
use Illuminate\Http\Request;

class UpdateAction
{
    public function __invoke(Request $request)
    {
        info('PUT /shopee/settings', ['key' => $request->input('key')]);

        Settings::set($request->input('key'), $request->input('value'));

        return redirect()->back();
    }
}
