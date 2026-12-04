# LIMCOMA Remediation Report

Date: 2026-12-04 (Asia/Singapore)

## A. Executive summary

The historical audit identified five High findings, three confirmed Medium findings, and one Medium improvement opportunity. This controlled remediation resolved the two application/dependency High findings and two Medium correctness/QA findings. The remaining infrastructure and browser-policy findings are partially resolved because repository artifacts and tested application controls now exist, but no approved production host, stable company hostname, CSP telemetry, off-host backup repository, or isolated restore drill was available. Privileged MFA remains deferred for company approval.

No production deployment, operational database migration/seed/reset, employee-data backfill, DNS change, paid resource creation, or mandatory MFA change was performed.

## B. Before-and-after findings comparison

| Classification | Historical | Verified Resolved | Partially Resolved | Deferred | Blocked |
|---|---:|---:|---:|---:|---:|
| Critical | 0 | 0 | 0 | 0 | 0 |
| High confirmed | 5 | 2 | 3 | 0 | 0 |
| Medium confirmed | 3 | 2 | 1 | 0 | 0 |
| Medium improvement opportunity | 1 | 0 | 0 | 1 | 0 |

Resolved: `SEC-001`, `CRD-001`, `DB-001`, and `QA-001`. Partially resolved: `OPS-001`, `OPS-002`, `OPS-003`, and `SEC-002`. Deferred: `AUTH-001`.

### Per-finding remediation register

| ID / original severity | Root cause | Remediation and modified files | Verification | Status / residual risk / company action |
|---|---|---|---|---|
| SEC-001 / High | Locked Laravel, Symfony, and WebAuthn releases were within advisory ranges. | Minimal compatible patches in `composer.lock`; no ignore rules. | Strict Composer validation, zero-advisory locked audit, 408 PHPUnit tests, and full browser suite. | **Verified Resolved.** Maintain release-time auditing and patch ownership. |
| CRD-001 / High | Annual allocation treated an empty effective-policy set as a successful zero allocation. | Fail-closed validation in `app/Services/LeaveBalanceService.php`; transactional onboarding call in `app/Services/EmployeeService.php`; focused coverage in `tests/Feature/EmployeeLeaveAllocationTest.php` and updated onboarding fixtures/tests. | Missing-policy test proves validation and rollback of account, profile, invitation, balances, entitlements, and ledger; configured flows pass. | **Verified Resolved.** Existing employees were not altered; HR must authorize reconciliation. |
| OPS-001 / High | No version-controlled production topology or repeatable deployment workflow existed. | `deploy/nginx/`, `deploy/php-fpm/`, `deploy/systemd/`, `deploy/logrotate/`, `deploy/scripts/{install-runtime,preflight,deploy,rollback,health-check}.sh`, production example, and `docs/audit/PRODUCTION_DEPLOYMENT_GUIDE.md`. | Manual safety review and diff integrity passed; no Bash/systemd/Ubuntu runtime was available. | **Partially Resolved.** IT must validate on approved staging, assign owners, and approve deployment. |
| OPS-002 / High | Database, private evidence, and `APP_KEY` had no demonstrated encrypted off-host backup/restore path. | `deploy/scripts/{backup,restore}.sh`, `deploy/backup/`, backup/health systemd timers, and `docs/audit/BACKUP_AND_RECOVERY_GUIDE.md`; restore is confined to a canonical child of `RESTORE_ROOT`. | Static/manual safety review only; no off-host repository or isolated MySQL target was authorized. | **Partially Resolved.** Provision repository, RPO/RTO, retention/alerts, and complete a witnessed drill. |
| OPS-003 / High | The audited public route was an ephemeral local-mode Quick Tunnel without a stable production host. | Stable-host Nginx and `deploy/cloudflared/config.yml.example`; production values in `deploy/env/.env.production.example`; explicit operational guide. | Safe process check found no active `cloudflared`; template inspection passed. | **Partially Resolved.** Company must approve hostname, DNS/TLS, named tunnel/proxy, and retire any Quick Tunnel. |
| SEC-002 / Medium | Global responses lacked CSP/HSTS/COOP/CORP and used a weaker referrer default. | `app/Http/Middleware/WorkspaceSecurityHeaders.php`, `config/security.php`, `.env.example`, production example, and header tests in `tests/Feature/AuthenticationFoundationTest.php`. | Focused 49-test header/workflow run passed; complete PHPUnit/browser regressions passed. | **Partially Resolved.** CSP is report-only and HSTS disabled until stable-host telemetry/subdomain validation. |
| DB-001 / Medium | Seeder lookup used a date string that did not match the stored datetime normalization. | Normalized key in `database/seeders/LeaveCreditPolicySeeder.php`; existing idempotency regression retained. | Focused tests and complete PHPUnit suite pass. | **Verified Resolved.** Retain as a release gate; no operational seed was run. |
| QA-001 / Medium | Browser tests depended on an unsupervised shared origin; one PHPUnit assertion raced wall-clock time. | `playwright.config.js`, `tests/Browser/global-setup.js`, hardened `tests/Browser/fixture.php`, storage overrides in `config/filesystems.php`, deterministic time in `tests/Feature/OfficialLeaveFormTest.php`, browser-spec corrections, and safe Alpine guard in `resources/views/leave/create.blade.php`. | 39 browser tests discovered: 38 pass, one conditional privacy skip, zero failures/blocks; 408/408 PHPUnit pass. | **Verified Resolved.** Preserve harness isolation; physical devices and production capacity remain external. |
| AUTH-001 / Medium opportunity | Privileged accounts have no approved second-factor policy or support/recovery process. | No application files changed; policy proposal and release action are documented only. | Confirmed no authentication behavior change. | **Deferred — Company Approval Required.** Approve roles, enrollment, recovery/reset, support, and rollout. |

