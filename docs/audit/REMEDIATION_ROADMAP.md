# Remediation Roadmap

No remediation has been implemented. Each phase requires explicit authorization.

## Phase 1 — Immediate security and integrity

| Finding | Action | Dependencies | Complexity | Acceptance criteria |
|---|---|---|---|---|
| SEC-001 | Upgrade affected locked packages to compatible patched releases | Dependency-change approval; regression window | Medium | Advisory audit clear for used production packages; full suite and SMTP/link tests pass |
| CRD-001 | Make required annual policies an onboarding precondition | HR policy approval | Medium | Missing policy rolls back creation; configured creation produces exact required credits |
| OPS-003 | Remove temporary local-mode tunnel from any production claim | Domain/hosting decision | Medium | Stable production hostname, production environment, supervised tunnel/origin, secure cookies |

## Phase 2 — High operational risk

| Finding | Action | Dependencies | Complexity | Acceptance criteria |
|---|---|---|---|---|
| OPS-001 | Add reproducible production manifests and process supervision | Hosting decision | High | Cold boot starts all processes; health checks and rollback demonstrated |
| OPS-002 | Implement encrypted off-host backups and restore drills | RPO/RTO and retention approval | High | Monitored backup plus timed full restore of DB/files/key succeeds |
| DB-001 | Correct seeder idempotency | None | Low | Seeder runs twice on SQLite and MariaDB without duplicates/errors |

## Phase 3 — Security hardening and quality

- `SEC-002`: staged CSP reporting/enforcement, HSTS on the stable domain, and evaluated isolation headers.
- `AUTH-001`: implement approved MFA for HR after dependency remediation.
- `QA-001`: provide a dedicated supervised browser-test origin and restore the complete Playwright baseline.
- `PERF-001`: measure the global attendance lock under isolated MariaDB concurrency before redesign.

## Phase 4 — Remaining audit-driven improvements

Complete findings from the remaining RBAC, database, leave, reporting, accessibility, privacy, and performance phases. Do not change Supervisor final-approval authority, camera verification, geofencing, or historical records.

## Production hardening gate

Production approval requires: zero unresolved Critical findings; accepted High-risk exceptions or completed remediation; advisory-free supported dependencies; full PHP/browser regression; backup/restore proof; monitored queues/scheduler/Reverb/tunnel; stable HTTPS domain; isolated load evidence; incident/manual fallback procedures; and HR/IT/privacy approvals.
