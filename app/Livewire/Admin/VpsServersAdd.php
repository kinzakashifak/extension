<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\VpsServer;

class VpsServersAdd extends Component
{
    public $name, $ip_address, $username, $port, $domain, $status, $private_key, $password, $bandwidth, $ram_limit, $cpu_limit, $disk_limit, $bandwidth_limit_per_second;

    protected function rules()
    {
        return [
            'name' => 'required',
            'ip_address' => 'required',
            'username' => 'required',
            'port' => 'required',
            'domain' => 'required',
            'status' => 'required',
            'private_key' => 'nullable|required_without:password',
            'password' => 'nullable|required_without:private_key',
            'bandwidth' => 'nullable|integer|min:0',
            'ram_limit' => 'nullable|integer|min:0',
            'cpu_limit' => 'nullable|integer|min:0',
            'disk_limit' => 'nullable|integer|min:0',
            'bandwidth_limit_per_second' => 'nullable|integer|min:0',
        ];
    }

    public function store()
    {
        $this->validate();

        VpsServer::create([
            'name' => $this->name,
            'ip_address' => $this->ip_address,
            'username' => $this->username,
            'port' => $this->port,
            'domain' => $this->domain,
            'status' => $this->status,
            'private_key' => $this->private_key,
            'password' => $this->password,
            'bandwidth' => $this->bandwidth,
            'ram_limit' => $this->ram_limit,
            'cpu_limit' => $this->cpu_limit,
            'disk_limit' => $this->disk_limit,
            'bandwidth_limit_per_second' => $this->bandwidth_limit_per_second,
        ]);

        return redirect()->intended(route('vps-servers.all'))->with([
            'message' => 'VPS Server created successfully!',
            'type' => 'success'
        ]);
    }

    public function render()
    {
        /** @disregard @phpstan-ignore-line */
        return view('livewire.admin.vps-servers-add')
            ->extends('layouts.app')
            ->section('content');
    }
}
