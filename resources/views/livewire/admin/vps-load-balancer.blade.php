@section('title', 'VPS Load Balancer')
<div>
    @if (session('message'))
        <x-alert type="info" :message="session('message')" />
    @endif
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Home</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                    </li>
                    <li class="breadcrumb-item" aria-current="page">Vps Servers</li>
                    <li class="breadcrumb-item active" aria-current="page">Load Balancer</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0">Load Balancer</h3>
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
                    <table class="table table-responsive">
                        <thead>
                            <tr>
                                <th scope="col">Server</th>
                                <th scope="col">Groups</th>
                                <th scope="col">CPU %</th>
                                <th scope="col">RAM %</th>
                                <th scope="col">Disk %</th>
                                <th scope="col">Bandwidth (Mbps)</th>
                                <th scope="col">Health</th>
                                <th scope="col">Status</th>
                                <th scope="col">Roles</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($servers as $server)
                                <tr>
                                    <td>
                                        <div>{{ $server->name }}</div>
                                        <small class="text-white">{{ $server->ip_address }}</small>
                                    </td>
                                    <td>
                                        @if ($server->groups->isEmpty())
                                            <span class="badge badge-light-secondary text-capitalize">No Groups</span>
                                        @else
                                            @foreach ($server->groups as $group)
                                                <span
                                                    class="badge badge-light-info text-capitalize">{{ $group->name }}</span>
                                            @endforeach
                                        @endif
                                    </td>

                                    <td>{{ round($server->cpu_usage, 2) }}%</td>
                                    <td>{{ round($server->ram_usage, 2) }}%</td>
                                    <td>{{ round($server->disk_usage, 2) }}%</td>
                                    <td>{{ round($server->total_mbit_per_s, 2) }} Mbps</td>

                                    <td>
                                        <span
                                            class="badge badge-light-{{ $server->health_score >= 80 ? 'success' : ($server->health_score >= 60 ? 'warning' : 'danger') }} text-capitalize">
                                            {{ ucfirst($server->health_score) ?? 'Unknown' }}
                                        </span>
                                    </td>

                                    <td>
                                        <span
                                            class="badge badge-light-{{ $server->status ? 'success' : 'danger' }} text-capitalize">
                                            {{ $server->status ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            @forelse ($server->groups as $group)
                                                @php
                                                    $role = $group->pivot->role ?? 'unknown';
                                                    $roleClass = match ($role) {
                                                        'primary' => 'success',
                                                        'secondary' => 'warning',
                                                        'inactive' => 'danger',
                                                        default => 'danger',
                                                    };
                                                @endphp
                                                <strong>{{ $group->name }}:</strong>
                                                <span
                                                    class="badge badge-light-{{ $roleClass }} text-capitalize">
                                                    {{ ucfirst($group->pivot->role) }}
                                                </span>
                                            @empty
                                                <span class="badge badge-light-secondary text-capitalize">No Groups</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">No VPS servers found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-3">
                        {{ $servers->links('components.pagination', data: ['scrollTo' => false]) }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
