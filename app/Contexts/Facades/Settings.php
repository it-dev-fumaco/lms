<?php

declare(strict_types=1);

namespace App\Contexts\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string get(string $key, mixed $default = null)
 * @method static string set(string $key, mixed $value)
 */
class Settings extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \App\Contexts\Settings::class;
    }
}
