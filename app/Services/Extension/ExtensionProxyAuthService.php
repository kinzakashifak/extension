<?php

namespace App\Services\Extension;

use App\Models\Extension\ExtensionProxyEvent;
use App\Models\Extension\ExtensionProxyNode;
use App\Models\Extension\ExtensionProxySession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class ExtensionProxyAuthService
{
    public function listNodes(): array
    {
        return ExtensionProxyNode::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->map(fn (ExtensionProxyNode $node) => [
                'id' => $node->id,
                'slug' => $node->slug,
                'label' => $node->label,
                'location' => $node->location,
                'country_code' => $node->country_code,
            ])
            ->all();
    }

    /**
     * @return array{session: ExtensionProxySession, credentials: array<string, mixed>}
     */
    public function authorizeConnect(
        User $user,
        int $nodeId,
        Request $request,
        ?string $sanctumTokenId = null,
    ): array {
        $node = ExtensionProxyNode::query()->active()->findOrFail($nodeId);

        $activeOnNode = ExtensionProxySession::query()
            ->where('extension_proxy_node_id', $node->id)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->count();

        if ($activeOnNode >= $node->max_sessions) {
            throw new \RuntimeException('node_capacity_reached');
        }

        $this->revokeAllForUser($user, 'new_connect');

        $plainPassword = Str::random(48);
        $username = 'ext_'.Str::lower(Str::random(24));
        $ttl = config('extension.session_ttl_seconds', 900);
        $expiresAt = now()->addSeconds($ttl);

        $session = ExtensionProxySession::query()->create([
            'user_id' => $user->id,
            'extension_proxy_node_id' => $node->id,
            'proxy_username' => $username,
            'proxy_password_hash' => Hash::make($plainPassword),
            'device_fingerprint' => $request->header('X-Device-Fingerprint'),
            'client_ip' => $request->ip(),
            'sanctum_token_id' => $sanctumTokenId,
            'status' => 'active',
            'expires_at' => $expiresAt,
            'last_heartbeat_at' => now(),
        ]);

        $this->cacheCredentials($session, $plainPassword, $ttl);

        $this->logEvent('connect', $session, $request, [
            'node_slug' => $node->slug,
        ]);

        return [
            'session' => $session,
            'credentials' => [
                'session_id' => $session->id,
                'node_id' => $node->id,
                'label' => $node->label,
                'location' => $node->location,
                'country_code' => $node->country_code,
                'scheme' => 'http',
                'host' => $node->effectiveHttpHost(),
                'port' => $node->http_proxy_port,
                'username' => $username,
                'password' => $plainPassword,
                'expires_at' => $expiresAt->toIso8601String(),
                'expires_in' => $ttl,
                'heartbeat_interval' => config('extension.heartbeat_interval_seconds', 60),
            ],
        ];
    }

    public function heartbeat(string $sessionId, User $user, Request $request): ExtensionProxySession
    {
        $session = $this->findActiveSessionForUser($sessionId, $user);
        $ttl = config('extension.session_ttl_seconds', 900);
        $expiresAt = now()->addSeconds($ttl);

        $session->update([
            'last_heartbeat_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        $cached = $this->getCachedPassword($session->proxy_username);
        if ($cached !== null) {
            $this->cacheCredentials($session, $cached, $ttl);
        }

        $this->logEvent('heartbeat', $session, $request);

        return $session->fresh();
    }

    /**
     * Re-issue credentials for an active session (service worker restart).
     *
     * @return array<string, mixed>|null
     */
    public function refreshCredentials(string $sessionId, User $user, Request $request): ?array
    {
        $session = $this->findActiveSessionForUser($sessionId, $user);
        $node = $session->node;

        $plainPassword = Str::random(48);
        $session->update([
            'proxy_password_hash' => Hash::make($plainPassword),
            'last_heartbeat_at' => now(),
            'expires_at' => now()->addSeconds(config('extension.session_ttl_seconds', 900)),
        ]);

        $ttl = config('extension.session_ttl_seconds', 900);
        $this->cacheCredentials($session, $plainPassword, $ttl);
        $this->logEvent('credential_refresh', $session, $request);

        return [
            'session_id' => $session->id,
            'scheme' => 'http',
            'host' => $node->effectiveHttpHost(),
            'port' => $node->http_proxy_port,
            'username' => $session->proxy_username,
            'password' => $plainPassword,
            'expires_at' => $session->expires_at->toIso8601String(),
            'expires_in' => $ttl,
            'heartbeat_interval' => config('extension.heartbeat_interval_seconds', 60),
        ];
    }

    public function disconnect(string $sessionId, User $user, Request $request): void
    {
        $session = ExtensionProxySession::query()
            ->where('id', $sessionId)
            ->where('user_id', $user->id)
            ->first();

        if (!$session) {
            return;
        }

        $this->revokeSession($session, 'disconnect');
        $this->logEvent('disconnect', $session, $request);
    }

    public function revokeAllForUser(User $user, string $reason = 'revoked'): void
    {
        $sessions = ExtensionProxySession::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->get();

        foreach ($sessions as $session) {
            $this->revokeSession($session, $reason);
        }
    }

    public function validateProxyCredentials(string $username, string $password, Request $request): bool
    {
        $session = ExtensionProxySession::query()
            ->where('proxy_username', $username)
            ->where('status', 'active')
            ->first();

        if (!$session || $session->expires_at->isPast()) {
            $this->logEvent('auth_failed', null, $request, [
                'username' => $username,
                'reason' => 'unknown_or_expired',
            ]);

            return false;
        }

        $cached = $this->getCachedPassword($username);
        $valid = ($cached !== null && hash_equals($cached, $password))
            || Hash::check($password, $session->proxy_password_hash);

        if (!$valid) {
            $this->logEvent('auth_failed', $session, $request, ['reason' => 'invalid_password']);

            return false;
        }

        return true;
    }

    public function expireStaleSessions(): int
    {
        $expired = ExtensionProxySession::query()
            ->where('status', 'active')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expired as $session) {
            $this->revokeSession($session, 'expired');
            $this->logEvent('session_expired', $session, request());
        }

        return $expired->count();
    }

    public function userHasExtensionAccess(User $user): bool
    {
        if (!config('extension.require_subscription')) {
            return true;
        }

        if (method_exists($user, 'hasActiveSubscription') && $user->hasActiveSubscription()) {
            return true;
        }

        if (method_exists($user, 'onTrial') && $user->onTrial()) {
            return true;
        }

        return false;
    }

    protected function findActiveSessionForUser(string $sessionId, User $user): ExtensionProxySession
    {
        $session = ExtensionProxySession::query()
            ->where('id', $sessionId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (!$session || $session->expires_at->isPast()) {
            throw new \RuntimeException('session_not_active');
        }

        return $session;
    }

    protected function revokeSession(ExtensionProxySession $session, string $reason): void
    {
        Redis::del($this->redisKey($session->proxy_username));

        $session->update([
            'status' => $reason === 'expired' ? 'expired' : ($reason === 'disconnect' ? 'disconnected' : 'revoked'),
            'disconnected_at' => now(),
        ]);
    }

    protected function cacheCredentials(ExtensionProxySession $session, string $plainPassword, int $ttl): void
    {
        Redis::setex(
            $this->redisKey($session->proxy_username),
            $ttl,
            json_encode([
                'session_id' => $session->id,
                'user_id' => $session->user_id,
                'password' => $plainPassword,
            ], JSON_THROW_ON_ERROR)
        );
    }

    protected function getCachedPassword(string $username): ?string
    {
        $raw = Redis::get($this->redisKey($username));
        if (!$raw) {
            return null;
        }

        $data = json_decode($raw, true);

        return is_array($data) ? ($data['password'] ?? null) : null;
    }

    protected function redisKey(string $username): string
    {
        return config('extension.redis_prefix', 'ext:proxy:').'cred:'.$username;
    }

    protected function logEvent(
        string $eventType,
        ?ExtensionProxySession $session,
        Request $request,
        array $metadata = [],
    ): void {
        ExtensionProxyEvent::query()->create([
            'session_id' => $session?->id,
            'user_id' => $session?->user_id,
            'extension_proxy_node_id' => $session?->extension_proxy_node_id,
            'event_type' => $eventType,
            'client_ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => $metadata ?: null,
        ]);
    }
}
