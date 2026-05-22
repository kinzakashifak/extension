<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\VpsServer;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Response;

class AllVpsServers extends Component
{
    use WithPagination, WithFileUploads;

    public string $search = '';
    public int $perPage = 5;

    public $statusFilter = '';

    public VpsServer $VpsServer;

    public $name, $ip_address, $username, $port, $domain, $status, $private_key, $password, $bandwidth, $ram_limit, $cpu_limit, $disk_limit, $bandwidth_limit_per_second;
    public $json_file;
    public $isEdit = false;

    public $bulk_json_file;
    public $previewServers = [];

    protected function rules()
    {
        return [
            'name' => 'required',
            'ip_address' => 'required|ip',
            'username' => 'required',
            'port' => 'required|numeric',
            'domain' => 'required',
            'status' => 'required|boolean',
            'private_key' => 'nullable|required_without:password',
            'password' => 'nullable|required_without:private_key',
            'bandwidth' => 'nullable|numeric',
            'ram_limit' => 'nullable|numeric',
            'cpu_limit' => 'nullable|numeric',
            'disk_limit' => 'nullable|numeric',
            'bandwidth_limit_per_second' => 'nullable|numeric',
        ];
    }

    public function resetForm()
    {
        $this->reset([
            'name',
            'ip_address',
            'username',
            'port',
            'domain',
            'status',
            'private_key',
            'password',
            'bandwidth',
            'ram_limit',
            'cpu_limit',
            'disk_limit',
            'bandwidth_limit_per_second',
            'isEdit'
        ]);
        $this->isEdit = false;
        $this->resetValidation();
    }

    public function deleteVpsServer($id)
    {
        $server = VpsServer::find($id);

        if (!$server) {
            $this->dispatch('sweetAlert', type: 'error', message: 'VPS Server not found', title: 'Error!');

            return;
        }

        $server->delete();

        $this->dispatch('sweetAlert', type: 'success', message: 'VPS Server deleted successfully', title: 'Deleted!');
        $this->resetForm();
    }

