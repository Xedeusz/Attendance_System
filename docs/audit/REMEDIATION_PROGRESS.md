# Audit Remediation Progress

Last updated: 2026-12-04 (Asia/Singapore)

## Safety and baseline

- Repository branch: `main` at `c2d9dfc` (`deh`).
- Pre-remediation working tree: clean.
- Test database: isolated in-memory SQLite from `phpunit.xml`.
- Operational `.env`: inspected only through an allow-list; no secrets or employee records were printed or changed.
- Operational database: not migrated, seeded, reset, queried for employee records, or otherwise mutated.
- Public exposure: the application remains configured as `local` with `APP_DEBUG=false`; no active `cloudflared` process was returned by the safe process check. A stable production hostname and named tunnel/reverse proxy still require company action.
- Supported PHPUnit baseline (project-scoped GD enabled): 407 tests; 405 passed; 1 failed; 1 error; 3,615 assertions; 159.314 seconds.
- Unsupported base-PHP run (GD absent): 407 tests; 305 passed; 102 errors; 2,374 assertions; 229.647 seconds. Of those errors, 101 were GD-environment failures and one reproduced DB-001.
- npm production audit: 0 vulnerabilities across 117 total dependencies (13 production).
- Composer manifest: valid. The targeted security update moved Laravel Framework to 13.44.1 and affected Symfony/WebAuthn packages to patched releases; Fortify remains 1.42.0, Reverb 1.13.0, and PHPUnit 12.5.43.
- Final PHPUnit: 408 tests, 408 passed, 0 failed, 0 errors, 3,640 assertions, 106.457 seconds.
- Final Playwright: 39 discovered, 38 passed, 0 failed, 1 intentional skip, 0 blocked, 23.2 minutes on supervised isolated loopback origins.
- Final dependency/build gates: Composer locked audit 0 advisories; npm production audit 0 vulnerabilities; Pint passed; Vite production build passed.

## Final remediation register

| Finding | Original severity | Exact title | Current status | Next action |
|---|---|---|---|---|
| SEC-001 | High | Vulnerable locked PHP dependencies | Verified Resolved | Maintain patch cadence and rerun locked audits before release. |
| CRD-001 | High | Employee creation can commit without required annual leave credits | Verified Resolved | HR must authorize reconciliation of any pre-existing employee data. |
| OPS-001 | High | Production runtime topology is undocumented and not reproducible | Partially Resolved | Validate the supplied templates on the approved Ubuntu host and complete a staging deployment. |
| OPS-002 | High | Sensitive files have no demonstrated off-host backup and restore path | Partially Resolved | Provision the encrypted off-host repository and execute an isolated restore drill. |
| OPS-003 | High | Current public endpoint is a temporary local-mode Quick Tunnel | Partially Resolved | Approve a stable hostname, DNS, and named tunnel or reverse proxy, then retire any Quick Tunnel. |
| SEC-002 | Medium | Missing browser security policy headers on the public endpoint | Partially Resolved | Review CSP reports on the stable HTTPS host before enforcement; enable HSTS only after host/subdomain validation. |
| DB-001 | Medium | Leave policy seeding is not idempotent | Verified Resolved | Retain the idempotency regression in release gates. |
| QA-001 | Medium | Browser regression launcher is not reproducible | Verified Resolved | Preserve isolated ports/storage/database and supervised-origin configuration. |
| AUTH-001 | Medium improvement opportunity | No MFA for privileged HR accounts | Deferred — Company Approval Required | Approve privileged roles, enrollment, recovery, reset, support, and rollout policy. |

No production deployment, production migration, operational seed, employee-data reconciliation, domain/DNS change, paid resource creation, or mandatory MFA change was performed.

## Historical in-progress register (superseded by final register above)

