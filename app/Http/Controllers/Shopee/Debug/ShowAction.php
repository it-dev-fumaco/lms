<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\Debug;

use App\Models\ApiRequestLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class ShowAction
{
    private const PERIODS = [
        '1h' => ['seconds' => 3600, 'bucket' => 300],
        '6h' => ['seconds' => 21600, 'bucket' => 900],
        '24h' => ['seconds' => 86400, 'bucket' => 3600],
        '3d' => ['seconds' => 259200, 'bucket' => 21600],
        '7d' => ['seconds' => 604800, 'bucket' => 86400],
    ];

    public function __invoke(Request $request)
    {
        $period = $request->query('period', '24h');
        $page = max(0, (int) $request->query('page', 0));

        if (! isset(self::PERIODS[$period])) {
            $period = '24h';
        }

        $config = self::PERIODS[$period];

        $end = Date::now()->subSeconds($config['seconds'] * $page);
        $start = $end->copy()->subSeconds($config['seconds']);

        $labels = $this->generateLabels($start, $end, $config['bucket']);

        $startStr = $start->format('Y-m-d H:i:s');
        $bucket = $config['bucket'];
        $bucketExpr = "date_format(date_add('{$startStr}', interval floor(timestampdiff(second, '{$startStr}', created_at) / {$bucket}) * {$bucket} second), '%Y-%m-%d %H:%i')";

        $rows = ApiRequestLog::query()
            ->select('source', 'endpoint', DB::raw("$bucketExpr as bucket"), DB::raw('count(*) as count'))
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->groupBy('source', 'endpoint', 'bucket')
            ->orderBy('bucket')
            ->get();

        $chart = ['labels' => $labels];

        foreach (['http', 'cli'] as $source) {
            $sourceRows = $rows->where('source', $source);
            $endpoints = $sourceRows->pluck('endpoint')->unique()->sort()->values();
            $datasets = [];

            foreach ($endpoints as $endpoint) {
                $bucketCounts = $sourceRows->where('endpoint', $endpoint)->keyBy('bucket');

                $datasets[] = [
                    'endpoint' => $endpoint,
                    'data' => collect($labels)->map(fn ($label) => (int) ($bucketCounts->get($label)?->count ?? 0))->values(),
                ];
            }

            $chart[$source] = $datasets;
        }

        return inertia('shopee/debug/show', [
            'period' => $period,
            'page' => $page,
            'range_start' => $start->toIso8601String(),
            'range_end' => $end->toIso8601String(),
            'chart' => $chart,

            'requests_by_endpoint' => ApiRequestLog::query()
                ->select('endpoint', DB::raw('count(*) as count'))
                ->where('created_at', '>=', $start)
                ->where('created_at', '<', $end)
                ->groupBy('endpoint')
                ->orderByDesc('count')
                ->get(),

            'recent_requests' => ApiRequestLog::query()
                ->where('created_at', '>=', $start)
                ->where('created_at', '<', $end)
                ->latest()
                ->limit(50)
                ->get(),
        ]);
    }

    /** @return string[] */
    private function generateLabels(Carbon $start, Carbon $end, int $bucketSeconds): array
    {
        $labels = [];
        $cursor = $start->copy();

        while ($cursor->lt($end)) {
            $labels[] = $cursor->format('Y-m-d H:i');
            $cursor->addSeconds($bucketSeconds);
        }

        return $labels;
    }
}
