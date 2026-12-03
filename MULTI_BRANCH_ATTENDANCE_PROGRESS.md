# Multi-Branch Attendance & Cross-Branch Time In / Time Out

Status: implemented and passing automated tests. Browser/device verification is still manual.

## What changed

An employee may now Time In and Time Out at **any active, attendance-enabled branch** whose configured
geofence contains the device location. Time In and Time Out are validated independently, may occur at
different branches, and always stay in the same logical attendance session.

- The employee's **assigned branch** (`employee_branch_assignments`) is never modified by attendance.
- The assigned branch still drives the working schedule, holidays, lateness and undertime policy
  (`attendance_records.branch_id` keeps that meaning).
- Each action records its own validated branch in `attendance_events.branch_id` /
  `attendance_events.branch_snapshot`, and the accepted branches are projected onto
  `attendance_records.time_in_branch_id` / `time_out_branch_id`.
- Maternity/Paternity handling, corrections, approvals, photo evidence and reports are untouched.

## Completed tasks

1. Audited the existing capture → preview → submit workflow and removed the assigned-branch-only
   geofence evaluation.
2. Added `BranchGeofenceService` (centralized detection) over every branch that is active, has
   coordinates and a positive geofence radius.
3. Rewired `AttendanceService` start/preview/submit to detect the branch server-side from the reported
   coordinates; the client cannot select an arbitrary branch.
4. Added a capture-time geofence configuration hash so a branch/geofence change forces a fresh capture
   (preserves the existing conflict behaviour).
5. Persisted per-action branches and exposed them on the record (`cross_branch` accessor), HR
   monitoring table, attendance details, shared map, reports and CSV.
6. Employee UI: detected branch name, distance, radius, accuracy, nearest-branch hint when outside all
   geofences, and a selector limited to server-validated matching branches when geofences overlap.
7. Map: draws the recorded geofence circle for the Time In branch and, when different, the Time Out
   branch, with labelled markers; a single map per record.
8. Added `location_branch_id` filters (HR monitoring and reports) that match either attendance branch
   without double counting; the existing `branch_id` filter keeps its assigned-branch meaning.
9. Tests for same-branch, cross-branch (both directions), outside-all-geofences, inactive branch,
   tampered branch id, overlapping geofences, duplicate prevention, branch deactivation mid-session,
   HR monitoring/reports/CSV and the shared map.

## Database migration

`database/migrations/2026_11_27_000000_add_multi_branch_attendance_support.php`

- `attendance_records.time_in_branch_id` (nullable FK → `branches`, restrict on delete)
- `attendance_records.time_out_branch_id` (nullable FK → `branches`, restrict on delete)
- `attendance_capture_sessions.geofence_hash` (nullable, capture configuration snapshot)
- Backfill: existing records copy the branch of their first non-rejected `time_in` / `time_out` event.

Historical rows with no event branch stay `NULL` and display "Not recorded"; current branch
configuration is never substituted for historical evidence.

Applied with `php artisan migrate` on the local XAMPP database.

## Geofence matching logic

`App\Services\BranchGeofenceService`

- `eligible()`: `status = active`, non-null latitude/longitude, `geofence_radius_meters > 0`.
- `snapshot(Branch)`: branch id/code/name, coordinates, radius, accuracy limit, max location age and
  policy version — stored with every event as the validation snapshot.
- `detect(location, nowMs, requestedBranchId)`: evaluates the Haversine distance for every eligible
  branch, discards location-level failures (missing/invalid/stale/insufficient accuracy), keeps
  branches whose `distance + accuracy <= radius`, sorts by distance then branch id, and returns:
  - `status`, `validated`, `distance`
  - `branch` (selected branch snapshot)
  - `matches` (only validated branches, nearest first)
  - `nearest` (nearest branch even when outside, for the rejection message)
- Selection policy: the nearest validated branch unless the employee explicitly picks another
  **validated** branch. A requested branch that is not currently validated returns
  `branch_not_verified` and is never saved.
- The same calculation runs again inside the submit transaction; a client-submitted `branch_id` is
  only accepted if the server's own detection includes it.

## Validation rules

- Submission `branch_id` is optional, integer and must exist; it is re-validated against the geofence
  matches (never trusted as proof of presence).
- Time In: no open session, active primary assignment, live photo, fresh/accurate location.
- Time Out: an open session with an accepted Time In is required; the branch may differ.
- Duplicate Time In / Time Out, expired captures, concurrent tabs, replay protection and sequence
  checks are unchanged.
- A capture is rejected with HTTP 409 when the assignment or any eligible branch geofence changed
  while the capture was open (the employee restarts with a fresh reading).

## Test results

- `tests/Feature/MultiBranchAttendanceTest.php` — 10 passed (143 assertions).
- Attendance regression batch (`AttendanceWorkflow`, `AttendanceLocationMap`, `AttendanceSecurity`,
  `AttendanceReview`, `AttendanceRetention`, `AttendanceAvatar`, `AttendanceSubmissionRecovery`,
  `AttendanceReport`, `BranchGeofenceConfiguration`, `BranchDepartment`, `PhaseFiveWorkflow`,
  `SupervisorAuthorization`, `EmployeeLeaveAllocation`, plus the new suite) — 156 passed
  (1494 assertions).
- `tests/Feature/AttendancePolicyTest.php` — 23 passed (200 assertions).
- `node --test tests/Browser/attendance-location.test.js` — 13 passed.
- `vendor/bin/pint --format agent` on all modified PHP files — passed.
- `npm run build` — passed.

Run locally with `PHP_INI_SCAN_DIR=scripts/php php artisan test --compact <paths>` (the GD extension
used by the PDF suite requires that scan directory on this machine).

## Known issues / limitations

- Browser geolocation is client-reported and can be spoofed. Server-side geofence checks and photo
  evidence raise the cost of abuse but do not prove physical presence.
- The Playwright specs in `tests/Browser` were not executed in this change; the JS unit test and
  server-rendered views were exercised.
- Attendance eligibility still requires an **active primary assignment** (an existing administrative
  rule, covered by `AttendanceSecurityTest`). An employee whose assigned branch is deactivated must
  contact HR even though the attendance location branch may be another active branch.
- When geofences overlap the nearest branch is suggested; employees may choose another branch only
  from the server-validated matches. The chosen branch is stored, no travel distance/time is inferred.
- Historical records created before this change without an `attendance_events` branch keep `NULL`
  branch columns and read "Not recorded"; nothing is guessed from the current branch setup.

## Remaining work (optional)

- Manually verify camera + GPS on a real phone at two branches (Lipa → San Jose scenario).
- Run the Playwright attendance specs against the local XAMPP instance.
- Consider a per-branch "attendance enabled" flag if HR later needs branches that exist but must not
  accept attendance; today eligibility is `active` + valid coordinates + positive radius.
