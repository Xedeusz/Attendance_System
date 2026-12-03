# LIMCOMA Full-System Audit Progress

Last updated: 2026-12-02 (Asia/Manila)

## Current phase

Phases 1–4 are in progress: repository inventory and automated-test baseline are complete; architecture, authentication, authorization, database integrity, and the employee/attendance/leave critical paths have received an initial code review. This is not yet a production-readiness approval.

## Completed audit work

- Captured Git state and preserved the pre-existing multi-branch/leave-allocation worktree changes.
- Verified PHP 8.5.12, Laravel 13.42.0, Fortify 1.42.0, Reverb 1.13.0, PHPUnit 12.5.43, Tailwind 4, Vite 8, Alpine, Echo, Leaflet, and SweetAlert2 from installed manifests.
- Inventoried 182 application routes, 36 controllers, 38 models, 37 services, 18 Form Requests, 5 middleware classes, 5 policies, 21 migrations, 49 PHP tests, 22 browser-test files, 123 Blade files, and 16 JavaScript modules.
- Reviewed the global middleware, role restrictions, policies, authentication configuration, session configuration, employee creation, account invitation, annual leave allocation, attendance submission, multi-branch geofencing, encrypted file storage, queues, scheduler, and public response headers.
- Ran Composer and npm production dependency advisory audits.
- Executed the complete PHPUnit baseline against the configured in-memory SQLite database.
- Attempted the Playwright baseline and stopped after a repeated shared connection failure made later results non-diagnostic.

## Tests and checks executed

| Check | Result |
|---|---|
| PHPUnit full suite | 407 tests; 406 passed; 1 error; 3,616 assertions; 95.767 seconds |
| Focused failure evidence | `Phase3AuthorizationTest::test_three_approved_roles_are_seeded_idempotently` errors on a duplicate `leave_policies` unique key |
| Playwright suite | 39 discovered; stopped after 11 repeated infrastructure failures (`ERR_CONNECTION_CLOSED` from the local origin); no UI workflow pass/fail conclusion |
| Composer audit | 13 advisories affecting 5 locked packages |
| npm production audit | 0 vulnerabilities across 13 production dependencies |
| Public HTTPS header probe | HTTP 200; CSP, HSTS, COOP and CORP absent; XFO, nosniff, Referrer-Policy and Permissions-Policy present |
| Vite production build | Passed before audit baseline |

## Confirmed findings

- `SEC-001` High — locked PHP dependencies have active security advisories, including SMTP STARTTLS weaknesses in the mailer used by the application.
- `SEC-002` Medium — the publicly reachable login response lacks CSP and HSTS; COOP and CORP are also absent.
- `DB-001` Medium — `DatabaseSeeder` is not idempotent because `LeaveCreditPolicySeeder` does not match the stored datetime representation of `effective_from`.
- `CRD-001` High — employee creation succeeds with zero annual credits when annual policies are absent, leaving an active employee in an incomplete business state.
- `AUTH-001` Medium — privileged HR authentication has no configured MFA capability.
- `OPS-001` High — no production deployment/process-supervision manifest is present for the web process, queues, scheduler, Reverb, health checks, or rollback.
- `OPS-002` High — private evidence uses single-host local storage and no automated off-host backup/restore implementation was found.
- `OPS-003` High — the current public tunnel runs the application in `local` mode through a temporary account-less `trycloudflare.com` endpoint.
- `QA-001` Medium — browser regression execution is not reproducible under the current launcher because the origin intermittently closes connections during the suite.

## Files inspected

The inspected set includes `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `phpunit.xml`, `playwright.config.js`, `bootstrap/app.php`, all route files, all policies and middleware, authentication/session/mail/filesystem/queue/cache/database/logging/Reverb configuration, the employee/account/leave-allocation services and focused tests, attendance/geofence/photo services and focused tests, migration constraint declarations, shared layouts/components, and operations documentation searches.

## Remaining work

1. Complete route-by-route RBAC and object-authorization matrix, including downloads, QR verification, broadcast auth, and Supervisor reassignment edge cases.
2. Complete migration/model integrity review and run sanitized orphan/duplicate consistency queries only after confirming the local database is safe to inspect.
3. Complete leave reservation, approval, reversal, eligibility, PDF/signature, QR, reporting, holiday, schedule, correction, notification, and privacy workflows.
4. Reproduce Playwright with a dedicated supervised test origin and finish keyboard/mobile/accessibility checks.
5. Run controlled, isolated performance and concurrency measurements with synthetic data; no load test will target the public tunnel or operational database.
6. Assess backup/restore, recovery targets, monitoring, log retention, on-premises hardware, and cloud architecture with measured evidence.
7. Consolidate scores only after category evidence is sufficient.

## Known limitations

- The repository was already materially dirty. Audit documentation is the only intentional tracked change made by this audit.
- No production-like staging environment, named domain, managed database, object storage, backup target, or monitoring platform was available.
- No physical camera, GPS, printer, screen-reader, power-failure, restore, or hardware load test was performed.
- Composer advisories establish vulnerable installed versions; exploitability is assessed per used feature and is not assumed for unused WebAuthn paths.

## Exact next steps

Resume with the route/policy/controller permission matrix, then inspect leave accounting and protected-file endpoints end to end. Re-run the failing seeder test separately for stable reproduction, and run Playwright only after launching a dedicated origin that remains alive for the full suite.
