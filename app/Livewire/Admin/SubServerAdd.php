<?php

namespace App\Livewire\Admin;

use App\Models\Server;
use App\Models\VpsGroup;
use Livewire\Component;

class SubServerAdd extends Component
{
    public Server $server;

    public $vpsGroups;

    public $name;

    public $status;

    public $vps_group;

    protected function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'status' => 'required|boolean',
            'vps_group' => 'required|exists:vps_groups,id',
        ];
    }

    protected function messages()
    {
        return [
            'name.required' => 'The name field is required.',
            'status.required' => 'Please select a status.',
            'vps_group.required' => 'Please select a VPS group.',
            'vps_group.exists' => 'The selected VPS group does not exist.',
        ];
    }

    public function mount(Server $server)
    {
        $this->server = $server;
        $this->vpsGroups = VpsGroup::withCount('servers')->get(['id', 'name']);
    }

    public function store()
    {
        $this->validate();

        $this->server->subServers()->create([
            'name' => $this->name,
            'status' => (bool) $this->status,
            'vps_group_id' => $this->vps_group,
        ]);

        return redirect()->intended(route('all.sub-servers', $this->server))->with([
            'type' => 'success',
            'message' => 'Sub Server added successfully.',
        ]);
    }

    public function render()
    {
        /** @disregard @phpstan-ignore-line */
        return view('livewire.admin.sub-server-add')
        ->extends('layouts.app')
        ->section('content');
    }
}