## C. Dependency security results

The current pre-update audit reported 27 advisories affecting six locked packages; this included advisories published after the historical 13-advisory/five-package baseline. A minimal compatible update changed eight packages:

| Package | Before | After |
|---|---:|---:|
| `laravel/framework` | 13.42.0 | 13.44.1 |
| `symfony/http-foundation` | 8.1.11 | 8.1.12 |
| `symfony/http-kernel` | 8.1.11 | 8.1.12 |
| `symfony/mailer` | 8.1.10 | 8.1.12 |
| `symfony/mime` | 8.1.10 | 8.1.12 |
| `symfony/routing` | 8.1.11 | 8.1.12 |
| `symfony/serializer` | 8.1.11 | 8.1.12 |
| `web-auth/webauthn-lib` | 5.3.12 | 5.3.13 |

`composer validate --strict` passed. The final locked audit returned zero advisories, zero abandoned packages, and no audit ignores. The npm production audit returned zero vulnerabilities across 13 production dependencies (117 total dependency records). No major framework migration was required.

## D. Business logic results

Active employee creation now fails closed unless effective, active, positive annual policies exist for Vacation, Sick, and Birthday leave. The existing `Administration::run` transaction covers account, profile, invitation, allocations, and audit writes; invitation delivery remains outside and after the transaction. Focused tests prove a missing policy yields a specific HR-facing validation error and leaves no user, employee, invitation, balance, entitlement, or ledger record.

Configured onboarding still creates annual entitlements exactly once. Maternity and Paternity remain event/eligibility-based and are not converted into automatic annual credits. The policy seeder now matches the normalized persisted datetime and remains idempotent.

No existing employee balances were changed. Reconciliation of pre-existing employees with missing credits requires an authorized dry-run, HR policy confirmation, reviewed exception list, and explicit backfill approval.

Attendance, cross-branch attribution, server-authoritative timestamps, geofence/camera controls, correction workflows, ordinary and special leave, exhausted-credit behavior, Supervisor final approval, PDFs, QR verification, email, queue, and realtime paths passed the consolidated automated regression suites.

