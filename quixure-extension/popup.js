// popup.js — Quixure VPN (production hardened)
// Fixes: AbortController + timeout on all fetch(), deduplicated token validation,
//        login double-fetch guard, connect/disconnect in-flight locks,
//        sendMessage lastError handling, connect timeout, logout best-effort.

'use strict';

const statusBadge       = document.getElementById('statusBadge');
const statusText        = document.getElementById('statusText');
const statusCard        = document.getElementById('statusCard');
const shieldIcon        = document.getElementById('shieldIcon');
const statusLabel       = document.getElementById('statusLabel');
const statusSub         = document.getElementById('statusSub');
const proxyServerListEl = document.getElementById('proxyServerList');
const connectBtn        = document.getElementById('connectBtn');
const serverCountEl     = document.getElementById('serverCount');
const serverSearchEl    = document.getElementById('serverSearch');
const clearSearchBtn    = document.getElementById('clearSearch');
const noResultsEl       = document.getElementById('noResults');

const authScreen = document.getElementById('authScreen');
const vpnScreen  = document.getElementById('vpnScreen');

const authStateEl   = document.getElementById('authState');
const authMsgEl     = document.getElementById('authMsg');
const vpnMsgEl      = document.getElementById('vpnMsg');
const emailInput    = document.getElementById('emailInput');
const passwordInput = document.getElementById('passwordInput');
const loginBtn      = document.getElementById('loginBtn');
const logoutBtn     = document.getElementById('logoutBtn');

const { apiRequest, apiRequestForm } = globalThis.QuixureApi;

let selectedServerId = null;
let servers          = [];
let searchQuery      = '';

// ── In-flight operation guards ────────────────────────────────────────────────
// Prevents duplicate simultaneous operations that each open new TCP connections.

let _isConnecting    = false; // True while a connectProxy message is in flight
let _isDisconnecting = false; // True while a disconnect message is in flight
let _isLoginInFlight = false; // True while a login fetch is in flight

// Single in-flight promise for token validation — prevents concurrent API calls
// when the popup is opened multiple times in quick succession.
let _tokenValidationPromise = null;

// ── Timeouts ──────────────────────────────────────────────────────────────────

const API_TIMEOUT_MS     = 10_000; // Max wait for any API call
const CONNECT_TIMEOUT_MS = 15_000; // Max wait for proxy connect (background has 12 s)
const LOGOUT_TIMEOUT_MS  =  5_000; // Best-effort logout notification

// ── sendMessage with lastError handling ──────────────────────────────────────

/**
 * Wraps chrome.runtime.sendMessage so that chrome.runtime.lastError is always
 * checked. Unchecked lastError causes Chrome to log warnings and, more importantly,
 * leaves popup state inconsistent — which causes reconnect attempts on next open.
 */
function sendExtensionMessage(message, callback) {
  chrome.runtime.sendMessage(message, (response) => {
    if (chrome.runtime.lastError) {
      console.error('[quixure] sendMessage error:', chrome.runtime.lastError.message);
      if (typeof callback === 'function') callback(null, chrome.runtime.lastError);
      return;
    }
    if (typeof callback === 'function') callback(response, null);
  });
}

// ── Init ──────────────────────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', async () => {
  const data = await chrome.storage.local.get(['connected', 'activeServer', 'access_token', 'user', 'auth_mode']);
  if (data.activeServer?.id != null) selectedServerId = data.activeServer.id;

  const authed = await restoreAuthState(data);
  if (!authed) showAuthScreen();

  if (authed) {
    await reconnectSessionIfNeeded();
    const latest = await chrome.storage.local.get(['connected', 'activeServer']);
    if (latest.connected && latest.activeServer) {
      selectedServerId = latest.activeServer.id;
      setConnectedUI(latest.activeServer);
    } else {
      setDisconnectedUI();
    }
  }
  if (selectedServerId != null) highlightServer(selectedServerId);
});

// ── Search ────────────────────────────────────────────────────────────────────

