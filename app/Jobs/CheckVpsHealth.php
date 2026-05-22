<?php

namespace App\Jobs;

use App\Models\VpsGroup;
use App\Models\VpsServer;
use App\Models\VpsMetric;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Carbon\Carbon;

class CheckVpsHealth implements ShouldQueue, ShouldBeUnique
{
    use Queueable, Dispatchable, InteractsWithQueue, SerializesModels;

    public $uniqueFor = 3600;

    public function uniqueId(): string
    {
        return 'global-vps-health-check';
    }

    public function handle(): void
    {
        $servers = VpsServer::all();

        if ($servers->isEmpty()) {
            Log::channel('vps')->info("No VPS servers found for health check.");
            return;
        }

        $startTime = microtime(true);
        $now = Carbon::now();

        // First, ping all servers to check connectivity
        $pingResults = $this->pingServers($servers);

        // Separate reachable and unreachable servers
        $reachableServers = $pingResults->filter(fn($result) => $result['reachable'])->pluck('server');
        $unreachableServers = $pingResults->filter(fn($result) => !$result['reachable'])->pluck('server');

        // Handle unreachable servers
        foreach ($unreachableServers as $server) {
            $pingResult = $pingResults->first(fn($result) => $result['server']->id === $server->id);
            $errorMessage = "Ping failed to {$server->ip_address}";

            $this->handleUnreachableServer($server, $errorMessage);

            if ($this->shouldStoreMetric($now)) {
                $this->storeRawMetric($server, null, $pingResult['ping_time_ms'], false, $errorMessage);
            }
        }

        // Only run health checks on reachable servers
        if ($reachableServers->isEmpty()) {
            Log::channel('vps')->info("No reachable servers for health check.");
            $this->assignServerRoles();
            return;
        }

        // Store request start times for each server
        $requestStartTimes = [];

        // Concurrent API calls for better performance
        $responses = Http::pool(function (Pool $pool) use ($reachableServers, &$requestStartTimes) {
            foreach ($reachableServers as $server) {
                $url = "http://{$server->ip_address}:5001/api/vps-health";

                // Record when this specific request starts
                $requestStartTimes[$server->id] = microtime(true);

                $pool->as($server->id)
                    ->timeout(30)
                    ->retry(2, 1000)
                    ->post($url, [
                        'max_bandwidth_monthly' => $server->bandwidth,
                        'max_bandwidth_per_mb' => $server->bandwidth_limit_per_second,
                        'max_cpu_usage' => $server->cpu_limit,
                        'max_ram_usage' => $server->ram_limit,
                        'max_disk_usage' => $server->disk_limit,
                    ]);
            }
        });

        $processedCount = 0;
        $errorCount = 0;

        foreach ($reachableServers as $server) {
            $response = $responses[$server->id];
            $pingResult = $pingResults->first(fn($result) => $result['server']->id === $server->id);

            try {
                if ($response instanceof \Exception) {
                    throw $response;
                }

                if (!$response->successful()) {
                    throw new \Exception("HTTP {$response->status()}: " . $response->body());
                }

                $data = $response->json();

                // Update server-level stats
                $server->update([
                    'cpu_usage' => $data['cpu_usage_percentage'],
                    'ram_usage' => $data['ram_usage_percentage'],
                    'disk_usage' => $data['disk_usage_percentage'],
                    'total_mbit_per_s' => $data['live_bandwidth']['total_mbit_per_s'] ?? null,
                    'health_score' => $data['health_score'],
                    'status' => $data['health_score'] >= 60,
                ]);

                // Store raw metric only every 5 minutes (smart sampling)
                if ($this->shouldStoreMetric($now)) {
                    // Use ping time instead of API response time
                    $this->storeRawMetric($server, $data, $pingResult['ping_time_ms'], true);
                }

                $processedCount++;

                if ($data['health_score'] < 70) {
                    Log::channel('vps')->warning("VPS {$server->ip_address} health score: {$data['health_score']}%");
                }
            } catch (\Exception $e) {
                if ($this->shouldStoreMetric($now)) {
                    // Use ping time instead of API response time
                    $this->storeRawMetric($server, null, $pingResult['ping_time_ms'], false, $e->getMessage());
                }

                $this->handleServerError($server, $e->getMessage());
                $errorCount++;
            }
        }

        $this->assignServerRoles();

        $executionTime = round((microtime(true) - $startTime) * 1000);
        Log::channel('vps')->info("Health check completed: {$processedCount} successful, {$errorCount} errors, {$unreachableServers->count()} unreachable, {$executionTime}ms");
    }

    /**
     * Ping all servers and return results
     */
    private function pingServers($servers)
    {
        $results = collect();

        foreach ($servers as $server) {
            $startTime = microtime(true);
            $reachable = $this->pingServer($server->ip_address);
            $endTime = microtime(true);

            $pingTimeMs = $reachable ? round(($endTime - $startTime) * 1000) : null;

            $results->push([
                'server' => $server,
                'reachable' => $reachable,
                'ping_time_ms' => $pingTimeMs
            ]);
        }

        return $results;
    }

    private function pingServer(string $ip): bool
    {
        // Try to use exec to ping
        if (function_exists('exec')) {
            // On Linux: ping -c 1 -W 1 $ip
            // On Windows: ping -n 1 -w 1000 $ip
            $command = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN'
                ? "ping -n 1 -w 1000 $ip"
                : "ping -c 1 -W 1 $ip";

            @exec($command, $output, $status);

            // On success, ping returns 0
            return $status === 0;
        }

        // Fallback: try to connect to port 22 (SSH) with a timeout of 1 second
        $fp = @fsockopen($ip, 22, $errno, $errstr, 1);
        if ($fp) {
            fclose($fp);
            return true;
        }

        return false;
    }

