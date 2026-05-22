@section('title', 'App Maintenance Mode')
<div>
    @if (session('message'))
        <x-alert type="info" :message="session('message')" />
    @endif
    @if (session('error'))
        <x-alert type="danger" :message="session('error')" />
    @endif

    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Home</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item active" aria-current="page">App Maintenance Mode</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="row">
        <!-- Status Card -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <h5 class="card-title">Maintenance Status</h5>
                    <div class="my-4">
                        @if($is_enabled && $maintenanceStatus)
                            <div class="alert alert-danger">
                                <i class="bx bx-error-circle bx-lg"></i>
                                <h4 class="mt-2">MAINTENANCE MODE ACTIVE</h4>
                                <p class="mb-0">App is currently in maintenance mode</p>
                            </div>
                        @else
                            <div class="alert alert-success">
                                <i class="bx bx-check-circle bx-lg"></i>
                                <h4 class="mt-2">NORMAL OPERATION</h4>
                                <p class="mb-0">App is operating normally</p>
                            </div>
                        @endif
                    </div>
                    
                    <button type="button" class="btn {{ $is_enabled ? 'btn-success' : 'btn-danger' }} btn-lg w-100" 
                        wire:click="toggleMaintenance">
                        <i class="bx {{ $is_enabled ? 'bx-check' : 'bx-error' }}"></i>
                        {{ $is_enabled ? 'Disable Maintenance Mode' : 'Enable Maintenance Mode' }}
                    </button>

                    @if($is_enabled)
                        <button type="button" class="btn btn-warning btn-sm w-100 mt-2" 
                            wire:click="disableNow">
                            <i class="bx bx-x"></i> Disable Immediately
                        </button>
                    @endif

                    @if($currentMaintenance && $currentMaintenance->scheduled_start && $currentMaintenance->scheduled_end)
                        <div class="mt-3">
                            <small class="text-muted">
                                <strong>Scheduled:</strong><br>
                                {{ $currentMaintenance->scheduled_start->format('M d, Y H:i') }}<br>
                                to<br>
                                {{ $currentMaintenance->scheduled_end->format('M d, Y H:i') }}
                            </small>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Quick Schedule Card -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">Quick Schedule</h6>
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary btn-sm" wire:click="scheduleNow">
                            <i class="bx bx-time"></i> Start Now
                        </button>
                        <button class="btn btn-outline-primary btn-sm" wire:click="schedule1Hour">
                            <i class="bx bx-time"></i> In 1 Hour (60min)
                        </button>
                        <button class="btn btn-outline-primary btn-sm" wire:click="schedule24Hours">
                            <i class="bx bx-time"></i> In 24 Hours (120min)
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" wire:click="clearSchedule">
                            <i class="bx bx-x"></i> Clear Schedule
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Settings Card -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Maintenance Settings</h5>
                </div>
                <div class="card-body">
                    <form wire:submit.prevent="save">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Title *</label>
                                <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                    wire:model="title">
                                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Message *</label>
                                <textarea class="form-control @error('message') is-invalid @enderror" 
                                    wire:model="message" rows="4" 
                                    placeholder="Message to display to users during maintenance"></textarea>
                                @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Scheduled Start</label>
                                <input type="datetime-local" class="form-control @error('scheduled_start') is-invalid @enderror" 
                                    wire:model="scheduled_start">
                                @error('scheduled_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="text-muted">Leave empty for immediate maintenance</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Scheduled End</label>
                                <input type="datetime-local" class="form-control @error('scheduled_end') is-invalid @enderror" 
                                    wire:model="scheduled_end">
                                @error('scheduled_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="text-muted">Leave empty for indefinite maintenance</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Estimated Duration (minutes)</label>
                                <input type="number" class="form-control @error('estimated_duration_minutes') is-invalid @enderror" 
                                    wire:model="estimated_duration_minutes" min="1" placeholder="60">
                                @error('estimated_duration_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Affected Platforms</label>
                                <div class="row">
                                    @foreach($availablePlatforms as $key => $label)
                                        <div class="col-md-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" 
                                                    wire:model="affected_platforms" value="{{ $key }}" 
                                                    id="platform_{{ $key }}">
                                                <label class="form-check-label" for="platform_{{ $key }}">
                                                    {{ $label }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <small class="text-muted">Leave empty to affect all platforms</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Email</label>
                                <input type="email" class="form-control @error('contact_email') is-invalid @enderror" 
                                    wire:model="contact_email" placeholder="support@example.com">
                                @error('contact_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Phone</label>
                                <input type="text" class="form-control @error('contact_phone') is-invalid @enderror" 
                                    wire:model="contact_phone" placeholder="+1234567890">
                                @error('contact_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Allowed IPs (Bypass Maintenance)</label>
                                <textarea class="form-control" wire:model="allowed_ips" rows="3" 
                                    placeholder="192.168.1.1&#10;10.0.0.1&#10;One IP per line"></textarea>
                                <small class="text-muted">IPs that can bypass maintenance mode (one per line)</small>
                            </div>

                            <div class="col-md-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" 
                                        wire:model="allow_existing_connections" 
                                        id="allow_existing">
                                    <label class="form-check-label" for="allow_existing">
                                        Allow Existing VPN Connections
                                    </label>
                                </div>
                                <small class="text-muted">If enabled, users already connected to VPN can continue using the service</small>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-secondary" wire:click="loadMaintenance">
                                Reset
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bx bx-save"></i> Save Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Card -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title">How Maintenance Mode Works</h6>
                    <ul>
                        <li><strong>Immediate Maintenance:</strong> Leave scheduled start/end empty to activate maintenance immediately</li>
                        <li><strong>Scheduled Maintenance:</strong> Set future start/end times to schedule maintenance in advance</li>
                        <li><strong>Platform-Specific:</strong> Select specific platforms to affect, or leave empty for all platforms</li>
                        <li><strong>IP Whitelist:</strong> Add admin IPs to bypass maintenance mode for testing</li>
                        <li><strong>Existing Connections:</strong> Enable to allow users already connected to VPN to continue using it during maintenance</li>
                        <li><strong>API Response:</strong> The mobile app will receive maintenance status via <code>/api/app/version-check</code> endpoint</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
