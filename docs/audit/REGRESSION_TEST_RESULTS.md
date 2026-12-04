# Regression Test Results

Date: 2026-12-04 (Asia/Singapore)

## Final consolidated results

| Suite / gate | Discovered | Passed | Failed | Errors | Skipped / blocked | Assertions / duration |
|---|---:|---:|---:|---:|---:|---|
| PHPUnit | 408 | 408 | 0 | 0 | 0 | 3,640 assertions; 106.457 seconds |
| Playwright | 39 | 38 | 0 | 0 | 1 skipped; 0 blocked | 23.2 minutes |
| Composer locked audit | — | Pass | 0 advisories | — | — | Strict manifest validation also passed |
| npm production audit | — | Pass | 0 vulnerabilities | — | — | 13 production; 117 total dependency records |
| Laravel Pint | — | Pass | 0 | — | — | `--dirty --format agent` |
| Vite build | 28 modules | Pass | 0 | — | — | 2.05 seconds in final explicit build |

## Baseline comparison

- Historical PHPUnit: 407 tests, 406 passed, 1 error, 3,616 assertions.
- Verified pre-remediation supported baseline: 407 tests, 405 passed, 1 failed, 1 error, 3,615 assertions. The error reproduced DB-001; the failure was a one-second timestamp race.
- Historical Playwright: 39 discovered and blocked by repeated `ERR_CONNECTION_CLOSED` errors.
- Final: PHPUnit is completely green, and all runnable browser tests completed without origin closure.

## Isolation and reproducibility

PHPUnit used the `phpunit.xml` in-memory SQLite database and `scripts/php` extension scan directory. The unsupported base-PHP run without project-scoped GD is not an application result and was retained only as environment evidence.

Playwright now:

- refuses non-loopback origins and reserved operational port 8000;
- creates a disposable SQLite database under `.tools/playwright`;
- redirects private, leave, and attendance storage to a disposable sandbox;
- supervises Laravel on `127.0.0.1:18746` and Reverb on `127.0.0.1:18747`;
- runs forward migrations and seeders against only the disposable database;
- builds Vite assets during global setup;
- marks the process with `PLAYWRIGHT_ISOLATED=1`, which fixtures verify before data creation.

No operational database was migrated, seeded, reset, or queried for employee test fixtures.

## Coverage evidence

The consolidated suites exercised authentication/activation/session revocation, role boundaries, employee onboarding and rollback, annual leave allocation, policy seeding, attendance capture, geofence/photo validation, cross-branch attribution, attendance reports/corrections, ordinary and special leave, exhausted credits, Supervisor final approval, official PDFs/signatures/QR verification, notifications/realtime, branch maps/search, profile/photo workflows, responsive layouts, and security headers.

The previously timestamp-sensitive official leave form test now freezes time while retaining strict equality. Browser test drift was corrected for current required fields, crop confirmation, durable persisted values, styling tokens, and numeric coordinate serialization. A real unsafe `leaveType.name` Alpine initialization was fixed and covered by browser execution.

## Intentional skip and limitations

The single skipped Playwright case is the explicitly conditional privacy-notice scenario, whose own guard requires `PRIVACY_NOTICES_ENABLED=true` and an isolated privacy fixture server; it is not an `ERR_CONNECTION_CLOSED` block. No tests were deleted or disabled to obtain the result.

Still unverified externally: real device camera/GPS permissions, production SMTP, screen readers and manual accessibility, printers, network/power interruption, approved Ubuntu/systemd execution, production MariaDB concurrency, load/capacity for more than 1,000 employees, and an isolated off-host recovery drill. Capacity remains **Not Assessed**.

## Commands used

```text
C:\xampp\php\php.exe artisan test --compact
npx.cmd playwright test --reporter=line
C:\xampp\php\php.exe vendor\bin\pint --dirty --format agent
C:\xampp\php\php.exe .tools\composer.phar validate --strict --no-interaction
C:\xampp\php\php.exe .tools\composer.phar audit --locked --no-interaction --format=json
npm.cmd run build
npm.cmd audit --omit=dev --json
```
