<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VpsMetricDaily extends Model
{
    use HasFactory;

    protected $table = 'vps_metrics_daily';

    protected $fillable = [
        'vps_server_id',
        'date',
        'avg_health_score',
        'min_health_score',
        'max_health_score',
        'uptime_percentage',
        'avg_cpu_usage',
        'max_cpu_usage',
        'avg_ram_usage',
        'max_ram_usage',
        'avg_disk_usage',
        'max_disk_usage',
        'avg_bandwidth_mbit',
        'max_bandwidth_mbit',
        'total_bandwidth_mb',
        'avg_response_time_ms',
        'max_response_time_ms',
        'total_checks',
        'successful_checks',
        'hours_with_data',
        'incidents',
    ];

    protected $casts = [
        'date' => 'date',
        'avg_health_score' => 'float',
        'min_health_score' => 'float',
        'max_health_score' => 'float',
        'uptime_percentage' => 'float',
        'avg_cpu_usage' => 'float',
        'max_cpu_usage' => 'float',
        'avg_ram_usage' => 'float',
        'max_ram_usage' => 'float',
        'avg_disk_usage' => 'float',
        'max_disk_usage' => 'float',
        'avg_bandwidth_mbit' => 'float',
        'max_bandwidth_mbit' => 'float',
        'total_bandwidth_mb' => 'float',
        'incidents' => 'array',
    ];

    /**
     * Get the VPS server that owns this daily metric.
     */
    public function vpsServer(): BelongsTo
    {
        return $this->belongsTo(VpsServer::class);
    }

    /**
     * Scope for filtering by date range.
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }
}