| Finding | Original severity | Exact title | Current status | Next verification |
|---|---|---|---|---|
| SEC-001 | High | Vulnerable locked PHP dependencies | Implemented — Verification Pending | Capture standalone Composer audit output, inspect lockfile delta/history, and run regression tests. |
| CRD-001 | High | Employee creation can commit without required annual leave credits | Reproduced | Add a fail-closed annual-policy precondition, update regression coverage, and verify transaction rollback and invitation suppression. |
| OPS-001 | High | Production runtime topology is undocumented and not reproducible | Reproduced | Create reviewed deployment/service templates and validate their syntax where locally possible. |
| OPS-002 | High | Sensitive files have no demonstrated off-host backup and restore path | Reproduced | Create encrypted backup/restore tooling, perform an isolated drill, and document external storage/RPO/RTO dependencies. |
| OPS-003 | High | Current public endpoint is a temporary local-mode Quick Tunnel | Partially Resolved | No active tunnel was observed and debug is disabled; add explicit production host/environment controls and named-tunnel guidance. |
| SEC-002 | Medium | Missing browser security policy headers on the public endpoint | Reproduced | Inventory origins/inline content, implement tested staged CSP and safe isolation headers, and defer HSTS enforcement to an approved stable HTTPS hostname. |
| DB-001 | Medium | Leave policy seeding is not idempotent | Reproduced | Normalize the `effective_from` lookup and prove two seeder runs leave one policy per type/date. |
| QA-001 | Medium | Browser regression launcher is not reproducible | Reproduced | Stabilize a supervised isolated origin; investigate the current timestamp-sensitive PHPUnit failure; rerun browser coverage. |
| AUTH-001 | Medium improvement opportunity | No MFA for privileged HR accounts | Deferred — Company Approval Required | Prepare a role, enrollment, recovery, reset, and rollout proposal without changing authentication behavior. |

## Historical in-progress work items

### SEC-001

- **Root cause:** Historical lockfile versions contained 13 advisories across five packages.
- **Proposed remediation:** Preserve the current compatible patched dependency set; do not add audit ignores.
- **Files modified:** None in this remediation session so far.
- **Database changes:** None.
- **Tests executed:** Composer validation; locked/direct package inspection; npm production audit; PHPUnit baseline.
- **Current evidence:** The current lock resolves materially newer framework packages than the historical audit. Standalone Composer audit evidence still needs to be captured reliably before final classification.
- **Remaining risks:** Regression suite is not green yet for unrelated DB-001 and timestamp-sensitive failures.
- **Rollback strategy:** Restore `composer.json` and `composer.lock` together to the last verified commit if a later targeted update regresses behavior.

### CRD-001

- **Root cause:** `LeaveBalanceService::allocateAnnual()` returns zero allocations when effective annual policies are absent, and `EmployeeService::save()` treats that as success.
- **Proposed remediation:** Validate the required effective annual policy set before creating an active employee; throw an HR-facing validation error naming missing policies; keep inactive and event-based leave behavior unchanged.
- **Affected files:** `app/Services/EmployeeService.php`, `app/Services/LeaveBalanceService.php`, `tests/Feature/EmployeeLeaveAllocationTest.php`.
- **Database changes:** None planned.
- **Existing safeguards:** The operation already runs inside `Administration::run()` and invitation delivery occurs after the transaction returns.
- **Rollback strategy:** Revert the service precondition and its focused tests as one unit; no data rollback should be needed.

### DB-001

- **Root cause:** `updateOrCreate()` searches for `2026-01-01` while persisted datetime values use `2026-01-01 00:00:00`, so the second seed attempts a duplicate insert.
- **Proposed remediation:** Use the exact normalized datetime representation in the deterministic lookup.
- **Affected files:** `database/seeders/LeaveCreditPolicySeeder.php`, existing idempotency coverage in `tests/Feature/Phase3AuthorizationTest.php`.
- **Database changes:** Seeder behavior only; no migration and no operational seed run.
- **Current evidence:** `Phase3AuthorizationTest::test_three_approved_roles_are_seeded_idempotently` reproduces the unique-key error.
- **Rollback strategy:** Revert the single lookup normalization; no operational data is changed by test verification.

### QA-001

