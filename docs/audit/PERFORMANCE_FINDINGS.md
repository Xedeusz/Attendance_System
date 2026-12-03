# Performance and Scalability Findings

## Assessment status

No production-scale capacity claim is supported yet. The current audit did not run load against the public tunnel or operational MySQL database.

## Evidence collected

- Application code uses pagination on major lists, eager loading in many workflow queries, chunking for annual allocations, database-backed queues, and database-backed sessions/cache.
- Attendance writes serialize through a shared HR role row before locking the employee, which strongly protects integrity but may become a write-contention bottleneck during simultaneous company-wide attendance peaks.
- The same MySQL/MariaDB instance currently carries primary data, sessions, cache, and queues, concentrating contention and failure domains.
- Evidence photos and generated documents use synchronous encryption and local disk I/O during request/approval workflows.
- The production build currently produces an application JavaScript bundle around 175 KB and CSS around 126 KB before transfer compression; a 2.34 MB poster asset is present in the build.
- Existing `docs/PERFORMANCE_OPTIMIZATION.md` contains earlier measurements, but those results predate the current dirty multi-branch/leave-allocation state and are not treated as current capacity evidence.

## PERF-001 — Attendance write path has a global serialization lock

- **Severity:** Medium
- **Classification:** Environment-dependent scalability risk; not yet a measured bottleneck
- **Evidence:** `app/Services/AttendanceService.php:32-43` locks the HR role row for every attendance operation before employee locking.
- **Impact:** Morning/afternoon peaks may queue otherwise independent employee submissions behind one database row.
- **Recommendation:** Preserve correctness while designing an isolated synthetic concurrency test on MariaDB. Measure lock wait time and submission throughput before changing the lock strategy.
- **Verification:** Controlled 5/10/25/50-user tests report median/P95/P99 latency, lock waits, errors, duplicates, queue depth, CPU, memory, and disk use.

## Required next measurements

1. Seed a disposable database with 1,200 synthetic employees and non-sensitive images.
2. Run gradual smoke, normal, peak, burst, and endurance profiles away from the public tunnel.
3. Measure reporting query plans, CSV memory, PDF/signature latency, photo normalization, queue drain, Reverb connections, and database connection usage.
4. Verify attendance and leave integrity after every profile.
