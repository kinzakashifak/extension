<?php

namespace App\Http\Controllers\Api\Extension;

use App\Http\Controllers\Controller;
use App\Services\Extension\ExtensionProxyAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ExtensionProxyController extends Controller
{
    public function __construct(
        protected ExtensionProxyAuthService $proxyAuth,
    ) {}

    public function servers(Request $request)
    {
        return response()->json([
            'status' => true,
            'servers' => $this->proxyAuth->listNodes(),
        ]);
    }

    public function connect(Request $request)
    {
        $user = $request->user();

        if (!$this->proxyAuth->userHasExtensionAccess($user)) {
            return response()->json([
                'status' => false,
                'error' => 'subscription_required',
                'message' => 'Active subscription or trial required for extension proxy access.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'node_id' => 'required|integer|exists:extension_proxy_nodes,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()->all(),
            ], 422);
        }

        try {
            $tokenId = $user->currentAccessToken()?->id;
            $result = $this->proxyAuth->authorizeConnect(
                $user,
                (int) $request->input('node_id'),
                $request,
                $tokenId ? (string) $tokenId : null,
            );
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'node_capacity_reached') {
                return response()->json([
                    'status' => false,
                    'error' => 'node_capacity_reached',
                    'message' => 'Selected server is at capacity. Try another location.',
                ], 503);
            }

            throw $e;
        }

        return response()->json([
            'status' => true,
            'connection' => $result['credentials'],
        ]);
    }

    public function disconnect(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|uuid',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()->all(),
            ], 422);
        }

        $this->proxyAuth->disconnect(
            $request->input('session_id'),
            $request->user(),
            $request,
        );

        return response()->json([
            'status' => true,
            'message' => 'Disconnected.',
        ]);
    }

    public function heartbeat(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|uuid',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()->all(),
            ], 422);
        }

        try {
            $session = $this->proxyAuth->heartbeat(
                $request->input('session_id'),
                $request->user(),
                $request,
            );
        } catch (\RuntimeException) {
            return response()->json([
                'status' => false,
                'error' => 'session_not_active',
                'message' => 'Session expired or revoked.',
            ], 410);
        }

        return response()->json([
            'status' => true,
            'expires_at' => $session->expires_at->toIso8601String(),
        ]);
    }

    public function refresh(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|uuid',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()->all(),
            ], 422);
        }

        try {
            $connection = $this->proxyAuth->refreshCredentials(
                $request->input('session_id'),
                $request->user(),
                $request,
            );
        } catch (\RuntimeException) {
            return response()->json([
                'status' => false,
                'error' => 'session_not_active',
                'message' => 'Session expired or revoked.',
            ], 410);
        }

        if (!$connection) {
            return response()->json([
                'status' => false,
                'error' => 'session_not_active',
            ], 410);
        }

        return response()->json([
            'status' => true,
            'connection' => $connection,
        ]);
    }

    /**
     * Called by proxy nodes (Squid/3proxy auth helper) — not the extension.
     */
    public function validateNodeCredential(Request $request)
    {
        $username = (string) $request->input('username', '');
        $password = (string) $request->input('password', '');

        if ($username === '' || $password === '') {
            return response('ERR', 200)->header('Content-Type', 'text/plain');
        }

        $valid = $this->proxyAuth->validateProxyCredentials($username, $password, $request);

        return response($valid ? 'OK' : 'ERR', 200)->header('Content-Type', 'text/plain');
    }
}
