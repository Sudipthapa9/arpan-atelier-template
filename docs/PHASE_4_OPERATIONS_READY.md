# Phase 4 Operations Readiness

Status: complete locally.

Phase 4 focused on repeatable operational gates for a 20,000 to 30,000 user production launch.

## Completed

- Added `scripts/ops-drill.php` for non-browser launch readiness checks.
- Operations drill verifies production static checks, database validation, stock consistency, pending order expiry dry-run, and privacy retention dry-run.
- Launch report now includes privacy retention dry-run coverage.
- Production readiness checks now enforce the Phase 3 accessibility fixes and Phase 4 operations drill.

## Required Production Scheduling

- Run `php scripts/expire-pending-orders.php` every 15 to 30 minutes.
- Run `php scripts/privacy-retention.php --dry-run` monthly before applying retention cleanup.
- Run `php scripts/monitor-health.php` every minute or configure an external monitor against `/health.php`.
- Take and verify a database backup before each production deployment.

## Go/No-Go Gate

Production is GO only after the full local verification chain passes and the real production host has:

- HTTPS `SITE_URL`
- `APP_TRUSTED_HOSTS`
- `HEALTH_CHECK_TOKEN`
- `MFA_SECRET_KEY`
- off-web-root logs, sessions, and backups
- scheduled expiry, privacy, backup, and health jobs
