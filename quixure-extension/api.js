'use strict';

/**
 * Panel API client with extension identification headers.
 * Proxy credentials are never stored here — only returned to callers for in-memory use.
 */

const API_TIMEOUT_MS = 10_000;

function getExtensionMeta() {
  const manifest = chrome.runtime.getManifest();
  return {
    id: chrome.runtime.id,
    version: manifest.version || '1.0.0',
  };
}

async function getDeviceFingerprint() {
  const key = 'device_fingerprint';
  const stored = await chrome.storage.local.get([key]);
  if (stored[key]) return stored[key];
  const fp = crypto.randomUUID();
  await chrome.storage.local.set({ [key]: fp });
  return fp;
}

function fetchWithTimeout(url, options, timeoutMs = API_TIMEOUT_MS) {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  return fetch(url, { ...options, signal: controller.signal })
    .then((res) => {
      clearTimeout(timer);
      return res;
    })
    .catch((err) => {
      clearTimeout(timer);
      if (err.name === 'AbortError') {
        const te = new Error('Request timed out');
        te.code = 'TIMEOUT';
        throw te;
      }
      throw err;
    });
}

function buildUrl(path) {
  const base = String(API_BASE_URL || '').replace(/\/+$/, '');
  let p = String(path || '');
  if (base.toLowerCase().endsWith('/api') && p.toLowerCase().startsWith('/api/')) {
    p = p.slice(4);
  }
  return `${base}${p}`;
}

async function extensionHeaders(token) {
  const meta = getExtensionMeta();
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Extension-Id': meta.id,
    'X-Extension-Version': meta.version,
    'X-Device-Fingerprint': await getDeviceFingerprint(),
  };
  if (token) headers.Authorization = `Bearer ${token}`;
  return headers;
}

async function apiRequest(path, { method = 'GET', body, token, timeoutMs = API_TIMEOUT_MS } = {}) {
  const headers = await extensionHeaders(token);
  let payload;
  if (body !== undefined) {
    payload = JSON.stringify(body);
  }
  const res = await fetchWithTimeout(buildUrl(path), { method, headers, body: payload }, timeoutMs);
  const text = await res.text();
  let data = null;
  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    data = { raw: text };
  }
  return { ok: res.ok, status: res.status, data, url: buildUrl(path) };
}

async function apiRequestForm(path, { method = 'POST', body, token, timeoutMs = API_TIMEOUT_MS } = {}) {
  const meta = getExtensionMeta();
  const fp = await getDeviceFingerprint();
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/x-www-form-urlencoded',
    'X-Extension-Id': meta.id,
    'X-Extension-Version': meta.version,
    'X-Device-Fingerprint': fp,
  };
  if (token) headers.Authorization = `Bearer ${token}`;

  const params = new URLSearchParams();
  Object.entries(body || {}).forEach(([k, v]) => {
    if (v !== undefined && v !== null) params.set(k, String(v));
  });

  const res = await fetchWithTimeout(buildUrl(path), {
    method,
    headers,
    body: params.toString(),
  }, timeoutMs);
  const text = await res.text();
  let data = null;
  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    data = { raw: text };
  }
  return { ok: res.ok, status: res.status, data, url: buildUrl(path) };
}

// Expose for popup.js (loaded before popup.js in HTML)
globalThis.QuixureApi = {
  apiRequest,
  apiRequestForm,
  getDeviceFingerprint,
};
