# Business Logic Findings

## CRD-001 — Employee creation can commit without required annual leave credits

- **Severity:** High
- **Classification:** Confirmed defect against the stated employee-onboarding requirement
- **Affected module:** Employee creation and leave credit initialization
- **Current implementation:** `EmployeeService::save()` calls `allocateAnnual()` for a new active employee, but `allocateAnnual()` returns zero allocations when no effective annual policies exist. Employee creation still commits successfully. A test explicitly expects this incomplete outcome.
- **Expected behavior:** Creation of an eligible active employee must either initialize Vacation 15, Sick 15, and Birthday 1 credits under an effective policy or fail with a clear configuration error so HR cannot create an incomplete account.
- **Root cause:** Policy availability is treated as optional rather than a required onboarding precondition.
- **Evidence:** `app/Services/EmployeeService.php:69-78`; `app/Services/LeaveBalanceService.php:214-279`; `tests/Feature/EmployeeLeaveAllocationTest.php:61-77`.
- **Reproduction:** With no leave types/policies, submit a valid HR employee creation request; the employee persists with zero balances, entitlements, and ledger transactions.
- **Business impact:** The new employee cannot submit ordinary balance-affecting leave and HR may not notice the missing setup.
- **Security impact:** None direct; it is a high-integrity HR workflow defect.
- **Remediation:** Validate the required effective annual-policy set before committing a new active employee. Return a clear configuration error and audit it. Keep inactive employee behavior and event-based maternity/paternity exclusions unchanged.
- **Complexity:** Medium
- **Verification:** A feature test proves employee creation rolls back when required policies are missing; configured creation yields exactly three idempotent entitlements and ledger credits.
- **Confidence:** High

## DB-001 — Leave policy seeding is not idempotent

- **Severity:** Medium
- **Classification:** Confirmed defect
- **Affected module:** Database provisioning and leave policy configuration
- **Current implementation:** The seeder uses `updateOrCreate()` with the string `2026-01-01`, while the stored `effective_from` is a datetime. A second `DatabaseSeeder` run does not match the first row and violates the unique `(leave_type_id, effective_from)` constraint.
- **Expected behavior:** Re-running supported seeders must not fail or duplicate policy records.
- **Evidence:** `database/seeders/LeaveCreditPolicySeeder.php:42-60`; unique constraint in `database/migrations/2026_11_26_004806_create_leave_credit_management_tables.php:29`; failing test `tests/Feature/Phase3AuthorizationTest.php:19-24`.
- **Reproduction:** Run the test `test_three_approved_roles_are_seeded_idempotently` or call `DatabaseSeeder` twice on a fresh test database.
- **Business impact:** Repeat provisioning or recovery automation can fail mid-run and leave operators uncertain about configuration state.
- **Remediation:** Normalize the lookup value to the exact stored date/datetime representation or use a deterministic key and add focused SQLite and MariaDB tests.
- **Complexity:** Low
- **Verification:** The seeder runs twice without exception and leaves one policy per type/effective date.
- **Confidence:** High

## Verified workflow strengths

- Annual allocation excludes event-based maternity and paternity types and uses unique idempotency keys.
- Leave reservations and final deductions lock balances and use unique ledger idempotency keys.
- Attendance capture prevents duplicate open sessions, uses authoritative server timestamps, separates Time In/Out evidence, and supports separate event branch attribution without changing the assigned branch.
- Failed attendance transactions discard staged files; repeated identical submissions return the original event while conflicting replays are rejected.
- Supervisor final approval is represented in policy/service tests; no HR final approval route was observed.

## Still under review

Complete end-to-end verification remains for annual renewal, approved-leave reversal, event eligibility variants, schedule/holiday chargeable-day calculations, report parity, corrections, PDF/signature versioning, and QR authorization.
