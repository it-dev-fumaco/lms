<?php

namespace App\Http\Controllers;

use Session;
use Carbon\Carbon;
use Illuminate\Http\Request;
class LoginController extends Controller
{
    public function login(Request $request){
        $user_arr = [
            'username' => $request->username,
            'last_login' => Carbon::now()->toDateTimeString()
        ];

        Session::put('logged_user', $user_arr);

        return redirect('/');
    }
}
