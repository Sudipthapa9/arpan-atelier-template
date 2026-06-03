# Operations Runbook

Use this runbook for staging checks, production releases, incident response, and routine maintenance.

## Reproducible Runtime

Docker is the preferred reproducible runtime for staging-like local checks:

```bash
docker compose up --build
php scripts/migrate.php
APP_BASE_URL=http://localhost:8080 php scripts/e2e-test.php
APP_BASE_URL=http://localhost:8080 php scripts/smoke-test.php
```

The Docker image enables Apache rewrite/headers plus PHP `pdo_mysql`, `gd`, `json`, and `fileinfo`.

## Release Checklist

1. Pull the release candidate.
2. Run `php scripts/test.php`.
3. Run `php scripts/migrate.php`.
4. Create a database backup outside the web root:

```powershell
.\scripts\backup-database.ps1
```

5. Deploy to staging.
6. Run:

```bash
APP_BASE_URL=https://staging.example.com php scripts/e2e-test.php
APP_BASE_URL=https://staging.example.com php scripts/smoke-test.php
APP_BASE_URL=https://staging.example.com php scripts/monitor-health.php
```

7. Verify admin MFA, product upload, order status changes, and checkout manually.
8. Promote the same artifact to production.

## Backup And Restore Drill

Run this drill before the first production launch and after any hosting change:

1. Create a backup with `.\scripts\backup-database.ps1`.
2. Copy the backup to a non-production database host.
3. Restore with:

```powershell
.\scripts\restore-database.ps1 -InputFile path\to\backup.sql -Force
```

4. Run:

```bash
php scripts/validate-database.php
php scripts/check-stock-consistency.php
php scripts/test-integration.php
```

5. Record the restore duration, backup file size, checksum status, and any manual fixes.

## Monitoring

Schedule `scripts/monitor-health.php` every minute from the host or an external worker.

Required production environment:

```text
APP_BASE_URL=https://your-domain.example
HEALTH_CHECK_TOKEN=private-token
MFA_SECRET_KEY=private-32-plus-character-key
APP_LOG_DIR=/path/outside/public/logs
APP_SESSION_DIR=/path/outside/public/sessions
ALERT_WEBHOOK_URL=https://alerts.example/webhook
```

Alert on:

- health check failures
- checkout errors in structured logs
- admin login lockouts or repeated admin errors
- 5xx response spikes from hosting logs

## Structured Logs

Application logs are JSON lines with timestamp, level, message, request id, route, method, and sanitized context. Never store logs inside the public document root. Forward logs to the host log service or an external collector before production traffic.

## Rollback

1. Stop new deployments.
2. Re-point traffic to the previous release artifact.
3. Restore the database only if the failed release wrote incompatible data.
4. Run `php scripts/validate-database.php`.
5. Run `APP_BASE_URL=https://your-domain.example php scripts/smoke-test.php`.
6. Record the cause and patch forward before retrying.

## Dependency Updates

Monthly:

1. Check the PHP base image and MariaDB image tags.
2. Check vendored frontend assets in `assets/vendor`.
3. Rebuild Docker with `docker compose build --no-cache`.
4. Run `php scripts/test.php`, `php scripts/test-integration.php`, and staging E2E.
5. Update this repo with the exact versions changed.
