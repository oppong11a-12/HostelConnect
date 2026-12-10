#!/usr/bin/env bash
set -euo pipefail

APP_PORT="${PORT:-10000}"

# Render assigns PORT dynamically. Make Apache listen on that port.
sed -i "s/^Listen .*/Listen ${APP_PORT}/" /etc/apache2/ports.conf
sed -i -E "s#<VirtualHost \*:.*>#<VirtualHost *:${APP_PORT}>#" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