    private function shouldStoreMetric(Carbon $timestamp): bool
    {
        return $timestamp->minute % 5 === 0;
    }

    private function storeRawMetric(VpsServer $server, ?array $data, ?float $responseTimeMs, bool $isHealthy, ?string $errorMessage = null): void
    {
        $metricData = [
            'vps_server_id' => $server->id,
            'is_healthy' => $isHealthy,
            'response_time_ms' => $responseTimeMs, // Now stores ping time
            'error_message' => $errorMessage,
        ];

        if ($data && $isHealthy) {
            $liveBandwidth = $data['live_bandwidth'] ?? [];
            $monthlyBandwidth = $data['monthly_bandwidth'] ?? [];

            $metricData = array_merge($metricData, [
                'health_score' => $data['health_score'],
                'cpu_usage_percentage' => $data['cpu_usage_percentage'],
                'ram_usage_percentage' => $data['ram_usage_percentage'],
                'disk_usage_percentage' => $data['disk_usage_percentage'],
                'total_mbit_per_s' => $liveBandwidth['total_mbit_per_s'] ?? null,
                'download_rate_kbit' => $this->parseRateString($liveBandwidth['download_rate'] ?? '0'),
                'upload_rate_kbit' => $this->parseRateString($liveBandwidth['upload_rate'] ?? '0'),
                'monthly_bandwidth_mb' => $monthlyBandwidth['total_mb'] ?? null,
                'detailed_scores' => $data['detailed_scores'] ?? null,
                'limits' => $data['limits'] ?? null,
            ]);
        } else {
            $metricData = array_merge($metricData, [
                'health_score' => 0,
                'cpu_usage_percentage' => 0,
                'ram_usage_percentage' => 0,
                'disk_usage_percentage' => 0,
                'total_mbit_per_s' => 0,
            ]);
        }

        VpsMetric::create($metricData);
    }

    private function handleServerError(VpsServer $server, string $errorMessage): void
    {
        $server->update([
            'status' => false,
            'health_score' => 0,
            'cpu_usage' => 0,
            'ram_usage' => 0,
            'disk_usage' => 0,
            'total_mbit_per_s' => 0,
        ]);

        $formattedError = "**VPS:** `{$server->name}`\n**IP:** `{$server->ip_address}`\n**Error:** `{$errorMessage}`";
        Log::channel('vps')->error("❌ Health Check Failed\n" . $formattedError);
    }

    private function handleUnreachableServer(VpsServer $server, string $errorMessage): void
    {
        $server->update([
            'status' => false,
            'health_score' => 0,
            'cpu_usage' => 0,
            'ram_usage' => 0,
            'disk_usage' => 0,
            'total_mbit_per_s' => 0,
        ]);

        $formattedError = "**VPS:** `{$server->name}`\n**IP:** `{$server->ip_address}`\n**Error:** `{$errorMessage}`";
        Log::channel('vps')->error("❌ Ping Failed\n" . $formattedError);
    }

    private function assignServerRoles(): void
    {
        try {
            $groups = VpsGroup::with('servers')->get();

            foreach ($groups as $group) {
                $servers = $group->servers->sortByDesc('health_score');
                $primarySet = false;
                $fallbackPrimaryId = $servers->first()?->id;

                foreach ($servers as $server) {
                    $score = $server->health_score;

                    if ($score >= 80 && !$primarySet) {
                        $group->servers()->updateExistingPivot($server->id, ['role' => 'primary']);
                        $primarySet = true;
                    } elseif ($score >= 60) {
                        $group->servers()->updateExistingPivot($server->id, ['role' => 'secondary']);
                    } else {
                        $group->servers()->updateExistingPivot($server->id, ['role' => 'inactive']);
                    }
                }

                if (!$primarySet && $fallbackPrimaryId) {
                    $fallbackServer = $servers->first();
                    $group->servers()->updateExistingPivot($fallbackPrimaryId, ['role' => 'primary']);

                    $logMsg = "Fallback primary assigned in group '{$group->name}' — no server had health ≥ 80. Assigned VPS '{$fallbackServer->name}' (IP: {$fallbackServer->ip_address}, Score: {$fallbackServer->health_score}).";
                    Log::channel('vps')->warning($logMsg);
                }
            }
        } catch (\Exception $e) {
            Log::channel('vps')->error("❌ Role Assignment Failed\nError: `{$e->getMessage()}`");
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical("Health check job failed: " . $exception->getMessage());
    }

    /**
     * Parse bandwidth rate strings like "26.48 kbit/s" to float values
     */
    private function parseRateString(string $rateString): float
    {
        if (empty($rateString) || $rateString === '0') {
            return 0.0;
        }

        // Extract numeric value from strings like "26.48 kbit/s", "840 bit/s", "1.00 kbit/s"
        if (preg_match('/([0-9.]+)\s*(k?bit\/s|bit\/s)/', $rateString, $matches)) {
            $value = (float) $matches[1];
            $unit = $matches[2];

            // Convert bit/s to kbit/s if needed
            if ($unit === 'bit/s') {
                return $value / 1000; // Convert bits to kilobits
            }

            return $value; // Already in kbit/s
        }

        // Fallback: try to extract any numeric value
        if (preg_match('/([0-9.]+)/', $rateString, $matches)) {
            return (float) $matches[1];
        }

        return 0.0;
    }
}
