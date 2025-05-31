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
       
        $is_production = isset($user['user_group']) && ($user['user_group'] == 'Production' || $user['user_group'] == 'Production - FI')  ? true : false;
        Session::put('is_production', $is_production);

        if($user && $user['verified']){
            return $next($request);
        }else{
            if($request->ajax()){
                return response()->json(['message' => 'Session expired. Please login again'], 401);
            }else{
                return redirect('/login');
            }
        }
    }
}
