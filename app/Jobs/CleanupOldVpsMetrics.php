<?php

namespace App\Jobs;

use App\Models\VpsMetric;
use App\Models\VpsMetricHourly;
use App\Models\VpsMetricDaily;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;

class CleanupOldVpsMetrics implements ShouldQueue, ShouldBeUnique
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
        return 'cleanup-old-vps-metrics';
    }

    /**
     * Logger instance
     */
    private $logChanenel = 'vps';
    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Clean up hourly data older than 1 week
            $hourlyRetention = now()->subWeek();
            $deletedHourlyCount = VpsMetricHourly::where('hour_start', '<', $hourlyRetention)->delete();
            
            if ($deletedHourlyCount > 0) {
                Log::channel($this->logChanenel)->info("Cleaned up {$deletedHourlyCount} hourly VPS metrics records older than 1 week.");
            }
            
            // Clean up daily data older than 3 months
            $dailyRetention = now()->subMonths(3);
            $deletedDailyCount = VpsMetricDaily::where('date', '<', $dailyRetention->toDateString())->delete();
            
            if ($deletedDailyCount > 0) {
                Log::channel($this->logChanenel)->info("Cleaned up {$deletedDailyCount} daily VPS metrics records older than 3 months.");
            }
            
            // Raw metrics cleanup is handled by AggregateVpsMetrics job (keeps only 24 hours)
            
            // Clean up orphaned records
            $this->cleanupOrphanedRecords();
            
        } catch (\Exception $e) {
            Log::channel($this->logChanenel)->error("Failed to cleanup old VPS metrics: " . $e->getMessage());
        }
    }

    /**
     * Clean up orphaned records
     */
    private function cleanupOrphanedRecords(): void
    {
        // Clean up raw metrics without valid server
        $orphanedRawCount = VpsMetric::whereDoesntHave('vpsServer')->delete();
        
        // Clean up hourly metrics without valid server
        $orphanedHourlyCount = VpsMetricHourly::whereDoesntHave('vpsServer')->delete();
        
        // Clean up daily metrics without valid server
        $orphanedDailyCount = VpsMetricDaily::whereDoesntHave('vpsServer')->delete();
        
        $totalOrphaned = $orphanedRawCount + $orphanedHourlyCount + $orphanedDailyCount;
        
        if ($totalOrphaned > 0) {
            Log::channel($this->logChanenel)->info("Cleaned up {$totalOrphaned} orphaned VPS metrics records (raw: {$orphanedRawCount}, hourly: {$orphanedHourlyCount}, daily: {$orphanedDailyCount}).");
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::channel($this->logChanenel)->critical("VPS metrics cleanup job failed: " . $exception->getMessage());
    }
}
