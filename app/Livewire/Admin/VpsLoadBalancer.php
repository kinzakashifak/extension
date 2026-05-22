<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\VpsServer;
use App\Jobs\CheckVpsHealth;
use Livewire\WithPagination;

class VpsLoadBalancer extends Component
{
    use WithPagination;

    public $search = '';
    public $perPage = 5;

    public function refreshData()
    {
        CheckVpsHealth::dispatch();

        $this->dispatch('sweetToast', message: 'Servers are being evaluated in the background.', type: 'info');
    }

    public function render()
    {
        $servers = VpsServer::with(['groups' => function ($q) {
            $q->select('vps_groups.id', 'name')->withPivot('role');
        }])
            ->where('name', 'like', '%' . $this->search . '%')
            ->orWhereHas('groups', function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->orderBy('created_at', 'desc')
            ->latest()
            ->paginate($this->perPage);

        /** @disregard @phpstan-ignore-line */
        return view('livewire.admin.vps-load-balancer', compact('servers'))
            ->extends('layouts.app')
            ->section('content');
    }

    public function updated($field)
    {
        if (in_array($field, ['search', 'perPage'])) {
            $this->resetPage();
        }
    }
}
