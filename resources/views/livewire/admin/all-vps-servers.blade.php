@section('title', 'All Vps Servers')
<div>
    @if (session('message'))
        <x-sweet-toast :message="session('message')" :type="session('type', 'success')" />
    @endif
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Home</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Vps Servers</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0">All Vps Servers</h3>
                    <button type="button" class="btn btn-light btn-outline-primary px-3 radius-30"
                        data-bs-toggle="modal" data-bs-target="#centermodal" wire:click="resetForm">Create</button>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3 flex-wrap row-gap-3">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <select class="form-select form-select-sm" wire:model.live="perPage">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                                <option value="20">20</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                            <select class="form-select form-select-sm" wire:model.live="statusFilter">
                                <option value="" selected>Status</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>

                            <button type="button" class="btn btn-outline-warning rounded-3 btn-sm"
                                wire:click="downloadAllJson">Export</button>
                            <button type="button" class="btn btn-outline-info rounded-3 btn-sm" data-bs-toggle="modal"
                                data-bs-target="#bulkUploadModal">Import</button>
                        </div>
                        <div class="search-input">
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" placeholder="Search..."
                                    wire:model.live.500ms="search">
                                <span class="input-group-text" id="basic-addon1">
                                    <Iconify-icon icon="material-symbols-light:search" width="20"
                                        height="20"></Iconify-icon>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>IP Address</th>
                                    <th>Username</th>
                                    <th>Port</th>
                                    <th>Domain</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($vpsServers as $vpsServer)
                                    <tr>
                                        <td>{{ $vpsServer->id }}</td>
                                        <td>
                                            <span wire:click.prevent="downloadJson({{ $vpsServer->id }})"
                                                class="cursor-pointer text-primary">
                                                {{ $vpsServer->name }}
                                            </span>
                                        </td>
                                        <td>{{ $vpsServer->ip_address }}</td>
                                        <td>{{ $vpsServer->username }}</td>
                                        <td>{{ $vpsServer->port }}</td>
                                        <td>{{ $vpsServer->domain }}</td>
                                        <td>
                                            <span
                                                class="badge {{ $vpsServer->status ? 'badge-light-success' : 'badge-light-danger' }}">
                                                {{ $vpsServer->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <a type="button"
                                                    href="{{ route('vps-servers.manage', $vpsServer->id) }}"
                                                    class="btn btn-outline-info d-flex align-items-center justify-content-center">
                                                    <Iconify-icon icon="famicons:stats-chart-outline" width="20"
                                                        height="20"></Iconify-icon>
                                                </a>
                                                <button type="button" wire:click="editServer({{ $vpsServer->id }})"
                                                    data-bs-toggle="modal" data-bs-target="#centermodal"
                                                    class="btn btn-outline-warning d-flex align-items-center justify-content-center">
                                                    <iconify-icon icon="material-symbols:edit" width="20"
                                                        height="20"></iconify-icon>
                                                </button>
                                                <button type="button"
                                                    wire:click="$js.confirmDelete({{ $vpsServer->id }})"
                                                    class="btn btn-outline-danger d-flex align-items-center justify-content-center">
                                                    <Iconify-icon icon="mingcute:delete-2-line" width="20"
                                                        height="20"></Iconify-icon>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">No Vps Servers found</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $vpsServers->links('components.pagination', data: ['scrollTo' => false]) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="centermodal" wire:ignore.self tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myCenterModalLabel">
                        {{ $isEdit ? 'Edit VPS Server' : 'Create VPS Server' }}
                    </h4>
                    <button type="button" wire:click="resetForm" class="btn-close" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="saveServer">
                        @if (!$isEdit)
                            <div class="mb-3">
                                <label for="json_file" class="form-label">Import from JSON</label>
                                <input type="file" id="json_file" class="form-control" wire:model="json_file"
                                    accept=".json">
                                @error('json_file')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror

                                <div wire:loading wire:target="json_file" class="text-white">Uploading...</div>
                            </div>
                        @endif

                        <div class="row mb-1">
                            <div class="col-12 col-sm-6">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="name" wire:model="name">
                                @error('name')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="ip_address" class="form-label">IP Address</label>
                                <input type="text" class="form-control" id="ip_address" wire:model="ip_address">
                                @error('ip_address')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row mb-1">
                            <div class="col-12 col-sm-6">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" wire:model="username">
                                @error('username')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="port" class="form-label">Port</label>
                                <input type="text" class="form-control" id="port" wire:model="port">
                                @error('port')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row mb-1">
                            <div class="col-12 col-sm-6">
                                <label for="domain" class="form-label">Domain</label>
                                <input type="text" class="form-control" id="domain" wire:model="domain">
                                @error('domain')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="statusVps" class="form-label">Status</label>
                                <select class="form-select w-100" id="statusVps" wire:model="status">
                                    <option value="" selected>Select Status</option>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                @error('status')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="private_key" class="form-label">Private Key</label>
                            <textarea class="form-control" id="private_key" wire:model="private_key"></textarea>
                            @error('private_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div x-data="{ show: false }" class="input-group input-group-merge">
                                <input :type="show ? 'text' : 'password'" class="form-control" required id="password"
                                    wire:model="password">
                                <div class="input-group-text cursor-pointer" @click="show = !show">
                                    <iconify-icon :icon="show ? 'fluent:eye-off-20-regular' : 'fluent:eye-20-regular'"
                                        width="20" height="20">
                                    </iconify-icon>
                                </div>
                            </div>
                            @error('password')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr>
                        
                        <div class="row mb-1">
                            <div class="col-12 col-sm-6">
                                <label for="bandwidth" class="form-label">Bandwidth (GB)</label>
                                <input type="number" class="form-control" id="bandwidth" wire:model="bandwidth" step="0.01">
                                @error('bandwidth')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="bandwidth_limit_per_second" class="form-label">Bandwidth Limit (Mbps)</label>
                                <input type="number" class="form-control" id="bandwidth_limit_per_second" wire:model="bandwidth_limit_per_second" step="0.01">
                                @error('bandwidth_limit_per_second')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="row mb-1">
                            <div class="col-12 col-sm-6">
                                <label for="ram_limit" class="form-label">RAM Limit (GB)</label>
                                <input type="number" class="form-control" id="ram_limit" wire:model="ram_limit" step="0.01">
                                @error('ram_limit')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="cpu_limit" class="form-label">CPU Limit (%)</label>
                                <input type="number" class="form-control" id="cpu_limit" wire:model="cpu_limit" step="0.01" max="100">
                                @error('cpu_limit')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-12 col-sm-6">
                                <label for="disk_limit" class="form-label">Disk Limit (GB)</label>
                                <input type="number" class="form-control" id="disk_limit" wire:model="disk_limit" step="0.01">
                                @error('disk_limit')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                        wire:click="resetForm">Close</button>
                    <button type="button" class="btn btn-primary"
                        wire:click="saveServer">{{ $isEdit ? 'Update' : 'Create' }}</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bulkUploadModal" wire:ignore.self tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulk Import VPS Servers</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="file" wire:model="bulk_json_file" class="form-control mb-3" accept=".json">
                    @error('bulk_json_file')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror

                    <div wire:loading wire:target="bulk_json_file" class="text-muted">Reading file...</div>

                    <div wire:loading.flex wire:target="importBulkJson" class="align-items-center justify-content-center my-3">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Importing...</span>
                        </div>
                        <div class="mt-2">Importing servers, please wait...</div>
                    </div>

                    {{-- Preview as list --}}
                    @if ($previewServers && count($previewServers))
                        <h6 class="mt-3">Preview ({{ count($previewServers) }} servers found):</h6>
                        <div class="list-group">
                            @foreach ($previewServers as $i => $srv)
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong>{{ $srv['name'] ?? '(No Name)' }}</strong><br>
                                            <small class="text-muted">
                                                IP: {{ $srv['ip_address'] ?? '-' }} |
                                                User: {{ $srv['username'] ?? '-' }} |
                                                Port: {{ $srv['port'] ?? 22 }} |
                                                Domain: {{ $srv['domain'] ?? '-' }}
                                                @if(!empty($srv['bandwidth']) || !empty($srv['ram_limit']) || !empty($srv['cpu_limit']) || !empty($srv['disk_limit']) || !empty($srv['bandwidth_limit_per_second']))
                                                <br>
                                                <span class="text-info">
                                                    @if(!empty($srv['bandwidth']))
                                                        BW: {{ $srv['bandwidth'] }}GB |
                                                    @endif
                                                    @if(!empty($srv['bandwidth_limit_per_second']))
                                                        Speed: {{ $srv['bandwidth_limit_per_second'] }}Mbps |
                                                    @endif
                                                    @if(!empty($srv['ram_limit']))
                                                        RAM: {{ $srv['ram_limit'] }}GB |
                                                    @endif
                                                    @if(!empty($srv['cpu_limit']))
                                                        CPU: {{ $srv['cpu_limit'] }}% |
                                                    @endif
                                                    @if(!empty($srv['disk_limit']))
                                                        Disk: {{ $srv['disk_limit'] }}GB
                                                    @endif
                                                </span>
                                                @endif
                                            </small>
                                        </div>
                                        <div>
                                            @if (!empty($srv['private_key']))
                                                <span class="badge bg-info">Private Key</span>
                                            @elseif(!empty($srv['password']))
                                                <span class="badge bg-warning">Password</span>
                                            @else
                                                <span class="badge bg-danger">No Auth</span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Validation errors for this server --}}
                                    @if (isset($srv['__errors']) && count($srv['__errors']))
                                        <ul class="mt-2 text-danger small">
                                            @foreach ($srv['__errors'] as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    {{-- Duplicate warning --}}
                                    @if (isset($srv['__duplicate']) && $srv['__duplicate'])
                                        <div class="mt-2 text-warning small">
                                            ⚠ Server with IP <strong>{{ $srv['ip_address'] }}</strong> already exists!
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    @if ($previewServers && count($previewServers))
                        <button type="button" class="btn btn-primary" wire:click="importBulkJson">Import</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@script
    <script>
        $js('confirmDelete', (id) => {
            Swal.fire({
                title: 'Are you sure?',
                text: 'You won\'t be able to revert this!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $wire.deleteVpsServer(id);
                }
            });
        });

        $wire.on('closeModal', (event) => {
            const modal = bootstrap.Modal.getInstance(document.getElementById(event.model));
            modal.hide();
        });

        $wire.on('sweetAlert', (event) => {
            Swal.fire({
                title: event.message,
                icon: event.type,
                timer: 2000,
                toast: true,
                position: 'top-end',
                showConfirmButton: false
            });
        });

        $wire.on('sweetToast', (event) => {
            Swal.fire({
                title: event.message,
                icon: event.type,
                timer: 2000,
                toast: true,
                position: 'top-end',
                showConfirmButton: false
            });
        });
    </script>
@endscript
