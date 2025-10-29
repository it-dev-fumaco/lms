<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Traits\ERPTrait;
use Closure;
use DB;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckERPConnectionMiddleware
{
    use ERPTrait;

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // DB::getPdo();
        //
        // return $next($request);

        try {
            // Check database connection
            DB::getPdo();

            // Check API connection
            $response = $this->erpOperation('get', 'User', [], 'lms@fumaco.local');
            if (! isset($response['data'])) {
                $err = isset($response['exception']) ? $response['exception'] : 'An error occurred while fetching LMS User.';
                throw new \Exception($err);
            }

            if ($request->path() === 'error') {
                return redirect('/');
            }

            return $next($request);
        } catch (\Throwable $th) {
            $errorMessage = 'Could not connect to ERP. Please refresh the page. If refreshing does not work, contact your system administrator.';

            if ($request->ajax()) {
                return response()->json([
                    'success' => 0,
                    'message' => $errorMessage,
                ], 503);
            }

            return response()->view('error');
        }
    }
}
