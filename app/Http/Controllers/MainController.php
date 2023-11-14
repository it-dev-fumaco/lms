<?php

namespace App\Http\Controllers;

use App\Traits\ERPTrait;
use Session;

class MainController extends Controller
{
    use ERPTrait;

    public function index(){
        $user = Session::get("logged_user");
        $user = $user['username'];
        $user = str_replace('.', ' ', $user);

        return view('index', compact('user'));
    }
}
