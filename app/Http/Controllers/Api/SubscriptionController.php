<?php

namespace App\Http\Controllers\Api;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\SubscriptionResource;

class SubscriptionController extends Controller
{
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscription = $user->activeSubscription()->with('plan')->first();

        // If user has an active subscription (paid plan), return it regardless of trial status
        if ($subscription) {
            return response()->json([
                'status' => true,
                'message' => 'Active subscription retrieved successfully',
                'subscription' => new SubscriptionResource($subscription),
                'is_on_trial' => $subscription->isTrialing(),
                'provider' => $subscription->provider,
                'has_free_trial' => $user->isOnTrial(),
                'trial_info' => $user->isOnTrial() ? [
                    'trial_ends_at' => $user->trial_ends_at->format('Y-m-d H:i:s'),
                    'days_remaining' => $user->trialDaysRemaining(),
                    'hours_remaining' => $user->trialHoursRemaining(),
                ] : null
            ]);
        }

        // If no active subscription but user has valid free trial, return trial info
        if ($user->isOnTrial()) {
            $trialDetails = $user->getTrialStatusWithDescription();
            
            return response()->json([
                'status' => true,
                'message' => 'Free trial is active',
                'subscription' => null,
                'is_on_trial' => false, // This is for subscription trial, not free trial
                'provider' => null,
                'has_free_trial' => true,
                'trial_info' => [
                    'status' => $trialDetails['status'],
                    'description' => $trialDetails['description'],
                    'trial_started_at' => $user->trial_started_at,
                    'trial_ends_at' => $user->trial_ends_at,
                    'days_remaining' => $trialDetails['days_remaining'],
                    'hours_remaining' => $trialDetails['hours_remaining'],
                    'progress_percentage' => $trialDetails['progress_percentage'],
                ]
            ]);
        }

        // No active subscription and no valid trial
        return response()->json([
            'status' => false,
            'message' => 'No active subscription or trial found',
            'subscription' => null,
            'is_on_trial' => false,
            'provider' => null,
            'has_free_trial' => false,
            'trial_info' => $user->hasUsedTrial() ? [
                'status' => 'expired',
                'description' => 'Trial has expired',
                'trial_started_at' => $user->trial_started_at,
                'trial_ends_at' => $user->trial_ends_at,
            ] : [
                'status' => 'not_started',
                'description' => 'Trial not started yet',
            ]
        ], 404);
    }

    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscriptions = $user->localSubscriptions()
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Subscription history retrieved successfully',
            'data' => SubscriptionResource::collection($subscriptions)
        ]);
    }

    /**
     * Subscribe to a plan
     */
    public function subscribe(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|exists:plans,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()->all()
            ], 422);
        }

        try {
            $plan = Plan::find($request->plan_id);
            if (!$plan || !$plan->is_active) {
                return response()->json([
                    'status' => false,
                    'message' => 'Selected plan is not available or inactive',
                ], 404);
            }
            $user = $request->user();

            $subscription = $user->subscribeTo($plan);

            return response()->json([
                'status' => true,
                'message' => 'Subscription created successfully',
                'data' => new SubscriptionResource($subscription)
            ], 201);
        } catch (\Exception $e) {
            Log::error("Subscription creation failed: " . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to create subscription. Please try again.',
            ], 500);
        }
    }
}
