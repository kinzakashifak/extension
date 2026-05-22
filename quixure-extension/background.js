'use strict';

importScripts('config.js');

/**
 * Service worker: applies Chrome proxy settings with ephemeral credentials held in memory only.
 * Heartbeat keeps the server-side session alive; disconnect revokes access on the panel.
 */

let currentProxyAuth = null;
let _proxyOperationInFlight = false;
let _authListenerActive = false;
const _authFailureCount = new Map();

const HEARTBEAT_ALARM = 'proxyHeartbeat';

// ── Service Worker Lifecycle ──────────────────────────────────────────────────

self.addEventListener('install', () => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(clients.claim().then(() => onServiceWorkerStart()));
});

onServiceWorkerStart();

async function onServiceWorkerStart() {
  disableAuthListener();
  currentProxyAuth = null;
  const { connected, proxy_session_id } = await chrome.storage.local.get(['connected', 'proxy_session_id']);
  if (connected && proxy_session_id) {
    // Credentials live in memory only — popup must call refresh/reconnect after SW restart.
    await chrome.proxy.settings.set({ value: { mode: 'direct' }, scope: 'regular' });
    await chrome.storage.local.set({ connected: false });
  }
}

// ── Heartbeat ─────────────────────────────────────────────────────────────────

chrome.alarms.onAlarm.addListener((alarm) => {
  if (alarm.name === HEARTBEAT_ALARM) {
    sendHeartbeat().catch((err) => console.error('[quixure] heartbeat failed:', err));
  }
});

function scheduleHeartbeat(intervalSeconds) {
  chrome.alarms.clear(HEARTBEAT_ALARM, () => {
    chrome.alarms.create(HEARTBEAT_ALARM, {
      periodInMinutes: Math.max(1, intervalSeconds / 60),
    });
  });
}

function clearHeartbeat() {
  chrome.alarms.clear(HEARTBEAT_ALARM);
}

async function sendHeartbeat() {
  const { proxy_session_id, access_token } = await chrome.storage.local.get([
    'proxy_session_id',
    'access_token',
  ]);
  if (!proxy_session_id || !access_token) return;

  const meta = chrome.runtime.getManifest();
  const stored = await chrome.storage.local.get(['device_fingerprint']);
  const res = await fetch(buildApiUrl('/api/extension/proxy/heartbeat'), {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      Authorization: `Bearer ${access_token}`,
      'X-Extension-Id': chrome.runtime.id,
      'X-Extension-Version': meta.version || '1.0.0',
      'X-Device-Fingerprint': stored.device_fingerprint || '',
    },
    body: JSON.stringify({ session_id: proxy_session_id }),
  });

  if (res.status === 410 || res.status === 401) {
    await forceLocalDisconnect('session_expired');
  }
}

function buildApiUrl(path) {
  const base = (typeof API_BASE_URL !== 'undefined' ? API_BASE_URL : 'https://panel.quixure.com').replace(/\/+$/, '');
  let p = path;
  if (base.toLowerCase().endsWith('/api') && p.toLowerCase().startsWith('/api/')) {
    p = p.slice(4);
  }
  return `${base}${p}`;
}

// ── Auth Listener ─────────────────────────────────────────────────────────────

function _authHandler(details, callback) {
  if (!details.isProxy || !currentProxyAuth) {
    callback({});
    return;
  }

  const key = String(details.requestId);
  const failures = _authFailureCount.get(key) || 0;
  if (failures >= 1) {
    _authFailureCount.delete(key);
    callback({});
    return;
  }

  _authFailureCount.set(key, failures + 1);
  setTimeout(() => _authFailureCount.delete(key), 30_000);

  callback({
    authCredentials: {
      username: currentProxyAuth.username,
      password: currentProxyAuth.password,
    },
  });
}

function enableAuthListener() {
  if (_authListenerActive) return;
  _authListenerActive = true;
  chrome.webRequest.onAuthRequired.addListener(
    _authHandler,
    { urls: ['<all_urls>'] },
    ['asyncBlocking']
  );
}

function disableAuthListener() {
  if (!_authListenerActive) return;
  _authListenerActive = false;
  chrome.webRequest.onAuthRequired.removeListener(_authHandler);
  _authFailureCount.clear();
}

// ── Connect / Disconnect ──────────────────────────────────────────────────────

