<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\AppVersion;
use App\Models\AppMaintenance;

class CheckAppVersion
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get version and platform from headers
        $version = $request->header('X-App-Version');
        $platform = $request->header('X-App-Platform');
        $userIp = $request->ip();

        // Skip check if headers not present (e.g., web requests)
        if (!$version || !$platform) {
            return $next($request);
        }

        // Validate platform
        if (!in_array(strtolower($platform), ['ios', 'android', 'windows', 'macos'])) {
            return response()->json([
                'success' => false,
                'error' => 'invalid_platform',
                'message' => 'Invalid platform specified',
            ], 400);
        }

        $platform = strtolower($platform);

        // Check maintenance mode
        $maintenance = AppMaintenance::getActive();
        $isUnderMaintenance = AppMaintenance::isUnderMaintenance($platform);

        // Allow bypass if IP is whitelisted
        if ($maintenance && $isUnderMaintenance && $maintenance->isIpAllowed($userIp)) {
            $isUnderMaintenance = false;
        }

        if ($isUnderMaintenance && (!$maintenance || !$maintenance->allow_existing_connections)) {
            $maintenanceInfo = AppMaintenance::getMaintenanceInfo($platform);
            
            return response()->json([
                'success' => false,
                'error' => 'maintenance_mode',
                'message' => $maintenanceInfo['message'] ?? 'App is under maintenance',
                'data' => ['maintenance' => $maintenanceInfo],
            ], 503);
        }

        // Check version status
        $versionStatus = AppVersion::checkVersionStatus($version, $platform);

        // Block if version is blocked
        if ($versionStatus['status'] === 'blocked') {
            return response()->json([
                'success' => false,
                'error' => 'version_blocked',
                'message' => $versionStatus['message'],
                'data' => ['version_check' => $versionStatus],
            ], 426); // 426 Upgrade Required
        }

        // Block if version is unknown and not supported
        if ($versionStatus['status'] === 'unknown' && !$versionStatus['is_supported']) {
            return response()->json([
                'success' => false,
                'error' => 'version_not_supported',
                'message' => $versionStatus['message'],
                'data' => ['version_check' => $versionStatus],
            ], 426);
        }

        // Add version info to request for logging/analytics
        $request->merge([
            'app_version' => $version,
            'app_platform' => $platform,
            'version_status' => $versionStatus['status'],
        ]);

        return $next($request);
    }
}
