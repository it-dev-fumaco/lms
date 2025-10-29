<?php

declare(strict_types=1);

namespace App\Shopee;

use Illuminate\Support\Facades\DB;

class Tokens
{
    public function shopAuthorization()
    {
        return DB::connection('local')
            ->table('settings')
            ->where('key', 'shopee:shop-authorization-code')
            ->value('value');
    }

    public function accessToken()
    {
        return DB::connection('local')
            ->table('settings')
            ->where('key', 'shopee:access-token')
            ->value('value');
    }

    public function refreshToken()
    {
        return DB::connection('local')
            ->table('settings')
            ->where('key', 'shopee:refresh-token')
            ->value('value');
    }
}
