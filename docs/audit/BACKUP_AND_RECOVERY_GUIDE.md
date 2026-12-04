# Backup and Recovery Guide

## Scope and status

The repository now contains encrypted backup and isolated restore tooling, but no company off-host repository, RPO, RTO, or production recovery host has been approved. Therefore OPS-002 is implemented at the artifact level and remains verification-pending until an authorized end-to-end restore drill succeeds.

The recoverable set includes:

- A transaction-consistent MySQL dump with routines, triggers, and events.
- `storage/app/private`, including attendance photos and confidential leave evidence.
- The production `.env`, including the `APP_KEY`, encrypted inside the restic repository.
- A manifest with UTC creation time, database name, active release, and PHP version.

Application source and lockfiles must also be preserved in the approved source-control/release system. Tunnel credentials, restic credentials, and MySQL backup credentials are stored separately from the backup set.

## Security model

- Restic encrypts and authenticates repository contents before they leave the host.
- `/etc/limcoma-attendance/backup.env`, `mysql-backup.cnf`, and the restic password file must be root-owned/readable only by the dedicated backup service as required.
- The application service account must not receive off-host repository credentials.
- The backup repository must be off-host and access-controlled. A second folder on the same SSD is not a backup.
- Repository retention and immutability/object-lock settings require company approval.
- Never print or paste the `.env`, `APP_KEY`, database password, restic password, tunnel credential, employee photos, or leave documents into tickets or reports.

## Configuration

1. Copy `deploy/backup/backup.env.example` to `/etc/limcoma-attendance/backup.env`.
2. Copy `deploy/backup/mysql-backup.cnf.example` to `/etc/limcoma-attendance/mysql-backup.cnf` and enter a read/backup-only MySQL account.
3. Create `/etc/limcoma-attendance/restic-password` with a generated high-entropy secret.
4. Set the approved off-host `RESTIC_REPOSITORY` and retention values.
5. Apply the minimum file permissions required by `attendance-backup`; verify the application user cannot read repository credentials.
6. Initialize the repository once with `restic init` under the backup service identity.

## Dry run

Run before enabling the timer:

```bash
sudo -u attendance-backup /bin/bash -c \
  'set -a; source /etc/limcoma-attendance/backup.env; exec /srv/limcoma-attendance/current/deploy/scripts/backup.sh --dry-run'
```

The protected environment file must be administrator-controlled shell assignment syntax. The dry run creates and removes a local database dump, asks restic to plan the encrypted upload, and does not create a snapshot or enforce retention.

## Scheduled backup

After a successful reviewed dry run:

```bash
sudo systemctl enable --now limcoma-attendance-backup.timer
sudo systemctl start limcoma-attendance-backup.service
sudo systemctl status limcoma-attendance-backup.service
sudo -u attendance-backup restic snapshots --tag limcoma-attendance
```

The real job applies reviewed daily/weekly/monthly retention and runs `restic check`. Alert on any non-zero service result, missing expected snapshot, repository check failure, storage exhaustion, or an unexpectedly small database/private-file set.

## Isolated restore drill

Never restore over the active application. Prepare a separate host or isolated staging directory and a separate empty database name. Then:

```bash
export RESTORE_CONFIRMATION=ISOLATED_RESTORE
export RESTORE_DB_NAME=limcoma_attendance_restore
export RESTORE_MYSQL_DEFAULTS_FILE=/etc/limcoma-attendance/mysql-restore.cnf
export BACKUP_DB_NAME=limcoma_attendance

sudo --preserve-env=RESTORE_CONFIRMATION,RESTORE_DB_NAME,RESTORE_MYSQL_DEFAULTS_FILE,BACKUP_DB_NAME \
  -u attendance-backup /bin/bash -c \
  'set -a; source /etc/limcoma-attendance/backup.env; exec "$0" "$@"' \
  /srv/limcoma-attendance/current/deploy/scripts/restore.sh \
  SNAPSHOT_ID /var/lib/limcoma-attendance-restore/2026-12-04 --import-db
```

The restore script accepts only a child path beneath the configured `RESTORE_ROOT` (default `/var/lib/limcoma-attendance-restore`) after canonical path resolution. It also refuses symbolic-link and non-empty targets, unsafe database names, and the source database name. Without `--import-db`, it restores files only.

## Recovery verification checklist

Record evidence for every drill:

1. Snapshot ID, source host, UTC start/end, operator, and approved ticket.
2. Restic integrity result and restored file counts/bytes by private evidence category.
3. MySQL import success, migration status, table counts, constraints, and orphan/duplicate checks using sanitized totals only.
4. Correct restored `APP_KEY` by decrypting controlled synthetic attendance and leave fixtures—not real records in a report.
5. Application boot, `/up`, login, queue, scheduler, Reverb, and mail test results.
6. Synthetic employee onboarding and 15/15/1 annual allocations.
7. Synthetic cross-branch Time In/Out with both photographs and branch attributions.
8. Synthetic ordinary leave reservation/approval/single debit, special leave verification, PDF, signature, and QR verification.
9. Attendance correction and exhausted-credit rejection.
10. Measured recovery time and achieved recovery point compared with approved RTO/RPO.

Destroy or securely expire the isolated recovery environment after evidence is recorded, according to the approved retention policy.

## Recovery decision authority

An actual failover to OJTPC1 or another host requires designated incident authority. Confirm the primary is fenced or read-only before cutover to prevent split-brain writes. Update DNS/tunnel routing only through the approved administrator, validate the restored system, and preserve the failed host for incident analysis.

## Required company approvals

- Target RPO and RTO.
- Backup frequency and retention.
- Off-host provider/location, encryption-key custody, and immutability.
- Named backup monitor, restore operator, and incident commander.
- Recovery drill frequency and evidence retention.
- Privacy/legal handling of photos, GPS data, signatures, and supporting documents.
