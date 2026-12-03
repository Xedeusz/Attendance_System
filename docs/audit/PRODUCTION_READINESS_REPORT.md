# Production Readiness Report

## Current decision

| Target | Decision | Basis |
|---|---|---|
| Local development | Conditionally Ready | Core app runs and most PHPUnit tests pass; seeder and browser-harness defects remain |
| Capstone demonstration | Conditionally Ready | Temporary HTTPS works, but the tunnel is ephemeral and the environment is `local` |
| Staging | Not Ready | No reproducible deployment manifest, advisory-free dependency set, stable browser baseline, backup, or monitoring |
| Controlled employee pilot | Not Ready | Security advisories, missing recovery evidence, local-only file storage, and unmeasured capacity |
| Company-wide production | Not Ready | No production infrastructure, load/recovery proof, stable domain, managed backups, monitoring, or operational ownership |

## OPS-001 — Production runtime topology is undocumented and not reproducible

- **Severity:** High
- **Evidence:** No Docker/Railway/Nginx/Supervisor/systemd/CI/health-check manifest exists. `scripts/dev.ps1` is a Windows development launcher, not production supervision.
- **Impact:** Web, queue, mail, scheduler, and Reverb processes may not start automatically, recover after failure, or roll back safely.
- **Recommendation:** Produce an approved deployment architecture and version-controlled manifests for web/PHP-FPM, queue groups, scheduler, Reverb, health checks, log rotation, secrets, deployment/rollback, and patching.

## OPS-002 — Sensitive files have no demonstrated off-host backup and restore path

- **Severity:** High
- **Evidence:** Attendance and leave disks point to `storage/app/private/...`; no backup job, off-site target, encryption procedure, restore test, or alerting implementation was found.
- **Impact:** SSD/server loss can permanently separate database records from photos, signatures, supporting documents, and official PDFs. APP_KEY loss makes encrypted evidence unrecoverable.
- **Recommendation:** Define RPO/RTO, back up database + private files + APP_KEY/config as one recoverable set, store encrypted copies off-host, monitor failures, and execute documented restore drills to OJTPC1 or staging.

## OPS-003 — Current public endpoint is a temporary local-mode Quick Tunnel

- **Severity:** High
- **Evidence:** `APP_ENV=local`, account-less `trycloudflare.com` URL, local mail driver, uncached configuration/routes, and a tunnel process with no uptime guarantee.
- **Impact:** URL changes on restart, no SLA, local-only functionality is reachable after authentication, secure production settings are not demonstrated, and email/QR links are unstable.
- **Recommendation:** Treat the tunnel as demonstration-only. Use a company-approved domain and named tunnel or reverse proxy, production environment values, secure cookies, trusted proxies/hosts, supervised services, and stable mail/object-storage configuration.

## On-premises hardware assessment

OJTPC2 and OJTPC1 may be suitable for development, staging, or a carefully controlled pilot, but company-wide suitability is **Not Assessed** without MariaDB/PHP-FPM tuning, network/upload measurements, UPS and power testing, storage endurance/SMART monitoring, backup/restore drills, and representative concurrent photo-processing tests. OJTPC1 is not automatic failover merely because it exists.

## Cloud assessment

No deployable cloud configuration exists. Production cloud design needs persistent private object storage, managed relational database, shared cache/session strategy, queue workers, scheduler, Reverb/WebSocket routing, SMTP egress, health checks, backups, monitoring, and rollback. Ephemeral container disks are unacceptable for evidence.

## Required company decisions

- Approved domain and hosting budget
- Availability target, RPO, and RTO
- Data/document/photo retention and legal-hold policy
- MFA and privileged-account recovery policy
- Leave policy effective dates, proration, carry-over, and onboarding failure behavior
- Manual attendance fallback during power/network/server outages
- Named owners for security patching, backups, monitoring, and incident response
