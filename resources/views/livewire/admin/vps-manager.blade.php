@section('title', 'Manage VPS Server')
<div>
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Home</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                    </li>
                    <li class="breadcrumb-item" aria-current="page">Vps Server</li>
                    <li class="breadcrumb-item active" aria-current="page">Manage</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="row" wire:init="fetchMetrics">
        <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12 text-end">
            <button type="button" wire:click="fetchMetrics"
                class="btn btn-outline-info d-flex align-items-center justify-content-center float-end gap-2">

                <iconify-icon icon="radix-icons:reload" width="24" height="24" wire:loading.remove
                    wire:target="fetchMetrics" class="transition-all duration-300"></iconify-icon>

                <iconify-icon icon="radix-icons:reload" width="24" height="24" wire:loading
                    wire:target="fetchMetrics" class="animate-spin transition-all duration-300"></iconify-icon>

                <span wire:loading.remove wire:target="fetchMetrics">
                    Refresh
                </span>

                <span wire:loading wire:target="fetchMetrics">
                    Loading...
                </span>

            </button>
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-md-3">
            <div class="card radius-10">
                <div class="card-body">
                    <div class="text-center">
                        <div class="widgets-icons rounded-circle mx-auto">
                            <iconify-icon icon="fad:cpu" width="38" height="38"></iconify-icon>
                        </div>
                        <div class="d-flex align-items-center justify-content-center" wire:ignore>
                            <div id="cpu-chart"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card radius-10">
                <div class="card-body">
                    <div class="text-center">
                        <div class="widgets-icons rounded-circle mx-auto">
                            <iconify-icon icon="ri:ram-2-line" width="38" height="38"></iconify-icon>
                        </div>
                        <div class="d-flex align-items-center justify-content-center" wire:ignore>
                            <div id="ram-chart"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card radius-10">
                <div class="card-body">
                    <div class="text-center">
                        <div class="widgets-icons rounded-circle mx-auto">
                            <iconify-icon icon="clarity:hard-disk-line" width="38" height="38"></iconify-icon>
                        </div>
                        <div class="d-flex align-items-center justify-content-center" wire:ignore>
                            <div id="disk-chart"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card radius-10">
                <div class="card-body">
                    <div class="text-center">
                        <div class="widgets-icons rounded-circle mx-auto">
                            <iconify-icon icon="mdi:heart-pulse" width="38" height="38"></iconify-icon>
                        </div>
                        <div class="d-flex align-items-center justify-content-center" wire:ignore>
                            <div id="health-chart"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Server Status</h6>
                            <span class="badge bg-{{ $status === 'healthy' ? 'success' : ($status === 'degraded' ? 'warning' : 'danger') }}">
                                {{ ucfirst($status) }}
                            </span>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Last Updated</small>
                            <p class="mb-0">{{ $lastUpdated ? $lastUpdated->diffForHumans() : 'Never' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <iconify-icon icon="mdi:vpn" width="32" height="32" class="text-primary"></iconify-icon>
                    <h4 class="mt-2 mb-0">{{ $totalConnected }}</h4>
                    <p class="text-muted mb-0">Total Connected</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <iconify-icon icon="mdi:shield-key" width="32" height="32" class="text-success"></iconify-icon>
                    <h4 class="mt-2 mb-0">{{ $ikev2Connected }}</h4>
                    <p class="text-muted mb-0">IKEv2</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <iconify-icon icon="mdi:lock-open" width="32" height="32" class="text-info"></iconify-icon>
                    <h4 class="mt-2 mb-0">{{ $openvpnConnected }}</h4>
                    <p class="text-muted mb-0">OpenVPN</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <iconify-icon icon="mdi:ethernet" width="32" height="32" class="text-warning"></iconify-icon>
                    <h4 class="mt-2 mb-0">{{ $wireguardConnected }}</h4>
                    <p class="text-muted mb-0">WireGuard</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row" wire:init="fetchConnectedUsers">
        <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12 text-end">
            <button type="button" wire:click="fetchConnectedUsers"
                class="btn btn-outline-info d-flex align-items-center justify-content-center float-end gap-2">

                <iconify-icon icon="radix-icons:reload" width="24" height="24" wire:loading.remove
                    wire:target="fetchConnectedUsers" class="transition-all duration-300"></iconify-icon>

                <iconify-icon icon="radix-icons:reload" width="24" height="24" wire:loading
                    wire:target="fetchConnectedUsers" class="animate-spin transition-all duration-300"></iconify-icon>

                <span wire:loading.remove wire:target="fetchConnectedUsers">
                    Fetch Connected Users
                </span>

                <span wire:loading wire:target="fetchConnectedUsers">
                    Loading...
                </span>

            </button>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0">Connected Users</h3>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3 flex-wrap row-gap-3">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <select class="form-select form-select-sm" wire:model.live="vpnTypeFilter">
                                <option value="all">All</option>
                                <option value="wireguard">WireGuard</option>
                                <option value="ikev2">IKEv2</option>
                            </select>
                        </div>
                    </div>
                    <table class="table table-responsive">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>IP</th>
                                <th>Uptime</th>
                                <th>VPN Type</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $filteredUsers = collect($connectedUsers)->filter(function ($user) use (
                                    $vpnTypeFilter,
                                ) {
                                    return $vpnTypeFilter === 'all' || $user['vpn_type'] === $vpnTypeFilter;
                                });
                            @endphp

                            @forelse ($filteredUsers as $index => $user)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ ucfirst(preg_replace('/_[^_]+$/', '', $user['name'])) }}</td>
                                    <td>{{ $user['ip_address'] }}</td>
                                    <td>{{ $user['uptime'] }}</td>
                                    <td>
                                        <span class="badge badge-{{ $user['vpn_type'] === 'ikev2' ? 'success' : ($user['vpn_type'] === 'openvpn' ? 'info' : 'warning') }}">
                                            {{ ucfirst($user['vpn_type']) }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href=""
                                            class="btn btn-light-info btn-rounded btn-icon me-1 d-inline-flex align-items-center">
                                            <iconify-icon icon="ic:round-manage-accounts" width="20"
                                                height="20"></iconify-icon>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center">No connected users found</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0">Server Actions</h3>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($availableScripts as $script)
                                <button wire:click="runScript('{{ $script['script'] }}')"
                                    class="btn btn-outline-{{ $script['color'] }} d-flex align-items-center justify-content-center gap-1">
                                    <iconify-icon icon="{{ $script['icon'] }}" width="18"
                                        height="18"></iconify-icon>
                                    {{ $script['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-3 text-muted small d-flex align-items-center justify-content-start gap-1">
                        <iconify-icon icon="solar:info-circle-broken" width="24" height="24"></iconify-icon>
                        Clicking any action button will open the script runner in a new tab.
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@script
    <script>
        setTimeout(() => {
            
        }, 2000);
        function createGaugeChart(element, value, label, colorStops) {
            var options = {
                series: [value],
                chart: {
                    height: 250,
                    type: "radialBar",
                    offsetY: -10
                },
                plotOptions: {
                    radialBar: {
                        startAngle: -135,
                        endAngle: 135,
                        track: {
                            background: "#333",
                            strokeWidth: '100%'
                        },
                        dataLabels: {
                            name: {
                                fontSize: "16px",
                                color: "#999",
                                offsetY: 120
                            },
                            value: {
                                offsetY: 76,
                                fontSize: "22px",
                                color: "#fff",
                                fontWeight: 600,
                                formatter: val => val.toFixed(1) + "%"
                            }
                        }
                    }
                },
                fill: {
                    type: "gradient",
                    gradient: {
                        shade: "dark",
                        type: "horizontal",
                        gradientToColors: colorStops ? [colorStops[colorStops.length - 1].color] : ["#00D9FF"],
                        stops: [0, 100],
                        colorStops: colorStops || [{
                                offset: 0,
                                color: "#667eea",
                                opacity: 1
                            },
                            {
                                offset: 50,
                                color: "#00D9FF",
                                opacity: 1
                            },
                            {
                                offset: 100,
                                color: "#00D9FF",
                                opacity: 1
                            }
                        ]
                    }
                },
                stroke: {
                    lineCap: "round"
                },
                labels: [label]
            };

            var chart = new ApexCharts(document.querySelector(element), options);
            chart.render();
            return chart;
        }

        // CPU Chart - Blue/Cyan gradient
        var cpuChart = createGaugeChart("#cpu-chart", 0, "CPU Usage", [
            { offset: 0, color: "#667eea", opacity: 1 },
            { offset: 100, color: "#00D9FF", opacity: 1 }
        ]);

        // RAM Chart - Purple/Pink gradient
        var ramChart = createGaugeChart("#ram-chart", 0, "RAM Usage", [
            { offset: 0, color: "#a855f7", opacity: 1 },
            { offset: 100, color: "#ec4899", opacity: 1 }
        ]);

        // Disk Chart - Orange/Yellow gradient
        var diskChart = createGaugeChart("#disk-chart", 0, "Disk Usage", [
            { offset: 0, color: "#f59e0b", opacity: 1 },
            { offset: 100, color: "#fbbf24", opacity: 1 }
        ]);

        // Health Chart - Dynamic gradient (Red to Green)
        var healthChart = createGaugeChart("#health-chart", 0, "Health Score", [
            { offset: 0, color: "#ef4444", opacity: 1 },
            { offset: 50, color: "#f59e0b", opacity: 1 },
            { offset: 100, color: "#10b981", opacity: 1 }
        ]);

        $wire.on('updateUsage', (event) => {
            let cpuUsage = parseFloat(event.cpu) || 0;
            let ramUsage = parseFloat(event.ram) || 0;
            let diskUsage = parseFloat(event.disk) || 0;
            let healthScore = parseFloat(event.health) || 0;

            if (event.cpu !== undefined) {
                cpuChart.updateSeries([cpuUsage]);
            }
            if (event.ram !== undefined) {
                ramChart.updateSeries([ramUsage]);
            }
            if (event.disk !== undefined) {
                diskChart.updateSeries([diskUsage]);
            }
            if (event.health !== undefined) {
                healthChart.updateSeries([healthScore]);
            }
        });

        $wire.on('sweetToast', (event) => {
            Swal.fire({
                text: event.message,
                icon: event.type,
                position: 'top-end',
                toast: true,
                timer: 3000,
                showConfirmButton: false
            });
        });

        $wire.on('open-script-url', (event) => {
            window.open(event.url, '_blank');
        });
    </script>
@endscript

@section('scripts')
    <script src="{{ asset('assets/plugins/apexcharts-bundle/js/apexcharts.min.js') }}"></script>
@endsection
