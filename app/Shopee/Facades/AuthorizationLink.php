<?php

declare(strict_types=1);

namespace App\Shopee\Facades;

use App\Shopee\AuthorizationLink as ShopeeAuthorizationLink;
use Illuminate\Support\Facades\Facade;

class AuthorizationLink extends Facade
{
    protected static function getFacadeAccessor()
    {
        return ShopeeAuthorizationLink::class;
    }
}
