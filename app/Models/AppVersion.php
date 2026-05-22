<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class AppVersion extends Model
{
    protected $fillable = [
        'version',
        'platform_settings',
        'min_supported_version',
        'release_date',
        'release_notes',
        'update_message',
        'priority',
    ];

    protected $casts = [
        'platform_settings' => 'array',
        'release_date' => 'datetime',
    ];

    /**
     * Available platforms
     */
    const PLATFORMS = ['ios', 'android', 'windows', 'macos'];

    /**
     * Get settings for a specific platform
     */
    public function getSettingsForPlatform(string $platform): ?array
    {
        return $this->platform_settings[$platform] ?? null;
    }

    /**
     * Check if version is available for a platform
     */
    public function isAvailableFor(string $platform): bool
    {
        $settings = $this->getSettingsForPlatform($platform);
        return $settings['available'] ?? false;
    }

    /**
     * Check if force update is enabled for a platform
     */
    public function isForceUpdateFor(string $platform): bool
    {
        $settings = $this->getSettingsForPlatform($platform);
        return $settings['force_update'] ?? false;
    }

    /**
     * Check if deprecated for a platform
     */
    public function isDeprecatedFor(string $platform): bool
    {
        $settings = $this->getSettingsForPlatform($platform);
        return $settings['is_deprecated'] ?? false;
    }

    /**
     * Get deprecation date for a platform
     */
    public function getDeprecationDateFor(string $platform): ?Carbon
    {
        $settings = $this->getSettingsForPlatform($platform);
        $date = $settings['deprecation_date'] ?? null;
        return $date ? Carbon::parse($date) : null;
    }

    /**
     * Get download URL for a platform
     */
    public function getDownloadUrlFor(string $platform): ?string
    {
        $settings = $this->getSettingsForPlatform($platform);
        return $settings['download_url'] ?? null;
    }

    /**
     * Get build number for a platform
     */
    public function getBuildNumberFor(string $platform): ?string
    {
        $settings = $this->getSettingsForPlatform($platform);
        return $settings['build_number'] ?? null;
    }

    /**
     * Set settings for a specific platform
     */
    public function setSettingsForPlatform(string $platform, array $settings): void
    {
        $platformSettings = $this->platform_settings ?? [];
        $platformSettings[$platform] = $settings;
        $this->platform_settings = $platformSettings;
    }

    /**
     * Get all configured platforms for this version
     */
    public function getConfiguredPlatforms(): array
    {
        return array_keys($this->platform_settings ?? []);
    }

    /**
     * Get all available platforms for this version
     */
    public function getAvailablePlatforms(): array
    {
        $available = [];
        foreach ($this->platform_settings ?? [] as $platform => $settings) {
            if ($settings['available'] ?? false) {
                $available[] = $platform;
            }
        }
        return $available;
    }

    /**
     * Scope: Get versions available for a platform
     */
    public function scopeForPlatform(Builder $query, string $platform): Builder
    {
        return $query->whereRaw("JSON_EXTRACT(platform_settings, '$.\"{$platform}\".available') = true");
    }

    /**
     * Check if version is about to be deprecated for a platform (within X days)
     */
    public function isNearingDeprecationFor(string $platform, int $days = 30): bool
    {
        if (!$this->isDeprecatedFor($platform)) {
            return false;
        }

        $deprecationDate = $this->getDeprecationDateFor($platform);
        if (!$deprecationDate) {
            return false;
        }

        return $deprecationDate->isFuture() 
            && $deprecationDate->diffInDays(now()) <= $days;
    }

    /**
     * Check if version is already deprecated and blocked for a platform
     */
    public function isBlockedFor(string $platform): bool
    {
        if (!$this->isDeprecatedFor($platform)) {
            return false;
        }

        $deprecationDate = $this->getDeprecationDateFor($platform);
        return $deprecationDate && $deprecationDate->isPast();
    }

    /**
     * Get days remaining until deprecation for a platform
     */
    public function daysUntilDeprecationFor(string $platform): ?int
    {
        if (!$this->isDeprecatedFor($platform)) {
            return null;
        }

        $deprecationDate = $this->getDeprecationDateFor($platform);
        if (!$deprecationDate || $deprecationDate->isPast()) {
            return null;
        }

        return (int) now()->diffInDays($deprecationDate, false);
    }

    /**
     * Compare version strings (semantic versioning)
     */
    public static function compareVersions(string $version1, string $version2): int
    {
        return version_compare($version1, $version2);
    }

    /**
     * Check if a version meets minimum requirements
     */
    public function meetsMinimumVersion(string $userVersion): bool
    {
        if (!$this->min_supported_version) {
            return true;
        }

        return self::compareVersions($userVersion, $this->min_supported_version) >= 0;
    }

    /**
     * Get the latest version for a platform
     */
    public static function getLatestVersion(string $platform): ?self
    {
        $versions = self::forPlatform($platform)
            ->orderByRaw("
                CAST(SUBSTRING_INDEX(version, '.', 1) AS UNSIGNED) DESC,
                CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(version, '.', 2), '.', -1) AS UNSIGNED) DESC,
                CAST(SUBSTRING_INDEX(version, '.', -1) AS UNSIGNED) DESC
            ")
            ->get();

        // Filter out deprecated/blocked versions
        foreach ($versions as $version) {
            if (!$version->isBlockedFor($platform)) {
                return $version;
            }
        }

        return null;
    }

    /**
     * Check version status for a given user version and platform
     */
    public static function checkVersionStatus(string $userVersion, string $platform): array
    {
        $latestVersion = self::getLatestVersion($platform);
        
        $userVersionRecord = self::where('version', $userVersion)->first();

        // Version not found in database
        if (!$userVersionRecord) {
            return [
                'status' => 'unknown',
                'force_update' => false,
                'is_supported' => false,
                'message' => 'This version is not recognized. Please update to the latest version.',
                'latest_version' => $latestVersion?->version,
                'download_url' => $latestVersion?->getDownloadUrlFor($platform),
            ];
        }

        // Check if version exists but is blocked for this platform
        if ($userVersionRecord->isBlockedFor($platform)) {
            return [
                'status' => 'blocked',
                'force_update' => true,
                'is_supported' => false,
                'message' => $userVersionRecord->update_message ?? 'This version is no longer supported. Please update immediately.',
                'latest_version' => $latestVersion?->version,
                'download_url' => $latestVersion?->getDownloadUrlFor($platform),
            ];
        }

        // Version exists but not available for this platform (never configured)
        if (!$userVersionRecord->isAvailableFor($platform)) {
            return [
                'status' => 'unavailable',
                'force_update' => false,
                'is_supported' => false,
                'message' => 'This version is not available for your platform. Please update to the latest version.',
                'latest_version' => $latestVersion?->version,
                'download_url' => $latestVersion?->getDownloadUrlFor($platform),
            ];
        }

        // Version has force update enabled
        if ($userVersionRecord->isForceUpdateFor($platform)) {
            return [
                'status' => 'force_update',
                'force_update' => true,
                'is_supported' => true,
                'message' => $userVersionRecord->update_message ?? 'A critical update is available. Please update now.',
                'latest_version' => $latestVersion?->version,
                'download_url' => $latestVersion?->getDownloadUrlFor($platform),
                'priority' => $userVersionRecord->priority,
            ];
        }

        // Version is nearing deprecation
        if ($userVersionRecord->isNearingDeprecationFor($platform)) {
            return [
                'status' => 'deprecated_soon',
                'force_update' => false,
                'is_supported' => true,
                'message' => $userVersionRecord->update_message ?? sprintf(
                    'This version will be discontinued in %d days. Please update soon.',
                    $userVersionRecord->daysUntilDeprecationFor($platform)
                ),
                'latest_version' => $latestVersion?->version,
                'download_url' => $latestVersion?->getDownloadUrlFor($platform),
                'days_until_deprecation' => $userVersionRecord->daysUntilDeprecationFor($platform),
            ];
        }

        // Check if there's a newer version available
        if ($latestVersion && self::compareVersions($userVersion, $latestVersion->version) < 0) {
            return [
                'status' => 'update_available',
                'force_update' => false,
                'is_supported' => true,
                'message' => 'A new version is available.',
                'latest_version' => $latestVersion->version,
                'download_url' => $latestVersion->getDownloadUrlFor($platform),
                'release_notes' => $latestVersion->release_notes,
            ];
        }

        // Version is up to date
        return [
            'status' => 'up_to_date',
            'force_update' => false,
            'is_supported' => true,
            'message' => 'You are using the latest version.',
            'latest_version' => $userVersion,
        ];
    }
}