- **Root cause:** Historical Playwright runs relied on an intermittently closing unsupervised origin. The current PHPUnit suite also contains a timestamp equality assertion that failed by one second in the full run.
- **Proposed remediation:** Use an isolated supervised browser origin and make time-dependent tests deterministic without weakening assertions.
- **Files modified:** None so far.
- **Database changes:** None.
- **Remaining risks:** Physical camera/GPS and production-equivalent browser/device validation remain external tests.
- **Rollback strategy:** Revert launcher/test-harness changes together if they reduce coverage or isolation.

### OPS-001 / OPS-002 / OPS-003 / SEC-002

- **Root cause:** No reproducible production topology or off-host recovery implementation; development/demo tunnel configuration is not production infrastructure; CSP/HSTS/isolation policy is incomplete.
- **Proposed remediation:** Add version-controlled, least-privilege deployment templates, supervised services, health checks, encrypted backup/restore tooling, stable-host controls, and tested staged browser headers.
- **Database changes:** None planned against the operational database.
- **External dependencies:** Approved hostname/hosting, DNS/tunnel administration, off-host backup target, retention policy, RPO/RTO, monitoring ownership, and production approval.
- **Rollback strategy:** Deployment artifacts are opt-in templates; application middleware changes will be covered by focused header/integration tests.

### AUTH-001

- **Company approval required:** Applicable roles, enrollment mandate, recovery codes, administrative reset, support ownership, and rollout timing.
- **Implementation restriction:** No mandatory MFA or authentication-flow change is authorized in this remediation session.

## Historical next steps (completed or superseded)

1. Fix DB-001 and run its focused test twice.
2. Implement CRD-001 fail-closed policy validation and run focused onboarding tests.
3. Run Pint on modified PHP files and rerun the relevant feature tests.
4. Resolve or classify the timestamp-sensitive PHPUnit failure, then rerun the full suite with project-scoped GD.
5. Continue through operational artifacts, security headers, Playwright stabilization, isolated recovery verification, and final reports.

## Final execution evidence

- **SEC-001:** Updated eight locked packages to compatible patched releases: Laravel Framework 13.44.1; Symfony HTTP Foundation, HTTP Kernel, Mailer, MIME, Routing, and Serializer 8.1.12; WebAuthn Lib 5.3.13. `composer validate --strict` passed and `composer audit --locked --format=json` returned zero advisories and zero abandoned packages.
- **CRD-001:** Active employee onboarding now requires effective positive Vacation, Sick, and Birthday policies. Missing configuration raises an HR-facing validation error inside the existing transaction; focused coverage proves user, employee, invitation, balances, entitlements, and ledger rows all roll back.
- **DB-001:** The deterministic `effective_from` lookup now uses the persisted datetime representation. Repeated seeding is covered by the existing idempotency test.
- **SEC-002:** Added tested CSP Report-Only support, an optional reporting endpoint, COOP, CORP, stricter referrer policy, and production/HTTPS-gated HSTS staging. CSP enforcement and HSTS remain disabled in templates until stable-host telemetry and subdomain review are complete.
- **QA-001:** Playwright now owns a disposable SQLite database and private-storage tree, supervises Laravel and Reverb on reserved loopback ports, refuses port 8000/non-loopback origins, migrates and seeds before each run, and builds assets. A real unsafe Alpine initialization in the leave form was fixed; stale browser expectations were aligned with current required inputs and durable UI state.
- **OPS-001/002/003:** Version-controlled Nginx, PHP-FPM, systemd, logrotate, named-tunnel, deployment/rollback, health, encrypted Restic backup, and guarded isolated-restore artifacts now exist. They were not installed on an approved Ubuntu host. Bash is unavailable on this Windows workstation, and no off-host repository or isolated restore target was authorized, so runtime and recovery verification remain external.
- **AUTH-001:** No authentication behavior changed. Approval remains required for privileged-role scope, enrollment, challenge, recovery codes, administrative reset, support ownership, and rollout timing.
- **Final regression:** PHPUnit 408/408 passed with 3,640 assertions; Playwright 38 passed, one intentional skip, zero failed/blocked; Pint, Vite build, Composer audit, and npm production audit passed.
- **Rollback:** Application changes can be reverted by finding-specific file groups. Deployment artifacts are opt-in. Database schema and operational data were not changed, so no destructive data rollback is required.
