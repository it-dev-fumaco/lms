<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Debug;

use App\Models\ApiRequestLog;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class ShowAction
{
    public function __invoke()
    {
        $today = Date::today();

        return inertia('shopee/debug/show', [
            'requests_today' => ApiRequestLog::whereDate('created_at', $today)->count(),

            'requests_by_endpoint' => ApiRequestLog::query()
                ->select('endpoint', DB::raw('count(*) as count'))
                ->groupBy('endpoint')
                ->orderByDesc('count')
                ->get(),

            'requests_by_hour' => ApiRequestLog::query()
                ->select(DB::raw("date_format(created_at, '%Y-%m-%d %H:00') as hour"), DB::raw('count(*) as count'))
                ->where('created_at', '>=', Date::now()->subHours(24))
                ->groupBy('hour')
                ->orderBy('hour')
                ->get(),

            'recent_requests' => ApiRequestLog::query()
                ->latest()
                ->limit(50)
                ->get(),
        ]);
    }
}
