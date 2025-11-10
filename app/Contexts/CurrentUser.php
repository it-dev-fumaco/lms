<?php

declare(strict_types=1);

namespace App\Contexts;

use App\Data\CurrentUserData;
use Illuminate\Support\Facades\Session;

class CurrentUser
{
    public static function get(): CurrentUserData
    {
        $user = Session::get('logged_user');

        return new CurrentUserData(
            name: $user['name'],
            username: $user['username'],
            userGroup: $user['user_group'],
        );
    }
}
