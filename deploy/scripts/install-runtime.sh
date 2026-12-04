#!/usr/bin/env bash
set -Eeuo pipefail

if [[ ${EUID} -ne 0 ]]; then
    echo 'Run this script as root on an approved Ubuntu Server host.' >&2
    exit 1
fi

PHP_PACKAGE_PREFIX=${PHP_PACKAGE_PREFIX:-php8.5}
APP_ROOT=${APP_ROOT:-/srv/limcoma-attendance}

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install --yes \
    nginx mysql-server restic rsync curl git composer nodejs npm \
    "${PHP_PACKAGE_PREFIX}-cli" "${PHP_PACKAGE_PREFIX}-fpm" "${PHP_PACKAGE_PREFIX}-mysql" \
    "${PHP_PACKAGE_PREFIX}-mbstring" "${PHP_PACKAGE_PREFIX}-xml" "${PHP_PACKAGE_PREFIX}-curl" \
    "${PHP_PACKAGE_PREFIX}-zip" "${PHP_PACKAGE_PREFIX}-gd" "${PHP_PACKAGE_PREFIX}-bcmath" \
    "${PHP_PACKAGE_PREFIX}-intl"

id attendance >/dev/null 2>&1 || useradd --system --home-dir "${APP_ROOT}" --shell /usr/sbin/nologin attendance
id attendance-backup >/dev/null 2>&1 || useradd --system --home-dir /var/lib/limcoma-attendance-backup --shell /usr/sbin/nologin attendance-backup
id attendance-monitor >/dev/null 2>&1 || useradd --system --home-dir /var/lib/limcoma-attendance-monitor --shell /usr/sbin/nologin attendance-monitor
usermod --append --groups attendance attendance-backup
usermod --append --groups attendance attendance-monitor

install -d -o attendance -g attendance -m 0750 "${APP_ROOT}" "${APP_ROOT}/releases" "${APP_ROOT}/shared"
install -d -o attendance -g attendance -m 0770 "${APP_ROOT}/shared/storage" "${APP_ROOT}/shared/bootstrap-cache"
install -d -o attendance-backup -g attendance -m 0750 /var/lib/limcoma-attendance-backup
install -d -o root -g attendance -m 0750 /etc/limcoma-attendance
install -d -o attendance -g attendance -m 0750 /var/log/php

echo 'Runtime packages and service accounts are installed. Review and install the templates under deploy/ before enabling services.'
