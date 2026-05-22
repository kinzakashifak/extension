<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppVersion;
use App\Models\AppMaintenance;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AppManagementController extends Controller
{
    /**
     * Check app version and maintenance status
     * This is the main endpoint that mobile apps should call on startup
     */
    public function checkVersion(Request $request): JsonResponse
    {
        $request->validate([
            'version' => 'required|string',
            'platform' => 'required|string|in:ios,android,windows,macos',
            'build_number' => 'nullable|string',
        ]);

        $version = $request->input('version');
        $platform = $request->input('platform');
        $userIp = $request->ip();

        // Check maintenance mode first
        $maintenanceInfo = AppMaintenance::getMaintenanceInfo($platform);
        $isUnderMaintenance = AppMaintenance::isUnderMaintenance($platform);

        // Check if IP is allowed to bypass maintenance
        $maintenance = AppMaintenance::getActive();
        if ($maintenance && $isUnderMaintenance && $maintenance->isIpAllowed($userIp)) {
            $isUnderMaintenance = false;
        }

        // Check version status
        $versionStatus = AppVersion::checkVersionStatus($version, $platform);

        // Combine responses
        $response = [
            'version_check' => $versionStatus,
            'maintenance' => $maintenanceInfo,
            'server_time' => now()->toIso8601String(),
        ];

        // If under maintenance and not allowing existing connections, block
        if ($isUnderMaintenance && (!$maintenance || !$maintenance->allow_existing_connections)) {
            return response()->json([
                'success' => false,
                'error' => 'maintenance_mode',
                'data' => $response,
            ], 503);
        }

        // If version is blocked, return error
        if ($versionStatus['status'] === 'blocked') {
            return response()->json([
                'success' => false,
                'error' => 'version_blocked',
                'data' => $response,
            ], 426); // 426 Upgrade Required
        }

        // If version is unknown or unavailable
        if (in_array($versionStatus['status'], ['unknown', 'unavailable']) && !$versionStatus['is_supported']) {
            return response()->json([
                'success' => false,
                'error' => $versionStatus['status'] === 'unavailable' ? 'version_unavailable' : 'version_unknown',
                'data' => $response,
            ], 426);
        }

        return response()->json([
            'success' => true,
            'data' => $response,
        ]);
    }

    /**
     * Get maintenance status only
     */
    public function maintenanceStatus(Request $request): JsonResponse
    {
        $request->validate([
            'platform' => 'nullable|string|in:ios,android,windows,macos,all',
        ]);

        $platform = $request->input('platform');
        $maintenanceInfo = AppMaintenance::getMaintenanceInfo($platform);

        return response()->json([
            'success' => true,
            'data' => [
                'maintenance' => $maintenanceInfo,
                'is_maintenance' => AppMaintenance::isActive(),
            ],
        ]);
    }

    /**
     * Get latest version info
     */
    public function latestVersion(Request $request): JsonResponse
    {
        $request->validate([
            'platform' => 'required|string|in:ios,android,windows,macos',
        ]);

        $platform = $request->input('platform');
        $latestVersion = AppVersion::getLatestVersion($platform);

        if (!$latestVersion) {
            return response()->json([
                'success' => false,
                'message' => 'No version found for this platform',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'version' => $latestVersion->version,
                'build_number' => $latestVersion->getBuildNumberFor($platform),
                'release_date' => $latestVersion->release_date?->toIso8601String(),
                'release_notes' => $latestVersion->release_notes,
                'download_url' => $latestVersion->getDownloadUrlFor($platform),
            ],
        ]);
    }

    /**
     * Get all supported versions for a platform
     */
    public function supportedVersions(Request $request): JsonResponse
    {
        $request->validate([
            'platform' => 'required|string|in:ios,android,windows,macos',
        ]);

        $platform = $request->input('platform');
        
        $versions = AppVersion::forPlatform($platform)
            ->orderByRaw("
                CAST(SUBSTRING_INDEX(version, '.', 1) AS UNSIGNED) DESC,
                CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(version, '.', 2), '.', -1) AS UNSIGNED) DESC,
                CAST(SUBSTRING_INDEX(version, '.', -1) AS UNSIGNED) DESC
            ")
            ->get()
            ->filter(function ($version) use ($platform) {
                return $version->isAvailableFor($platform) && !$version->isDeprecatedFor($platform);
            })
            ->map(function ($version) use ($platform) {
                return [
                    'version' => $version->version,
                    'build_number' => $version->getBuildNumberFor($platform),
                    'release_date' => $version->release_date?->toIso8601String(),
                    'is_deprecated' => $version->isDeprecatedFor($platform),
                    'deprecation_date' => $version->getDeprecationDateFor($platform),
                    'force_update' => $version->isForceUpdateFor($platform),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $versions,
        ]);
    }
}
