<?php

declare(strict_types=1);

namespace App\Shopee;

use Illuminate\Support\Facades\DB;

class AuthorizationCode
{
    private ?string $code;

    public function value()
    {
        return $this->code ??= DB::connection('local')
            ->table('settings')
            ->where('key', 'shopee:shop-authorization-code')
            ->value('value');
    }
}
