# Updated Production Readiness Report

Date: 2026-12-04 (Asia/Singapore)

## Readiness decision

| Target | Decision | Basis |
|---|---|---|
| Local development | Ready | 408/408 PHPUnit and 38/38 runnable Playwright tests pass; dependency, formatting, and build gates pass. |
| Controlled OJT demonstration | Conditionally Ready | Use only synthetic data, authorized testers, debug disabled, and a restricted endpoint. Temporary Quick Tunnel URLs are demonstration-only. |
| Staging | Not Ready | Repository artifacts exist but have not been validated on approved Ubuntu infrastructure; stable DNS/TLS, secrets, SMTP, monitoring, and recovery proof are absent. |
| Controlled employee pilot | Not Ready | No production-equivalent MariaDB capacity evidence, executed off-host restore, privacy/retention approval, or operational ownership. |
| Company-wide production | Not Ready | Stable infrastructure, recovery, capacity, security-header telemetry/enforcement, incident response, and privacy governance are not established. |

## Finding status

| Finding | Status | Readiness effect |
|---|---|---|
| SEC-001 | Verified Resolved | Locked PHP dependency audit is clean. |
| CRD-001 | Verified Resolved | New active employees cannot silently omit required annual credits. |
| OPS-001 | Partially Resolved | Reproducible templates exist; approved-host execution and ownership remain. |
| OPS-002 | Partially Resolved | Encrypted backup/guarded restore tooling exists; off-host backup and drill are unproven. |
| OPS-003 | Partially Resolved | Stable-host/named-tunnel configuration exists; company DNS/TLS deployment remains. |
| SEC-002 | Partially Resolved | Tested staged headers exist; production CSP telemetry/enforcement and HSTS rollout remain. |
| DB-001 | Verified Resolved | Seeder idempotency regression passes. |
| QA-001 | Verified Resolved | Supervised isolated browser suite completes without connection closure. |
| AUTH-001 | Deferred — Company Approval Required | No MFA behavior was changed. |

## Reproducible deployment artifacts

The `deploy/` tree now contains production examples for environment configuration, Nginx, PHP-FPM, Cloudflare named tunnel, systemd queue/mail/Reverb/scheduler/backup/health units, log rotation, runtime installation, preflight, atomic release deployment, code-only rollback, health checks, encrypted Restic backup, and guarded isolated restore.

The Nginx template binds the application upstream to loopback, rejects unknown hosts, serves only `public/`, and routes Reverb endpoints explicitly. Service templates use a dedicated non-root account. Deployment uses reviewed source, shared secrets/storage, forward migrations, cached Laravel configuration, health verification, and code-only rollback; database rollback is deliberately not automated.

These are implementation artifacts, not proof of a running production topology. Bash is unavailable on this Windows workstation; no systemd/Nginx/PHP-FPM syntax execution or staging deployment occurred. Operators must follow `PRODUCTION_DEPLOYMENT_GUIDE.md` on the approved host.

## Backup and recovery posture

Backup tooling creates a consistent database dump plus application environment/key and private evidence manifest, then sends encrypted snapshots to an off-host Restic repository with retention/check operations. Restore tooling refuses broad, symlinked, or non-empty targets and requires an explicit isolated-restore confirmation before database import into a target database distinct from the source.

No off-host repository credentials or isolated restore host/database were authorized. RPO, RTO, retention, alert destination, and recovery owner are unset. `OPS-002` therefore remains Partially Resolved and production remains Not Ready. Follow `BACKUP_AND_RECOVERY_GUIDE.md` and retain signed drill evidence.

## Capacity and hardware

OJTPC1/OJTPC2 and any cloud target remain **Not Assessed** for company-wide production. Passing functional tests does not establish throughput for simultaneous photo encryption/uploads, database locks, queues, sessions/cache, WebSockets, or reports. Required evidence includes production-equivalent MariaDB/PHP-FPM tuning, representative concurrent Time In/Out and upload tests in a private environment, network latency/bandwidth, storage endurance/SMART, UPS/power testing, monitoring, and failover/recovery exercises.

## Required release gates

1. Approve hosting, architecture owner, stable hostname, DNS/TLS, and named tunnel or reverse proxy.
2. Validate preflight, Nginx, PHP-FPM, systemd, logrotate, deploy, rollback, and health scripts on staging.
3. Configure production secrets, SMTP, private storage, monitoring, alerts, and incident ownership.
4. Observe CSP Report-Only telemetry, then approve CSP enforcement; stage HSTS only after complete HTTPS/subdomain review.
5. Provision encrypted off-host backup storage and complete a witnessed isolated restore within approved RPO/RTO.
6. Complete private production-equivalent capacity testing and document safe limits.
7. Obtain privacy/retention/legal-hold approval and define manual attendance continuity during outages.
8. Approve or explicitly defer privileged MFA with a documented risk owner.
9. Obtain explicit production deployment approval. Do not deploy automatically from this remediation branch.
