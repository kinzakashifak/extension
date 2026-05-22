<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\VpsGroup;
use App\Models\VpsServer;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class AllVpsGroups extends Component
{
    use WithPagination;

    public $search = '';
    public $perPage = 5;

    #[Url('server')]
    public $serverFilter = '';
    #[Url('created')]
    public $createdFilter = '';

    public $servers = [];

    public ?VpsGroup $vpsGroup = null;
    public $name, $description, $selectedVpsServers = [];
    public $isEditing = false;

    protected function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'selectedVpsServers' => 'required|array',
            'selectedVpsServers.*' => 'exists:vps_servers,id',
        ];
    }

    protected function messages()
    {
        return [
            'name.required' => 'The name field is required.',
            'description.max' => 'The description may not be greater than 500 characters.',
            'selectedVpsServers.required' => 'Please select at least one VPS server.',
            'selectedVpsServers.*.exists' => 'Selected VPS server does not exist.',
        ];
    }

    public function mount()
    {
        $this->servers = VpsServer::all(['id', 'name', 'status', 'ip_address']);
    }

    public function render()
    {
        $groups = VpsGroup::query()
            ->with('servers')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->when($this->serverFilter, function ($query) {
                $query->whereHas('servers', function ($q) {
                    $q->where('vps_server_id', $this->serverFilter);
                });
            })
            ->when($this->createdFilter, function ($query) {
                $query->whereDate('created_at', $this->createdFilter);
            })
            ->latest()
            ->orderBy('created_at', 'desc')
            ->paginate($this->perPage);

        /** @disregard @phpstan-ignore-line */
        return view('livewire.admin.all-vps-groups', compact('groups'))
            ->extends('layouts.app')
            ->section('content');
    }

    public function updated($field)
    {
        if (in_array($field, ['search', 'serverFilter', 'createdFilter', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function resetFilters()
    {
        $this->reset(['search', 'serverFilter', 'createdFilter']);
    }

    public function resetForm($keepServer = false)
    {
        $this->reset(['vpsGroup', 'name', 'description', 'isEditing']);
        if (!$keepServer) {
            $this->selectedVpsServers = [];
            $this->dispatch('resetSelect2');
        }
        $this->resetValidation();
    }

    public function store()
    {
        $this->validate();

        if ($this->isEditing && $this->vpsGroup) {
            $this->vpsGroup->update([
                'name' => $this->name,
                'description' => $this->description,
            ]);
            $this->vpsGroup->servers()->sync($this->selectedVpsServers);
        } else {
            $this->vpsGroup = VpsGroup::create([
                'name' => $this->name,
                'description' => $this->description,
            ]);
            $this->vpsGroup->servers()->attach($this->selectedVpsServers);
        }

        $this->dispatch('sweetToast', type: 'success', message: 'VPS Group ' . ($this->isEditing ? 'updated' : 'created') . ' successfully');
        $this->dispatch('closeModal', model: 'vpsGroupModal');
        $this->resetForm();
    }

    public function editGroup($id)
    {
        $this->resetForm(true);
        $vpsGroup = VpsGroup::with('servers')->find($id);
        if (!$vpsGroup) {
            $this->dispatch('sweetToast', type: 'error', message: 'VPS Group not found');
            return;
        }
        $this->vpsGroup = $vpsGroup;
        $this->name = $vpsGroup->name;
        $this->description = $vpsGroup->description;
        $this->selectedVpsServers = $vpsGroup->servers->pluck('id')->toArray();
        $this->isEditing = true;
        $this->dispatch('updateSelect2');
        $this->dispatch('openModal', model: 'vpsGroupModal');
    }

    public function deleteGroup($id)
    {
        $vpsGroup = VpsGroup::find($id);
        if (!$vpsGroup) {
            $this->dispatch('sweetToast', type: 'error', message: 'VPS Group not found');
            return;
        }

        $vpsGroup->servers()->detach();
        $vpsGroup->delete();

        $this->dispatch('sweetToast', type: 'success', message: 'VPS Group deleted successfully');
    }
}
