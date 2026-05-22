<?php

namespace App\Http\Controllers\Api;

use App\Models\Plan;
use App\Models\Option;
use App\Models\Server;
use App\Models\VpsServer;
use App\Models\Notification;
use App\Models\UserFeedback;
use Illuminate\Http\Request;
use Illuminate\Http\Client\Pool;
use App\Http\Controllers\Controller;
use App\Http\Resources\PlanResource;
use Illuminate\Support\Facades\Http;
use Opcodes\LogViewer\Facades\Cache;
use App\Http\Resources\ServerResource;
use App\Http\Resources\WebServerResource;
use Illuminate\Support\Facades\Validator;

class ResourceController extends Controller
{
    public function servers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'platform' => 'required|string|in:android,ios,macos,windows',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->all()
            ], 400);
        }

        $servers = Server::where($request->platform, true)->with(['subServers.vpsGroup.servers'])->get();

        return response()->json([
            'status' => true,
            'servers' => ServerResource::collection($servers),
        ]);
    }

    public function plans()
    {
        $plans = Plan::active()->get();

        return response()->json([
            'status' => true,
            'plans' => PlanResource::collection($plans),
        ]);
    }

    public function options()
    {
        $options = [
            'tos' => Option::where('key', 'tos')->first()->value ?? '',
            'privacy_policy' => Option::where('key', 'privacy_policy')->first()->value ?? '',
        ];

        return response()->json([
            'tos' => $options['tos'],
            'privacy_policy' => $options['privacy_policy'],
        ]);
    }

    public function notifications()
    {
        $notifications = Notification::all('title', 'message', 'created_at');

        return response()->json([
            'status' => true,
            'notifications' => $notifications,
        ]);
    }

    public function allConnectedUsers()
    {
        $data = Cache::remember('dashboard_connected_users', now()->addMinutes(2), function () {
            $vpsServers = VpsServer::where('status', true)->get(['id', 'name', 'ip_address']);

            if ($vpsServers->isEmpty()) {
                return [
                    'status' => false,
                    'total' => 0,
                    'servers' => [],
                    'connected_users' => [],
                    'error' => 'No active VPS servers available'
                ];
            }

            $apiToken = env('VPS_API_TOKEN');

            try {
                // Make concurrent requests
                $responses = Http::pool(function (Pool $pool) use ($vpsServers, $apiToken) {
                    foreach ($vpsServers as $server) {
                        $pool->as($server->id)
                            ->timeout(20)
                            ->withHeaders(['X-API-Token' => $apiToken])
                            ->get("http://{$server->ip_address}:5000/api/vpn/all-connected-users");
                    }
                });

                $allConnectedUsers = [];
                $serverStats = [];
                $totalConnected = 0;

                foreach ($vpsServers as $server) {
                    $response = $responses[$server->id];
                    $serverData = [
                        'id' => $server->id,
                        'name' => $server->name,
                        'ip_address' => $server->ip_address,
                        'total_connected' => 0,
                        'status' => 'offline'
                    ];

                    // Check if response is an exception (connection error, timeout, etc.)
                    if ($response instanceof \Exception) {
                        $serverData['error'] = 'Connection failed: ' . $response->getMessage();
                    } elseif ($response->successful()) {
                        $data = $response->json();
                        $connectedUsers = $data['connected_users'] ?? [];
                        
                        $serverData['status'] = 'online';
                        $serverData['total_connected'] = $data['total_connected'] ?? 0;
                        $serverData['wireguard_connected'] = $data['wireguard_connected'] ?? 0;
                        $serverData['ikev2_connected'] = $data['ikev2_connected'] ?? 0;
                        $serverData['timestamp'] = $data['timestamp'] ?? now()->toDateTimeString();

                        // Process each connected user
                        foreach ($connectedUsers as $user) {
                            $processedUser = $this->processConnectedUser($user, $server);
                            $allConnectedUsers[] = $processedUser;
                        }

                        $totalConnected += $serverData['total_connected'];
                    } else {
                        $serverData['error'] = 'Failed to fetch data: HTTP ' . $response->status();
                    }

                    $serverStats[] = $serverData;
                }

                return [
                    'status' => true,
                    'total_connected' => $totalConnected,
                    'total_servers' => count($vpsServers),
                    'online_servers' => count(array_filter($serverStats, fn($s) => $s['status'] === 'online')),
                    'servers' => $serverStats,
                    'connected_users' => $allConnectedUsers,
                    'last_updated' => now()->toDateTimeString()
                ];

            } catch (\Exception $e) {
                return [
                    'status' => false,
                    'total' => 0,
                    'servers' => [],
                    'connected_users' => [],
                    'error' => 'Failed to fetch connected users: ' . $e->getMessage()
                ];
            }
        });

        return response()->json($data);
    }

    public function registerClient(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ip' => 'required|ip',
            'client_name' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors()->all()
            ], 422);
        }

        $ip = $request->ip;
        $clientName = $request->client_name;
        $password = $request->password;

        $checkURL = "http://{$ip}:5000/api/ikev2/clients/{$clientName}";
        $registerURL = "http://{$ip}:5000/api/ikev2/clients/generate";

        $headers = [
            'X-API-TOKEN' => env('VPS_API_TOKEN'),
            'Content-Type' => 'application/json',
        ];

        try {
            // Step 1: Try registering
            $registerResponse = Http::withHeaders($headers)
                ->timeout(10)
                ->post($registerURL, [
                    'name' => $clientName,
                    'password' => $password,
                ]);

            if ($registerResponse->successful()) {
                return response()->json([
                    'connected' => true,
                    'message' => 'Client successfully registered.',
                    'data' => $registerResponse->json(),
                ]);
            }

            // Step 2: If failed with 500, delete and retry
            if ($registerResponse->status() === 500) {
                $deleteResponse = Http::withHeaders($headers)
                    ->timeout(5)
                    ->delete($checkURL);

                if ($deleteResponse->successful()) {
                    // Retry registration
                    $retryRegister = Http::withHeaders($headers)
                        ->timeout(10)
                        ->post($registerURL, [
                            'name' => $clientName,
                            'password' => $password,
                        ]);

                    if ($retryRegister->successful()) {
                        return response()->json([
                            'connected' => true,
                            'message' => 'Client registered after retry.',
                            'data' => $retryRegister->json(),
                        ]);
                    }

                    return response()->json([
                        'connected' => false,
                        'message' => 'Registration failed after retry.',
                        'retry_status' => $retryRegister->status(),
                    ], 500);
                }
            }
            return response()->json([
                'connected' => false,
                'message' => 'Initial registration failed.',
                'status' => $registerResponse->status(),
            ], $registerResponse->status());
        } catch (\Exception $e) {
            return response()->json([
                'connected' => false,
                'message' => 'Something went wrong.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function addFeedback(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|max:255',
            'email' => 'required|email',
            'message' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors()->all()
            ], 400);
        }


        $feedback = UserFeedback::create([
            'subject' => $request->subject,
            'email' => $request->email,
            'message' => $request->message,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Feedback added successfully',
            'feedback' => $feedback,
        ], 201);
    }

    public function webServers()
    {
        $servers = Server::where('status', true) // Only active servers
            ->with('activeSubServer') // Eager load the active sub-server
            ->latest()
            ->paginate(10);

        return WebServerResource::collection($servers);
    }
    public function nearestServer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'platform' => 'required|string|in:android,ios,macos,windows',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()->all()
            ], 422);
        }

        $platform = $request->platform;
        $ip = $request->ip();
        $locationData = Http::get("http://ip-api.com/json/{$ip}")->json();

        if (!isset($locationData['lat']) || !isset($locationData['lon'])) {
            return response()->json(['error' => 'Could not determine location'], 422);
        }

        $userLat = $locationData['lat'];
        $userLon = $locationData['lon'];

        // Fetch all servers and filter based on platform
        $servers = Server::where($platform, true)->get(); // Get only servers supporting the platform

        if ($servers->isEmpty()) {
            return response()->json(['error' => 'No servers available for this platform'], 404);
        }

        // Separate free and premium servers
        $freeServers = $servers->where('type', 'free');
        $premiumServers = $servers->where('type', 'premium');

        // Find the closest free server
        $closestFreeServer = $freeServers->map(function ($server) use ($userLat, $userLon) {
            $server->latitude = (float) $server->latitude;
            $server->longitude = (float) $server->longitude;
            $server->distance_km = $this->haversineDistance($userLat, $userLon, $server->latitude, $server->longitude);
            return $server;
        })->sortBy('distance_km')->first();

        // Find the closest premium server
        $closestPremiumServer = $premiumServers->map(function ($server) use ($userLat, $userLon) {
            $server->latitude = (float) $server->latitude;
            $server->longitude = (float) $server->longitude;
            $server->distance_km = $this->haversineDistance($userLat, $userLon, $server->latitude, $server->longitude);
            return $server;
        })->sortBy('distance_km')->first();

        return response()->json([
            'status' => true,
            'free' => $closestFreeServer,
            'server' => $closestPremiumServer,
        ]);
    }
    private function haversineDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // Earth's radius in KM

        $lat1 = deg2rad($lat1);
        $lon1 = deg2rad($lon1);
        $lat2 = deg2rad($lat2);
        $lon2 = deg2rad($lon2);

        $dLat = $lat2 - $lat1;
        $dLon = $lon2 - $lon1;

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos($lat1) * cos($lat2) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c; // Distance in KM
    }

    private function processConnectedUser($user, $server)
    {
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
                    ?? (isset($user['endpoint']) ? explode(':', $user['endpoint'])[0] : null)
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
            'server_name' => $server->name,
            'server_ip' => $server->ip_address,
            'connected' => $user['connected'] ?? true,
            'additional_data' => $this->getAdditionalUserData($user, $vpnType)
        ];
    }

    private function getAdditionalUserData($user, $vpnType)
    {
        switch ($vpnType) {
            case 'wireguard':
                return [
                    'public_key' => $user['public_key'] ?? null,
                    'allowed_ips' => $user['allowed_ips'] ?? null,
                    'transfer_rx' => $user['transfer_rx'] ?? null,
                    'transfer_tx' => $user['transfer_tx'] ?? null,
                    'endpoint' => $user['endpoint'] ?? null
                ];
            
            case 'ikev2':
                return [
                    'remote_identity' => $user['remote_identity'] ?? null,
                    'local_identity' => $user['local_identity'] ?? null
                ];
            
            case 'openvpn':
                return [
                    'bytes_received' => $user['bytes_received'] ?? null,
                    'bytes_sent' => $user['bytes_sent'] ?? null
                ];
            
            default:
                return [];
        }
    }

}
