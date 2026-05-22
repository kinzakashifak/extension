<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\AppVersion;
use Illuminate\Support\Facades\Log;

class AppVersionManagement extends Component
{
    use WithPagination;

    public $showModal = false;
    public $editMode = false;
    public $versionId = null;

    // Shared form fields
    public $version;
    public $min_supported_version;
    public $release_date;
    public $release_notes;
    public $update_message;
    public $priority = 0;

    // Platform-specific settings
    public $platforms = [
        'ios' => [
            'available' => false,
            'force_update' => false,
            'is_deprecated' => false,
            'deprecation_date' => null,
            'download_url' => '',
            'build_number' => '',
        ],
        'android' => [
            'available' => false,
            'force_update' => false,
            'is_deprecated' => false,
            'deprecation_date' => null,
            'download_url' => '',
            'build_number' => '',
        ],
        'windows' => [
            'available' => false,
            'force_update' => false,
            'is_deprecated' => false,
            'deprecation_date' => null,
            'download_url' => '',
            'build_number' => '',
        ],
        'macos' => [
            'available' => false,
            'force_update' => false,
            'is_deprecated' => false,
            'deprecation_date' => null,
            'download_url' => '',
            'build_number' => '',
        ],
    ];

    // Filters
    public $filterPlatform = '';
    public $search = '';

    public $activeTab = 'ios';

    protected $rules = [
        'version' => 'required|string|max:50',
        'min_supported_version' => 'nullable|string|max:50',
        'release_date' => 'nullable|date',
        'release_notes' => 'nullable|string',
        'update_message' => 'nullable|string|max:500',
        'priority' => 'integer|min:0|max:10',
    ];

    public function render()
    {
        $query = AppVersion::query();

        // Apply filters
        if ($this->filterPlatform) {
            $query->forPlatform($this->filterPlatform);
        }

        if ($this->search) {
            $query->where('version', 'like', '%' . $this->search . '%');
        }

        $versions = $query->orderByRaw("
            CAST(SUBSTRING_INDEX(version, '.', 1) AS UNSIGNED) DESC,
            CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(version, '.', 2), '.', -1) AS UNSIGNED) DESC,
            CAST(SUBSTRING_INDEX(version, '.', -1) AS UNSIGNED) DESC
        ")->paginate(10);

