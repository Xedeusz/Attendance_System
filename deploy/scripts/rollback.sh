#!/usr/bin/env bash
set -Eeuo pipefail

RELEASE_ID=${1:-}
APP_ROOT=${APP_ROOT:-/srv/limcoma-attendance}
RELEASES_DIR=${APP_ROOT}/releases
TARGET=${RELEASES_DIR}/${RELEASE_ID}
CURRENT_LINK=${APP_ROOT}/current
NEXT_LINK=${APP_ROOT}/.current-next

if [[ -z ${RELEASE_ID} || ! ${RELEASE_ID} =~ ^[0-9A-Za-z._-]+$ || ! -d ${TARGET} ]]; then
    echo 'Usage: rollback.sh REVIEWED_RELEASE_ID' >&2
    exit 1
fi
if [[ $(readlink -f "${TARGET}") != "${RELEASES_DIR}/"* ]]; then
    echo 'Rollback target escaped the releases directory.' >&2
    exit 1
fi

sudo -u attendance php "${TARGET}/artisan" migrate:status --no-interaction
ln -s "${TARGET}" "${NEXT_LINK}"
mv -Tf "${NEXT_LINK}" "${CURRENT_LINK}"
systemctl reload php8.5-fpm
systemctl reload nginx
systemctl restart limcoma-attendance-queue.service limcoma-attendance-mail.service limcoma-attendance-reverb.service

echo 'Code rollback completed. No down migrations were run; apply a reviewed forward database fix if schema compatibility requires one.'
