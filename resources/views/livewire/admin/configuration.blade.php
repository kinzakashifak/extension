@section('title', 'Configuration')
@section('styles')
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
    <style>
        /* Force Quill editors to have light theme */
        .ql-editor {
            background-color: #ffffff !important;
            color: #000000 !important;
        }
        
        .ql-toolbar {
            background-color: #f8f9fa !important;
            border-bottom: 1px solid #e9ecef !important;
        }
        
        .ql-container {
            background-color: #ffffff !important;
            border: 1px solid #e9ecef !important;
        }
        
        .ql-toolbar .ql-stroke {
            stroke: #444 !important;
        }
        
        .ql-toolbar .ql-fill {
            fill: #444 !important;
        }
        
        .ql-toolbar button:hover {
            background-color: #e9ecef !important;
        }
        
        .ql-toolbar button.ql-active {
            background-color: #007bff !important;
            color: white !important;
        }
        
        .ql-snow .ql-tooltip {
            background-color: #ffffff !important;
            border: 1px solid #ccc !important;
            color: #000000 !important;
        }
        
        .ql-snow .ql-tooltip input[type=text] {
            background-color: #ffffff !important;
            color: #000000 !important;
            border: 1px solid #ccc !important;
        }
    </style>
@endsection
<div>
    <div class="d-flex justify-content-between align-items-center py-3">
        <h2 class="mb-0">Configuration</h2>
    </div>

    <ul class="nav nav-pills bg-nav-pills nav-justified mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button wire:click="$set('navTab', 'email')" class="nav-link rounded-0 {{ $navTab === 'email' ? 'active' : '' }}">
                Email
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button wire:click="$set('navTab', 'tos_privacy')" class="nav-link rounded-0 {{ $navTab === 'tos_privacy' ? 'active' : '' }}" aria-selected="false"
                role="tab">
                ToS & Privacy
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button wire:click="$set('navTab', 'monitoring')" class="nav-link rounded-0 {{ $navTab === 'monitoring' ? 'active' : '' }}" aria-selected="false"
                role="tab">
                Monitoring API
            </button>
        </li>
    </ul>

    @if ($navTab === 'email')
        <div class="row">
            <div class="col-12 col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h4 class="mb-0">Email Configuration</h4>
                    </div>

                    <div class="card-body">
                        <form wire:submit.prevent="emailConfig">
                            <div class="mb-3">
                                <label for="email_host" class="form-label">SMTP Host</label>
                                <input type="text" class="form-control" id="email_host" placeholder="Enter SMTP Host"
                                    wire:model="host">
                                @error('host')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="email_port" class="form-label">SMTP Port</label>
                                <input type="text" class="form-control" id="email_port" placeholder="Enter SMTP Port"
                                    wire:model="port">
                                @error('port')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="email_username" class="form-label">SMTP Username</label>
                                <input type="text" class="form-control" id="email_username"
                                    placeholder="Enter SMTP Username" wire:model.live="username">
                                @error('username')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="email_password" class="form-label">SMTP Password</label>
                                <div x-data="{ show: false }" class="input-group input-group-merge">
                                    <input :type="show ? 'text' : 'password'" class="form-control" id="password"
                                        placeholder="Enter your password" wire:model="password">
                                    <div class="input-group-text cursor-pointer" @click="show = !show">
                                        <iconify-icon
                                            :icon="show ? 'fluent:eye-off-20-regular' : 'fluent:eye-20-regular'"
                                            width="20" height="20">
                                        </iconify-icon>
                                    </div>
                                </div>
                                @error('password')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="email_address" class="form-label">SMTP Address</label>
                                <input type="text" class="form-control" id="email_address"
                                    placeholder="Enter SMTP Address" wire:model="address">
                                @error('address')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="email_name" class="form-label">SMTP Name</label>
                                <input type="text" class="form-control" id="email_name" placeholder="Enter SMTP Name"
                                    wire:model="name">
                                @error('name')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </form>
                    </div> <!-- end card body-->
                </div> <!-- end card -->
            </div><!-- end col-->
        </div>
    @elseif ($navTab === 'tos_privacy')
        <div class="row">
            <div class="col-12 col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h4 class="mb-0">ToS & Privacy Configuration</h4>
                    </div>

                    <div class="card-body">
                        <form wire:submit.prevent="policyConfig">
                            <div class="mb-3">
                                <label for="tos" class="form-label">Refund Policy</label>
                                <livewire:quill-text-editor wire:model.live="refund_policy" theme="snow" />
                                @error('refund_policy')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="tos" class="form-label">Terms Of Service</label>
                                <livewire:quill-text-editor wire:model.live="tos" theme="snow" />
                                @error('tos')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="privacy_policy" class="form-label">Privacy Policy</label>
                                <livewire:quill-text-editor wire:model.live="privacy_policy" theme="snow" />
                                @error('privacy_policy')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </form>
                    </div> <!-- end card body-->
                </div> <!-- end card -->
            </div><!-- end col-->
        </div>
    @elseif ($navTab === 'monitoring')
        <div class="row">
            <div class="col-12 col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h4 class="mb-0">Monitoring API Configuration</h4>
                        <span class="badge bg-info">VPS Monitoring Access</span>
                    </div>

                    <div class="card-body">
                        @if (!$monitor_api_token)
                            {{-- Generate new token --}}
                            <div class="alert alert-info">
                                <i class="mdi mdi-information me-2"></i>
                                No monitoring API token exists. Generate one to enable VPS monitoring API access.
                            </div>
                            
                            <button type="button" class="btn btn-success" wire:click="generateMonitoringToken">
                                <i class="mdi mdi-key-plus me-1"></i>Generate API Token
                            </button>
                        @else
                            {{-- Manage existing token --}}
                            <div class="mb-4">
                                <label class="form-label">Current API Token</label>
                                <div class="input-group">
                                    <input type="text" class="form-control font-monospace" 
                                           value="{{ $monitor_api_token }}" readonly>
                                    <button type="button" class="btn btn-outline-primary" 
                                            wire:click="regenerateMonitoringToken"
                                            onclick="return confirm('This will invalidate the current token. Continue?')">
                                        <i class="mdi mdi-refresh me-1"></i>Regenerate
                                    </button>
                                </div>
                                <small>Use this token for VPS monitoring API authentication</small>
                            </div>

                            <div class="alert alert-warning" role="alert">
                                <i class="mdi mdi-security me-2"></i>
                                <strong>Security Notice:</strong> Keep this token secure. Anyone with this token can access your VPS monitoring data.
                            </div>

                            <hr>

                            <div class="alert alert-light">
                                <h6 class="alert-heading"><i class="mdi mdi-api me-2"></i>API Usage Information</h6>
                                <p class="mb-2"><strong>Base URL:</strong> <code>{{ config('app.url') }}/api/vps</code></p>
                                <p class="mb-2"><strong>Authentication:</strong> Include header <code>Authorization: Bearer {{ $monitor_api_token }}</code></p>
                                <p class="mb-0"><strong>Available Endpoints:</strong></p>
                                <ul class="mb-0 mt-2">
                                    <li><code>GET /dashboard</code> - Dashboard overview with all servers</li>
                                    <li><code>GET /overview?range=24h</code> - All servers overview with time range</li>
                                    <li><code>GET /servers/{id}/metrics?range=1w</code> - Server metrics with time range</li>
                                    <li><code>GET /servers/{id}/live</code> - Real-time server data</li>
                                    <li><code>POST /compare</code> - Compare multiple servers (JSON: {"servers": [1,2,3], "range": "24h"})</li>
                                </ul>
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <strong>Time Ranges:</strong> live (30min), 24h, 1w, 1m, 3m
                                    </small>
                                </div>
                            </div>
                        @endif
                    </div> <!-- end card body-->
                </div> <!-- end card -->
            </div><!-- end col-->
        </div>
    @else
        <div class="row">
            <div class="col-12 col-md-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="mb-0">Default Configuration</h5>
                    </div> <!-- end card body-->
                </div> <!-- end card -->
            </div><!-- end col-->
        </div>
    @endif
</div>
@section('scripts')
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
@endsection
@script
    <script>
        $wire.on('sweetToast', (event) => {
            Swal.fire({
                title: event.message,
                icon: event.type,
                timer: 2000,
                toast: true,
                position: 'top-end',
                timerProgressBar: true,
                showConfirmButton: false
            });
        });
    </script>
@endscript
