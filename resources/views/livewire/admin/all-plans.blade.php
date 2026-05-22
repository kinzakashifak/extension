@section('title', 'All Plans')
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
                    <li class="breadcrumb-item active" aria-current="page">Plans</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0">All Plans</h3>
                    <button type="button" class="btn btn-light btn-outline-primary px-3 radius-30"
                        data-bs-toggle="modal" data-bs-target="#planModel" wire:click="resetForm">
                        Create Plan
                    </button>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3 flex-wrap gap-3 align-items-center">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <select class="form-select" wire:model.live="perPage">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                                <option value="20">20</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search..."
                                    wire:model.live.500ms="search">
                                <span class="input-group-text" id="basic-addon1">
                                    <Iconify-icon icon="material-symbols-light:search" width="20"
                                        height="20"></Iconify-icon>
                                </span>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-light btn-rounded d-flex" type="button"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    <iconify-icon icon="line-md:filter" width="24" height="24"></iconify-icon>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <div class="dropdown-header text-start d-flex justify-content-between mb-3">
                                            <h6 class="text-uppercase mb-0">Filters</h6>
                                            <h6 class="text-danger mb-0" wire:click="resetFilters"
                                                style="cursor: pointer;">Reset</h6>
                                        </div>
                                        <div class="dropdown-item mb-3">
                                            <label for="priceFilter" class="mb-1">Filter by Price</label>
                                            <select id="priceFilter" class="form-select w-100"
                                                wire:model.live="priceFilter">
                                                <option value="" selected>Max Price</option>
                                                <option value="10">Under $10</option>
                                                <option value="20">Under $20</option>
                                                <option value="50">Under $50</option>
                                                <option value="100">Under $100</option>
                                            </select>
                                        </div>
                                        <div class="dropdown-item">
                                            <label for="durationFilter" class="mb-1">Filter by Duration</label>
                                            <select class="form-select w-100" wire:model.live="durationUnitFilter">
                                                <option value="" selected>Duration Unit</option>
                                                <option value="day">Day</option>
                                                <option value="week">Week</option>
                                                <option value="month">Month</option>
                                                <option value="year">Year</option>
                                            </select>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <table class="table table-responsive">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Name</th>
                                <th scope="col">Price</th>
                                <th scope="col">Billing</th>
                                <th scope="col">Subscriptions</th>
                                <th scope="col">Status</th>
                                <th scope="col">Best Deal</th>
                                <th scope="col">Created</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($plans as $plan)
                                <tr @class(['opacity-50' => $plan->trashed()])>
                                    <th scope="row">
                                        #PKG-{{ $plan->id }}
                                    </th>
                                    <td>{{ $plan->name }}</td>
                                    <td>
                                        <span class="badge bg-light-info text-capitalize">
                                            @if ($plan->discount_price)
                                                <span class="text-decoration-line-through text-muted me-1">
                                                    {{ $plan->getCurrencySymbol() }}{{ $plan->original_price }}
                                                </span>
                                                <span class="fw-bold">
                                                    {{ $plan->getCurrencySymbol() }}{{ $plan->discount_price }}
                                                </span>
                                            @else
                                                {{ $plan->getCurrencySymbol() }}{{ $plan->original_price }}
                                            @endif
                                        </span>
                                    </td>
                                    <td>{{ $plan->getBillingLabel() }}</td>
                                    <td>{{ $plan->subscriptions_count }}</td>
                                    <td>
                                        @if ($plan->is_active)
                                            <span class="badge bg-success text-capitalize">Active</span>
                                        @else
                                            <span class="badge bg-danger text-capitalize">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($plan->is_best_deal)
                                            <span class="badge bg-success text-capitalize">Yes</span>
                                        @else
                                            <span class="badge bg-danger text-capitalize">No</span>
                                        @endif
                                    </td>
                                    <td>{{ $plan->created_at->format('d M, Y') }}</td>
                                    <td>
                                        @if ($plan->trashed())
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" wire:click="restorePlan({{ $plan->id }})"
                                                    class="btn btn-outline-success d-flex align-items-center justify-content-center">
                                                    <iconify-icon icon="mdi:restore" width="20"
                                                        height="20"></iconify-icon>
                                                </button>
                                                <button type="button"
                                                    wire:click="$js.confirmForceDelete({{ $plan->id }})"
                                                    class="btn btn-outline-danger d-flex align-items-center justify-content-center">
                                                    <Iconify-icon icon="mingcute:delete-2-line" width="20"
                                                        height="20"></Iconify-icon>
                                                </button>
                                            </div>
                                        @else
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" wire:click="editPlan({{ $plan->id }})"
                                                    data-bs-toggle="modal" data-bs-target="#planModel"
                                                    class="btn btn-outline-warning d-flex align-items-center justify-content-center">
                                                    <iconify-icon icon="material-symbols:edit" width="20"
                                                        height="20"></iconify-icon>
                                                </button>
                                                <button type="button"
                                                    wire:click="$js.confirmDelete({{ $plan->id }})"
                                                    class="btn btn-outline-danger d-flex align-items-center justify-content-center">
                                                    <Iconify-icon icon="mingcute:delete-2-line" width="20"
                                                        height="20"></Iconify-icon>
                                                </button>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center">No Plans found</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-3">
                        {{ $plans->links('components.pagination', data: ['scrollTo' => false]) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="planModel" tabindex="-1" wire:ignore.self aria-labelledby="planModel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">
                        {{ $isEdit ? 'Edit Plan' : 'Add New Plan' }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" wire:click="resetForm"
                        aria-label="Close"></button>
                </div>
                <form class="row g-2" wire:submit.prevent="savePlan">
                    <div class="modal-body">

                        <div class="alert alert-info border-0">
                            Please write the period fields (trial, billing, grace) in number of days, weeks, months, or
                            years as appropriate.
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Name</label>
                            <input wire:model.defer="name" type="text" class="form-control" required>
                            @error('name')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Description</label>
                            <textarea wire:model.defer="description" class="form-control" rows="1" required></textarea>
                            @error('description')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="row mb-2 gap-2 gap-sm-0">
                            <div class="col-12 col-sm-6">
                                <label class="form-label">Original Price</label>
                                <input wire:model.defer="original_price" type="number" step="0.01"
                                    class="form-control" placeholder="Enter original price" required>
                                @error('original_price')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label">Discount Price</label>
                                <input wire:model.defer="discount_price" type="number" step="0.01"
                                    class="form-control" placeholder="Enter discount price (optional)">
                                @error('discount_price')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-12 col-sm-6">
                                <label class="form-label">Trial Period</label>
                                <input wire:model.defer="trial_period" type="number" class="form-control"
                                    placeholder="Enter trial period in days">
                                @error('trial_period')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label">Trial Interval</label>
                                <select wire:model.defer="trial_interval" class="form-select w-100">
                                    <option value="day">Day</option>
                                    <option value="week">Week</option>
                                    <option value="month">Month</option>
                                    <option value="year">Year</option>
                                </select>
                                @error('trial_interval')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Invoice Period</label>
                                <input wire:model.defer="invoice_period" type="number" class="form-control">
                                @error('invoice_period')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Invoice Interval</label>
                                <select wire:model.defer="invoice_interval" class="form-select w-100">
                                    <option value="day">Day</option>
                                    <option value="week">Week</option>
                                    <option value="month">Month</option>
                                    <option value="year">Year</option>
                                </select>
                                @error('invoice_interval')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-6">
                                <label class="form-label">Grace Period</label>
                                <input wire:model.defer="grace_period" type="number" class="form-control"
                                    placeholder="Enter grace period in days">
                                @error('grace_period')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Grace Interval</label>
                                <select wire:model.defer="grace_interval" class="form-select w-100">
                                    <option value="day">Day</option>
                                    <option value="week">Week</option>
                                    <option value="month">Month</option>
                                    <option value="year">Year</option>
                                </select>
                                @error('grace_interval')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Stripe Price ID</label>
                            <input wire:model.defer="stripe_price_id" type="text" class="form-control">
                            @error('stripe_price_id')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="mb-2">
                            <label class="form-label">App Store Product ID</label>
                            <input wire:model.defer="appstore_product_id" type="text" class="form-control"
                                required>
                            @error('appstore_product_id')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="form-check mb-3">
                            <input wire:model.defer="is_active" type="checkbox" class="form-check-input"
                                id="isActiveCheckbox">
                            <label class="form-check-label" for="isActiveCheckbox">Is Active</label>
                        </div>
                        <div class="form-check mb-3">
                            <input wire:model.defer="is_best_deal" type="checkbox" class="form-check-input"
                                id="isBestDealCheckbox">
                            <label class="form-check-label" for="isBestDealCheckbox">Is Best Deal</label>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button"
                            class="btn btn-outline-info d-flex align-items-center justify-content-center"
                            wire:click="resetForm" data-bs-dismiss="modal">Close</button>
                        <button type="submit"
                            class="btn btn-outline-success d-flex align-items-center justify-content-center">
                            {{ $isEdit ? 'Update' : 'Save' }}
                        </button>
                    </div>
                </form>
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
                    $wire.deletePlan(id);
                }
            });
        });

        $js('confirmForceDelete', (id) => {
            Swal.fire({
                title: 'Are you sure?',
                text: 'This action is irreversible and will permanently delete the plan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it permanently!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $wire.forceDeletePlan(id);
                }
            });
        });

        $wire.on('closeModel', (event) => {
            const modal = bootstrap.Modal.getInstance(document.getElementById('planModel'));
            modal.hide();
        });

        $wire.on('sweetAlert', (event) => {
            Swal.fire({
                title: event.title,
                text: event.message,
                icon: event.type,
                timer: 2000,
                showConfirmButton: false
            });
        });
    </script>
@endscript
