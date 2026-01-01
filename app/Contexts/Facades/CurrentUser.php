<?php

declare(strict_types=1);

namespace App\Contexts\Facades;

use App\Contexts\CurrentUser as CurrentUserContext;
use Illuminate\Support\Facades\Facade;

/**
 * @see \App\Contexts\CurrentUser
 *
 * @method static \App\Data\CurrentUserData get()
 */
class CurrentUser extends Facade
{
    protected static function getFacadeAccessor()
    {
        return CurrentUserContext::class;
    }
}
