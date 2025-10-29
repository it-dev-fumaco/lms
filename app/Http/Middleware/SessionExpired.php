<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Store;

class SessionExpired
{
    protected $session;

    public function __construct(Store $session)
    {
        $this->session = $session;
    }

    public function handle($request, Closure $next)
    {
        $timeout = env('SESSION_TIMEOUT', 1200);
        $isLoggedIn = $request->path() !== 'logout';
        if (! session('lastActivityTime')) {
            $this->session->put('lastActivityTime', time());
        } elseif (time() - $this->session->get('lastActivityTime') > $timeout) {
            $this->session->forget('lastActivityTime');
            $this->session->flush();
            auth()->logout();

            if ($request->ajax()) {
                return response()->json(['message' => 'Session Expired! Please login again.'], 401);
            }

            return redirect('/login')->with('error', 'Session Expired! Please login again.');
        }

        $isLoggedIn ? $this->session->put('lastActivityTime', time()) : $this->session->forget('lastActivityTime');

        return $next($request);
    }
}
