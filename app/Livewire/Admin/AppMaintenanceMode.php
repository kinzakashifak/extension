<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\AppMaintenance;
use Illuminate\Support\Facades\Log;

class AppMaintenanceMode extends Component
{
    public $is_enabled = false;
    public $title = 'Under Maintenance';
    public $message = 'We are currently performing scheduled maintenance. Please check back soon.';
    public $scheduled_start;
    public $scheduled_end;
    public $affected_platforms = [];
    public $contact_email;
    public $contact_phone;
    public $allowed_ips = '';
    public $estimated_duration_minutes;
    public $allow_existing_connections = false;

    public $availablePlatforms = [
        'ios' => 'iOS',
        'android' => 'Android',
        'windows' => 'Windows',
        'macos' => 'macOS',
        'all' => 'All Platforms',
    ];

    protected $rules = [
        'title' => 'required|string|max:255',
        'message' => 'required|string',
        'scheduled_start' => 'nullable|date',
        'scheduled_end' => 'nullable|date|after:scheduled_start',
        'contact_email' => 'nullable|email',
        'contact_phone' => 'nullable|string|max:50',
        'estimated_duration_minutes' => 'nullable|integer|min:1',
        'allow_existing_connections' => 'boolean',
    ];

    public function mount()
    {
        $this->loadMaintenance();
    }

    public function loadMaintenance()
    {
        $maintenance = AppMaintenance::first();

        if ($maintenance) {
            $this->is_enabled = $maintenance->is_enabled;
            $this->title = $maintenance->title;
            $this->message = $maintenance->message;
            $this->scheduled_start = $maintenance->scheduled_start?->format('Y-m-d\TH:i');
            $this->scheduled_end = $maintenance->scheduled_end?->format('Y-m-d\TH:i');
            $this->affected_platforms = $maintenance->affected_platforms ?? [];
            $this->contact_email = $maintenance->contact_email;
            $this->contact_phone = $maintenance->contact_phone;
            $this->allowed_ips = is_array($maintenance->allowed_ips) 
                ? implode("\n", $maintenance->allowed_ips)
                : ($maintenance->allowed_ips ?? '');
            $this->estimated_duration_minutes = $maintenance->estimated_duration_minutes;
            $this->allow_existing_connections = $maintenance->allow_existing_connections;
        }
    }

    public function render()
    {
        $maintenanceStatus = AppMaintenance::isActive();
        $currentMaintenance = AppMaintenance::getActive();
        
        return view('livewire.admin.app-maintenance-mode', [
            'maintenanceStatus' => $maintenanceStatus,
            'currentMaintenance' => $currentMaintenance,
        ])->extends('layouts.app')
            ->section('content');
    }

    public function toggleMaintenance()
    {
        try {
            if ($this->is_enabled) {
                // Disable maintenance mode
                AppMaintenance::disable();
                $this->is_enabled = false;
                session()->flash('message', 'Maintenance mode disabled successfully.');
            } else {
                // Enable maintenance mode
                $this->save(true);
            }
        } catch (\Exception $e) {
            Log::error('Error toggling maintenance mode: ' . $e->getMessage());
            session()->flash('error', 'Error toggling maintenance mode: ' . $e->getMessage());
        }
    }

    public function save($enable = false)
    {
        $this->validate();

        try {
            // Parse allowed IPs
            $allowedIpsArray = array_filter(
                array_map('trim', explode("\n", $this->allowed_ips))
            );

            $data = [
                'is_enabled' => $enable || $this->is_enabled,
                'title' => $this->title,
                'message' => $this->message,
                'scheduled_start' => $this->scheduled_start,
                'scheduled_end' => $this->scheduled_end,
                'affected_platforms' => $this->affected_platforms,
                'contact_email' => $this->contact_email,
                'contact_phone' => $this->contact_phone,
                'allowed_ips' => $allowedIpsArray,
                'estimated_duration_minutes' => $this->estimated_duration_minutes,
                'allow_existing_connections' => $this->allow_existing_connections,
            ];

            AppMaintenance::updateOrCreate(['id' => 1], $data);

            if ($enable) {
                $this->is_enabled = true;
                session()->flash('message', 'Maintenance mode enabled successfully.');
            } else {
                session()->flash('message', 'Maintenance settings saved successfully.');
            }
        } catch (\Exception $e) {
            Log::error('Error saving maintenance settings: ' . $e->getMessage());
            session()->flash('error', 'Error saving maintenance settings: ' . $e->getMessage());
        }
    }

    public function scheduleNow()
    {
        $this->scheduled_start = now()->format('Y-m-d\TH:i');
        
        if ($this->estimated_duration_minutes) {
            $this->scheduled_end = now()
                ->addMinutes($this->estimated_duration_minutes)
                ->format('Y-m-d\TH:i');
        }
    }

    public function schedule1Hour()
    {
        $this->scheduled_start = now()->addHour()->format('Y-m-d\TH:i');
        $this->estimated_duration_minutes = 60;
        $this->scheduled_end = now()->addHours(2)->format('Y-m-d\TH:i');
    }

    public function schedule24Hours()
    {
        $this->scheduled_start = now()->addDay()->format('Y-m-d\TH:i');
        $this->estimated_duration_minutes = 120;
        $this->scheduled_end = now()->addDay()->addHours(2)->format('Y-m-d\TH:i');
    }

    public function clearSchedule()
    {
        $this->scheduled_start = null;
        $this->scheduled_end = null;
        $this->estimated_duration_minutes = null;
    }

    public function disableNow()
    {
        try {
            AppMaintenance::disable();
            $this->is_enabled = false;
            session()->flash('message', 'Maintenance mode disabled immediately.');
        } catch (\Exception $e) {
            Log::error('Error disabling maintenance: ' . $e->getMessage());
            session()->flash('error', 'Error disabling maintenance mode.');
        }
    }
}
