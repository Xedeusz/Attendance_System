#!/usr/bin/env bash
set -Eeuo pipefail

HEALTH_URL=${HEALTH_URL:?Set HEALTH_URL in the protected health environment file.}
HEALTH_TIMEOUT_SECONDS=${HEALTH_TIMEOUT_SECONDS:-10}

[[ ${HEALTH_URL} == https://* ]] || { echo 'Health URL must use HTTPS.' >&2; exit 1; }
curl --fail --silent --show-error --max-time "${HEALTH_TIMEOUT_SECONDS}" "${HEALTH_URL}" >/dev/null
