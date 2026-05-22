<?php

namespace App\Http\Controllers\Admin;

use Firebase\JWT\JWT;
use App\Models\Option;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard');
    }

    public function getMonitorUrl()
    {
        try {
            $monitorBaseUrl = config('services.monitor.base_url');
            $jwtSecret = config('services.monitor.jwt_secret');
            $apiUrl = config('app.url');

            if (! $monitorBaseUrl || ! $jwtSecret) {
                return response()->json(['error' => 'Monitor configuration missing'], 500);
            }

            $monitorApiToken = Option::where('key', 'monitor_api_token')->first()->value ?? null;

            if (! $monitorApiToken) {
                return response()->json(['error' => 'Monitor API token not found'], 404);
            }

            $payload = [
                'api_url' => $apiUrl.'/api',
                'token' => $monitorApiToken,
                'admin_domain' => parse_url($apiUrl, PHP_URL_HOST),
                'admin_name' => env('APP_NAME', 'Admin Panel'),
                'iss' => $apiUrl,
                'aud' => $monitorBaseUrl,
                'iat' => time(),
                'exp' => time() + 1800,
                'jti' => uniqid(),
            ];

            $jwtToken = JWT::encode($payload, $jwtSecret, 'HS256');

            return response()->json([
                'monitor_url' => $monitorBaseUrl.'/api/set-session',
                'payload' => $jwtToken,
            ]);
        } catch (\Exception $e) {
            Log::error('Monitor URL generation failed: '.$e->getMessage());

            return response()->json(['error' => 'Unable to generate monitor URL'], 500);
        }
    }
}
