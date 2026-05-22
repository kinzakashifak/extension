@section('title', 'VPS Groups')
@section('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endsection
<div>
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Home</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Vps Groups</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="d-flex justify-content-between align-items-center py-3">
        <h2 class="mb-0">All VPS Groups</h2>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-warning rounded-3" data-bs-toggle="modal"
                data-bs-target="#vpsGroupModal" wire:click="resetForm">
                Create
            </button>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <label class="form-label">Search</label>
                            <input type="text" wire:model.live.debounce.500ms="search" class="form-control"
                                placeholder="Search by name...">
                        </div>

                        <div class="col-12 col-md-3">
                            <label class="form-label">Server</label>
                            <select wire:model.change="serverFilter" class="form-select">
                                <option value="">All</option>
                                @foreach ($servers as $server)
                                    <option value="{{ $server->id }}">{{ $server->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-3">
                            <label class="form-label">Date</label>
                            <input type="date" wire:model.live="createdFilter" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($search || $serverFilter || $createdFilter)
        <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center px-3 py-2 mb-3">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <strong>Active Filters:</strong>

                @if ($search)
                    <span class="badge bg-warning-subtle text-warning">
                        Search: "{{ $search }}"
                        <button wire:click="$set('search', '')" class="btn btn-sm btn-close ms-1"
                            aria-label="Close"></button>
                    </span>
                @endif

                @if (!empty($serverFilter))
                    <span class="badge bg-warning-subtle text-warning">
                        Server: {{ ucfirst($serverFilter) }}
                        <button wire:click="$set('serverFilter', '')" class="btn btn-sm btn-close ms-1"
                            aria-label="Close"></button>
                    </span>
                @endif

                @if ($createdFilter)
                    <span class="badge bg-warning-subtle text-warning">
                        Created: {{ $createdFilter }}
                        <button wire:click="$set('createdFilter', '')" class="btn btn-sm btn-close ms-1"
                            aria-label="Close"></button>
                    </span>
                @endif
            </div>

            <div>
                <button wire:click="resetFilters" class="btn btn-sm btn-outline-danger ms-2">Reset All</button>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center">
                        <select id="perPage" wire:model.live="perPage" class="form-select form-select-sm w-auto">
                            <option value="5">5</option>
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Name</th>
                                    <th scope="col">Servers</th>
                                    <th scope="col">Created</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($groups as $group)
                                    <tr>
                                        <th scope="row">
                                            #GR-{{ $group->id }}
                                        </th>
                                        <td>{{ $group->name }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @if ($group->servers->isEmpty())
                                                    <span class="badge badge-light-secondary">No
                                                        Servers</span>
                                                @else
                                                    @foreach ($group->servers as $server)
                                                        <span class="badge badge-light-info text-capitalize">
                                                            {{ Str::headline($server->name) }}
                                                            ({{ $server->ip_address }})
                                                        </span>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </td>
                                        <td>{{ $group->created_at->toFormattedDateString() }}</td>
                                        <td class="text-nowrap">
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" wire:click="editGroup({{ $group->id }})"
                                                    class="btn btn-outline-warning rounded-3 d-inline-flex align-items-center justify-content-center">
                                                    <iconify-icon icon="material-symbols:edit" width="18"
                                                        height="18"></iconify-icon>
                                                </button>

                                                <button type="button"
                                                    wire:click="$js.confirmDelete({{ $group->id }})"
                                                    class="btn btn-outline-danger rounded-3 d-inline-flex align-items-center justify-content-center">
                                                    <iconify-icon icon="mingcute:delete-2-line" width="18"
                                                        height="18"></iconify-icon>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center">No groups found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div> <!-- end table-responsive-->

                    <div class="mt-3">
                        {{ $groups->links('components.pagination', data: ['scrollTo' => false]) }}
                    </div>
                </div> <!-- end card body-->
            </div> <!-- end card -->
        </div><!-- end col-->
    </div>

    <div class="modal fade" id="vpsGroupModal" wire:ignore.self tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <form wire:submit.prevent="store" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $isEditing ? 'Edit Vps Group' : 'Create Vps Group' }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                            wire:click="resetForm"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Name</label>
                            <input type="text" wire:model.defer="name" class="form-control">
                            @error('name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label>Description</label>
                            <input type="text" wire:model.defer="description" class="form-control">
                            @error('description')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="mb-3" wire:ignore>
                            <label>Servers</label>
                            <select wire:model.defer="selectedVpsServers" multiple class="form-select"
                                id="select-servers">
                                @foreach ($servers as $server)
                                    <option value="{{ $server->id }}">
                                        {{ Str::headline($server->name) }} ({{ $server->ip_address }}) -
                                        {{ ucfirst($server->status ? 'Active' : 'Inactive') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('selectedVpsServers')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" data-bs-dismiss="modal"
                            wire:click="resetForm">Cancel</button>
                        <button class="btn btn-primary" type="submit">
                            {{ $isEditing ? 'Update' : 'Create' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@section('scripts')
    <!--  Select2 Plugin Js -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endsection
@script
    <script>
        const $select = $('#select-servers');

        $select.select2({
            placeholder: 'Select servers',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#vpsGroupModal'),
            templateSelection: function(data) {
                if (!data.id) return data.text;
                return $('<span style="color: #000;">' + data.text + '</span>');
            }
        });

        $select.on('change', function() {
            @this.set('selectedVpsServers', $(this).val());
        });

        $wire.on('resetSelect2', () => {
            $select.val([]).trigger('change');
        });

        $wire.on('updateSelect2', () => {
            const servers = @this.get('selectedVpsServers');
            setTimeout(() => {
                $('#select-servers').val(servers).trigger('change');
            }, 100);
        });

        $wire.on('openModal', (event) => {
            const modalElement = document.getElementById(event.model);
            if (modalElement) {
                let modal = bootstrap.Modal.getInstance(modalElement);
                if (!modal) {
                    modal = new bootstrap.Modal(modalElement);
                }
                modal.show();
            }
        });

        $wire.on('closeModal', (event) => {
            const modal = bootstrap.Modal.getInstance(document.getElementById(event.model));
            modal.hide();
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

        $js('confirmDelete', (id) => {
            Swal.fire({
                title: 'Delete VPS Group Permanently?',
                text: 'This action cannot be undone. The VPS group will be permanently deleted.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete permanently!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $wire.deleteGroup(id);
                }
            });
        });
    </script>
@endscript
