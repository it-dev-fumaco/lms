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

        if($user){
            $verified = isset($user['verified']) ? $user['verified'] : 0;
            if($verified == 1){
                $is_production = isset($user['user_group']) && $user['user_group'] == 'Production Team'  ? true : false;
                Session::put('is_production', $is_production);

                return $next($request);
            }else{
                return redirect('/login/verify');
            }
        }else{
            return redirect('/login');
        }
    }
}
