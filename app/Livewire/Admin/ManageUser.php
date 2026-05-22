<?php

namespace App\Livewire\Admin;

use App\Models\Plan;
use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Carbon;
use App\Jobs\SendPasswordReset;
use App\Jobs\SendEmailVerification;
use Illuminate\Support\Facades\Password;

class ManageUser extends Component
{
    public User $user;
    public $plans, $selectedPlan;

    public function mount(User $user)
    {
        $this->user = $user->load(['localSubscriptions.plan', 'activeSubscription.plan']);
        $this->plans = Plan::all();
    }

    public function addPlan()
    {
        $this->validate([
            'selectedPlan' => 'required|exists:plans,id',
        ]);

        $plan = Plan::findOrFail($this->selectedPlan);
        if (!$plan) {
            return $this->dispatch('sweetAlert', title: 'Error', message: 'Plan not found.', type: 'error');
        }

        if ($this->user->isSubscribed()) {
            return $this->dispatch('sweetAlert', title: 'Error', message: 'User already has an active subscription.', type: 'error');
        }

        $this->user->subscribeTo($plan);
        $this->dispatch('sweetAlert', title: 'Success', message: 'Plan added successfully.', type: 'success');
        $this->user->refresh();
    }

    public function cancelSubscription($reason, $immediately = false)
    {
        if (!$this->user->isSubscribed()) {
            $this->dispatch('sweetAlert', title: 'Error', message: 'No active subscription found.', type: 'error');
            return;
        }

        $this->user->cancelSubscription(null, 'system', $reason, $immediately);
        $this->dispatch('sweetAlert', title: 'Success', message: 'Subscription cancelled successfully.', type: 'success');
    }

    public function verifyEmailManually()
    {
        $this->user->update(['email_verified_at' => now()]);
        $this->dispatch('sweetAlert', title: 'Success', message: 'Email verified manually.', type: 'success');
        $this->user->refresh();
    }

    public function resendVerificationEmail()
    {
        if (!$this->user->hasVerifiedEmail()) {
            SendEmailVerification::dispatch($this->user)->delay(now()->addSeconds(5));
            $this->dispatch('sweetAlert', title: 'Success', message: 'Verification email resent.', type: 'success');
        } else {
            $this->dispatch('sweetAlert', title: 'Info', message: 'Email is already verified.', type: 'info');
        }
    }

    public function sendPasswordReset()
    {
        $token = Password::createToken($this->user);

        SendPasswordReset::dispatch($this->user, $token)->delay(now()->addSeconds(5));
        $this->dispatch('sweetAlert', title: 'Success', message: 'Password reset email sent.', type: 'success');
    }

    public function banUser($reason = null)
    {
        if ($this->user->isBanned()) {
            $this->dispatch('sweetAlert', title: 'Info', message: 'User is already banned.', type: 'info');
            return;
        }

        if (! $this->user->isBanned()) {
            $this->user->update(['banned_at' => now(), 'ban_reason' => $reason]);
            $this->user->tokens()->delete();
            $this->dispatch('sweetAlert', title: 'Success', message: 'User banned successfully.', type: 'success');
        }
        $this->user->refresh();
    }

    public function unbanUser()
    {
        if ($this->user->isBanned()) {
            $this->user->update(['banned_at' => null, 'ban_reason' => null]);
            $this->dispatch('sweetAlert', title: 'Success', message: 'User unbanned successfully.', type: 'success');
        }
        $this->user->refresh();
    }

    public function deleteUser()
    {
        $this->user->delete();
        $this->dispatch('sweetAlert', title: 'Success', message: 'User deleted successfully.', type: 'success');
        return redirect()->route('users.all');
    }

    public function grantTrial($days = 7)
    {
        if ($this->user->hasUsedTrial()) {
            $this->dispatch('sweetAlert', title: 'Info', message: 'User has already used their trial. Use "Reset Trial" to allow another trial.', type: 'info');
            return;
        }

        $success = $this->user->startTrial($days);

        if ($success) {
            $this->dispatch('sweetAlert', title: 'Success', message: "Trial granted for {$days} days successfully!", type: 'success');
        } else {
            $this->dispatch('sweetAlert', title: 'Error', message: 'Failed to grant trial.', type: 'error');
        }

        $this->user->refresh();
    }

    public function resetTrial()
    {
        $success = $this->user->resetTrial();

        if ($success) {
            $this->dispatch('sweetAlert', title: 'Success', message: 'Trial reset successfully! User can now use trial again.', type: 'success');
        } else {
            $this->dispatch('sweetAlert', title: 'Error', message: 'Failed to reset trial.', type: 'error');
        }

        $this->user->refresh();
    }

    public function extendTrial($days = 7)
    {
        if (!$this->user->hasUsedTrial()) {
            $this->dispatch('sweetAlert', title: 'Info', message: 'User has not started trial yet.', type: 'info');
            return;
        }

        $success = $this->user->extendTrial($days);

        if ($success) {
            $this->dispatch('sweetAlert', title: 'Success', message: "Trial extended by {$days} days successfully!", type: 'success');
        } else {
            $this->dispatch('sweetAlert', title: 'Error', message: 'Failed to extend trial.', type: 'error');
        }

        $this->user->refresh();
    }

    public function render()
    {
        /** @disregard @phpstan-ignore-line */
        return view('livewire.admin.manage-user')
            ->extends('layouts.app')
            ->section('content');
    }

    private function calculateExpiry(Carbon $start, Plan $plan): Carbon
    {
        $maxDate = Carbon::create(2038, 1, 19, 3, 14, 7);
        $expiresAt = match ($plan->duration_unit) {
            'day' => $start->addDays($plan->duration),
            'week' => $start->addWeeks($plan->duration),
            'month' => $start->addMonths($plan->duration),
            'year' => $start->addYears($plan->duration),
            default => $start->addDays(7),
        };
        return $expiresAt->greaterThan($maxDate) ? $maxDate : $expiresAt;
    }
}