## E. Testing results

| Gate | Result |
|---|---|
| PHPUnit | 408 discovered; 408 passed; 0 failed; 0 errors; 3,640 assertions; 106.457 seconds |
| Playwright | 39 discovered; 38 passed; 0 failed; 1 intentional skip; 0 blocked; 23.2 minutes |
| Composer | Manifest valid; locked audit 0 advisories |
| npm production | 0 vulnerabilities |
| Laravel Pint | Passed |
| Vite production build | Passed, 28 modules transformed |

PHPUnit used in-memory SQLite and the project-scoped PHP extension configuration. Playwright used a disposable SQLite file, sandboxed private storage, and supervised Laravel/Reverb loopback origins on ports 18746/18747. The harness rejects non-loopback base URLs and port 8000. The prior `ERR_CONNECTION_CLOSED` baseline did not recur.

Physical camera/GPS behavior, assistive-technology review, SMTP delivery through the production account, printer output, power/network interruption, production MariaDB concurrency, and representative 1,000-employee capacity remain external verification work. Capacity is **Not Assessed**.

## F. Infrastructure results

Added opt-in artifacts for production environment values, Nginx/PHP-FPM, named Cloudflare Tunnel ingress, queue/mail/Reverb/scheduler supervision, backup and health timers, log rotation, preflight/install/deploy/code-only rollback, encrypted off-host Restic backup, and guarded isolated restore. Deployment and recovery operator guides describe sequencing, secrets, stable host requirements, health checks, rollback boundaries, RPO/RTO inputs, and restore authorization.

These artifacts were not installed or exercised on an approved Ubuntu host. Bash was unavailable on the Windows development workstation, so shell and systemd syntax were not executed locally. No company DNS, tunnel account, production secrets, off-host repository, backup retention policy, or isolated MySQL restoration target was supplied. Consequently `OPS-001`, `OPS-002`, and `OPS-003` remain Partially Resolved.

## G. Production readiness decision

| Target | Decision | Evidence-based basis |
|---|---|---|
| Local development | Ready | Complete PHPUnit and isolated browser suites pass; dependency/build gates pass. |
| Controlled OJT demonstration | Conditionally Ready | Application is stable locally, but demonstrations must use synthetic data and a restricted temporary endpoint; Quick Tunnel is not production hosting. |
| Staging | Not Ready | Requires approved Ubuntu validation, stable hostname/TLS, secrets, SMTP, CSP telemetry, monitoring ownership, and an executed recovery drill. |
| Controlled employee pilot | Not Ready | Recovery, privacy/retention approval, realistic MariaDB concurrency/capacity evidence, and operational ownership are absent. |
| Company-wide production | Not Ready | Production infrastructure, capacity, off-host recovery proof, stable DNS/HTTPS, incident procedures, and privacy approvals are not established. |

## H. Required user and company actions

1. HR must confirm annual policy effective dates, proration/carry-over rules, and authorize any dry-run/reconciliation for existing employees.
2. Security/HR must approve privileged MFA roles, enrollment mandate, recovery codes, administrative reset, support owner, and rollout timing.
3. Management/IT must select hosting, approve a stable company hostname, configure DNS/TLS and a named tunnel or reverse proxy, and explicitly retire any Quick Tunnel.
4. IT must prepare and validate the physical or cloud runtime, monitoring, UPS/network/storage controls, SMTP, secrets, and production deployment approval.
5. Data owners must approve retention/legal-hold/privacy responsibilities and evidence access controls.
6. IT must provision encrypted off-host backup storage, set RPO/RTO and retention, configure alerting, and complete a witnessed isolated restore drill.
7. QA/operations must execute production-equivalent MariaDB concurrency and capacity testing without targeting a public service.

Detailed status and rollback notes are in `REMEDIATION_PROGRESS.md`; operator procedures are in `PRODUCTION_DEPLOYMENT_GUIDE.md` and `BACKUP_AND_RECOVERY_GUIDE.md`.
