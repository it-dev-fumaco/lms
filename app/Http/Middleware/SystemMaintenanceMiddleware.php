<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SystemMaintenanceMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && env('UNDER_MAINTENANCE') === true) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Service Unavailable'], 503);
            } else {
                return redirect()->back()->with('error', 'Service Unavailable');
            }
        }

        return $next($request);
    }
}