        return view('livewire.admin.app-version-management', [
            'versions' => $versions,
            'platformNames' => [
                'ios' => 'iOS',
                'android' => 'Android',
                'windows' => 'Windows',
                'macos' => 'macOS',
            ],
        ])->extends('layouts.app')
            ->section('content');
    }

    public function openModal()
    {
        $this->resetForm();
        $this->showModal = true;
        $this->editMode = false;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function edit($id)
    {
        $version = AppVersion::findOrFail($id);
        
        $this->versionId = $version->id;
        $this->version = $version->version;
        $this->min_supported_version = $version->min_supported_version;
        $this->release_date = $version->release_date?->format('Y-m-d\TH:i');
        $this->release_notes = $version->release_notes;
        $this->update_message = $version->update_message;
        $this->priority = $version->priority;

        // Load platform-specific settings
        foreach (['ios', 'android', 'windows', 'macos'] as $platform) {
            $settings = $version->getSettingsForPlatform($platform);
            if ($settings) {
                $this->platforms[$platform] = [
                    'available' => $settings['available'] ?? false,
                    'force_update' => $settings['force_update'] ?? false,
                    'is_deprecated' => $settings['is_deprecated'] ?? false,
                    'deprecation_date' => $settings['deprecation_date'] ? date('Y-m-d\TH:i', strtotime($settings['deprecation_date'])) : null,
                    'download_url' => $settings['download_url'] ?? '',
                    'build_number' => $settings['build_number'] ?? '',
                ];
            }
        }

        $this->showModal = true;
        $this->editMode = true;
    }

    public function save()
    {
        $this->validate();

        try {
            // Prepare platform settings
            $platformSettings = [];
            foreach ($this->platforms as $platform => $settings) {
                if ($settings['available']) {
                    $platformSettings[$platform] = [
                        'available' => true,
                        'force_update' => $settings['force_update'],
                        'is_deprecated' => $settings['is_deprecated'],
                        'deprecation_date' => $settings['deprecation_date'],
                        'download_url' => $settings['download_url'],
                        'build_number' => $settings['build_number'],
                    ];
                }
            }

            // Check if at least one platform is selected
            if (empty($platformSettings)) {
                session()->flash('error', 'Please select at least one platform.');
                return;
            }

            $data = [
                'version' => $this->version,
                'platform_settings' => $platformSettings,
                'min_supported_version' => $this->min_supported_version,
                'release_date' => $this->release_date,
                'release_notes' => $this->release_notes,
                'update_message' => $this->update_message,
                'priority' => $this->priority,
            ];

            if ($this->editMode) {
                $version = AppVersion::findOrFail($this->versionId);
                $version->update($data);
                session()->flash('message', 'Version updated successfully.');
            } else {
                // Check if version already exists
                if (AppVersion::where('version', $this->version)->exists()) {
                    session()->flash('error', 'This version already exists. Please use a different version number.');
                    return;
                }
                
                AppVersion::create($data);
                session()->flash('message', 'Version created successfully.');
            }

            $this->closeModal();
            $this->resetPage();
        } catch (\Exception $e) {
            Log::error('Error saving app version: ' . $e->getMessage());
            session()->flash('error', 'Error saving version: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            AppVersion::findOrFail($id)->delete();
            session()->flash('message', 'Version deleted successfully.');
            $this->resetPage();
        } catch (\Exception $e) {
            Log::error('Error deleting app version: ' . $e->getMessage());
            session()->flash('error', 'Error deleting version: ' . $e->getMessage());
        }
    }

    public function togglePlatformAvailability($versionId, $platform)
    {
        try {
            $version = AppVersion::findOrFail($versionId);
            $settings = $version->getSettingsForPlatform($platform);
            
            if ($settings) {
                // Toggle availability
                $settings['available'] = !($settings['available'] ?? false);
                $version->setSettingsForPlatform($platform, $settings);
                $version->save();
                session()->flash('message', 'Platform availability updated.');
            }
        } catch (\Exception $e) {
            Log::error('Error toggling platform: ' . $e->getMessage());
            session()->flash('error', 'Error updating platform availability.');
        }
    }

    public function toggleForceUpdate($versionId, $platform)
    {
        try {
            $version = AppVersion::findOrFail($versionId);
            $settings = $version->getSettingsForPlatform($platform);
            
            if ($settings) {
                $settings['force_update'] = !($settings['force_update'] ?? false);
                $version->setSettingsForPlatform($platform, $settings);
                $version->save();
                session()->flash('message', 'Force update status changed.');
            }
        } catch (\Exception $e) {
            Log::error('Error toggling force update: ' . $e->getMessage());
            session()->flash('error', 'Error updating force update status.');
        }
    }

    public function quickSetDeprecation($versionId, $platform)
    {
        try {
            $version = AppVersion::findOrFail($versionId);
            $settings = $version->getSettingsForPlatform($platform);
            
            if ($settings) {
                $settings['is_deprecated'] = true;
                $settings['deprecation_date'] = now()->addDays(30)->toDateTimeString();
                $version->setSettingsForPlatform($platform, $settings);
                $version->save();
                session()->flash('message', 'Version marked as deprecated for ' . strtoupper($platform) . ' (30 days).');
            }
        } catch (\Exception $e) {
            Log::error('Error marking as deprecated: ' . $e->getMessage());
            session()->flash('error', 'Error marking version as deprecated.');
        }
    }

    private function resetForm()
    {
        $this->versionId = null;
        $this->version = '';
        $this->min_supported_version = '';
        $this->release_date = null;
        $this->release_notes = '';
        $this->update_message = '';
        $this->priority = 0;

        // Reset platform settings
        foreach (['ios', 'android', 'windows', 'macos'] as $platform) {
            $this->platforms[$platform] = [
                'available' => false,
                'force_update' => false,
                'is_deprecated' => false,
                'deprecation_date' => null,
                'download_url' => '',
                'build_number' => '',
            ];
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterPlatform()
    {
        $this->resetPage();
    }
}
