# Production Deployment Guide

## Current status

These artifacts make the intended runtime reproducible, but they have not been installed on OJTPC2, exposed through a company hostname, or validated under production-equivalent load. OJTPC2 and OJTPC1 remain candidate pilot and recovery hosts. They are not proven to support 1,000 employees.

No command in this guide should be run against a company host until LIMCOMA approves the hostname, operating system work, maintenance window, database plan, backup target, privacy responsibilities, and rollback owner.

## Reference topology

```text
Authorized browsers
        |
Approved HTTPS hostname
        |
Cloudflare named tunnel (managed account, persistent hostname)
        |
cloudflared -> 127.0.0.1:8081
        |
Nginx ---- /app and /apps ----> Reverb 127.0.0.1:8080
        |
PHP-FPM socket (attendance user)
        |
Laravel 13.44.1
   |        |        |
MySQL   queue/mail  scheduler timer
   |
Encrypted restic backup -> approved off-host repository
```

Nginx serves only `current/public`. The default virtual host rejects unknown hostnames, and the application virtual host binds to loopback so only the local named tunnel can reach it. MySQL and Reverb are not publicly exposed. Direct company-hosted TLS can replace the tunnel without changing application code, provided the Nginx listener/TLS configuration and trusted client-IP path are reviewed.

## Versioned artifacts

- `deploy/env/.env.production.example` — production environment allow-list with blank secrets.
- `deploy/nginx/attendance.conf` — loopback Nginx, stable hostname, PHP-FPM, WebSocket proxy, unknown-host rejection.
- `deploy/php-fpm/attendance.conf` and `attendance.ini` — non-root pool, limits, logging, OPcache, secure PHP defaults.
- `deploy/cloudflared/config.yml.example` — named-tunnel ingress; never a Quick Tunnel.
- `deploy/systemd/` — queue, mail, Reverb, scheduler, backup, and health supervision.
- `deploy/logrotate/limcoma-attendance` — bounded application, Nginx, and PHP log retention.
- `deploy/scripts/install-runtime.sh` — opt-in Ubuntu package/account/directory bootstrap.
- `deploy/scripts/preflight.sh` — runtime, PHP extension, Nginx, FPM, and systemd validation.
- `deploy/scripts/deploy.sh` — release copy, reproducible Composer/npm install, asset build, forward migration, cache build, atomic switch, restart, health check, and automatic code rollback on health failure.
- `deploy/scripts/rollback.sh` — reviewed code rollback without destructive down migrations.

Replace every `attendance.example.com` and placeholder tunnel identifier before installation. Do not commit populated environment, tunnel credential, MySQL defaults, restic password, or health environment files.

## Host preparation

1. Back up and inventory the approved machine. Do not format or reinstall either PC under this guide.
2. Install an approved supported Ubuntu Server release and security updates only after separate authorization.
3. Confirm the configured package repository supplies compatible PHP 8.5 packages. The application constraint is PHP `^8.3`; the audited runtime is PHP 8.5.12.
4. Review `deploy/scripts/install-runtime.sh`, set `PHP_PACKAGE_PREFIX` if required, then run it as an authorized administrator.
5. Install Cloudflare's signed `cloudflared` package through LIMCOMA's approved package source. The bootstrap script intentionally does not add a third-party repository.
6. Install the reviewed Nginx, PHP-FPM, systemd, and logrotate files with root ownership. Replace hostname and runtime paths first.
7. Create `/srv/limcoma-attendance/shared/.env` from the production template with mode `0640`, owner `attendance`, group `attendance`.
8. Generate `APP_KEY` once using a protected administrative terminal. Preserve it in encrypted off-host recovery material; losing it makes encrypted attendance and leave evidence unrecoverable.
9. Create a least-privilege MySQL application account limited to the application database. Create a separate read/backup account for `mysqldump`. Do not expose port 3306 publicly.
10. Configure firewall defaults to deny unsolicited inbound traffic. The named tunnel design requires outbound connectivity, not a public origin port.

## Application release

Build from a reviewed source artifact whose `composer.lock` and `package-lock.json` are committed. On the server:

```bash
export APP_ROOT=/srv/limcoma-attendance
export HEALTH_URL=https://attendance.example.com/up
sudo --preserve-env=APP_ROOT,HEALTH_URL deploy/scripts/deploy.sh /path/to/reviewed-source
```

The deployment script never runs `migrate:fresh`, `db:wipe`, destructive seeds, or down migrations. It retains older releases. A failed health check restores the previous code symlink, but deliberately does not reverse schema migrations; migrations must therefore be reviewed for backward compatibility and corrected forward when necessary.

Run before enabling traffic:

```bash
sudo deploy/scripts/preflight.sh
sudo systemctl enable --now php8.5-fpm nginx cloudflared
sudo systemctl enable --now \
  limcoma-attendance-queue.service \
  limcoma-attendance-mail.service \
  limcoma-attendance-reverb.service \
  limcoma-attendance-scheduler.timer \
  limcoma-attendance-health.timer
```

Validate service status, `/up`, login, queues, scheduler output, Reverb connection, mail delivery, private document authorization, and the full regression workflows before pilot use.

## Secure hostname and tunnel rollout

- Use a company-controlled hostname and an account-bound named tunnel. A `trycloudflare.com` Quick Tunnel is demonstration-only and must not be used for production.
- Restrict tunnel ingress to the one approved hostname and the loopback Nginx service.
- Keep `APP_ENV=production`, `APP_DEBUG=false`, secure `__Host-` session cookies, a blank `SESSION_DOMAIN`, and exact Reverb allowed origins.
- Keep CSP in Report-Only while exercising all real workflows and reviewing sanitized reports. Enforce it only after inline scripts/styles have nonce/hash coverage and legitimate origins are confirmed.
- Keep HSTS disabled until the stable HTTPS hostname and subdomain ownership are validated. Start at `max-age=300`, observe, then increase through reviewed stages. Do not enable `includeSubDomains` or `preload` without explicit domain-wide approval.

## Monitoring and incident signals

At minimum, route systemd failure, health-check failure, queue retry/failure, backup failure, low disk, MySQL availability, Nginx 5xx rate, PHP-FPM saturation, and certificate/tunnel health to named operators. The supplied timer detects `/up` failure but does not itself provide paging; integrate systemd failures with the approved monitoring channel.

Logs may contain employee identifiers and request metadata. Restrict access, retain only for the approved period, and never log photographs, supporting documents, credentials, activation tokens, or CSP report query strings containing sensitive data.

## Rollback

Use `deploy/scripts/rollback.sh REVIEWED_RELEASE_ID` only after checking that the older code is compatible with the current schema. The script switches code, reloads PHP-FPM/Nginx, and restarts workers; it never destroys data or runs down migrations.

## Remaining company decisions

- Approved hosting model, stable hostname, Cloudflare account owner, and DNS change window.
- Availability target, maintenance window, incident escalation, patch owner, and monitoring channel.
- RPO/RTO, backup retention, off-host repository, recovery owner, and restore-drill schedule.
- Privacy impact assessment, photograph/document retention, legal hold, and data breach response.
- Load-test environment and pilot acceptance criteria.
