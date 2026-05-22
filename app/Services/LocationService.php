<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LocationService
{
    /**
     * Get human-readable location from IP with fallback.
     */
    public function getLocationFromIP(string $ip): array
    {
        if ($this->isLocalIP($ip)) {
            return [
                'city' => 'Localhost',
                'country' => null,
                'countryCode' => null,
                'lat' => null,
                'lon' => null,
                'formatted' => 'Localhost',
            ];
        }

        return Cache::remember("ip_location_{$ip}", now()->addMinutes(5), function () use ($ip) {
            // Try primary
            $location = $this->getFromIpApi($ip);
            if ($location !== null) {
                return $location;
            }

            // Fallback
            $location = $this->getFromIpInfo($ip);
            if ($location !== null) {
                return $location;
            }

            return [
                'city' => null,
                'country' => null,
                'countryCode' => null,
                'lat' => null,
                'lon' => null,
                'formatted' => 'Unknown',
            ];
        });
    }

    protected function getFromIpApi(string $ip): ?array
    {
        try {
            $res = Http::timeout(4)->get("http://ip-api.com/json/{$ip}");
            if ($res->failed() || $res->json('status') !== 'success') {
                return null;
            }

            $data = $res->json();
            $data['provider'] = 'ip-api';
            $data['formatted'] = collect([$data['city'], $data['regionName'] ?? null, $data['country']])->filter()->implode(', ');

            return $data;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function getFromIpInfo(string $ip): ?array
    {
        try {
            $token = config('services.ipinfo.token');
            $res = Http::timeout(4)->get("https://ipinfo.io/{$ip}/json?token={$token}");
            if ($res->failed()) {
                return null;
            }

            $data = $res->json();
            $data['provider'] = 'ipinfo';
            $data['formatted'] = collect([$data['city'] ?? null, $data['region'] ?? null, $data['country'] ?? null])->filter()->implode(', ');

            return $data;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function isLocalIP(string $ip): bool
    {
        return in_array($ip, ['127.0.0.1', '::1']) ||
            str_starts_with($ip, '192.168.') ||
            str_starts_with($ip, '10.') ||
            str_starts_with($ip, '172.');
    }
}
