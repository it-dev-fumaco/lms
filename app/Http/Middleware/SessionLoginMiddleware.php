<?php

namespace App\Http\Middleware;

use Closure;
use Session;
use Illuminate\Http\Request;

class SessionLoginMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Session::get('logged_user');
        $verified = isset($user['verified']) ? $user['verified'] : 0;

        $is_production = isset($user['user_group']) && $user['user_group'] == 'IT'  ? true : false;
        if(!Session::has('is_production')){
            Session::put('is_production', $is_production);
        }

        if($user && $verified){
            return $next($request);
        }else{
            return redirect('/login');
        }
    }
}
