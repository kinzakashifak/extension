<?php

namespace App\Observers;

use App\Models\Server;
use App\Models\VpsGroup;
use App\Models\SubServer;
use App\Models\VpsServer;
use App\Services\LocationService;
use Illuminate\Support\Facades\Log;

class VpsServerObserver
{
    /**
     * Handle the VpsServer "created" event.
     */
    public function created(VpsServer $vpsServer)
    {
        // 1. Lookup location
        $locationService = app(LocationService::class);
        $rawLocationData = $locationService->getLocationFromIP($vpsServer->ip_address);

        // Normalize
        $locationData = $this->normalizeResponse($rawLocationData, $rawLocationData['provider'] ?? 'unknown');

        $countryName = $locationData['country_name'] ?? 'Unknown';
        $countryCode = $locationData['country'] ?? 'XX'; // unified key
        $city = $locationData['city'] ?? 'Unknown';
        $lat = $locationData['lat'] ?? null;
        $lon = $locationData['lon'] ?? null;

        // Save country + city in vps_servers
        $vpsServer->updateQuietly([
            'country_code' => $countryCode,
            'city' => $city,
        ]);

        // 2. Create/find VPS group per city
        $group = VpsGroup::firstOrCreate(
            [
                'city' => $city,
                'country_code' => $countryCode,
            ],
            [
                'name' => "{$city}, {$countryName}",   // nice display name
                'country_name' => $countryName,
                'description' => "Group for all VPS servers in {$city}, {$countryName}",
            ]
        );

        // Attach VPS server to group
        $group->servers()->syncWithoutDetaching([$vpsServer->id]);

        // 3. Create/find main Server entry (VPN server per country)
        $server = Server::firstOrCreate(
            ['name' => $countryName],
            [
                'country_code' => $countryCode,
                'flag_url' => $this->getFlagUrl($countryCode),
                'type' => 'premium',
                'status' => true,
                'latitude' => $lat,
                'longitude' => $lon,
                'windows' => true,
                'macos' => true,
                'ios' => true,
                'android' => true,
            ]
        );

        // 4. Create/find Sub-server per city under the country’s server
        $subServerName = "{$city}";

        SubServer::firstOrCreate(
            [
                'server_id' => $server->id,
                'vps_group_id' => $group->id,
                'name' => $subServerName,
            ],
            ['status' => true]
        );
    }

    public function deleting(VpsServer $vpsServer)
    {
        // Find VPS groups that this server is attached to BEFORE deletion
        $vpsGroups = $vpsServer->groups()->get();

        foreach ($vpsGroups as $group) {
            // Check if this group has only one server (the one being deleted)
            $serverCount = $group->servers()->count();

            if ($serverCount <= 1) {
                // First, collect main server IDs that will be affected BEFORE deleting sub-servers
                $subServers = SubServer::where('vps_group_id', $group->id)->get();
                $affectedMainServerIds = $subServers->pluck('server_id')->unique();

                // Now delete the sub-servers
                foreach ($subServers as $subServer) {
                    $subServer->delete();
                }

                // Delete the VPS group (pivot table entries will be deleted automatically due to cascade)
                $group->delete();

                // Now check each affected main server for orphaned status
                foreach ($affectedMainServerIds as $mainServerId) {
                    $this->checkAndCleanupMainServer($mainServerId);
                }
            }
        }
    }

    public function deleted(VpsServer $vpsServer)
    {
        // This method can remain empty or be used for logging
        // The cleanup is now handled in the deleting() method
    }

    private function getFlagUrl(string $countryCode): string
    {
        return "https://flagcdn.com/w160/" . strtolower($countryCode) . ".png";
    }

    protected function normalizeResponse(array $data, string $provider): array
    {
        if ($provider === 'ip-api') {
            return [
                'ip' => $data['query'] ?? null,
                'city' => $data['city'] ?? null,
                'region' => $data['regionName'] ?? $data['region'] ?? null,
                'country' => $data['countryCode'] ?? null,  // ISO2 code
                'country_name' => $data['country'] ?? null,
                'lat' => $data['lat'] ?? null,
                'lon' => $data['lon'] ?? null,
                'timezone' => $data['timezone'] ?? null,
                'org' => $data['org'] ?? null,
                'provider' => 'ip-api',
                'formatted' => $data['formatted'] ?? null,
            ];
        }

        if ($provider === 'ipinfo') {
            [$lat, $lon] = isset($data['loc']) ? explode(',', $data['loc']) : [null, null];

            return [
                'ip' => $data['ip'] ?? null,
                'city' => $data['city'] ?? null,
                'region' => $data['region'] ?? null,
                'country' => $data['country'] ?? null, // already ISO2
                'country_name' => $data['country_name'] ?? $data['country'] ?? null,
                'lat' => $lat,
                'lon' => $lon,
                'timezone' => $data['timezone'] ?? null,
                'org' => $data['org'] ?? null,
                'provider' => 'ipinfo',
                'formatted' => $data['formatted'] ?? null,
            ];
        }

        return [];
    }

    /**
     * Check and clean up a specific main server if it has no sub-servers left
     */
    private function checkAndCleanupMainServer($mainServerId)
    {
        $mainServer = Server::find($mainServerId);
        
        if (!$mainServer) {
            return;
        }

        // Check if this main server has any remaining sub-servers
        $remainingSubServers = SubServer::where('server_id', $mainServerId)->count();

        // If no sub-servers remain, disable the main server
        if ($remainingSubServers === 0) {
            // Uncomment the line below if you want to delete orphaned main servers completely
            // $mainServer->delete();
            
            // Or just disable it instead of deleting (safer approach)
            $mainServer->update(['status' => false]);
        }
    }
}
