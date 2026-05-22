# Secure Proxy Deployment Guide

Recommended stack: **Ubuntu 22.04 LTS** (panel + proxy nodes), **Nginx**, **PHP 8.2**, **MySQL 8**, **Redis 7**, **Squid** (authenticated HTTP proxy per VPS), **Certbot**.

---

## Part A — Panel server (Laravel)

### 1. Install dependencies

```bash
sudo apt update
sudo apt install -y nginx mysql-server redis-server php8.2-fpm php8.2-mysql php8.2-redis php8.2-xml php8.2-mbstring php8.2-curl php8.2-zip php8.2-bcmath composer certbot python3-certbot-nginx
```

### 2. Deploy application

```bash
cd /var/www/quixure-panel
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Set `.env` (minimum):

```env
APP_URL=https://panel.quixure.com
DB_CONNECTION=mysql
DB_DATABASE=your_db
DB_USERNAME=your_user
DB_PASSWORD=your_password
CACHE_STORE=redis
REDIS_HOST=127.0.0.1
EXTENSION_PROXY_NODE_TOKEN="$(openssl rand -hex 32)"
EXTENSION_CHROME_ID=
EXTENSION_PROXY_SESSION_TTL=900
```

### 3. Database

```bash
php artisan migrate --force
php artisan db:seed --class=ExtensionProxyNodeSeeder
```

Edit `extension_proxy_nodes` HTTP ports if not using `3128`.

### 4. Scheduler (session expiry)

```bash
sudo crontab -u www-data -e
```

Add:

```
* * * * * cd /var/www/quixure-panel && php artisan schedule:run >> /dev/null 2>&1
```

### 5. Nginx site (SSL)

```bash
sudo certbot --nginx -d panel.quixure.com
```

### 6. Firewall (panel)

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

---

## Part B — Each proxy VPS

### 1. Install Squid + helper

```bash
sudo apt update
sudo apt install -y squid curl
sudo cp deploy/proxy-node/proxy-auth-helper.sh /usr/local/bin/proxy-auth-helper.sh
sudo chmod +x /usr/local/bin/proxy-auth-helper.sh
```

Create `/etc/default/quixure-proxy-auth`:

```bash
PANEL_VALIDATE_URL=https://panel.quixure.com/api/extension/proxy/node/validate
PROXY_NODE_TOKEN=same_value_as_EXTENSION_PROXY_NODE_TOKEN_on_panel
```

Update helper to source env:

```bash
sudo sed -i '2a source /etc/default/quixure-proxy-auth 2>/dev/null || true' /usr/local/bin/proxy-auth-helper.sh
```

Merge `deploy/proxy-node/squid.conf.snippet` into `/etc/squid/squid.conf`, then:

```bash
sudo squid -k parse
sudo systemctl enable --now squid
sudo systemctl restart squid
```

### 2. Firewall (proxy node) — critical

Block unauthenticated SOCKS; expose only SSH + HTTP proxy:

```bash
sudo ufw default deny incoming
sudo ufw allow OpenSSH
sudo ufw allow 3128/tcp
sudo ufw enable
```

Close public SOCKS ports (example for 1080):

```bash
sudo ufw deny 1080/tcp
sudo ufw deny 58392/tcp
```

### 3. fail2ban (optional)

```bash
sudo apt install -y fail2ban
```

---

## Part C — Register proxy nodes in panel

```bash
php artisan db:seed --class=ExtensionProxyNodeSeeder
```

Or insert rows in `extension_proxy_nodes` with correct `host`, `http_proxy_port`, `socks_port`, `status=1`.

After publishing Chrome extension:

```env
EXTENSION_CHROME_ID=<chrome://extensions ID or Web Store ID>
```

---

## Verification

### 1. Credentials not in extension bundle

```bash
grep -R "password\|1080\|94\.156" quixure-extension/ --exclude-dir=icons
```

Expect: no proxy hosts/passwords (only `config.js` API URL).

### 2. Unauthorized proxy use fails

```bash
curl -x http://YOUR_PROXY_IP:3128 https://ifconfig.me -U "fake:user"
```

Expect: `407` or connection denied.

### 3. Valid ephemeral credential works

Connect via extension, then on panel:

```bash
redis-cli KEYS 'ext:proxy:cred:*'
```

After disconnect, key must be gone.

### 4. Node validate endpoint

```bash
curl -s -X POST https://panel.quixure.com/api/extension/proxy/node/validate \
  -H "X-Proxy-Node-Token: YOUR_TOKEN" \
  -d "username=ext_test&password=wrong"
```

Expect: `ERR`

### 5. API routes

```bash
php artisan route:list --path=extension
```

### 6. Extension connect (logged in)

Use DevTools → Network on popup: `POST /api/extension/proxy/connect` returns `connection` object; no password in `chrome.storage.local` (inspect Extension storage).

---

## Testing checklist

- [ ] Login required (no guest)
- [ ] Server list from API only
- [ ] Connect issues ephemeral credentials
- [ ] Disconnect revokes Redis session
- [ ] Logout revokes sessions
- [ ] curl without extension credentials fails
- [ ] Heartbeat extends session
- [ ] SW restart: popup refresh re-establishes proxy
- [ ] `extension_proxy_events` logs connect/disconnect/auth_failed

---

## Monitoring

Query recent events:

```sql
SELECT event_type, COUNT(*) FROM extension_proxy_events
WHERE created_at > NOW() - INTERVAL 1 DAY
GROUP BY event_type;
```

Active sessions:

```sql
SELECT * FROM extension_proxy_sessions WHERE status = 'active';
```