serverSearchEl.addEventListener('input', () => {
  searchQuery = serverSearchEl.value.trim().toLowerCase();
  clearSearchBtn.classList.toggle('is-hidden', !searchQuery);
  filterAndRender();
});

clearSearchBtn.addEventListener('click', () => {
  serverSearchEl.value = '';
  searchQuery = '';
  clearSearchBtn.classList.add('is-hidden');
  filterAndRender();
  serverSearchEl.focus();
});

function filterAndRender() {
  const cards = proxyServerListEl.querySelectorAll('.server-card');
  let visible = 0;
  cards.forEach((card) => {
    const name = (card.dataset.name || '').toLowerCase();
    const loc  = (card.dataset.loc  || '').toLowerCase();
    const show = !searchQuery || name.includes(searchQuery) || loc.includes(searchQuery);
    card.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  noResultsEl.classList.toggle('is-hidden', visible > 0 || !searchQuery);
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function setAuthMsg(msg, isError = false) {
  authMsgEl.textContent  = msg || '';
  authMsgEl.style.color  = isError ? 'var(--red)' : 'var(--t2)';
}

function setVpnMsg(msg, isError = false) {
  vpnMsgEl.textContent = msg || '';
  vpnMsgEl.style.color = isError ? 'var(--red)' : 'var(--t2)';
}

function connectErrorMessage(response) {
  if (!response) return 'Connection failed (no response from extension background).';
  switch (response.error) {
    case 'proxy_invalid_host_port': return response.errorDetail || 'Invalid proxy host or port in config.';
    case 'proxy_config':            return response.errorDetail || 'Fix proxy settings in config.js.';
    case 'proxy_clear_failed':
    case 'proxy_set_failed':        return response.errorDetail ? `Could not apply proxy: ${response.errorDetail}` : 'Could not apply proxy settings.';
    case 'proxy_busy':              return 'Another connection is in progress. Please wait a moment.';
    case 'timeout':                 return 'Connection timed out. Check network and proxy server.';
    case 'not_logged_in':           return 'Not logged in. Please sign in.';
    case 'missing_credentials':     return 'Could not obtain proxy authorization from server.';
    case 'subscription_required':   return 'Active subscription required for proxy access.';
    default:                        return response.errorDetail || response.error || 'Connection failed.';
  }
}

const COUNTRY_NAME_TO_CODE = {
  netherlands: 'NL', holland: 'NL', amsterdam: 'NL',
  singapore: 'SG',
  'united states': 'US', usa: 'US', america: 'US',
  'new jersey': 'US', 'new york': 'US', california: 'US', texas: 'US',
  chicago: 'US', miami: 'US', seattle: 'US', washington: 'US', dallas: 'US',
  germany: 'DE', berlin: 'DE', frankfurt: 'DE', munich: 'DE',
  france: 'FR', paris: 'FR',
  'united kingdom': 'GB', uk: 'GB', england: 'GB', london: 'GB',
  canada: 'CA', toronto: 'CA', vancouver: 'CA',
  australia: 'AU', sydney: 'AU', melbourne: 'AU',
  japan: 'JP', tokyo: 'JP', osaka: 'JP',
  india: 'IN', mumbai: 'IN', delhi: 'IN',
  brazil: 'BR', 'sao paulo': 'BR',
  mexico: 'MX',
  spain: 'ES', madrid: 'ES', barcelona: 'ES',
  italy: 'IT', rome: 'IT', milan: 'IT',
  sweden: 'SE', stockholm: 'SE',
  norway: 'NO', oslo: 'NO',
  switzerland: 'CH', zurich: 'CH',
  poland: 'PL', warsaw: 'PL',
  ireland: 'IE', dublin: 'IE',
  'south korea': 'KR', korea: 'KR', seoul: 'KR',
  china: 'CN', beijing: 'CN', shanghai: 'CN',
  'hong kong': 'HK',
  taiwan: 'TW',
  thailand: 'TH', bangkok: 'TH',
  vietnam: 'VN',
  indonesia: 'ID', jakarta: 'ID',
  malaysia: 'MY',
  philippines: 'PH',
  'united arab emirates': 'AE', dubai: 'AE',
  turkey: 'TR', istanbul: 'TR',
  russia: 'RU', moscow: 'RU',
  ukraine: 'UA',
  'south africa': 'ZA',
  egypt: 'EG',
  argentina: 'AR',
  chile: 'CL',
  colombia: 'CO',
  portugal: 'PT', lisbon: 'PT',
  austria: 'AT', vienna: 'AT',
  belgium: 'BE', brussels: 'BE',
  denmark: 'DK', copenhagen: 'DK',
  finland: 'FI', helsinki: 'FI',
  'czech republic': 'CZ', czechia: 'CZ', prague: 'CZ',
  romania: 'RO', bucharest: 'RO',
  hungary: 'HU', budapest: 'HU',
  greece: 'GR', athens: 'GR',
  'new zealand': 'NZ', auckland: 'NZ',
};

function countryCodeToFlag(code) {
  if (!code || typeof code !== 'string' || code.length !== 2) return '🌐';
  const c = code.toUpperCase();
  const A = 0x1f1e6;
  const pts = [];
  for (let i = 0; i < 2; i++) {
    const cp = c.charCodeAt(i);
    if (cp < 65 || cp > 90) return '🌐';
    pts.push(A + (cp - 65));
  }
  try { return String.fromCodePoint(...pts); } catch { return '🌐'; }
}

function resolveCountryCode(proxy) {
  const raw = String(proxy?.countryCode || '').trim();
  if (/^[a-z]{2}$/i.test(raw)) return raw.toUpperCase();
  const hay = `${proxy?.label || ''} ${proxy?.location || ''}`.toLowerCase();
  for (const [name, code] of Object.entries(COUNTRY_NAME_TO_CODE)) {
    if (hay.includes(name)) return code;
  }
  return null;
}

function flagImageUrl(countryCode) {
  const cc = String(countryCode || '').trim().toLowerCase();
  if (!/^[a-z]{2}$/.test(cc)) return null;
  return `https://flagcdn.com/w40/${cc}.png`;
}

function proxyFlagEmoji(proxy) {
  const cc = resolveCountryCode(proxy);
  if (cc) return countryCodeToFlag(cc);
  const raw = String(proxy?.flag || '').trim();
  if (raw && !/^[a-z]{2}$/i.test(raw)) return raw;
  return '🌐';
}

function serverFlagMarkup(server) {
  const cc  = server.countryCode || resolveCountryCode(server);
  const src = cc ? flagImageUrl(cc) : null;
  if (src) {
    const alt = escapeHtml(server.location || server.label || cc);
    return `<img class="server-flag-img" src="${src}" alt="${alt}" width="26" height="20" loading="lazy" />`;
  }
  return `<span class="server-flag" aria-hidden="true">${server.flag}</span>`;
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/"/g, '&quot;');
}

async function loadServers() {
  const { access_token } = await chrome.storage.local.get(['access_token']);
  if (!access_token) {
    servers = [];
    renderServers();
    return;
  }

  try {
    const resp = await apiRequest('/api/extension/proxy/servers', { token: access_token });
    if (!resp.ok) {
      setVpnMsg('Could not load servers from panel.', true);
      servers = [];
      renderServers();
      return;
    }
    const list = resp.data?.servers || [];
    servers = list.map((node) => ({
      id: node.id,
      label: node.label,
      location: String(node.location || '').trim(),
      countryCode: node.country_code || resolveCountryCode(node),
      flag: proxyFlagEmoji({ label: node.label, location: node.location, countryCode: node.country_code }),
    }));
  } catch (err) {
    setVpnMsg(err.code === 'TIMEOUT' ? 'Server list timed out.' : 'Failed to load servers.', true);
    servers = [];
  }

  const stored = await chrome.storage.local.get(['connected', 'activeServer']);
  if (stored.connected && stored.activeServer?.id != null) {
    selectedServerId = stored.activeServer.id;
  } else if (!selectedServerId || !servers.some((s) => String(s.id) === String(selectedServerId))) {
    selectedServerId = servers.length ? servers[0].id : null;
  }
  renderServers();
  connectBtn.disabled = servers.length === 0;
  serverCountEl.textContent = servers.length ? `${servers.length} available` : '';
  if (selectedServerId != null) highlightServer(selectedServerId);
}

async function reconnectSessionIfNeeded() {
  const { connected, proxy_session_id, access_token, activeServer } = await chrome.storage.local.get([
    'connected', 'proxy_session_id', 'access_token', 'activeServer',
  ]);
  if (!connected || !proxy_session_id || !access_token) return;

  const bgState = await new Promise((resolve) => {
    sendExtensionMessage({ action: 'getConnectionState' }, (r) => resolve(r || {}));
  });
  if (bgState.hasMemoryAuth) return;

  try {
    const resp = await apiRequest('/api/extension/proxy/refresh', {
      method: 'POST',
      body: { session_id: proxy_session_id },
      token: access_token,
    });
    if (!resp.ok) {
      await chrome.storage.local.set({ connected: false, proxy_session_id: null, activeServer: null });
      setDisconnectedUI();
      return;
    }
    const conn = resp.data?.connection;
    const meta = activeServer || servers.find((s) => String(s.id) === String(conn?.node_id));
    if (conn && meta) {
      await applyAuthorizedConnection(meta, conn);
    }
  } catch {
    setVpnMsg('Session restore failed. Connect again.', true);
  }
}

function buildBackgroundServer(meta, conn) {
  return {
    id: meta.id,
    node_id: conn.node_id || meta.id,
    session_id: conn.session_id,
    label: conn.label || meta.label,
    location: conn.location || meta.location,
    country_code: conn.country_code || meta.countryCode,
    flag: meta.flag,
    scheme: conn.scheme || 'http',
    host: conn.host,
    port: conn.port,
    username: conn.username,
    password: conn.password,
    heartbeat_interval: conn.heartbeat_interval || 60,
  };
}

async function applyAuthorizedConnection(meta, conn) {
  const serverForBg = buildBackgroundServer(meta, conn);
  return new Promise((resolve) => {
    sendExtensionMessage({ action: 'connect', server: serverForBg }, (response, err) => {
      if (err || !response?.success) {
        resolve(false);
        return;
      }
      setConnectedUI({
        id: meta.id,
        label: serverForBg.label,
        location: serverForBg.location,
        flag: meta.flag,
      });
      resolve(true);
    });
  });
}

// ── Auth screens ──────────────────────────────────────────────────────────────

function showAuthScreen() {
  authScreen.classList.remove('is-hidden');
  vpnScreen.classList.add('is-hidden');
  setAuthMsg('');
}

function showVpnScreen() {
  authScreen.classList.add('is-hidden');
  vpnScreen.classList.remove('is-hidden');
  setVpnMsg('');
}

async function restoreAuthState(data) {
  if (!data?.access_token || data?.auth_mode !== 'user') return false;
  const ok = await validateExistingToken();
  if (!ok) return false;
  const latest    = await chrome.storage.local.get(['user']);
  const userEmail = latest.user?.email;
  authStateEl.textContent = userEmail ? `Logged in as ${userEmail}` : 'Logged in';
  showVpnScreen();
  await loadServers();
  return true;
}

/**
 * Validates the stored token against the API.
 * Deduplication: if validation is already running (popup opened twice quickly),
 * returns the same promise instead of opening a second TCP connection.
 */
async function validateExistingToken() {
  if (_tokenValidationPromise) return _tokenValidationPromise;
  _tokenValidationPromise = _doValidateToken().finally(() => {
    _tokenValidationPromise = null;
  });
  return _tokenValidationPromise;
}

async function _doValidateToken() {
  const { access_token } = await chrome.storage.local.get(['access_token']);
  if (!access_token) return false;
  try {
    const resp = await apiRequest('/api/user', { method: 'GET', token: access_token });
    if (!resp.ok) {
      await chrome.storage.local.remove(['access_token', 'user']);
      showAuthScreen();
      setAuthMsg('Session expired. Please login again.', true);
      return false;
    }
    const user = resp.data?.data || resp.data?.user || resp.data || null;
    await chrome.storage.local.set({ user });
    return true;
  } catch (err) {
    showAuthScreen();
    if (err.code === 'TIMEOUT') {
      setAuthMsg('API timed out. Check network.', true);
    } else {
      setAuthMsg("Can't reach API. Check API_BASE_URL / network.", true);
    }
    return false;
  }
}

// ── Login ─────────────────────────────────────────────────────────────────────

loginBtn.addEventListener('click', async () => {
  // Hard guard: prevent double-submit creating two simultaneous TCP connections
  if (_isLoginInFlight) return;

  setAuthMsg('');
  const email    = (emailInput.value || '').trim().toLowerCase();
  const password = passwordInput.value || '';

  if (!email || !password) {
    setAuthMsg('Email and password are required.', true);
    return;
  }

  _isLoginInFlight   = true;
  loginBtn.disabled  = true;

  try {
    // Try form-encoded first. Only fall back to JSON on a content-type mismatch
    // (HTTP 415 Unsupported Media Type) — NOT on credential errors (400/422).
    // The original code fell back on 400/422, which doubled TCP connections on
    // every wrong-password attempt.
    let resp = await apiRequestForm('/api/login', { method: 'POST', body: { email, password } });

    if (!resp.ok && resp.status === 415) {
      // Server only accepts JSON — retry once with JSON body
      resp = await apiRequest('/api/login', { method: 'POST', body: { email, password } });
    }

    if (!resp.ok) {
      const msg =
        (Array.isArray(resp.data?.message) ? resp.data.message.join('\n') : resp.data?.message) ||
        (resp.data?.raw ? String(resp.data.raw).slice(0, 200) : null) ||
        `Login failed (${resp.status})`;
      setAuthMsg(msg, true);
      return;
    }

    const token = resp.data?.access_token ?? resp.data?.token;
    if (!token) {
      setAuthMsg('Login succeeded but no token returned.', true);
      return;
    }

    await chrome.storage.local.set({
      access_token: token,
      user: resp.data?.user || null,
      auth_mode: 'user',
    });
    passwordInput.value = '';
    await restoreAuthState(await chrome.storage.local.get(['access_token', 'user', 'auth_mode']));
  } catch (err) {
    if (err.code === 'TIMEOUT') {
      setAuthMsg('Login timed out. Check network.', true);
    } else {
      setAuthMsg('Network error. Check CORS / domain / HTTPS.', true);
    }
  } finally {
    _isLoginInFlight  = false;
    loginBtn.disabled = false;
  }
});

// ── Logout ────────────────────────────────────────────────────────────────────

logoutBtn.addEventListener('click', async () => {
  if (_isConnecting || _isDisconnecting || _isLoginInFlight) return;
  logoutBtn.disabled = true;

  const { access_token, auth_mode, proxy_session_id } = await chrome.storage.local.get([
    'access_token', 'auth_mode', 'proxy_session_id',
  ]);

  if (auth_mode === 'user' && access_token && proxy_session_id) {
    await apiRequest('/api/extension/proxy/disconnect', {
      method: 'POST',
      body: { session_id: proxy_session_id },
      token: access_token,
      timeoutMs: LOGOUT_TIMEOUT_MS,
    }).catch(() => {});
  }

  await new Promise((resolve) => {
    sendExtensionMessage({ action: 'disconnect' }, () => resolve());
  });

  if (auth_mode === 'user' && access_token) {
    apiRequest('/api/logout', { method: 'POST', token: access_token, timeoutMs: LOGOUT_TIMEOUT_MS })
      .catch(() => {});
  }

  await chrome.storage.local.remove([
    'access_token', 'user', 'auth_mode', 'activeServer', 'connected', 'proxy_session_id',
  ]);
  servers          = [];
  selectedServerId = null;
  showAuthScreen();
  logoutBtn.disabled = false;
  loginBtn.disabled  = false;
});

// ── Render servers ────────────────────────────────────────────────────────────

function renderServers() {
  proxyServerListEl.innerHTML = '';
  servers.forEach((server, idx) => {
    const card = document.createElement('div');
    card.className      = 'server-card';
    card.dataset.id     = server.id;
    card.dataset.name   = (server.label    || '').toLowerCase();
    card.dataset.loc    = (server.location || '').toLowerCase();
    card.style.animationDelay = `${idx * 40}ms`;

    const isActive = String(selectedServerId) === String(server.id);
    if (isActive) card.classList.add('selected');

    card.innerHTML = `
      <div class="server-flag-wrap">
        ${serverFlagMarkup(server)}
      </div>
      <div class="server-info">
        <span class="server-name">${escapeHtml(server.label)}</span>
        <span class="server-loc">${escapeHtml(server.location || '')}</span>
      </div>
      <div class="server-bars"><span></span><span></span><span></span><span></span></div>
      <span class="check ${isActive ? 'show' : ''}"></span>
    `;

    const flagImg = card.querySelector('.server-flag-img');
    if (flagImg) {
      flagImg.addEventListener('error', () => {
        const span = document.createElement('span');
        span.className = 'server-flag';
        span.setAttribute('aria-hidden', 'true');
        span.textContent = server.flag;
        flagImg.replaceWith(span);
      });
    }

    card.addEventListener('click', async () => {
      // Respect in-flight operations — clicking a server during connect/disconnect
      // would open overlapping proxy-switch TCP connections
      if (_isConnecting || _isDisconnecting) return;

      const { connected, activeServer } = await chrome.storage.local.get(['connected', 'activeServer']);
      if (connected && activeServer && String(activeServer.id) === String(server.id)) return;

      selectedServerId = server.id;
      highlightServer(server.id);

      if (connected) {
        await performConnect(server, { switching: true });
      }
    });

    proxyServerListEl.appendChild(card);
  });
}

function highlightServer(id) {
  proxyServerListEl.querySelectorAll('.server-card').forEach((card) => {
    const match = String(card.dataset.id) === String(id);
    card.classList.toggle('selected', match);
    const check = card.querySelector('.check');
    if (check) check.classList.toggle('show', match);
  });
}

// ── Connect / Disconnect ──────────────────────────────────────────────────────

/**
 * performConnect — sends a connect message to background with:
 *  - In-flight guard (_isConnecting) to prevent duplicate simultaneous connects
 *  - Client-side timeout (CONNECT_TIMEOUT_MS) so the button never stays locked forever
 *  - lastError handling via sendExtensionMessage wrapper
 */
async function performConnect(serverMeta, { switching = false } = {}) {
  if (_isConnecting) return false;

  _isConnecting = true;
  const label = connectBtn.querySelector('.cbtn__label');
  label.textContent  = switching ? 'Switching…' : 'Connecting…';
  connectBtn.disabled = true;
  setVpnMsg('');

  try {
    const { access_token, proxy_session_id } = await chrome.storage.local.get([
      'access_token', 'proxy_session_id',
    ]);

    if (switching && proxy_session_id) {
      await apiRequest('/api/extension/proxy/disconnect', {
        method: 'POST',
        body: { session_id: proxy_session_id },
        token: access_token,
      }).catch(() => {});
    }

    const authResp = await apiRequest('/api/extension/proxy/connect', {
      method: 'POST',
      body: { node_id: serverMeta.id },
      token: access_token,
      timeoutMs: CONNECT_TIMEOUT_MS,
    });

    if (!authResp.ok) {
      const errCode = authResp.data?.error;
      if (errCode === 'subscription_required') {
        setVpnMsg('Active subscription required for proxy access.', true);
      } else if (errCode === 'node_capacity_reached') {
        setVpnMsg('Server is at capacity. Try another location.', true);
      } else {
        setVpnMsg(
          authResp.data?.message || `Authorization failed (${authResp.status})`,
          true,
        );
      }
      return false;
    }

    const conn = authResp.data?.connection;
    if (!conn?.username || !conn?.password) {
      setVpnMsg('Server did not return proxy credentials.', true);
      return false;
    }

    const ok = await new Promise((resolve) => {
      const connectTimeout = setTimeout(() => resolve(false), CONNECT_TIMEOUT_MS);
      const serverForBg = buildBackgroundServer(serverMeta, conn);
      sendExtensionMessage({ action: 'connect', server: serverForBg }, (response, err) => {
        clearTimeout(connectTimeout);
        if (err || !response?.success) {
          setVpnMsg(connectErrorMessage(response || { error: err?.message }), true);
          apiRequest('/api/extension/proxy/disconnect', {
            method: 'POST',
            body: { session_id: conn.session_id },
            token: access_token,
          }).catch(() => {});
          resolve(false);
          return;
        }
        setConnectedUI({
          id: serverMeta.id,
          label: conn.label || serverMeta.label,
          location: conn.location || serverMeta.location,
          flag: serverMeta.flag,
        });
        resolve(true);
      });
    });

    return ok;
  } catch (err) {
    setVpnMsg(err.code === 'TIMEOUT' ? 'Connection timed out.' : 'Network error during connect.', true);
    return false;
  } finally {
    _isConnecting = false;
    connectBtn.disabled = false;
    const { connected } = await chrome.storage.local.get(['connected']);
    label.textContent = connected ? 'Disconnect' : 'Connect';
  }
}

connectBtn.addEventListener('click', async () => {
  // Hard guards — prevent double-click races
  if (_isConnecting || _isDisconnecting) return;

  const { connected } = await chrome.storage.local.get(['connected']);

  if (connected) {
    _isDisconnecting    = true;
    connectBtn.querySelector('.cbtn__label').textContent = 'Disconnecting…';
    connectBtn.disabled = true;

    const { access_token, proxy_session_id } = await chrome.storage.local.get([
      'access_token', 'proxy_session_id',
    ]);
    if (access_token && proxy_session_id) {
      await apiRequest('/api/extension/proxy/disconnect', {
        method: 'POST',
        body: { session_id: proxy_session_id },
        token: access_token,
      }).catch(() => {});
    }

    sendExtensionMessage({ action: 'disconnect' }, (response, err) => {
      _isDisconnecting    = false;
      connectBtn.disabled = false;

      if (err) {
        setVpnMsg(`Disconnect error: ${err.message}`, true);
        connectBtn.querySelector('.cbtn__label').textContent = 'Disconnect';
        return;
      }

      setDisconnectedUI();
    });
  } else {
    const server = servers.find((s) => String(s.id) === String(selectedServerId));
    if (!server) return;
    await performConnect(server);
  }
});

// ── UI States ─────────────────────────────────────────────────────────────────

function setConnectedUI(server) {
  statusBadge.className   = 'badge connected';
  statusText.textContent  = 'On';
  statusCard.className    = 'hero active';
  shieldIcon.textContent  = '🔒';
  statusLabel.textContent = 'Protected';
  statusSub.textContent   = `${server.flag} ${server.label} — ${server.location}`;
  connectBtn.querySelector('.cbtn__label').textContent = 'Disconnect';
  connectBtn.className = 'cbtn disconnect';
}

function setDisconnectedUI() {
  statusBadge.className   = 'badge disconnected';
  statusText.textContent  = 'Off';
  statusCard.className    = 'hero';
  shieldIcon.textContent  = '🔓';
  statusLabel.textContent = 'Not Protected';
  statusSub.textContent   = 'Select a server and connect';
  connectBtn.querySelector('.cbtn__label').textContent = 'Connect';
  connectBtn.className = 'cbtn';
}
