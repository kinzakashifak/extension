@section('title', 'App Version Management')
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
                    <li class="breadcrumb-item active" aria-current="page">App Version Management</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0">App Versions</h3>
                    <button type="button" class="btn btn-primary px-3" wire:click="openModal">
                        <i class="bx bx-plus"></i> Add New Version
                    </button>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <div class="d-flex justify-content-between mb-3 flex-wrap gap-3">
                        <div class="d-flex gap-2 flex-wrap">
                            <select class="form-select" wire:model.live="filterPlatform" style="width: auto;">
                                <option value="">All Platforms</option>
                                <option value="ios">iOS</option>
                                <option value="android">Android</option>
                                <option value="windows">Windows</option>
                                <option value="macos">macOS</option>
                                <option value="all">All</option>
                            </select>
                            <select class="form-select" wire:model.live="filterStatus" style="width: auto;">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="deprecated">Deprecated</option>
                            </select>
                        </div>
                        <div class="input-group" style="max-width: 300px;">
                            <input type="text" class="form-control" placeholder="Search version..."
                                wire:model.live.debounce.500ms="search">
                            <span class="input-group-text">
                                <i class="bx bx-search"></i>
                            </span>
                        </div>
                    </div>

                    <!-- Versions Table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Version</th>
                                    <th>Platforms</th>
                                    <th>Min Version</th>
                                    <th>Release Date</th>
                                    <th>Priority</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($versions as $version)
                                    <tr>
                                        <td>
                                            <strong>{{ $version->version }}</strong>
                                            @if($version->priority > 0)
                                                <span class="badge bg-danger ms-1">Priority {{ $version->priority }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @foreach($version->getAvailablePlatforms() as $plt)
                                                @php
                                                    $st = $version->getSettingsForPlatform($plt);
                                                    $cls = 'bg-success';
                                                    if ($st['is_deprecated'] ?? false) $cls = 'bg-warning';
                                                    elseif ($st['force_update'] ?? false) $cls = 'bg-danger';
                                                @endphp
                                                <span class="badge {{ $cls }} me-1">{{ strtoupper($plt) }}</span>
                                            @endforeach
                                        </td>
                                        <td>{{ $version->min_supported_version ?? 'N/A' }}</td>
                                        <td>{{ $version->release_date?->format('Y-m-d') ?? 'N/A' }}</td>
                                        <td><span class="badge bg-info">{{ $version->priority }}</span></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-primary" 
                                                    wire:click="edit({{ $version->id }})">
                                                    <i class="bx bx-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" 
                                                    wire:click="$js.confirmDelete({{ $version->id }})">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">No versions found</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="mt-3">
                        {{ $versions->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    @if($showModal)
        <div class="modal fade show" style="display: block; background: rgba(0,0,0,0.5);" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Edit Version' : 'Add New Version' }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="save">
                            <!-- General Settings Card -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="mb-0">General Settings</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Version *</label>
                                            <input type="text" class="form-control @error('version') is-invalid @enderror" 
                                                wire:model="version" placeholder="1.0.0" {{ $editMode ? 'readonly' : '' }}>
                                            @error('version') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Min Supported Version</label>
                                            <input type="text" class="form-control @error('min_supported_version') is-invalid @enderror" 
                                                wire:model="min_supported_version" placeholder="1.0.0">
                                            @error('min_supported_version') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Priority (0-10)</label>
                                            <input type="number" class="form-control @error('priority') is-invalid @enderror" 
                                                wire:model="priority" min="0" max="10">
                                            @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Release Date</label>
                                            <input type="datetime-local" class="form-control @error('release_date') is-invalid @enderror" 
                                                wire:model="release_date">
                                            @error('release_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Release Notes</label>
                                            <textarea class="form-control @error('release_notes') is-invalid @enderror" 
                                                wire:model="release_notes" rows="3" placeholder="What's new in this version..."></textarea>
                                            @error('release_notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Update Message</label>
                                            <textarea class="form-control @error('update_message') is-invalid @enderror" 
                                                wire:model="update_message" rows="2" placeholder="Message to show users..."></textarea>
                                            @error('update_message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Platform-Specific Settings Card -->
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Platform-Specific Settings</h6>
                                    <small class="text-muted">Enable and configure each platform individually</small>
                                </div>
                                <div class="card-body">
                                    <ul class="nav nav-tabs" role="tablist">
                                        @foreach($platformNames as $pkey => $pname)
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link {{ $activeTab === $pkey ? 'active' : '' }}" data-bs-toggle="tab" 
                                                    data-bs-target="#{{ $pkey }}-tab" type="button" role="tab"
                                                    wire:click="$set('activeTab', '{{ $pkey }}')">
                                                    {{ $pname }}
                                                    @if($platforms[$pkey]['available'])
                                                        <span class="badge bg-success ms-1">✓</span>
                                                    @endif
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <div class="tab-content mt-3">
                                        @foreach($platformNames as $pkey => $pname)
                                            <div class="tab-pane fade {{ $activeTab === $pkey ? 'show active' : '' }}" 
                                                id="{{ $pkey }}-tab" role="tabpanel">
                                                <div class="row">
                                                    <div class="col-12 mb-3">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" 
                                                                wire:model.change="platforms.{{ $pkey }}.available" 
                                                                id="{{ $pkey }}-available">
                                                            <label class="form-check-label fw-bold" for="{{ $pkey }}-available">
                                                                Enable {{ $pname }}
                                                            </label>
                                                        </div>
                                                    </div>

                                                    @if($platforms[$pkey]['available'])
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">Build Number</label>
                                                            <input type="text" class="form-control" 
                                                                wire:model="platforms.{{ $pkey }}.build_number" placeholder="100">
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">Deprecation Date</label>
                                                            <input type="datetime-local" class="form-control" 
                                                                wire:model="platforms.{{ $pkey }}.deprecation_date">
                                                        </div>
                                                        <div class="col-md-12 mb-3">
                                                            <label class="form-label">Download URL</label>
                                                            <input type="url" class="form-control" 
                                                                wire:model="platforms.{{ $pkey }}.download_url" 
                                                                placeholder="https://apps.apple.com/...">
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" 
                                                                    wire:model="platforms.{{ $pkey }}.force_update" 
                                                                    id="{{ $pkey }}-force">
                                                                <label class="form-check-label" for="{{ $pkey }}-force">
                                                                    Force Update
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" 
                                                                    wire:model="platforms.{{ $pkey }}.is_deprecated" 
                                                                    id="{{ $pkey }}-deprecated">
                                                                <label class="form-check-label" for="{{ $pkey }}-deprecated">
                                                                    Mark as Deprecated
                                                                </label>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <div class="col-12">
                                                            <div class="alert alert-info">
                                                                Enable this platform to configure its settings.
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">Cancel</button>
                        <button type="button" class="btn btn-primary" wire:click="save">
                            {{ $editMode ? 'Update Version' : 'Create Version' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('livewire:initialized', () => {
            var triggerTabList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tab"]'))
            triggerTabList.forEach(function (triggerEl) {
                var tabTrigger = new bootstrap.Tab(triggerEl)
                triggerEl.addEventListener('click', function (event) {
                    event.preventDefault()
                    tabTrigger.show()
                })
            })
        });
    </script>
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
                    $wire.delete(id);
                }
            });
        });

        $wire.on('sweetAlert', (event) => {
            Swal.fire({
                title: event.message,
                icon: event.type,
                timer: 2000,
                showConfirmButton: false
            });
        });
    </script>
@endscript