<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class AppMaintenance extends Model
{
    protected $table = 'app_maintenance';

    protected $fillable = [
        'is_enabled',
        'title',
        'message',
        'scheduled_start',
        'scheduled_end',
        'affected_platforms',
        'contact_email',
        'contact_phone',
        'allowed_ips',
        'estimated_duration_minutes',
        'allow_existing_connections',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'scheduled_start' => 'datetime',
        'scheduled_end' => 'datetime',
        'affected_platforms' => 'array',
        'allowed_ips' => 'array',
        'allow_existing_connections' => 'boolean',
    ];

    /**
     * Get the active maintenance record
     */
    public static function getActive(): ?self
    {
        return self::where('is_enabled', true)->first();
    }

    /**
     * Check if maintenance mode is currently active
     */
    public static function isActive(): bool
    {
        $maintenance = self::getActive();
        
        if (!$maintenance) {
            return false;
        }

        // Check if scheduled maintenance is within the time window
        if ($maintenance->scheduled_start && $maintenance->scheduled_end) {
            return now()->between($maintenance->scheduled_start, $maintenance->scheduled_end);
        }

        // If no schedule, maintenance is active
        return true;
    }

    /**
     * Check if a specific platform is affected
     */
    public static function isPlatformAffected(string $platform): bool
    {
        $maintenance = self::getActive();
        
        if (!$maintenance) {
            return false;
        }

        // If no platforms specified, all are affected
        if (!$maintenance->affected_platforms || empty($maintenance->affected_platforms)) {
            return true;
        }

        return in_array($platform, $maintenance->affected_platforms) 
            || in_array('all', $maintenance->affected_platforms);
    }

    /**
     * Check if maintenance affects a platform within the time window
     */
    public static function isUnderMaintenance(string $platform): bool
    {
        if (!self::isActive()) {
            return false;
        }

        return self::isPlatformAffected($platform);
    }

    /**
     * Get maintenance info for API response
     */
    public static function getMaintenanceInfo(?string $platform = null): ?array
    {
        $maintenance = self::getActive();
        
        if (!$maintenance) {
            return null;
        }

        $isActive = self::isActive();
        $isPlatformAffected = $platform ? self::isPlatformAffected($platform) : true;

        if (!$isActive) {
            return null;
        }

        $response = [
            'is_maintenance' => $isActive && $isPlatformAffected,
            'title' => $maintenance->title,
            'message' => $maintenance->message,
            'contact_email' => $maintenance->contact_email,
            'contact_phone' => $maintenance->contact_phone,
            'allow_existing_connections' => $maintenance->allow_existing_connections,
        ];

        if ($maintenance->scheduled_start) {
            $response['scheduled_start'] = $maintenance->scheduled_start->toIso8601String();
        }

        if ($maintenance->scheduled_end) {
            $response['scheduled_end'] = $maintenance->scheduled_end->toIso8601String();
            $response['estimated_duration_minutes'] = $maintenance->estimated_duration_minutes 
                ?? $maintenance->scheduled_end->diffInMinutes($maintenance->scheduled_start);
        }

        // If maintenance hasn't started yet, show scheduled maintenance warning
        if ($maintenance->scheduled_start && $maintenance->scheduled_start->isFuture()) {
            $response['is_maintenance'] = false;
            $response['scheduled_maintenance'] = true;
            $response['starts_in_minutes'] = (int) now()->diffInMinutes($maintenance->scheduled_start);
        }

        return $response;
    }

    /**
     * Check if an IP is allowed to bypass maintenance
     */
    public function isIpAllowed(string $ip): bool
    {
        if (!$this->allowed_ips) {
            return false;
        }

        return in_array($ip, $this->allowed_ips);
    }

    /**
     * Enable maintenance mode
     */
    public static function enable(array $data = []): self
    {
        // Disable all other maintenance records
        self::where('is_enabled', true)->update(['is_enabled' => false]);

        // Create or update maintenance record
        return self::updateOrCreate(
            ['id' => 1],
            array_merge($data, ['is_enabled' => true])
        );
    }

    /**
     * Disable maintenance mode
     */
    public static function disable(): void
    {
        self::where('is_enabled', true)->update(['is_enabled' => false]);
    }
}
