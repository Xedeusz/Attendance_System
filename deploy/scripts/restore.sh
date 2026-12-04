#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

SNAPSHOT=${1:-}
TARGET_DIR=${2:-}
MODE=${3:-files-only}
APP_ROOT=${APP_ROOT:-/srv/limcoma-attendance}
BACKUP_STAGING_DIR=${BACKUP_STAGING_DIR:-/var/lib/limcoma-attendance-backup}
RESTORE_ROOT=${RESTORE_ROOT:-/var/lib/limcoma-attendance-restore}
RESTIC_REPOSITORY=${RESTIC_REPOSITORY:?Set RESTIC_REPOSITORY.}
RESTIC_PASSWORD_FILE=${RESTIC_PASSWORD_FILE:?Set RESTIC_PASSWORD_FILE.}

if [[ -z ${SNAPSHOT} || -z ${TARGET_DIR} || ${TARGET_DIR} != /* ]]; then
    echo 'Usage: restore.sh SNAPSHOT_ID /absolute/empty/restore-target [--import-db]' >&2
    exit 1
fi
if [[ ${RESTORE_ROOT} != /* || ${RESTORE_ROOT} == / || -L ${RESTORE_ROOT} || -L ${TARGET_DIR} ]]; then
    echo 'Refusing a broad, live, or symbolic-link restore target.' >&2
    exit 1
fi
RESOLVED_RESTORE_ROOT=$(readlink -m "${RESTORE_ROOT}")
RESOLVED_TARGET_DIR=$(readlink -m "${TARGET_DIR}")
if [[ ${RESOLVED_TARGET_DIR} != "${RESOLVED_RESTORE_ROOT}/"* ]]; then
    echo "Restore target must be a child of ${RESOLVED_RESTORE_ROOT}." >&2
    exit 1
fi
if [[ -e ${TARGET_DIR} && -n $(find "${TARGET_DIR}" -mindepth 1 -maxdepth 1 -print -quit) ]]; then
    echo 'Restore target must be empty.' >&2
    exit 1
fi
if [[ ${MODE} != files-only && ${MODE} != --import-db ]]; then
    echo 'The optional third argument must be --import-db.' >&2
    exit 1
fi

install -d -m 0700 "${RESOLVED_RESTORE_ROOT}" "${RESOLVED_TARGET_DIR}"
restic restore "${SNAPSHOT}" --target "${RESOLVED_TARGET_DIR}"

RESTORED_DUMP=${RESOLVED_TARGET_DIR}${BACKUP_STAGING_DIR}/database.sql
RESTORED_ENV=${RESOLVED_TARGET_DIR}${APP_ROOT}/shared/.env
RESTORED_PRIVATE=${RESOLVED_TARGET_DIR}${APP_ROOT}/shared/storage/app/private

[[ -s ${RESTORED_DUMP} ]] || { echo 'Restored database dump is missing or empty.' >&2; exit 1; }
[[ -s ${RESTORED_ENV} ]] || { echo 'Restored environment file is missing or empty.' >&2; exit 1; }
[[ -d ${RESTORED_PRIVATE} ]] || { echo 'Restored private evidence directory is missing.' >&2; exit 1; }

if [[ ${MODE} == --import-db ]]; then
    RESTORE_CONFIRMATION=${RESTORE_CONFIRMATION:-}
    RESTORE_DB_NAME=${RESTORE_DB_NAME:?Set an isolated RESTORE_DB_NAME.}
    RESTORE_MYSQL_DEFAULTS_FILE=${RESTORE_MYSQL_DEFAULTS_FILE:?Set RESTORE_MYSQL_DEFAULTS_FILE.}
    BACKUP_DB_NAME=${BACKUP_DB_NAME:-}

    [[ ${RESTORE_CONFIRMATION} == ISOLATED_RESTORE ]] || { echo 'Set RESTORE_CONFIRMATION=ISOLATED_RESTORE.' >&2; exit 1; }
    [[ ${RESTORE_DB_NAME} =~ ^[A-Za-z0-9_]+$ ]] || { echo 'RESTORE_DB_NAME contains unsafe characters.' >&2; exit 1; }
    [[ -z ${BACKUP_DB_NAME} || ${RESTORE_DB_NAME} != "${BACKUP_DB_NAME}" ]] || { echo 'Refusing to import into the source database name.' >&2; exit 1; }
    [[ -r ${RESTORE_MYSQL_DEFAULTS_FILE} ]] || { echo 'Restore MySQL defaults file is not readable.' >&2; exit 1; }

    mysql --defaults-extra-file="${RESTORE_MYSQL_DEFAULTS_FILE}" "${RESTORE_DB_NAME}" < "${RESTORED_DUMP}"
fi

echo "Snapshot restored into isolated target ${RESOLVED_TARGET_DIR}. Validate APP_KEY access, file counts, database constraints, and application workflows before any recovery cutover."
