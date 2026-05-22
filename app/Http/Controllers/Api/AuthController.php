<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Jobs\SendEmailVerification;
use App\Models\User;
use App\Services\Extension\ExtensionProxyAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function signup(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        if ($validated->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validated->errors()->all()
            ], 422);
        }

        /** @var \App\Models\User $user **/
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user',
        ]);

        SendEmailVerification::dispatch($user)->delay(now()->addSeconds(5));

        return response()->json([
            'status' => true,
            'message' => 'User created successfully',
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validated->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validated->errors()->all()
            ], 422);
        }

        /** @var \App\Models\User|null $user **/
        $user = User::query()->where('email', $request->email)->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        if (!$user->hasVerifiedEmail()) {
            return response()->json([
                'status' => false,
                'message' => 'Email not verified'
            ], 403);
        }

        if ($user->isBanned()) {
            return response()->json([
                'status' => false,
                'message' => 'Your account has been banned. Please contact support.'
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'User logged in successfully!',
            'user' => new UserResource($user),
            // Laravel Sanctum personal access token (plain text; store client-side for Bearer auth).
            'token' => $token,
            'access_token' => $token,
            'token_type' => 'Bearer',
            'type' => $user->extensionAccessType(),
        ], 200);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $accessToken = $user?->currentAccessToken();

        if ($user) {
            app(ExtensionProxyAuthService::class)->revokeAllForUser($user, 'logout');
        }

        if ($accessToken) {
            $accessToken->delete();
        }

        return response()->json([
            'status' => true,
            'message' => 'User logged out successfully!',
        ], 200);
    }
}
