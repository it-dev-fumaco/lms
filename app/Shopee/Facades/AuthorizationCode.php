<?php

declare(strict_types=1);

namespace App\Shopee\Facades;

use App\Shopee\AuthorizationCode as ShopeeAuthorizationCode;
use Illuminate\Support\Facades\Facade;

class AuthorizationCode extends Facade
{
    protected static function getFacadeAccessor()
    {
        return ShopeeAuthorizationCode::class;
    }
}
