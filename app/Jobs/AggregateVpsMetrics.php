<?php

namespace App\Jobs;

use App\Models\VpsMetric;
use App\Models\VpsMetricHourly;
use App\Models\VpsMetricDaily;
use App\Models\VpsServer;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Carbon\Carbon;

class AggregateVpsMetrics implements ShouldQueue, ShouldBeUnique
{
    use Queueable,
        Dispatchable,
        InteractsWithQueue,
        SerializesModels;

    /**
     * The number of seconds after which the job's unique lock will be released.
     */
    public $uniqueFor = 3600;

    /**
     * Get the unique ID for the job.
     */
    public function uniqueId(): string
    {
        return 'aggregate-vps-metrics';
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Aggregate hourly data (process last 2 hours to handle any delayed data)
            $this->aggregateHourlyData();
            
            // Aggregate daily data (process yesterday to today)
            $this->aggregateDailyData();
            
            // Clean up old raw data (keep only last 24 hours)
            $this->cleanupOldRawData();
            
            Log::channel('vps')->info('VPS metrics aggregation completed successfully.');
            
        } catch (\Exception $e) {
            Log::channel('vps')->error("VPS metrics aggregation failed: " . $e->getMessage());
        }
    }

    /**
     * Aggregate raw metrics into hourly summaries
     */
    private function aggregateHourlyData(): void
    {
        $startTime = now()->subHours(2)->startOfHour();
        $endTime = now()->startOfHour();
        
        $servers = VpsServer::all();
        
        foreach ($servers as $server) {
            $currentHour = $startTime->copy();
            
            while ($currentHour <= $endTime) {
                $hourEnd = $currentHour->copy()->endOfHour();
                
                // Get raw metrics for this hour
                $rawMetrics = VpsMetric::where('vps_server_id', $server->id)
                    ->whereBetween('created_at', [$currentHour, $hourEnd])
                    ->get();
                
                if ($rawMetrics->isNotEmpty()) {
                    $this->createHourlyAggregate($server->id, $currentHour, $rawMetrics);
                }
                
                $currentHour->addHour();
            }
        }
    }

    /**
     * Create hourly aggregate record
     */
    private function createHourlyAggregate(int $serverId, Carbon $hourStart, $rawMetrics): void
    {
        $healthyMetrics = $rawMetrics->where('is_healthy', true);
        $totalChecks = $rawMetrics->count();
        $successfulChecks = $healthyMetrics->count();
        
        $aggregateData = [
            'vps_server_id' => $serverId,
            'hour_start' => $hourStart,
            'uptime_percentage' => $totalChecks > 0 ? round(($successfulChecks / $totalChecks) * 100, 2) : 0,
            'total_checks' => $totalChecks,
            'successful_checks' => $successfulChecks,
        ];

        if ($healthyMetrics->isNotEmpty()) {
            $aggregateData = array_merge($aggregateData, [
                'avg_health_score' => round($healthyMetrics->avg('health_score'), 2),
                'min_health_score' => $healthyMetrics->min('health_score'),
                'max_health_score' => $healthyMetrics->max('health_score'),
                'avg_cpu_usage' => round($healthyMetrics->avg('cpu_usage_percentage'), 2),
                'max_cpu_usage' => $healthyMetrics->max('cpu_usage_percentage'),
                'avg_ram_usage' => round($healthyMetrics->avg('ram_usage_percentage'), 2),
                'max_ram_usage' => $healthyMetrics->max('ram_usage_percentage'),
                'avg_disk_usage' => round($healthyMetrics->avg('disk_usage_percentage'), 2),
                'max_disk_usage' => $healthyMetrics->max('disk_usage_percentage'),
                'avg_bandwidth_mbit' => round($healthyMetrics->avg('total_mbit_per_s'), 4),
                'max_bandwidth_mbit' => $healthyMetrics->max('total_mbit_per_s'),
                'total_bandwidth_mb' => round($healthyMetrics->sum('total_mbit_per_s') * 0.125 * 3600, 2), // Convert Mbit/s to MB for the hour
                'avg_response_time_ms' => round($rawMetrics->avg('response_time_ms')),
                'max_response_time_ms' => $rawMetrics->max('response_time_ms'),
            ]);
        }

        VpsMetricHourly::updateOrCreate(
            ['vps_server_id' => $serverId, 'hour_start' => $hourStart],
            $aggregateData
        );
    }

    /**
     * Aggregate hourly metrics into daily summaries
     */
    private function aggregateDailyData(): void
    {
        $yesterday = now()->subDay()->startOfDay()->toDateString();
        $today = now()->startOfDay()->toDateString();
        
        $servers = VpsServer::all();
        
        foreach ($servers as $server) {
            foreach ([$yesterday, $today] as $date) {
                $hourlyMetrics = VpsMetricHourly::where('vps_server_id', $server->id)
                    ->whereDate('hour_start', $date)
                    ->get();
                
                if ($hourlyMetrics->isNotEmpty()) {
                    $this->createDailyAggregate($server->id, $date, $hourlyMetrics);
                }
            }
        }
    }

    /**
     * Create daily aggregate record
     */
    private function createDailyAggregate(int $serverId, string $date, $hourlyMetrics): void
    {
        $totalChecks = $hourlyMetrics->sum('total_checks');
        $successfulChecks = $hourlyMetrics->sum('successful_checks');
        
        // Detect and record incidents for this day
        $incidents = $this->detectDailyIncidents($serverId, $date, $hourlyMetrics);
        
        $aggregateData = [
            'vps_server_id' => $serverId,
            'date' => $date,
            'uptime_percentage' => $totalChecks > 0 ? round(($successfulChecks / $totalChecks) * 100, 2) : 0,
            'total_checks' => $totalChecks,
            'successful_checks' => $successfulChecks,
            'hours_with_data' => $hourlyMetrics->count(),
            'avg_health_score' => round($hourlyMetrics->avg('avg_health_score'), 2),
            'min_health_score' => $hourlyMetrics->min('min_health_score'),
            'max_health_score' => $hourlyMetrics->max('max_health_score'),
            'avg_cpu_usage' => round($hourlyMetrics->avg('avg_cpu_usage'), 2),
            'max_cpu_usage' => $hourlyMetrics->max('max_cpu_usage'),
            'avg_ram_usage' => round($hourlyMetrics->avg('avg_ram_usage'), 2),
            'max_ram_usage' => $hourlyMetrics->max('max_ram_usage'),
            'avg_disk_usage' => round($hourlyMetrics->avg('avg_disk_usage'), 2),
            'max_disk_usage' => $hourlyMetrics->max('max_disk_usage'),
            'avg_bandwidth_mbit' => round($hourlyMetrics->avg('avg_bandwidth_mbit'), 4),
            'max_bandwidth_mbit' => $hourlyMetrics->max('max_bandwidth_mbit'),
            'total_bandwidth_mb' => round($hourlyMetrics->sum('total_bandwidth_mb'), 2),
            'avg_response_time_ms' => round($hourlyMetrics->avg('avg_response_time_ms')),
            'max_response_time_ms' => $hourlyMetrics->max('max_response_time_ms'),
            'incidents' => json_encode($incidents),
        ];

        VpsMetricDaily::updateOrCreate(
            ['vps_server_id' => $serverId, 'date' => $date],
            $aggregateData
        );
    }

    /**
     * Clean up old raw data (keep only last 24 hours)
     */
    private function cleanupOldRawData(): void
    {
        $cutoffTime = now()->subHours(24);
        
        $deletedCount = VpsMetric::where('created_at', '<', $cutoffTime)->delete();
        
        if ($deletedCount > 0) {
            Log::channel('vps')->info("Cleaned up {$deletedCount} old raw VPS metrics records (older than 24 hours).");
        }
    }

    /**
     * Detect incidents for a specific day
     */
    private function detectDailyIncidents(int $serverId, string $date, $hourlyMetrics): array
    {
        $incidents = [];
        
        // 1. Downtime Incidents (uptime < 95%)
        $lowUptimeHours = $hourlyMetrics->filter(fn($metric) => $metric->uptime_percentage < 95);
        
        if ($lowUptimeHours->isNotEmpty()) {
            $totalDowntimeMinutes = $lowUptimeHours->sum(fn($metric) => (100 - $metric->uptime_percentage) * 0.6);
            
            $incidents[] = [
                'type' => 'downtime',
                'severity' => $totalDowntimeMinutes > 60 ? 'critical' : 'warning',
                'duration_minutes' => round($totalDowntimeMinutes, 1),
                'affected_hours' => $lowUptimeHours->count(),
                'message' => "Server experienced {$totalDowntimeMinutes} minutes of downtime across {$lowUptimeHours->count()} hours",
                'timestamp' => $date,
            ];
        }
        
        // 2. Health Score Drop Incidents (score < 60)
        $lowHealthHours = $hourlyMetrics->filter(fn($metric) => $metric->min_health_score !== null && $metric->min_health_score < 60);

        if ($lowHealthHours->isNotEmpty()) {
            $minHealthScore = $lowHealthHours->min('min_health_score');
            $incidents[] = [
                'type' => 'health_degradation',
                'severity' => $minHealthScore < 50 ? 'critical' : ($minHealthScore < 70 ? 'high' : 'medium'),
                'min_health_score' => $minHealthScore,
                'affected_hours' => $lowHealthHours->count(),
                'message' => "Health score dropped to {$minHealthScore} for {$lowHealthHours->count()} hours",
                'timestamp' => $date,
            ];
        }
        
        // 3. High Resource Usage Incidents
        $highCpuHours = $hourlyMetrics->filter(function ($metric) {
            return $metric->max_cpu_usage !== null && $metric->max_cpu_usage > 90;
        });
        
        if ($highCpuHours->isNotEmpty()) {
            $maxCpu = $highCpuHours->max('max_cpu_usage');
            $incidents[] = [
                'type' => 'high_cpu_usage',
                'severity' => $maxCpu > 95 ? 'high' : 'medium',
                'max_cpu_usage' => $maxCpu,
                'affected_hours' => $highCpuHours->count(),
                'message' => "CPU usage peaked at {$maxCpu}% for {$highCpuHours->count()} hours",
                'timestamp' => $date,
            ];
        }
        
        $highRamHours = $hourlyMetrics->filter(function ($metric) {
            return $metric->max_ram_usage !== null && $metric->max_ram_usage > 90;
        });
        
        if ($highRamHours->isNotEmpty()) {
            $maxRam = $highRamHours->max('max_ram_usage');
            $incidents[] = [
                'type' => 'high_ram_usage',
                'severity' => $maxRam > 95 ? 'high' : 'medium',
                'max_ram_usage' => $maxRam,
                'affected_hours' => $highRamHours->count(),
                'message' => "RAM usage peaked at {$maxRam}% for {$highRamHours->count()} hours",
                'timestamp' => $date,
            ];
        }
        
        $highDiskHours = $hourlyMetrics->filter(function ($metric) {
            return $metric->max_disk_usage !== null && $metric->max_disk_usage > 85;
        });
        
        if ($highDiskHours->isNotEmpty()) {
            $maxDisk = $highDiskHours->max('max_disk_usage');
            $incidents[] = [
                'type' => 'high_disk_usage',
                'severity' => $maxDisk > 95 ? 'critical' : ($maxDisk > 90 ? 'high' : 'medium'),
                'max_disk_usage' => $maxDisk,
                'affected_hours' => $highDiskHours->count(),
                'message' => "Disk usage peaked at {$maxDisk}% for {$highDiskHours->count()} hours",
                'timestamp' => $date,
            ];
        }
        
        // 4. High Response Time Incidents (> 5 seconds)
        $slowResponseHours = $hourlyMetrics->filter(function ($metric) {
            return $metric->max_response_time_ms !== null && $metric->max_response_time_ms > 5000;
        });
        
        if ($slowResponseHours->isNotEmpty()) {
            $maxResponseTime = $slowResponseHours->max('max_response_time_ms');
            $incidents[] = [
                'type' => 'slow_response',
                'severity' => $maxResponseTime > 15000 ? 'high' : 'medium',
                'max_response_time_ms' => $maxResponseTime,
                'affected_hours' => $slowResponseHours->count(),
                'message' => "Response time peaked at " . round($maxResponseTime / 1000, 1) . "s for {$slowResponseHours->count()} hours",
                'timestamp' => $date,
            ];
        }
        
        // 5. Recovery Incidents (significant uptime improvement)
        if ($hourlyMetrics->count() > 1) {
            $sortedMetrics = $hourlyMetrics->sortBy('hour_start');
            $firstHalfUptime = $sortedMetrics->take(ceil($hourlyMetrics->count() / 2))->avg('uptime_percentage');
            $secondHalfUptime = $sortedMetrics->skip(ceil($hourlyMetrics->count() / 2))->avg('uptime_percentage');
            
            if ($firstHalfUptime < 90 && $secondHalfUptime > 95 && ($secondHalfUptime - $firstHalfUptime) > 10) {
                $incidents[] = [
                    'type' => 'recovery',
                    'severity' => 'info',
                    'uptime_improvement' => round($secondHalfUptime - $firstHalfUptime, 1),
                    'message' => "Server recovered - uptime improved from " . round($firstHalfUptime, 1) . "% to " . round($secondHalfUptime, 1) . "%",
                    'timestamp' => $date,
                ];
            }
        }
        
        return $incidents;
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::critical("VPS metrics aggregation job failed: " . $exception->getMessage());
    }
}
