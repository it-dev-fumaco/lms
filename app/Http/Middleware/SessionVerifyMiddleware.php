<?php

namespace App\Http\Middleware;

use Closure;
use Session;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SessionVerifyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Session::get('logged_user');

        $is_production = isset($user['user_group']) && $user['user_group'] == 'Production Team'  ? true : false;
        Session::put('is_production', $is_production);

        if(!$user){
            return redirect('/login');
        }

        if($user && $user['verified'] == 0){
            return redirect('/login/verify');
        }

        return $next($request);
    }
}
