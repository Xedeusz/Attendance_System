# System Inventory

## Verified stack

| Layer | Verified implementation |
|---|---|
| Runtime | PHP 8.5.12; Laravel 13.42.0 |
| Authentication | Laravel Fortify 1.42.0, session guard, invitation activation, optional password recovery |
| Database | MySQL/MariaDB locally; SQLite in-memory for PHPUnit |
| Frontend | Blade, Tailwind CSS 4, Alpine.js 3, Vite 8 |
| Realtime | Laravel Reverb 1.13.0, Echo, Pusher protocol, polling fallback |
| Queues/scheduling | Database queues, separate mail queue, Laravel Scheduler |
| Mapping | Leaflet 1.9.4, OpenStreetMap tiles, optional Photon geocoding |
| Documents | Encrypted private leave files, generated PDFs, Supervisor signatures, QR verification |
| Attendance evidence | Browser camera/geolocation, server-side geofence validation, encrypted private photos |
| Email | Private local mail in the current environment; Gmail SMTP implementation exists but is not currently configured |

## Module inventory

| Module | Roles | Primary implementation | Data dependencies | Status / coverage evidence |
|---|---|---|---|---|
| Authentication and activation | Visitor, all roles | Fortify provider, `ActivationController`, `InvitationService` | users, invitations, sessions, reset tokens | Implemented; feature-tested; no MFA |
| Employee administration | HR | HR employee controller, `EmployeeService` | users, employees, departments, assignments | Implemented; initial credits depend silently on policy availability |
| Branches/departments | HR | resource controllers, geocoding service | branches, departments, assignments | Implemented; feature/browser tests exist |
| Supervisor administration | HR | `SupervisorController`, `SupervisorService` | users, departments, supervisor assignments | Implemented; authorization tests exist |
| Attendance capture | Employee | `EmployeeAttendanceController`, `AttendanceService` | captures, records, events, photos | Implemented; idempotency/concurrency/security tests exist |
| Multi-branch geofencing | Employee, HR views | `BranchGeofenceService`, geofencing service | active branch coordinates/radii | In-progress uncommitted implementation; focused tests exist |
| Attendance monitoring/review | HR | HR attendance/review controllers | records, events, reviews, evidence | Implemented; feature tests exist |
| Attendance corrections | Employee, HR | correction controller/service/policy | correction requests, records | Implemented; tests exist |
| Schedules/holidays | HR; employees view calendar | work schedule/holiday controllers and services | schedules, exceptions, holidays | Implemented; tests exist |
| Attendance reports/CSV | HR | reporting controller/services | records, computations, policies | Implemented; unit/feature/browser tests exist; browser baseline currently blocked |
| Leave applications | Employee | `LeaveController`, `LeaveService` | leave requests, documents, balances | Implemented; feature tests exist |
| Final leave decision | Assigned Supervisor | leave routes/services/policies | assignments, reviews, signatures, balances | Implemented; Supervisor is final approver |
| Leave credit management | HR | `LeaveBalanceService`, HR credit controller, commands | policies, entitlements, balances, ledger | Implemented; policy absence permits incomplete employee creation |
| Special leave eligibility | Employee, HR | eligibility controllers/services/policy | requests, documents, activities, entitlements | In-progress uncommitted refinements; focused tests exist |
| Official PDF/signature/QR | Employee, HR, authorized Supervisor | document/signature/verification services | approval documents, signatures, leave requests | Implemented; tests and documentation exist |
| Notifications/realtime | All roles with scoped content | database notifications, dropdown, workspace sync, Reverb | notifications, workspace revisions | Implemented; tests exist |
| Privacy notices | HR publisher, all users acknowledge | privacy controllers/middleware | notices, acknowledgements | Implemented; tests exist |
| Audit history | HR | audit controller/service | audit logs | Implemented; values are filtered by service conventions |
| Local mail inbox | HR with recent password confirmation; local only | `LocalMailController`, private transport | encrypted local mail messages | Implemented for development only |

## Route and source inventory

- 182 non-vendor routes: 100 with HR middleware, 17 Supervisor-prefixed, 37 Employee-prefixed, and 5 unauthenticated application routes.
- 36 controllers, 38 models, 37 services, 18 Form Requests, 5 middleware classes, 5 policies, 2 jobs, 1 listener, and 9 commands.
- 21 migrations, 27 factories, 14 seeders, 123 Blade templates, 16 JavaScript modules, 49 PHP tests, and 22 browser-test files.

## Missing production artifacts

No Dockerfile, Railway manifest, Nginx virtual host, Supervisor/systemd unit, Cloudflare named-tunnel configuration, CI workflow, health-check definition, backup job, restore automation, or infrastructure-as-code manifest was found in the repository.
