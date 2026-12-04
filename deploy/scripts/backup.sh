#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

MODE=${1:-run}
if [[ ${MODE} != run && ${MODE} != --dry-run ]]; then
    echo 'Usage: backup.sh [--dry-run]' >&2
    exit 1
fi

APP_ROOT=${APP_ROOT:-/srv/limcoma-attendance}
BACKUP_STAGING_DIR=${BACKUP_STAGING_DIR:-/var/lib/limcoma-attendance-backup}
BACKUP_MYSQL_DEFAULTS_FILE=${BACKUP_MYSQL_DEFAULTS_FILE:?Set BACKUP_MYSQL_DEFAULTS_FILE.}
BACKUP_DB_NAME=${BACKUP_DB_NAME:?Set BACKUP_DB_NAME.}
RESTIC_REPOSITORY=${RESTIC_REPOSITORY:?Set RESTIC_REPOSITORY to an approved off-host repository.}
RESTIC_PASSWORD_FILE=${RESTIC_PASSWORD_FILE:?Set RESTIC_PASSWORD_FILE.}
RESTIC_KEEP_DAILY=${RESTIC_KEEP_DAILY:-7}
RESTIC_KEEP_WEEKLY=${RESTIC_KEEP_WEEKLY:-5}
RESTIC_KEEP_MONTHLY=${RESTIC_KEEP_MONTHLY:-12}

[[ ${BACKUP_DB_NAME} =~ ^[A-Za-z0-9_]+$ ]] || { echo 'BACKUP_DB_NAME contains unsafe characters.' >&2; exit 1; }
[[ -r ${BACKUP_MYSQL_DEFAULTS_FILE} ]] || { echo 'The protected MySQL defaults file is not readable.' >&2; exit 1; }
[[ -r ${RESTIC_PASSWORD_FILE} ]] || { echo 'The restic password file is not readable.' >&2; exit 1; }
[[ -r ${APP_ROOT}/shared/.env ]] || { echo 'The shared production environment file is not readable.' >&2; exit 1; }
[[ -d ${APP_ROOT}/shared/storage/app/private ]] || { echo 'The private evidence directory is missing.' >&2; exit 1; }

install -d -m 0700 "${BACKUP_STAGING_DIR}"
DATABASE_DUMP=${BACKUP_STAGING_DIR}/database.sql
MANIFEST=${BACKUP_STAGING_DIR}/manifest.txt
cleanup() {
    rm -f -- "${DATABASE_DUMP}" "${MANIFEST}"
}
trap cleanup EXIT

mysqldump \
    --defaults-extra-file="${BACKUP_MYSQL_DEFAULTS_FILE}" \
    --single-transaction --quick --routines --triggers --events \
    "${BACKUP_DB_NAME}" > "${DATABASE_DUMP}"
chmod 0600 "${DATABASE_DUMP}"

{
    echo "created_at_utc=$(date -u +%Y-%m-%dT%H:%M:%SZ)"
    echo "database=${BACKUP_DB_NAME}"
    echo "app_release=$(readlink -f "${APP_ROOT}/current")"
    echo "php_version=$(php -r 'echo PHP_VERSION;')"
} > "${MANIFEST}"

backup_arguments=(
    backup
    "${DATABASE_DUMP}"
    "${MANIFEST}"
    "${APP_ROOT}/shared/.env"
    "${APP_ROOT}/shared/storage/app/private"
    --tag limcoma-attendance
    --host "$(hostname -f)"
)
if [[ ${MODE} == --dry-run ]]; then
    backup_arguments+=(--dry-run)
fi

restic "${backup_arguments[@]}"

if [[ ${MODE} == run ]]; then
    restic forget --tag limcoma-attendance \
        --keep-daily "${RESTIC_KEEP_DAILY}" \
        --keep-weekly "${RESTIC_KEEP_WEEKLY}" \
        --keep-monthly "${RESTIC_KEEP_MONTHLY}" --prune
    restic check
fi

echo "Backup ${MODE} completed without exposing repository or application secrets."
