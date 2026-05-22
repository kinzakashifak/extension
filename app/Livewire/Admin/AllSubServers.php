<?php

namespace App\Livewire\Admin;

use App\Models\Server;
use Livewire\Component;
use App\Models\VpsGroup;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class AllSubServers extends Component
{
    use WithPagination;

    public Server $server;
    public $vpsGroups;

    public $search = '';

    public $perPage = 10;

    #[Url('status')]
    public $statusFilter = '';

    #[Url('vps_group')]
    public $vpsGroupFilter = '';

    public function mount(Server $server)
    {
        $this->server = $server;
        $this->vpsGroups = VpsGroup::withCount('servers')->get(['id', 'name']);
    }

    public function render()
    {
        $subServers = $this->server->subServers()
            ->with(['vpsGroup' => function ($q) {
                $q->withCount('servers');
            }])
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%'.$this->search.'%');
            })
            ->when($this->statusFilter, function ($query) {
                if ($this->statusFilter === 'active') {
                    $query->where('status', true);
                } elseif ($this->statusFilter === 'inactive') {
                    $query->where('status', false);
                }
            })
            ->when($this->vpsGroupFilter, function ($query) {
                $query->where('vps_group_id', $this->vpsGroupFilter);
            })
            ->latest()
            ->paginate($this->perPage);

        /** @disregard @phpstan-ignore-line */
        return view('livewire.admin.all-sub-servers', compact('subServers'))
            ->extends('layouts.app')
            ->section('content');
    }

    public function updated($value)
    {
        if (in_array($value, ['search', 'statusFilter', 'vpsGroupFilter', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function deleteSubServer($id)
    {
        $subServer = $this->server->subServers()->find($id);
        if (! $subServer) {
            $this->dispatch('sweetToast', type: 'error', message: 'Sub Server not found');

            return;
        }

        $subServer->delete();
        $this->dispatch('sweetToast', type: 'success', message: 'Sub Server deleted successfully');
    }
}
