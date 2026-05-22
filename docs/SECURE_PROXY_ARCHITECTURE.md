# Secure Chrome Extension Proxy Architecture

## Threat model

| Threat | Mitigation |
|--------|------------|
| Manual proxy / curl / external apps | Mandatory HTTP proxy auth; credentials are ephemeral and issued only after Sanctum login + extension client headers |
| Hardcoded IPs/passwords in extension | Removed from `config.js`; nodes loaded from API; credentials never persisted in `chrome.storage` |
| Reverse-engineered extension | No long-lived proxy secrets in bundle; stolen Bearer token still cannot connect without extension ID + live session issuance |
| Credential sharing | One active session per user; credentials expire (default 15 min); heartbeat required |
| Ghost sessions | Disconnect + logout revoke Redis + DB; scheduled `extension:expire-proxy-sessions` |
| Direct unauthenticated SOCKS | SOCKS ports firewalled; only authenticated HTTP proxy (3128) exposed |

## Flow

```mermaid
sequenceDiagram
    participant Ext as Chrome Extension
    participant Panel as Laravel Panel
    participant Redis as Redis
    participant Node as Proxy VPS (Squid)

    Ext->>Panel: POST /api/login
    Panel-->>Ext: Sanctum Bearer token
    Ext->>Panel: POST /api/extension/proxy/connect (Bearer + X-Extension-*)
    Panel->>Redis: SET ext:proxy:cred:{user} TTL=900
    Panel-->>Ext: host, port, ephemeral user/pass, session_id
    Ext->>Ext: Memory-only creds in service worker
    Ext->>Node: Browser traffic via HTTP proxy + 407 auth
    Node->>Panel: POST /api/extension/proxy/node/validate
    Panel->>Redis: verify credential
    Panel-->>Node: OK / ERR
    loop Every 60s
        Ext->>Panel: POST /api/extension/proxy/heartbeat
        Panel->>Redis: extend TTL
    end
    Ext->>Panel: POST /api/extension/proxy/disconnect
    Panel->>Redis: DEL credential
```

## Laravel module (isolated)

| Path | Purpose |
|------|---------|
| `config/extension.php` | TTL, extension ID, node token |
| `app/Services/Extension/ExtensionProxyAuthService.php` | Issue/revoke/validate sessions |
| `app/Http/Controllers/Api/Extension/ExtensionProxyController.php` | API endpoints |
| `routes/extension.php` | Routes under `/api/extension/*` |
| `database/migrations/2026_05_22_100000_create_extension_proxy_tables.php` | Nodes, sessions, events |

### API endpoints

| Method | Path | Auth |
|--------|------|------|
| GET | `/api/extension/proxy/servers` | Sanctum + extension headers |
| POST | `/api/extension/proxy/connect` | Sanctum + extension headers |
| POST | `/api/extension/proxy/disconnect` | Sanctum + extension headers |
| POST | `/api/extension/proxy/heartbeat` | Sanctum + extension headers |
| POST | `/api/extension/proxy/refresh` | Sanctum + extension headers |
| POST | `/api/extension/proxy/node/validate` | `X-Proxy-Node-Token` (VPS only) |

Existing mobile/web routes are unchanged.

## Extension changes

- **Removed:** guest mode, hardcoded `PROXY_SERVERS`, `tabs` permission, `<all_urls>` host permission
- **Added:** `api.js` (extension headers), heartbeat alarms, authorize-before-connect
- **Storage:** `access_token` (Sanctum only), `proxy_session_id`, `activeServer` metadata (no passwords)

## Backward compatibility

- Sanctum login/logout/token format unchanged
- `AuthController::logout` additionally revokes proxy sessions (safe for all clients)
- `User::extensionAccessType()` added (fixes existing login response)
- `check.app.version` not applied to extension routes

## Configuration

```env
EXTENSION_CHROME_ID=your_published_extension_id
EXTENSION_PROXY_NODE_TOKEN=long_random_secret
CACHE_STORE=redis
REDIS_HOST=127.0.0.1
EXTENSION_PROXY_SESSION_TTL=900
EXTENSION_PROXY_REQUIRE_SUBSCRIPTION=false
```

After publishing the extension, set `EXTENSION_CHROME_ID` to the Chrome Web Store ID so only your extension can call proxy APIs.
