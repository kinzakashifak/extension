<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VpsMetric;
use App\Models\VpsMetricDaily;
use App\Models\VpsMetricHourly;
use App\Models\VpsServer;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class VpsMetricsController extends Controller
{
    /**
     * Get dashboard overview with all servers
     */
    public function dashboard(): JsonResponse
    {
        // Cache for 1 minutes to reduce database load
        return Cache::remember('vps_dashboard', now()->addMinutes(1), function () {
            $servers = VpsServer::select([
                'id',
                'name',
                'ip_address',
                'domain',
                'status',
                'health_score',
                'cpu_usage',
                'ram_usage',
                'disk_usage',
                'total_mbit_per_s',
            ])->get();

            // Get latest raw metrics for online status
            $latestMetrics = VpsMetric::select('vps_server_id', 'is_healthy', 'response_time_ms', 'created_at')
                ->whereIn('vps_server_id', $servers->pluck('id'))
                ->where('created_at', '>=', Carbon::now()->subMinutes(10))
                ->orderBy('created_at', 'desc')
                ->get()
                ->groupBy('vps_server_id')
                ->map(function ($metrics) {
                    return $metrics->first(); // Get latest metric per server
                });

            // Calculate stats
            $onlineServers = $servers->filter(function ($server) use ($latestMetrics) {
                $metric = $latestMetrics->get($server->id);

                return $metric ? $metric->is_healthy : false;
            });

            $stats = [
                'total_servers' => $servers->count(),
                'online_servers' => $onlineServers->count(),
                'offline_servers' => $servers->count() - $onlineServers->count(),
                'average_health' => round($servers->avg('health_score') ?? 0, 1),
                'total_bandwidth_usage' => round($servers->sum('total_mbit_per_s'), 2),
                'critical_servers' => $servers->where('health_score', '<', 60)->count(),
            ];

            return response()->json([
                'servers' => $servers->map(function ($server) use ($latestMetrics) {
                    $latestMetric = $latestMetrics->get($server->id);

                    return [
                        'id' => $server->id,
                        'name' => $server->name,
                        'ip_address' => $server->ip_address,
                        'domain' => $server->domain,
                        'is_online' => $latestMetric?->is_healthy ?? false,
                        'health_score' => $server->health_score ?? 0,
                        'cpu_usage' => $server->cpu_usage ?? 0,
                        'ram_usage' => $server->ram_usage ?? 0,
                        'disk_usage' => $server->disk_usage ?? 0,
                        'total_bandwidth' => $server->total_mbit_per_s ?? 0,
                        'response_time' => $latestMetric?->response_time_ms,
                        'last_updated' => $latestMetric?->created_at ?? $server->updated_at,
                        'status_class' => $this->getStatusClass($server->health_score, $latestMetric?->is_healthy ?? false),
                    ];
                }),
                'stats' => $stats,
                'timestamp' => Carbon::now()->toISOString(),
            ]);
        });
    }

    /**
     * Get metrics data for a specific server over a time period
     */
    public function serverMetrics(Request $request, VpsServer $server): JsonResponse
    {
        $request->validate([
            'range' => 'sometimes|string|in:live,24h,1w,1m,3m',
        ]);

        $timeRange = $request->get('range', '24h');

        // Cache key based on server and time range
        $cacheKey = "vps_metrics_{$server->id}_{$timeRange}";
        $cacheTime = $this->getCacheTime($timeRange);

        return Cache::remember($cacheKey, $cacheTime, function () use ($server, $timeRange) {
            $metrics = $this->getMetricsForTimeRange($server->id, $timeRange);
            $uptimeStats = $this->getUptimeStats($server->id, $timeRange);
            $incidents = $this->getIncidentsForTimeRange($server->id, $timeRange);

            return response()->json([
                'server' => [
                    'id' => $server->id,
                    'name' => $server->name,
                    'ip_address' => $server->ip_address,
                    'domain' => $server->domain,
                ],
                'time_range' => $timeRange,
                'metrics' => $metrics,
                'uptime_stats' => $uptimeStats,
                'incidents' => $incidents,
                'data_points' => $metrics->count(),
                'data_source' => $this->getDataSourceInfo($timeRange),
                'timestamp' => Carbon::now()->toISOString(),
            ]);
        });
    }

    /**
     * Get real-time metrics for a specific server
     */
    public function liveMetrics(VpsServer $server): JsonResponse
    {
        // Don't cache live data
        $latestMetric = VpsMetric::where('vps_server_id', $server->id)
            ->where('created_at', '>=', Carbon::now()->subMinutes(5))
            ->latest('created_at')
            ->first();

        if (! $latestMetric) {
            return response()->json([
                'error' => 'No metrics data available for this server',
            ], 404);
        }

        return response()->json([
            'server' => [
                'id' => $server->id,
                'name' => $server->name,
                'ip_address' => $server->ip_address,
                'domain' => $server->domain,
            ],
            'timestamp' => $latestMetric->created_at->toISOString(),
            'is_online' => $latestMetric->is_healthy,
            'health_score' => $latestMetric->health_score ?? 0,
            'cpu_usage' => $latestMetric->cpu_usage_percentage ?? 0,
            'ram_usage' => $latestMetric->ram_usage_percentage ?? 0,
            'disk_usage' => $latestMetric->disk_usage_percentage ?? 0,
            'download_rate' => $latestMetric->download_rate_kbit ?? 0,
            'upload_rate' => $latestMetric->upload_rate_kbit ?? 0,
            'response_time' => $latestMetric->response_time_ms,
            'last_updated' => $latestMetric->created_at->toISOString(),
        ]);
    }

    /**
     * Get overview of all servers
     */
    public function overview(Request $request): JsonResponse
    {
        $request->validate([
            'range' => 'sometimes|string|in:live,24h,1w,1m,3m',
        ]);

        $timeRange = $request->get('range', '24h');

        // Cache for shorter time on overview
        return Cache::remember("vps_overview_{$timeRange}", $this->getCacheTime($timeRange), function () use ($timeRange) {
            $servers = VpsServer::select([
                'id',
                'name',
                'ip_address',
                'domain',
                'status',
                'health_score',
                'cpu_usage',
                'ram_usage',
                'disk_usage',
                'total_mbit_per_s',
            ])->get();

            $serversData = $servers->map(function ($server) use ($timeRange) {
                $uptimeStats = $this->getUptimeStats($server->id, $timeRange);
                $latestMetric = VpsMetric::where('vps_server_id', $server->id)
                    ->latest('created_at')
                    ->first();

                return [
                    'id' => $server->id,
                    'name' => $server->name,
                    'ip_address' => $server->ip_address,
                    'domain' => $server->domain,
                    'status' => $server->status,
                    'current_health_score' => $server->health_score,
                    'uptime_percentage' => $uptimeStats['uptime_percentage'],
                    'avg_response_time' => $uptimeStats['avg_response_time'],
                    'is_online' => $latestMetric?->is_healthy ?? false,
                    'status_class' => $this->getStatusClass($server->health_score, $latestMetric?->is_healthy ?? false),
                    'last_updated' => $latestMetric?->created_at ?? $server->updated_at,
                ];
            });

            return response()->json([
                'time_range' => $timeRange,
                'servers' => $serversData,
                'stats' => [
                    'total_servers' => $servers->count(),
                    'online_servers' => $serversData->where('is_online', true)->count(),
                    'offline_servers' => $serversData->where('is_online', false)->count(),
                    'average_health' => round($servers->avg('health_score') ?? 0, 1),
                    'critical_servers' => $servers->where('health_score', '<', 70)->count(),
                ],
                'timestamp' => Carbon::now()->toISOString(),
            ]);
        });
    }

    /**
     * Get server comparison data
     */
    public function compareServers(Request $request): JsonResponse
    {
        $request->validate([
            'servers' => 'required|array|min:1|max:5',
            'servers.*' => 'integer|exists:vps_servers,id',
            'range' => 'sometimes|string|in:live,24h,1w,1m,3m',
        ]);

        $serverIds = $request->get('servers');
        $timeRange = $request->get('range', '24h');

        $servers = VpsServer::whereIn('id', $serverIds)->get();
        $comparison = [];

        foreach ($servers as $server) {
            $uptimeStats = $this->getUptimeStats($server->id, $timeRange);
            $metrics = $this->getMetricsForTimeRange($server->id, $timeRange);

            $comparison[] = [
                'server' => [
                    'id' => $server->id,
                    'name' => $server->name,
                    'ip_address' => $server->ip_address,
                    'domain' => $server->domain,
                ],
                'current' => [
                    'health_score' => $server->health_score ?? 0,
                    'cpu_usage' => $server->cpu_usage ?? 0,
                    'ram_usage' => $server->ram_usage ?? 0,
                    'disk_usage' => $server->disk_usage ?? 0,
                    'total_bandwidth' => $server->total_mbit_per_s ?? 0,
                ],
                'averages' => [
                    'health_score' => round($metrics->avg('health_score') ?? 0, 1),
                    'cpu_usage' => round($metrics->avg('cpu_usage_percentage') ?? 0, 1),
                    'ram_usage' => round($metrics->avg('ram_usage_percentage') ?? 0, 1),
                    'disk_usage' => round($metrics->avg('disk_usage_percentage') ?? 0, 1),
                    'bandwidth_usage' => round($metrics->avg('total_mbit_per_s') ?? 0, 2),
                ],
                'uptime_percentage' => $uptimeStats['uptime_percentage'],
                'avg_response_time' => $uptimeStats['avg_response_time'],
            ];
        }

        return response()->json([
            'comparison' => $comparison,
            'time_range' => $timeRange,
            'timestamp' => Carbon::now()->toISOString(),
        ]);
    }

    /**
     * Get information about the data source being used
     */
    private function getDataSourceInfo(string $period): array
    {
        return match ($period) {
            'live' => [
                'type' => 'raw',
                'description' => 'Real-time data from last 30 minutes',
                'granularity' => '5-minute intervals',
                'retention' => '24 hours',
            ],
            '24h' => [
                'type' => 'raw',
                'description' => 'Raw health check data',
                'granularity' => '5-minute intervals',
                'retention' => '24 hours',
            ],
            '1w' => [
                'type' => 'hourly_aggregated',
                'description' => 'Hourly aggregated data',
                'granularity' => 'Hourly averages',
                'retention' => '1 week',
            ],
            '1m' => [
                'type' => 'daily_aggregated',
                'description' => 'Daily aggregated data',
                'granularity' => 'Daily averages',
                'retention' => '3 months',
            ],
            '3m' => [
                'type' => 'daily_aggregated',
                'description' => 'Daily aggregated data',
                'granularity' => 'Daily averages',
                'retention' => '3 months',
            ],
            default => [
                'type' => 'raw',
                'description' => 'Raw health check data',
                'granularity' => '5-minute intervals',
                'retention' => '24 hours',
            ],
        };
    }

    /**
     * Get metrics based on time range
     */
    private function getMetricsForTimeRange(int $serverId, string $timeRange): \Illuminate\Support\Collection
    {
        switch ($timeRange) {
            case 'live':
                return VpsMetric::where('vps_server_id', $serverId)
                    ->where('created_at', '>=', Carbon::now()->subMinutes(30))
                    ->select([
                        'created_at',
                        'health_score',
                        'cpu_usage_percentage as cpu_usage',
                        'ram_usage_percentage as ram_usage',
                        'disk_usage_percentage as disk_usage',
                        'download_rate_kbit',
                        'upload_rate_kbit',
                        'total_mbit_per_s',
                        'response_time_ms as response_time',
                        'is_healthy',
                    ])
                    ->orderBy('created_at')
                    ->get()
                    ->map(function ($item) {
                        $item->time_group = Carbon::parse($item->created_at)->format('H:i');
                        $item->bandwidth_usage = $item->total_mbit_per_s ?? 0;

                        return $item;
                    });

            case '24h':
                return VpsMetricHourly::where('vps_server_id', $serverId)
                    ->where('hour_start', '>=', Carbon::now()->subDay())
                    ->select([
                        'hour_start',
                        'avg_health_score as health_score',
                        'avg_cpu_usage as cpu_usage',
                        'avg_ram_usage as ram_usage',
                        'avg_disk_usage as disk_usage',
                        'avg_bandwidth_mbit as bandwidth_usage',
                        'avg_response_time_ms as response_time',
                        'uptime_percentage',
                    ])
                    ->orderBy('hour_start')
                    ->get()
                    ->map(function ($item) {
                        $item->time_group = $item->hour_start->format('M j, H:i');

                        return $item;
                    });

            case '1w':
                return VpsMetricHourly::where('vps_server_id', $serverId)
                    ->where('hour_start', '>=', Carbon::now()->subWeek())
                    ->selectRaw('
                        DATE(hour_start) as date_group,
                        AVG(avg_health_score) as health_score,
                        AVG(avg_cpu_usage) as cpu_usage,
                        AVG(avg_ram_usage) as ram_usage,
                        AVG(avg_disk_usage) as disk_usage,
                        AVG(avg_bandwidth_mbit) as bandwidth_usage,
                        AVG(avg_response_time_ms) as response_time,
                        AVG(uptime_percentage) as uptime_percentage
                    ')
                    ->groupBy('date_group')
                    ->orderBy('date_group')
                    ->get()
                    ->map(function ($item) {
                        $item->time_group = Carbon::parse($item->date_group)->format('M j');

                        return $item;
                    });

            case '1m':
            case '3m':
                $startDate = $timeRange === '1m' ? Carbon::now()->subMonth() : Carbon::now()->subMonths(3);

                return VpsMetricDaily::where('vps_server_id', $serverId)
                    ->where('date', '>=', $startDate->toDateString())
                    ->select([
                        'date',
                        'avg_health_score as health_score',
                        'avg_cpu_usage as cpu_usage',
                        'avg_ram_usage as ram_usage',
                        'avg_disk_usage as disk_usage',
                        'avg_bandwidth_mbit as bandwidth_usage',
                        'avg_response_time_ms as response_time',
                        'uptime_percentage',
                    ])
                    ->orderBy('date')
                    ->get()
                    ->map(function ($item) {
                        $item->time_group = Carbon::parse($item->date)->format('M j');

                        return $item;
                    });

            default:
                return collect();
        }
    }

    /**
     * Get uptime statistics for time range
     */
    private function getUptimeStats(int $serverId, string $timeRange): array
    {
        switch ($timeRange) {
            case 'live':
                $metrics = VpsMetric::where('vps_server_id', $serverId)
                    ->where('created_at', '>=', Carbon::now()->subMinutes(30))
                    ->get();

                if ($metrics->isEmpty()) {
                    return $this->getEmptyUptimeStats();
                }

                $totalChecks = $metrics->count();
                $onlineChecks = $metrics->where('is_healthy', true)->count();

                return [
                    'uptime_percentage' => round(($onlineChecks / $totalChecks) * 100, 2),
                    'total_checks' => $totalChecks,
                    'online_checks' => $onlineChecks,
                    'avg_response_time' => round($metrics->avg('response_time_ms') ?? 0, 2),
                    'min_response_time' => $metrics->min('response_time_ms') ?? 0,
                    'max_response_time' => $metrics->max('response_time_ms') ?? 0,
                ];

            case '24h':
                $metrics = VpsMetricHourly::where('vps_server_id', $serverId)
                    ->where('hour_start', '>=', Carbon::now()->subDay())
                    ->get();
                break;

            case '1w':
                $metrics = VpsMetricHourly::where('vps_server_id', $serverId)
                    ->where('hour_start', '>=', Carbon::now()->subWeek())
                    ->get();
                break;

            case '1m':
            case '3m':
                $startDate = $timeRange === '1m' ? Carbon::now()->subMonth() : Carbon::now()->subMonths(3);
                $metrics = VpsMetricDaily::where('vps_server_id', $serverId)
                    ->where('date', '>=', $startDate->toDateString())
                    ->get();
                break;

            default:
                $metrics = collect();
        }

        if ($metrics->isEmpty()) {
            return $this->getEmptyUptimeStats();
        }

        $totalChecks = $metrics->sum('total_checks');
        $onlineChecks = $metrics->sum('successful_checks');
        $responseTimeField = str_contains($timeRange, 'live') ? 'response_time_ms' : 'avg_response_time_ms';

        return [
            'uptime_percentage' => $totalChecks > 0 ? round(($onlineChecks / $totalChecks) * 100, 2) : 0,
            'total_checks' => $totalChecks,
            'online_checks' => $onlineChecks,
            'avg_response_time' => round($metrics->avg($responseTimeField) ?? 0, 2),
            'min_response_time' => $timeRange === 'live' ? ($metrics->min($responseTimeField) ?? 0) : round($metrics->min($responseTimeField) ?? 0, 2),
            'max_response_time' => $timeRange === 'live' ? ($metrics->max($responseTimeField) ?? 0) : round($metrics->max($responseTimeField) ?? 0, 2),
        ];
    }

    /**
     * Get incidents for time range
     */
    private function getIncidentsForTimeRange(int $serverId, string $timeRange): array
    {
        switch ($timeRange) {
            case 'live':
            case '24h':
                // For short time ranges, detect incidents from raw data
                return $this->detectRealTimeIncidents($serverId, $timeRange);

            case '1w':
            case '1m':
            case '3m':
                // For longer ranges, get incidents from daily aggregates
                $startDate = match ($timeRange) {
                    '1w' => Carbon::now()->subWeek(),
                    '1m' => Carbon::now()->subMonth(),
                    '3m' => Carbon::now()->subMonths(3),
                    default => Carbon::now()->subWeek(),
                };

                return VpsMetricDaily::where('vps_server_id', $serverId)
                    ->where('date', '>=', $startDate->toDateString())
                    ->whereNotNull('incidents')
                    ->get()
                    ->flatMap(function ($daily) {
                        $incidents = is_string($daily->incidents) ? json_decode($daily->incidents, true) : $daily->incidents;

                        return is_array($incidents) ? $incidents : [];
                    })
                    ->sortByDesc('timestamp')
                    ->take(10) // Limit to last 10 incidents
                    ->values()
                    ->toArray();

            default:
                return [];
        }
    }

    /**
     * Detect real-time incidents from raw data
     */
    private function detectRealTimeIncidents(int $serverId, string $timeRange): array
    {
        $timeLimit = $timeRange === 'live' ? Carbon::now()->subMinutes(30) : Carbon::now()->subDay();

        $metrics = VpsMetric::where('vps_server_id', $serverId)
            ->where('created_at', '>=', $timeLimit)
            ->orderBy('created_at')
            ->get();

        if ($metrics->isEmpty()) {
            return [];
        }

        $incidents = [];

        // Check for downtime
        $offlineMetrics = $metrics->where('is_healthy', false);
        if ($offlineMetrics->isNotEmpty()) {
            $incidents[] = [
                'type' => 'downtime',
                'severity' => 'critical',
                'count' => $offlineMetrics->count(),
                'message' => "Server offline for {$offlineMetrics->count()} checks",
                'timestamp' => $offlineMetrics->first()->created_at->toISOString(),
            ];
        }

        // Check for high response times
        $slowMetrics = $metrics->where('response_time_ms', '>', 5000);
        if ($slowMetrics->isNotEmpty()) {
            $maxResponseTime = $slowMetrics->max('response_time_ms');
            $incidents[] = [
                'type' => 'slow_response',
                'severity' => $maxResponseTime > 15000 ? 'high' : 'medium',
                'max_response_time' => $maxResponseTime,
                'message' => 'Slow response times up to '.round($maxResponseTime / 1000, 1).'s',
                'timestamp' => $slowMetrics->first()->created_at->toISOString(),
            ];
        }

        // Check for resource spikes
        $highCpuMetrics = $metrics->where('cpu_usage_percentage', '>', 90);
        if ($highCpuMetrics->isNotEmpty()) {
            $incidents[] = [
                'type' => 'high_cpu',
                'severity' => 'medium',
                'max_cpu' => $highCpuMetrics->max('cpu_usage_percentage'),
                'message' => 'High CPU usage detected',
                'timestamp' => $highCpuMetrics->first()->created_at->toISOString(),
            ];
        }

        return $incidents;
    }

    /**
     * Get cache time based on data type
     */
    private function getCacheTime(string $timeRange): int
    {
        return match ($timeRange) {
            'live' => 30,      // 30 seconds
            '24h' => 300,      // 5 minutes
            '1w' => 900,       // 15 minutes
            '1m' => 1800,      // 30 minutes
            '3m' => 3600,      // 1 hour
            default => 300,
        };
    }

    /**
     * Get CSS class for server status
     */
    private function getStatusClass(float $healthScore, bool $isOnline): string
    {
        if (! $isOnline) {
            return 'offline';
        }

        if ($healthScore >= 90) {
            return 'excellent';
        } elseif ($healthScore >= 80) {
            return 'good';
        } elseif ($healthScore >= 70) {
            return 'warning';
        } else {
            return 'critical';
        }
    }

    /**
     * Get empty uptime stats structure
     */
    private function getEmptyUptimeStats(): array
    {
        return [
            'uptime_percentage' => 0,
            'total_checks' => 0,
            'online_checks' => 0,
            'avg_response_time' => 0,
            'min_response_time' => 0,
            'max_response_time' => 0,
        ];
    }
}
