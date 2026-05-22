#!/bin/bash
# Squid external ACL helper — validates credentials against Quixure panel API.
# Install: chmod +x /usr/local/bin/proxy-auth-helper.sh
# Env: PANEL_VALIDATE_URL, PROXY_NODE_TOKEN

set -euo pipefail

PANEL_VALIDATE_URL="${PANEL_VALIDATE_URL:-https://panel.quixure.com/api/extension/proxy/node/validate}"
PROXY_NODE_TOKEN="${PROXY_NODE_TOKEN:?Set PROXY_NODE_TOKEN}"

read -r username _password_extra
IFS=' ' read -r password _rest || true

if [[ -z "${username:-}" || -z "${password:-}" ]]; then
  echo "ERR"
  exit 0
fi

response=$(curl -sf -m 3 -X POST "$PANEL_VALIDATE_URL" \
  -H "X-Proxy-Node-Token: $PROXY_NODE_TOKEN" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  --data-urlencode "username=$username" \
  --data-urlencode "password=$password" 2>/dev/null || echo "ERR")

if [[ "$response" == "OK" ]]; then
  echo "OK"
else
  echo "ERR"
fi

exit 0