function connectProxy(server, done) {
  if (_proxyOperationInFlight) {
    if (typeof done === 'function') {
      done({
        success: false,
        error: 'proxy_busy',
        errorDetail: 'Another proxy operation is already in progress.',
      });
    }
    return;
  }

  const scheme = String(server.scheme || 'http').toLowerCase();
  const host = String(server.host || '').trim();
  const port = parseInt(server.port, 10);

  if (!host || !Number.isFinite(port) || port < 1 || port > 65535) {
    if (typeof done === 'function') {
      done({ success: false, error: 'proxy_invalid_host_port' });
    }
    return;
  }

  if (!server.username || !server.password) {
    if (typeof done === 'function') {
      done({ success: false, error: 'missing_credentials', errorDetail: 'Ephemeral proxy credentials required.' });
    }
    return;
  }

  _proxyOperationInFlight = true;

  chrome.proxy.settings.set({ value: { mode: 'direct' }, scope: 'regular' }, () => {
    if (chrome.runtime.lastError) {
      _proxyOperationInFlight = false;
      if (typeof done === 'function') {
        done({ success: false, error: 'proxy_clear_failed', errorDetail: chrome.runtime.lastError.message });
      }
      return;
    }

    chrome.proxy.settings.set(
      {
        value: {
          mode: 'fixed_servers',
          rules: {
            singleProxy: { scheme: scheme === 'https' ? 'https' : 'http', host, port },
            bypassList: ['localhost', '127.0.0.1', '::1', '<local>'],
          },
        },
        scope: 'regular',
      },
      async () => {
        _proxyOperationInFlight = false;

        if (chrome.runtime.lastError) {
          if (typeof done === 'function') {
            done({ success: false, error: 'proxy_set_failed', errorDetail: chrome.runtime.lastError.message });
          }
          return;
        }

        currentProxyAuth = { username: server.username, password: server.password };
        enableAuthListener();

        const meta = {
          id: server.id,
          node_id: server.node_id,
          label: server.label,
          location: server.location,
          country_code: server.country_code,
          flag: server.flag,
          host,
          port,
          scheme,
        };

        await chrome.storage.local.set({
          connected: true,
          proxy_session_id: server.session_id,
          activeServer: meta,
        });

        if (server.heartbeat_interval) {
          scheduleHeartbeat(server.heartbeat_interval);
        }

        if (typeof done === 'function') done({ success: true });
      }
    );
  });
}

async function forceLocalDisconnect(reason) {
  clearHeartbeat();
  currentProxyAuth = null;
  disableAuthListener();
  await chrome.proxy.settings.set({ value: { mode: 'direct' }, scope: 'regular' });
  await chrome.storage.local.set({
    connected: false,
    proxy_session_id: null,
    activeServer: null,
    disconnect_reason: reason || null,
  });
}

function disconnectProxy(callback) {
  if (_proxyOperationInFlight) {
    setTimeout(() => disconnectProxy(callback), 150);
    return;
  }

  _proxyOperationInFlight = true;
  clearHeartbeat();
  currentProxyAuth = null;
  disableAuthListener();

  chrome.proxy.settings.set({ value: { mode: 'direct' }, scope: 'regular' }, async () => {
    _proxyOperationInFlight = false;
    await chrome.storage.local.set({
      connected: false,
      proxy_session_id: null,
      activeServer: null,
    });
    if (typeof callback === 'function') callback({ success: true });
  });
}

// ── Messages ──────────────────────────────────────────────────────────────────

chrome.runtime.onMessage.addListener((message, sender, sendResponse) => {
  if (message.action === 'connect') {
    let responded = false;
    const safeRespond = (payload) => {
      if (responded) return;
      responded = true;
      sendResponse(payload);
    };

    const timeoutId = setTimeout(() => {
      safeRespond({ success: false, error: 'timeout' });
    }, 12_000);

    chrome.storage.local.get(['access_token', 'auth_mode'], (result) => {
      if (chrome.runtime.lastError) {
        clearTimeout(timeoutId);
        safeRespond({ success: false, error: 'storage_error' });
        return;
      }

      if (!result.access_token || result.auth_mode !== 'user') {
        clearTimeout(timeoutId);
        safeRespond({ success: false, error: 'not_logged_in' });
        return;
      }

      connectProxy(message.server, (res) => {
        clearTimeout(timeoutId);
        safeRespond(res);
      });
    });

    return true;
  }

  if (message.action === 'disconnect') {
    let responded = false;
    const safeRespond = (payload) => {
      if (responded) return;
      responded = true;
      sendResponse(payload);
    };
    const timeoutId = setTimeout(() => safeRespond({ success: false, error: 'timeout' }), 10_000);

    disconnectProxy((res) => {
      clearTimeout(timeoutId);
      safeRespond(res || { success: true });
    });

    return true;
  }

  if (message.action === 'getConnectionState') {
    chrome.storage.local.get(['connected', 'activeServer', 'proxy_session_id'], (data) => {
      sendResponse({
        connected: Boolean(data.connected),
        activeServer: data.activeServer || null,
        proxy_session_id: data.proxy_session_id || null,
        hasMemoryAuth: Boolean(currentProxyAuth),
      });
    });
    return true;
  }

  sendResponse({ success: false, error: 'unknown_action' });
  return false;
});
