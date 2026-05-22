<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class VpsMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'vps_server_id',
        'health_score',
        'is_healthy',
        'error_message',
        'response_time_ms',
        'cpu_usage_percentage',
        'ram_usage_percentage',
        'disk_usage_percentage',
        'total_mbit_per_s',
        'download_rate_kbit',
        'upload_rate_kbit',
        'monthly_bandwidth_mb',
        'monthly_bandwidth_percentage',
        'detailed_scores',
        'limits',
    ];

    protected $casts = [
        'is_healthy' => 'boolean',
        'health_score' => 'float',
        'cpu_usage_percentage' => 'float',
        'ram_usage_percentage' => 'float',
        'disk_usage_percentage' => 'float',
        'total_mbit_per_s' => 'float',
        'download_rate_kbit' => 'float',
        'upload_rate_kbit' => 'float',
        'monthly_bandwidth_mb' => 'float',
        'monthly_bandwidth_percentage' => 'float',
        'detailed_scores' => 'array',
        'limits' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the VPS server that owns this metric.
     */
    public function vpsServer(): BelongsTo
    {
        return $this->belongsTo(VpsServer::class);
    }

    /**
     * Scope for filtering metrics within a time range.
     */
    public function scopeTimeRange($query, string $period)
    {
        return match ($period) {
            'live' => $query->where('created_at', '>=', now()->subMinutes(30)),
            '24h' => $query->where('created_at', '>=', now()->subDay()),
            '1w', 'week' => $query->where('created_at', '>=', now()->subWeek()),
            '1m', 'month' => $query->where('created_at', '>=', now()->subMonth()),
            '3m', 'quarter' => $query->where('created_at', '>=', now()->subMonths(3)),
            default => $query->where('created_at', '>=', now()->subDay()),
        };
    }

    /**
     * Scope for aggregating metrics by time intervals.
     */
    public function scopeAggregateByInterval($query, string $interval)
    {
        return match ($interval) {
            'minute' => $query->selectRaw('
                DATE_FORMAT(created_at, "%Y-%m-%d %H:%i:00") as period,
                AVG(health_score) as avg_health_score,
                AVG(cpu_usage_percentage) as avg_cpu_usage,
                AVG(ram_usage_percentage) as avg_ram_usage,
                AVG(disk_usage_percentage) as avg_disk_usage,
                AVG(total_mbit_per_s) as avg_bandwidth,
                AVG(response_time_ms) as avg_response_time,
                COUNT(*) as data_points
            ')->groupBy('period'),
            
            'hour' => $query->selectRaw('
                DATE_FORMAT(created_at, "%Y-%m-%d %H:00:00") as period,
                AVG(health_score) as avg_health_score,
                AVG(cpu_usage_percentage) as avg_cpu_usage,
                AVG(ram_usage_percentage) as avg_ram_usage,
                AVG(disk_usage_percentage) as avg_disk_usage,
                AVG(total_mbit_per_s) as avg_bandwidth,
                AVG(response_time_ms) as avg_response_time,
                COUNT(*) as data_points
            ')->groupBy('period'),
            
            'day' => $query->selectRaw('
                DATE_FORMAT(created_at, "%Y-%m-%d") as period,
                AVG(health_score) as avg_health_score,
                AVG(cpu_usage_percentage) as avg_cpu_usage,
                AVG(ram_usage_percentage) as avg_ram_usage,
                AVG(disk_usage_percentage) as avg_disk_usage,
                AVG(total_mbit_per_s) as avg_bandwidth,
                AVG(response_time_ms) as avg_response_time,
                COUNT(*) as data_points
            ')->groupBy('period'),
            
            default => $query,
        };
    }

    /**
     * Calculate uptime percentage for a given time period.
     */
    public static function calculateUptime(int $vpsServerId, string $period): float
    {
        $totalChecks = static::where('vps_server_id', $vpsServerId)
            ->timeRange($period)
            ->count();

        if ($totalChecks === 0) {
            return 0.0;
        }

        $healthyChecks = static::where('vps_server_id', $vpsServerId)
            ->timeRange($period)
            ->where('is_healthy', true)
            ->count();

        return round(($healthyChecks / $totalChecks) * 100, 2);
    }
}
