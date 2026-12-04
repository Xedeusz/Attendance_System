#!/usr/bin/env bash
set -Eeuo pipefail

required_commands=(php composer node npm nginx mysql restic rsync curl systemctl)
for command_name in "${required_commands[@]}"; do
    command -v "${command_name}" >/dev/null || { echo "Missing required command: ${command_name}" >&2; exit 1; }
done

php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || { echo 'PHP 8.3 or newer is required.' >&2; exit 1; }

required_extensions=(bcmath curl dom fileinfo gd intl mbstring openssl pdo_mysql tokenizer xml zip)
for extension_name in "${required_extensions[@]}"; do
    php -r "exit(extension_loaded('${extension_name}') ? 0 : 1);" || { echo "Missing PHP extension: ${extension_name}" >&2; exit 1; }
done

node -e 'const [major, minor] = process.versions.node.split(".").map(Number); process.exit(major > 20 || (major === 20 && minor >= 19) ? 0 : 1)' \
    || { echo 'Node.js 20.19 or newer is required for the installed Vite major version.' >&2; exit 1; }

nginx -t
php-fpm8.5 -t
systemd-analyze verify /etc/systemd/system/limcoma-attendance-*.service /etc/systemd/system/limcoma-attendance-*.timer

echo 'Production runtime preflight passed.'
