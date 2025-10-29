<?php

declare(strict_types=1);

namespace App\Shopee\Facades;

use App\Shopee\Tokens as ShopeeTokens;
use Illuminate\Support\Facades\Facade;

class Tokens extends Facade
{
    protected static function getFacadeAccessor()
    {
        return ShopeeTokens::class;
    }
}