    public function updated($value)
    {
        if (in_array($value, ['search', 'statusFilter'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $vpsServers = VpsServer::where(function ($query) {
            $query->where('name', 'like', '%' . $this->search . '%')
                ->orWhere('ip_address', 'like', '%' . $this->search . '%')
                ->orWhere('username', 'like', '%' . $this->search . '%')
                ->orWhere('port', 'like', '%' . $this->search . '%')
                ->orWhere('domain', 'like', '%' . $this->search . '%')
                ->orWhere('created_at', 'like', '%' . $this->search . '%');
        })->when($this->statusFilter !== '', function ($query) {
            $query->where('status', (bool) $this->statusFilter);
        })->paginate($this->perPage);

        /** @disregard @phpstan-ignore-line */
        return view('livewire.admin.all-vps-servers', compact('vpsServers'))
            ->extends('layouts.app')
            ->section('content');
    }

    public function saveServer()
    {
        $this->validate();

        if ($this->isEdit) {
            $this->VpsServer->update([
                'name' => $this->name,
                'ip_address' => $this->ip_address,
                'username' => $this->username,
                'port' => $this->port,
                'domain' => $this->domain,
                'status' => (bool) $this->status,
                'private_key' => $this->private_key,
                'password' => $this->password,
                'bandwidth' => $this->bandwidth,
                'ram_limit' => $this->ram_limit,
                'cpu_limit' => $this->cpu_limit,
                'disk_limit' => $this->disk_limit,
                'bandwidth_limit_per_second' => $this->bandwidth_limit_per_second,
            ]);
        } else {
            VpsServer::create([
                'name' => $this->name,
                'ip_address' => $this->ip_address,
                'username' => $this->username,
                'port' => $this->port,
                'domain' => $this->domain,
                'status' => (bool) $this->status,
                'private_key' => $this->private_key,
                'password' => $this->password,
                'bandwidth' => $this->bandwidth,
                'ram_limit' => $this->ram_limit,
                'cpu_limit' => $this->cpu_limit,
                'disk_limit' => $this->disk_limit,
                'bandwidth_limit_per_second' => $this->bandwidth_limit_per_second,
            ]);
        }

        $this->dispatch('closeModal', model: 'centermodal');
        $this->dispatch('sweetAlert', type: 'success', message: 'VPS Server ' . ($this->isEdit ? 'updated' : 'created') . ' successfully', title: 'Success!');
        $this->resetForm();
    }

    public function editServer($id)
    {
        $server = VpsServer::find($id);

        if (!$server) {
            $this->dispatch('closeModal', model: 'centermodal');
            $this->dispatch('sweetAlert', type: 'error', message: 'VPS Server not found', title: 'Error!');

            return;
        }

        $this->resetForm();

        $this->VpsServer = $server;
        $this->name = $server->name;
        $this->ip_address = $server->ip_address;
        $this->username = $server->username;
        $this->port = $server->port;
        $this->domain = $server->domain;
        $this->status = (string) $server->status;
        $this->private_key = $server->private_key;
        $this->password = $server->password;
        $this->bandwidth = $server->bandwidth;
        $this->ram_limit = $server->ram_limit;
        $this->cpu_limit = $server->cpu_limit;
        $this->disk_limit = $server->disk_limit;
        $this->bandwidth_limit_per_second = $server->bandwidth_limit_per_second;

        $this->isEdit = true;
    }

    public function updatedJsonFile()
    {
        try {
            $jsonContent = file_get_contents($this->json_file->getRealPath());
            $json = json_decode($jsonContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->addError('json_file', 'Invalid JSON file');
                return;
            }

            $this->name = $json['name'] ?? '';
            $this->ip_address = $json['ip_address'] ?? '';
            $this->username = $json['username'] ?? '';
            $this->port = $json['port'] ?? 22;
            $this->domain = $json['domain'] ?? '';
            $this->status = isset($json['status']) ? ($json['status'] ? '1' : '0') : '1';
            $this->private_key = $json['private_key'] ?? '';
            $this->password = $json['password'] ?? '';
            $this->bandwidth = $json['bandwidth'] ?? '';
            $this->ram_limit = $json['ram_limit'] ?? '';
            $this->cpu_limit = $json['cpu_limit'] ?? '';
            $this->disk_limit = $json['disk_limit'] ?? '';
            $this->bandwidth_limit_per_second = $json['bandwidth_limit_per_second'] ?? '';

            $this->resetErrorBag();

            $this->dispatch('sweetToast', type: 'success', message: 'VPS Server details loaded from JSON file');
        } catch (\Exception $e) {
            $this->addError('json_file', 'Error parsing JSON: ' . $e->getMessage());
        }
    }

    public function downloadJson($id)
    {
        $server = VpsServer::findOrFail($id);

        $data = [
            'name' => $server->name,
            'ip_address' => $server->ip_address,
            'username' => $server->username,
            'port' => $server->port,
            'domain' => $server->domain,
            'status' => $server->status,
            'private_key' => $server->private_key,
            'password' => $server->password,
            'bandwidth' => $server->bandwidth,
            'ram_limit' => $server->ram_limit,
            'cpu_limit' => $server->cpu_limit,
            'disk_limit' => $server->disk_limit,
            'bandwidth_limit_per_second' => $server->bandwidth_limit_per_second,
        ];

        $json = json_encode($data, JSON_PRETTY_PRINT);

        return Response::streamDownload(function () use ($json) {
            echo $json;
        }, $server->name . '_server_' . time() . '.json', [
            'Content-Type' => 'application/json',
        ]);
    }

    public function updatedBulkJsonFile()
    {
        $this->resetErrorBag('bulk_json_file');
        $this->previewServers = [];

        try {
            $jsonContent = file_get_contents($this->bulk_json_file->getRealPath());
            $data = json_decode($jsonContent, true);

            if (!is_array($data)) {
                throw new \Exception('Invalid JSON format.');
            }

            $isAssoc = array_keys($data) !== range(0, count($data) - 1);
            if ($isAssoc) {
                $data = [$data];
            }

            foreach ($data as $server) {
                $errors = [];
                $duplicate = false;

                // Validate fields
                if (empty($server['name'])) {
                    $errors[] = "Name is required.";
                }
                if (empty($server['ip_address']) || !filter_var($server['ip_address'], FILTER_VALIDATE_IP)) {
                    $errors[] = "Valid IP address is required.";
                }
                if (empty($server['username'])) {
                    $errors[] = "Username is required.";
                }
                if (!empty($server['port']) && !is_numeric($server['port'])) {
                    $errors[] = "Port must be numeric.";
                }

                // Check duplicate by IP
                if (!empty($server['ip_address']) && VpsServer::where('ip_address', $server['ip_address'])->exists()) {
                    $duplicate = true;
                }

                $server['__errors'] = $errors;
                $server['__duplicate'] = $duplicate;

                $this->previewServers[] = $server;
            }
        } catch (\Exception $e) {
            $this->addError('bulk_json_file', 'Failed to parse JSON: ' . $e->getMessage());
        }
    }

    public function importBulkJson()
    {
        if (!count($this->previewServers)) {
            $this->addError('bulk_json_file', 'No valid servers to import.');
            return;
        }

        foreach ($this->previewServers as $serverData) {
            // Skip if validation errors or duplicate
            if (count($serverData['__errors']) || $serverData['__duplicate']) {
                continue;
            }

            VpsServer::create([
                'name' => $serverData['name'] ?? null,
                'ip_address' => $serverData['ip_address'] ?? null,
                'username' => $serverData['username'] ?? null,
                'port' => $serverData['port'] ?? 22,
                'domain' => $serverData['domain'] ?? null,
                'status' => $serverData['status'] ?? 0,
                'private_key' => $serverData['private_key'] ?? null,
                'password' => $serverData['password'] ?? null,
                'bandwidth' => $serverData['bandwidth'] ?? 0,
                'ram_limit' => $serverData['ram_limit'] ?? 0,
                'cpu_limit' => $serverData['cpu_limit'] ?? 0,
                'disk_limit' => $serverData['disk_limit'] ?? 0,
                'bandwidth_limit_per_second' => $serverData['bandwidth_limit_per_second'] ?? 0,
            ]);
        }

        $this->reset(['bulk_json_file', 'previewServers']);

        $this->dispatch('sweetToast', type: 'success', message: 'Servers imported successfully');

        $this->dispatch('closeModal', model: 'bulkUploadModal');
    }

    public function downloadAllJson()
    {
        $servers = VpsServer::all();

        if ($servers->isEmpty()) {
            $this->dispatch('sweetToast', type: 'error', message: 'No VPS servers available to download');
            return;
        }

        $data = $servers->map(function ($server) {
            return [
                'name' => $server->name,
                'ip_address' => $server->ip_address,
                'username' => $server->username,
                'port' => $server->port,
                'domain' => $server->domain,
                'status' => $server->status,
                'private_key' => $server->private_key,
                'password' => $server->password,
                'bandwidth' => $server->bandwidth,
                'ram_limit' => $server->ram_limit,
                'cpu_limit' => $server->cpu_limit,
                'disk_limit' => $server->disk_limit,
                'bandwidth_limit_per_second' => $server->bandwidth_limit_per_second,
            ];
        });

        $json = json_encode($data, JSON_PRETTY_PRINT);

        return Response::streamDownload(function () use ($json) {
            echo $json;
        }, 'all_vps_servers_' . now()->format('Y-m-d_H-i-s') . '.json', [
            'Content-Type' => 'application/json',
        ]);
    }
}
