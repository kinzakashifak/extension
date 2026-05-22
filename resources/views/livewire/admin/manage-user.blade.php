@section('title', 'Manage User')
<div>
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3">Home</div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                    </li>
                    <li class="breadcrumb-item" aria-current="page">Users</li>
                    <li class="breadcrumb-item active" aria-current="page">Manage</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="row">
        <div class="col-xl-6 col-lg-12 col-md-12 col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Personal Info</h5>
                </div>
                <div class="card-body">
                    <ul class="ps-0 fs-6 mb-0">
                        <li class="d-flex align-items-center gap-1 mb-12">
                            <p class="w-30 fw-semibold text-primary-light">Full Name</p>
                            <p class="w-70 fw-normal">: {{ $user->name }} </p>
                        </li>
                        <li class="d-flex align-items-center gap-1 mb-12">
                            <p class="w-30 text-md fw-semibold text-primary-light"> Email</p>
                            <p class="w-70 text-secondary-light fw-normal">: {{ $user->email }} </p>
                        </li>
                        <li class="d-flex align-items-center gap-1 mb-12">
                            <p class="w-30 text-md fw-semibold text-primary-light"> Role</p>
                            <p class="w-70 text-secondary-light fw-normal">: {{ Str::title($user->role) }}
                            </p>
                        </li>
                        <li class="d-flex align-items-center gap-1 mb-12">
                            <p class="w-30 text-md fw-semibold text-primary-light"> Last Login</p>
                            <p class="w-70 text-secondary-light fw-normal">:
                                {{ $user->last_login ? $user->last_login->diffForHumans() : 'Never' }} </p>
                        </li>
                        <li class="d-flex align-items-center gap-1 mb-12">
                            <p class="w-30 text-md fw-semibold text-primary-light"> Email Verified</p>
                            <p class="w-70 text-secondary-light fw-normal">:
                                {{ $user->hasVerifiedEmail() ? $user->email_verified_at->toDayDateTimeString() : 'No' }}
                            </p>
                        </li>
                        @if ($user->isBanned())
                            <li class="d-flex align-items-center gap-1 mb-12">
                                <p class="w-30 text-md fw-semibold text-primary-light"> Banned At</p>
                                <p class="w-70 text-secondary-light fw-normal">:
                                    {{ $user->banned_at->toDayDateTimeString() }} </p>
                            </li>
                            <li class="d-flex align-items-center gap-1 mb-12">
                                <p class="w-30 text-md fw-semibold text-primary-light"> Ban Reason</p>
                                <p class="w-70 text-secondary-light fw-normal">:
                                    {{ $user->ban_reason }} </p>
                            </li>
                        @endif
                        <li class="d-flex align-items-center gap-1 mb-12">
                            <p class="w-30 text-md fw-semibold text-primary-light mb-0"> Registered</p>
                            <p class="w-70 text-secondary-light fw-normal mb-0">:
                                {{ $user->created_at->toDayDateTimeString() }}</p>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Trial Information Card --}}
        <div class="col-xl-6 col-lg-12 col-md-12 col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Trial Information</h5>
                </div>
                <div class="card-body">
                    @php
                        $trialDetails = $user->getTrialStatusWithDescription();
                    @endphp

                    <ul class="ps-0 fs-6 mb-3">
                        <li class="d-flex align-items-center gap-1 mb-12">
                            <p class="w-30 fw-semibold text-primary-light">Status</p>
                            <p class="w-70 fw-normal">:
                                <span
                                    class="badge 
                                    @if ($trialDetails['status'] == 'active') bg-success
                                    @elseif($trialDetails['status'] == 'expired') bg-danger
                                    @else bg-secondary @endif">
                                    {{ $trialDetails['description'] }}
                                </span>
                            </p>
                        </li>

                        @if ($user->hasUsedTrial())
                            <li class="d-flex align-items-center gap-1 mb-12">
                                <p class="w-30 text-md fw-semibold text-primary-light">Started At</p>
                                <p class="w-70 text-secondary-light fw-normal">:
                                    {{ $user->trial_started_at ? $user->trial_started_at->toDayDateTimeString() : 'N/A' }}
                                </p>
                            </li>
                            <li class="d-flex align-items-center gap-1 mb-12">
                                <p class="w-30 text-md fw-semibold text-primary-light">Ends At</p>
                                <p class="w-70 text-secondary-light fw-normal">:
                                    {{ $user->trial_ends_at ? $user->trial_ends_at->toDayDateTimeString() : 'N/A' }}
                                </p>
                            </li>

                            @if ($user->isOnTrial())
                                <li class="d-flex align-items-center gap-1 mb-12">
                                    <p class="w-30 text-md fw-semibold text-primary-light">Days Remaining</p>
                                    <p class="w-70 text-secondary-light fw-normal">:
                                        <span class="fw-bold text-warning">{{ $trialDetails['days_remaining'] }}
                                            days</span>
                                    </p>
                                </li>
                                <li class="d-flex align-items-center gap-1 mb-12">
                                    <p class="w-30 text-md fw-semibold text-primary-light">Progress</p>
                                    <p class="w-70 text-secondary-light fw-normal">:
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-info" role="progressbar"
                                            style="width: {{ $trialDetails['progress_percentage'] }}%"></div>
                                    </div>
                                    <small>{{ number_format($trialDetails['progress_percentage'], 1) }}%
                                        completed</small>
                                    </p>
                                </li>
                            @endif
                        @else
                            <li class="d-flex align-items-center gap-1 mb-12">
                                <p class="w-30 text-md fw-semibold text-primary-light">Available</p>
                                <p class="w-70 text-secondary-light fw-normal">:
                                    <span class="text-success fw-bold">✓ User can start trial</span>
                                </p>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>

        @if ($user->role == 'user')
            <div class="col-xl-6 col-lg-12 col-md-12 col-sm-12 mb-3">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Manage Plan</h5>
                    </div>
                    <div class="card-body">
                        @if ($user->activeSubscription)
                            <ul class="ps-0 fs-6 pb-2">
                                <li class="d-flex align-items-center gap-1 mb-12">
                                    <p class="w-30 fw-semibold text-primary-light">Plan</p>
                                    <p class="w-70 fw-medium">: {{ $user->activeSubscription->plan->name }} </p>
                                </li>
                                <li class="d-flex align-items-center gap-1 mb-12">
                                    <p class="w-30 text-md fw-semibold text-primary-light"> Expires At </p>
                                    <p class="w-70 text-secondary-light fw-normal">:
                                        {{ $user->activeSubscription->ends_at->toDayDateTimeString() }} </p>
                                </li>
                                <button class="btn btn-outline-info mb-2 _effect--ripple waves-effect waves-light"
                                    wire:click="$js.confirmCancelPlan()">
                                    Cancel Plan
                                </button>
                            </ul>
                        @else
                            <h6>Add Plan</h6>
                            @if ($errors->any())
                                <x-alert type="warning" message="{{ $errors->first() }}" />
                            @endif
                            <div class="form-group mb-3">
                                <select class="form-select w-100" id="exampleFormControlSelect1"
                                    wire:model="selectedPlan">
                                    <option value="" selected>Select Plan</option>
                                    @foreach ($plans as $plan)
                                        <option value="{{ $plan->id }}">{{ $plan->name }} -
                                            ${{ $plan->discount_price ?? $plan->original_price }}
                                            / {{ $plan->invoice_period }} - {{ $plan->invoice_interval }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="btn btn-outline-info _effect--ripple waves-effect waves-light"
                                wire:click="$js.confirmAddPlan()">
                                @if ($user->activePlan)
                                    Extend Plan
                                @else
                                    Add Plan
                                @endif
                            </button>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-6 col-lg-12 col-md-12 col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Payment History</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            @forelse ($user->localSubscriptions->sortByDesc('created_at') as $purchase)
                                <div class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="me-auto">
                                        <div class="fw-bold title">{{ $purchase->plan->name }}</div>
                                        <p class="sub-title mb-0">({{ $purchase->starts_at->toFormattedDateString() }}
                                            -
                                            {{ $purchase->ends_at->toFormattedDateString() }})
                                            - {{ Str::title($purchase->status) }}</p>
                                    </div>
                                    <span
                                        class="pay-pricing align-self-center me-3">${{ $purchase->amount_paid }}</span>
                                </div>
                            @empty
                                <div class="list-group-item">
                                    <p class="mb-0">No purchase history available.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="col-xl-6 col-lg-12 col-md-12 col-sm-12 mb-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">User Actions</h5>
                </div>
                <div class="card-body d-flex flex-column gap-2">

                    @if (!$user->hasUsedTrial())
                        <button class="btn btn-outline-success _effect--ripple" wire:click="$js.confirmGrantTrial()">
                            <i class="bx bx-gift me-1"></i>
                            Grant Trial (7 days)
                        </button>
                    @else
                        @if ($user->isOnTrial())
                            <button class="btn btn-outline-info _effect--ripple"
                                wire:click="$js.confirmExtendTrial()">
                                <i class="bx bx-time me-1"></i>
                                Extend Trial
                            </button>
                        @endif

                        <button class="btn btn-outline-warning _effect--ripple" wire:click="$js.confirmResetTrial()">
                            <i class="bx bx-refresh me-1"></i>
                            Reset Trial
                        </button>
                    @endif

                    {{-- Email Verification Actions --}}
                    @if (!$user->hasVerifiedEmail())
                        <button class="btn btn-outline-success _effect--ripple" wire:click="verifyEmailManually">
                            <i class="bx bx-check-circle me-1"></i>
                            Verify Email Manually
                        </button>

                        <button class="btn btn-outline-primary _effect--ripple" wire:click="resendVerificationEmail">
                            <i class="bx bx-mail-send me-1"></i>
                            Resend Verification Email
                        </button>
                    @endif

                    <button class="btn btn-outline-primary _effect--ripple" wire:click="sendPasswordReset">
                        <i class="bx bx-key me-1"></i>
                        Send Password Reset Email
                    </button>

                    @if ($user->isBanned())
                        <button class="btn btn-outline-success _effect--ripple" wire:click="unbanUser">
                            <i class="bx bx-user-check me-1"></i>
                            Unban User
                        </button>
                    @else
                        <button class="btn btn-outline-danger _effect--ripple" wire:click="$js.confirmBanUser()">
                            <i class="bx bx-user-x me-1"></i>
                            Ban User
                        </button>
                    @endif

                    <button class="btn btn-outline-danger _effect--ripple" wire:click="$js.confirmDelete()">
                        <i class="bx bx-trash me-1"></i>
                        Delete User
                    </button>

                </div>
            </div>
        </div>
    </div>
</div>
@script
    <script>
        $js('confirmCancelPlan', () => {
            Swal.fire({
                title: 'Are you sure?',
                text: 'You want to cancel this plan?',
                icon: 'warning',
                width: 500,
                html: `
                    <div style="margin-bottom: 20px; text-align: left;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #333;">Cancellation Reason:</label>
                        <input type="text" id="cancelReason" placeholder="Enter cancellation reason" 
                               style="width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 5px; 
                                      font-size: 14px; background: white; color: #333; box-sizing: border-box;">
                    </div>
                    <div style="margin-top: 15px; text-align: left; display: flex; align-items: center;">
                        <input type="checkbox" id="endImmediately" 
                               style="width: 18px; height: 18px; margin-right: 10px; cursor: pointer; 
                                      accent-color: #dc3545;">
                        <label for="endImmediately" style="font-weight: 500; color: #dc3545; cursor: pointer; margin: 0;">
                            End subscription immediately
                        </label>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, cancel it!',
                cancelButtonText: 'No, keep it',
                customClass: {
                    htmlContainer: 'swal2-html-container'
                },
                preConfirm: () => {
                    const reason = document.getElementById('cancelReason').value;
                    const endImmediately = document.getElementById('endImmediately').checked;

                    if (!reason.trim()) {
                        Swal.showValidationMessage('Cancellation reason is required');
                        return false;
                    }

                    return {
                        reason: reason.trim(),
                        endImmediately
                    };
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    $wire.cancelSubscription(result.value.reason, result.value.endImmediately);
                }
            });
        });

        $js('confirmAddPlan', () => {
            Swal.fire({
                title: 'Confirm Plan Change?',
                text: 'Are you sure you want to add or extend this plan?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, proceed it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $wire.addPlan();
                }
            });
        });

        $js('confirmBanUser', () => {
            Swal.fire({
                title: 'Are you sure?',
                text: 'This will prevent the user from accessing the system.',
                icon: 'warning',
                input: 'text',
                inputLabel: 'Reason for banning',
                inputPlaceholder: 'Enter reason for banning',
                showCancelButton: true,
                confirmButtonText: 'Yes, ban user!',
                preConfirm: (reason) => {
                    if (!reason) {
                        Swal.showValidationMessage('Reason is required');
                    }
                    return reason;
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    $wire.banUser(result.value);
                }
            });
        });

        $js('confirmDelete', () => {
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
                    $wire.deleteUser();
                }
            });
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

        // Trial Management Functions
        $js('confirmGrantTrial', () => {
            Swal.fire({
                title: 'Grant Trial',
                text: 'How many days should the trial last?',
                icon: 'question',
                input: 'number',
                inputValue: 7,
                inputAttributes: {
                    min: 1,
                    max: 30,
                    step: 1
                },
                showCancelButton: true,
                confirmButtonText: 'Grant Trial',
                preConfirm: (days) => {
                    if (!days || days < 1 || days > 30) {
                        Swal.showValidationMessage('Please enter a valid number of days (1-30)');
                    }
                    return days;
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    $wire.grantTrial(parseInt(result.value));
                }
            });
        });

        $js('confirmExtendTrial', () => {
            Swal.fire({
                title: 'Extend Trial',
                text: 'How many additional days?',
                icon: 'question',
                input: 'number',
                inputValue: 7,
                inputAttributes: {
                    min: 1,
                    max: 30,
                    step: 1
                },
                showCancelButton: true,
                confirmButtonText: 'Extend Trial',
                preConfirm: (days) => {
                    if (!days || days < 1 || days > 30) {
                        Swal.showValidationMessage('Please enter a valid number of days (1-30)');
                    }
                    return days;
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    $wire.extendTrial(parseInt(result.value));
                }
            });
        });

        $js('confirmResetTrial', () => {
            Swal.fire({
                title: 'Reset Trial',
                text: 'This will allow the user to start a new trial. Are you sure?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f0ad4e',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, reset trial!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $wire.resetTrial();
                }
            });
        });
    </script>
@endscript
