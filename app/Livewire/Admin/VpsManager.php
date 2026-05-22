<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\VpsServer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class VpsManager extends Component
{
    public VpsServer $server;
    public $command;
    public $output = null;

    public $cpuUsage = 0;
    public $ramUsage = 0;
    public $diskUsage = 0;
    public $healthScore = 0;
    public $status = 'unknown';
    public $lastUpdated = null;
    public $isLoading = false;

    public $connectedUsers = [];
    public $totalConnected = 0;
    public $ikev2Connected = 0;
    public $openvpnConnected = 0;
    public $wireguardConnected = 0;

    public $vpnTypeFilter = 'all';

    public $availableScripts = [
        [
            'script' => 'ikev2_wg.sh',
            'label' => 'Run IKEv2 + WireGuard',
            'color' => 'primary',
            'icon' => 'carbon:run-mirror'
        ],
        [
            'script' => 'health.sh',
            'label' => 'Run Health Check',
            'color' => 'success',
            'icon' => 'fluent:check-20-regular'
        ]
    ];

    public function placeholder()
    {
        return <<<'HTML'
<div class="row mt-2">
    <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12 col-12 layout-spacing">
        <div class="card" aria-hidden="true">
            <div class="card-body">
                <h5 class="card-title placeholder-glow">
                    <span class="placeholder col-6"></span>
                </h5>
                <p class="card-text placeholder-glow">
                    <span class="placeholder col-7"></span>
                    <span class="placeholder col-4"></span>
                    <span class="placeholder col-4"></span>
                    <span class="placeholder col-6"></span>
                    <span class="placeholder col-8"></span>
                </p>
            </div>
        </div>
    </div>
</div>
HTML;
    }

    public function mount(VpsServer $vpsServer)
    {
        $this->server = $vpsServer;
        $this->lastUpdated = now();
    }

    public function fetchMetrics()
    {
        try {
            $url = "http://{$this->server->ip_address}:5001/api/vps-health";

            $response = Http::timeout(10)->get($url);

            if (!$response->successful()) {
                throw new \Exception("API request failed with status: {$response->status()}");
            }

            $data = $response->json();

            // Update metrics from API response
            $this->cpuUsage = $data['cpu_usage_percentage'] ?? 0;
            $this->ramUsage = $data['ram_usage_percentage'] ?? 0;
            $this->diskUsage = $data['disk_usage_percentage'] ?? 0;
            $this->healthScore = $data['health_score'] ?? 0;
            $this->status = $data['status'] ?? 'unknown';
            $this->lastUpdated = $data['current_date_utc'] ? \Carbon\Carbon::parse($data['current_date_utc']) : now();

            // Dispatch event to update charts
            $this->dispatch(
                'updateUsage',
                cpu: $this->cpuUsage,
                ram: $this->ramUsage,
                disk: $this->diskUsage,
                health: $this->healthScore,
                status: $this->status
            );
        } catch (\Exception $e) {
            $this->cpuUsage = 0;
            $this->ramUsage = 0;
            $this->diskUsage = 0;
            $this->healthScore = 0;
            $this->status = 'error';

            $this->dispatch('updateUsage', cpu: 0, ram: 0, disk: 0, health: 0, status: 'error');

            $this->dispatch(
                'sweetToast',
                type: 'error',
                message: 'Failed to fetch metrics: ' . $e->getMessage(),
                title: 'API Error!'
            );

            Log::error("Error fetching metrics for {$this->server->ip_address}: " . $e->getMessage());
        }
    }

    public function render()
    {
        /** @disregard @phpstan-ignore-line */
        return view('livewire.admin.vps-manager')
            ->extends('layouts.app')
            ->section('content');
    }

    public function fetchConnectedUsers()
    {
        try {
            $apiUrl = "http://{$this->server->ip_address}:5000/api/vpn/all-connected-users";
            $apiToken = config('app.vps_api_token');

            $response = Http::withHeaders([
                'X-API-Token' => $apiToken
            ])->timeout(20)->get($apiUrl);

            if (!$response->successful()) {
                throw new \Exception("Connected users API request failed with status: {$response->status()}");
            }

            $data = $response->json();

            // Update stats
            $this->totalConnected = $data['total_connected'] ?? 0;
            $this->ikev2Connected = $data['ikev2_connected'] ?? 0;
            $this->openvpnConnected = $data['openvpn_connected'] ?? 0;
            $this->wireguardConnected = $data['wireguard_connected'] ?? 0;

            // Process connected users
            $this->connectedUsers = collect($data['connected_users'] ?? [])->map(function ($user) {
                $vpnType = $user['vpn_type'] ?? 'unknown';

                $name = 'Unknown';
                $ip = 'N/A';
                $uptime = 'N/A';

                switch ($vpnType) {
                    case 'ikev2':
                        $remoteIdentity = $user['remote_identity'] ?? null;
                        if ($remoteIdentity && filter_var($remoteIdentity, FILTER_VALIDATE_IP)) {
                            $name = $user['username'] ?? 'Unknown';
                        } else {
                            $name = $remoteIdentity ?? ($user['username'] ?? 'Unknown');
                        }
                        $ip = $user['remote_ip'] ?? 'N/A';
                        $uptime = $user['uptime'] ?? 'N/A';
                        break;

                    case 'wireguard':
                        $name = $user['name'] ?? 'Unknown';
                        $ip = isset($user['endpoint']) ? explode(':', $user['endpoint'])[0] : 'N/A';
                        $uptime = $user['latest_handshake'] ?? 'N/A';
                        break;

                    case 'openvpn':
                        $name = $user['username'] ?? 'Unknown';
                        $ip = $user['ip_address'] ?? 'N/A';
                        $uptime = $user['connected_since'] ?? 'N/A';
                        break;

                    default:
                        $name = $user['username'] ?? ($user['name'] ?? 'Unknown');
                        $ip = $user['remote_ip']
                            ?? $user['ip_address']
                            ?? $user['endpoint']
                            ?? 'N/A';
                        $uptime = $user['uptime']
                            ?? $user['connected_since']
                            ?? $user['latest_handshake']
                            ?? 'N/A';
                        break;
                }

                return [
                    'name' => $name,
                    'ip_address' => $ip,
                    'uptime' => $uptime,
                    'vpn_type' => $vpnType,
                ];
            })->toArray();

            $this->dispatch('connectedUsersUpdated');
        } catch (\Exception $e) {
            $this->connectedUsers = [];
            $this->totalConnected = 0;
            $this->ikev2Connected = 0;
            $this->openvpnConnected = 0;
            $this->wireguardConnected = 0;

            $this->dispatch(
                'sweetToast',
                type: 'error',
                message: 'Failed to fetch connected users: ' . $e->getMessage(),
                title: 'API Error!'
            );

            Log::error("Error fetching connected users for {$this->server->ip_address}: " . $e->getMessage());
        }
    }

    public function runScript($scriptName)
    {
        $authParam = $this->server->private_key
            ? ['private_key' => base64_encode($this->server->private_key)]
            : ($this->server->password ? ['password' => $this->server->password] : []);

        $baseParams = [
            'vps-ip'      => $this->server->ip_address,
            'vps-domain'  => $this->server->domain,
            'username'    => $this->server->username,
            'script-name' => $scriptName,
        ];

        $baseUrl = config('services.script_runner.url', env('SCRIPT_BASE_URL'));
        $url = $baseUrl . '?' . http_build_query(array_merge($baseParams, $authParam));

        $this->dispatch('open-script-url', url: $url);
        $this->dispatch(
            'sweetToast',
            type: 'info',
            message: 'Opening script runner for: ' . $this->availableScripts[array_search($scriptName, array_column($this->availableScripts, 'script'))]['label'],
            title: 'Script Execution'
        );
    }
}
