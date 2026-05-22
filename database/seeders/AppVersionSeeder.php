<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AppVersion;
use Carbon\Carbon;

class AppVersionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Version 2.0.0 - Latest version, available on all platforms
        AppVersion::create([
            'version' => '2.0.0',
            'platform_settings' => [
                'ios' => [
                    'available' => true,
                    'force_update' => false,
                    'is_deprecated' => false,
                    'deprecation_date' => null,
                    'download_url' => 'https://apps.apple.com/app/yourapp',
                    'build_number' => '200',
                ],
                'android' => [
                    'available' => true,
                    'force_update' => false,
                    'is_deprecated' => false,
                    'deprecation_date' => null,
                    'download_url' => 'https://play.google.com/store/apps/details?id=com.yourapp',
                    'build_number' => '200',
                ],
                'windows' => [
                    'available' => true,
                    'force_update' => false,
                    'is_deprecated' => false,
                    'deprecation_date' => null,
                    'download_url' => 'https://microsoft.com/store/apps/yourapp',
                    'build_number' => '200',
                ],
                'macos' => [
                    'available' => true,
                    'force_update' => false,
                    'is_deprecated' => false,
                    'deprecation_date' => null,
                    'download_url' => 'https://apps.apple.com/app/yourapp',
                    'build_number' => '200',
                ],
            ],
            'min_supported_version' => '1.5.0',
            'release_date' => Carbon::now()->subDays(7),
            'release_notes' => "- New UI design\n- Performance improvements\n- Bug fixes\n- Added dark mode",
            'update_message' => 'A new version with exciting features is available!',
            'priority' => 0,
        ]);

        // Version 1.9.0 - Deprecated on iOS and Android, but force update on Windows
        AppVersion::create([
            'version' => '1.9.0',
            'platform_settings' => [
                'ios' => [
                    'available' => true,
                    'force_update' => false,
                    'is_deprecated' => true,
                    'deprecation_date' => Carbon::now()->addDays(30)->toDateTimeString(),
                    'download_url' => 'https://apps.apple.com/app/yourapp',
                    'build_number' => '190',
                ],
                'android' => [
                    'available' => true,
                    'force_update' => false,
                    'is_deprecated' => true,
                    'deprecation_date' => Carbon::now()->addDays(30)->toDateTimeString(),
                    'download_url' => 'https://play.google.com/store/apps/details?id=com.yourapp',
                    'build_number' => '190',
                ],
                'windows' => [
                    'available' => true,
                    'force_update' => true, // Force update on Windows only
                    'is_deprecated' => false,
                    'deprecation_date' => null,
                    'download_url' => 'https://microsoft.com/store/apps/yourapp',
                    'build_number' => '190',
                ],
            ],
            'min_supported_version' => '1.5.0',
            'release_date' => Carbon::now()->subDays(30),
            'release_notes' => "- Bug fixes\n- Stability improvements",
            'update_message' => 'This version will be discontinued soon. Please update to the latest version.',
            'priority' => 0,
        ]);

        // Version 1.5.0 - Active only on Android and macOS
        AppVersion::create([
            'version' => '1.5.0',
            'platform_settings' => [
                'android' => [
                    'available' => true,
                    'force_update' => false,
                    'is_deprecated' => false,
                    'deprecation_date' => null,
                    'download_url' => 'https://play.google.com/store/apps/details?id=com.yourapp',
                    'build_number' => '150',
                ],
                'macos' => [
                    'available' => true,
                    'force_update' => false,
                    'is_deprecated' => true,
                    'deprecation_date' => Carbon::now()->addDays(15)->toDateTimeString(),
                    'download_url' => 'https://apps.apple.com/app/yourapp',
                    'build_number' => '150',
                ],
            ],
            'min_supported_version' => '1.0.0',
            'release_date' => Carbon::now()->subDays(60),
            'release_notes' => "- New features\n- Performance updates",
            'update_message' => 'Update available with new features.',
            'priority' => 0,
        ]);

        // Version 1.0.0 - Blocked on all platforms
        AppVersion::create([
            'version' => '1.0.0',
            'platform_settings' => [
                'ios' => [
                    'available' => false, // Blocked
                    'force_update' => true,
                    'is_deprecated' => true,
                    'deprecation_date' => Carbon::now()->subDays(7)->toDateTimeString(),
                    'download_url' => 'https://apps.apple.com/app/yourapp',
                    'build_number' => '100',
                ],
                'android' => [
                    'available' => false, // Blocked
                    'force_update' => true,
                    'is_deprecated' => true,
                    'deprecation_date' => Carbon::now()->subDays(7)->toDateTimeString(),
                    'download_url' => 'https://play.google.com/store/apps/details?id=com.yourapp',
                    'build_number' => '100',
                ],
                'windows' => [
                    'available' => false, // Blocked
                    'force_update' => true,
                    'is_deprecated' => true,
                    'deprecation_date' => Carbon::now()->subDays(7)->toDateTimeString(),
                    'download_url' => 'https://microsoft.com/store/apps/yourapp',
                    'build_number' => '100',
                ],
                'macos' => [
                    'available' => false, // Blocked
                    'force_update' => true,
                    'is_deprecated' => true,
                    'deprecation_date' => Carbon::now()->subDays(7)->toDateTimeString(),
                    'download_url' => 'https://apps.apple.com/app/yourapp',
                    'build_number' => '100',
                ],
            ],
            'min_supported_version' => null,
            'release_date' => Carbon::now()->subDays(90),
            'release_notes' => "- Initial release",
            'update_message' => 'This version is no longer supported. Please update immediately to continue using the app.',
            'priority' => 10,
        ]);
    }
}
