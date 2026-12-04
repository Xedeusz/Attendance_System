#!/usr/bin/env bash
set -Eeuo pipefail
umask 027

SOURCE_DIR=${1:-}
APP_ROOT=${APP_ROOT:-/srv/limcoma-attendance}
RELEASE_ID=${RELEASE_ID:-$(date -u +%Y%m%d%H%M%S)}
HEALTH_URL=${HEALTH_URL:-}

if [[ -z ${SOURCE_DIR} || ! -d ${SOURCE_DIR} ]]; then
    echo 'Usage: deploy.sh /absolute/path/to/reviewed-release-source' >&2
    exit 1
fi
if [[ ${SOURCE_DIR} != /* || ! ${RELEASE_ID} =~ ^[0-9A-Za-z._-]+$ ]]; then
    echo 'The source path must be absolute and RELEASE_ID must contain only safe filename characters.' >&2
    exit 1
fi
if [[ -z ${HEALTH_URL} || ${HEALTH_URL} != https://* ]]; then
    echo 'Set HEALTH_URL to the approved HTTPS /up endpoint.' >&2
    exit 1
fi

RELEASES_DIR=${APP_ROOT}/releases
SHARED_DIR=${APP_ROOT}/shared
RELEASE_DIR=${RELEASES_DIR}/${RELEASE_ID}
CURRENT_LINK=${APP_ROOT}/current
NEXT_LINK=${APP_ROOT}/.current-next

for required_file in composer.json composer.lock package.json package-lock.json artisan; do
    [[ -f ${SOURCE_DIR}/${required_file} ]] || { echo "Missing release file: ${required_file}" >&2; exit 1; }
done
[[ -f ${SHARED_DIR}/.env ]] || { echo "Missing ${SHARED_DIR}/.env" >&2; exit 1; }
[[ ! -e ${RELEASE_DIR} ]] || { echo "Release already exists: ${RELEASE_DIR}" >&2; exit 1; }

install -d -o attendance -g attendance -m 0750 "${RELEASE_DIR}"
rsync --archive --delete \
    --exclude='.git' --exclude='.env' --exclude='node_modules' --exclude='vendor' \
    --exclude='storage' --exclude='bootstrap/cache' \
    "${SOURCE_DIR}/" "${RELEASE_DIR}/"

ln -s "${SHARED_DIR}/.env" "${RELEASE_DIR}/.env"
ln -s "${SHARED_DIR}/storage" "${RELEASE_DIR}/storage"
install -d -o attendance -g attendance -m 0770 "${RELEASE_DIR}/bootstrap/cache"
rmdir "${RELEASE_DIR}/bootstrap/cache"
ln -s "${SHARED_DIR}/bootstrap-cache" "${RELEASE_DIR}/bootstrap/cache"
chown -R attendance:attendance "${RELEASE_DIR}"

sudo -u attendance composer --working-dir="${RELEASE_DIR}" install --no-dev --no-interaction --prefer-dist --optimize-autoloader
sudo -u attendance npm --prefix "${RELEASE_DIR}" ci --ignore-scripts
sudo -u attendance npm --prefix "${RELEASE_DIR}" run build
sudo -u attendance php "${RELEASE_DIR}/artisan" migrate --force --no-interaction
sudo -u attendance php "${RELEASE_DIR}/artisan" optimize

PREVIOUS_RELEASE=''
if [[ -L ${CURRENT_LINK} ]]; then
    PREVIOUS_RELEASE=$(readlink -f "${CURRENT_LINK}")
fi

ln -s "${RELEASE_DIR}" "${NEXT_LINK}"
mv -Tf "${NEXT_LINK}" "${CURRENT_LINK}"
systemctl reload php8.5-fpm
systemctl reload nginx
systemctl restart limcoma-attendance-queue.service limcoma-attendance-mail.service limcoma-attendance-reverb.service

if ! curl --fail --silent --show-error --max-time 15 "${HEALTH_URL}" >/dev/null; then
    if [[ -n ${PREVIOUS_RELEASE} && ${PREVIOUS_RELEASE} == "${RELEASES_DIR}/"* ]]; then
        ln -s "${PREVIOUS_RELEASE}" "${NEXT_LINK}"
        mv -Tf "${NEXT_LINK}" "${CURRENT_LINK}"
        systemctl restart limcoma-attendance-queue.service limcoma-attendance-mail.service limcoma-attendance-reverb.service
    fi
    echo 'Health check failed; the previous code release was restored. Database migrations were not reversed automatically.' >&2
    exit 1
fi

echo "Release ${RELEASE_ID} is active. Older releases were retained for reviewed rollback."
