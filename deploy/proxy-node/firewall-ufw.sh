#!/bin/bash
# Run on each proxy VPS after Squid is configured on port 3128.
set -euo pipefail

HTTP_PROXY_PORT="${HTTP_PROXY_PORT:-3128}"

sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow OpenSSH
sudo ufw allow "${HTTP_PROXY_PORT}/tcp"
sudo ufw deny 1080/tcp
sudo ufw deny 58392/tcp
sudo ufw --force enable
sudo ufw status verbose
