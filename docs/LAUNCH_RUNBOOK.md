# Arpan Atelier Launch Runbook

Use this before staging, production deploys, and post-deploy checks.

## Before Deploy

1. Confirm MySQL is running and the local/staging database is current.
2. Run migrations:

```bash
php scripts/migrate.php
```

3. Run the full launch report:

```bash
APP_BASE_URL=https://your-domain.example php scripts/launch-report.php
```

On local Windows/XAMPP, use:

```powershell
$env:APP_BASE_URL='http://[::1]:8000'
php scripts/launch-report.php
```

4. Create a fresh backup outside the project directory:

```powershell
.\scripts\backup-database.ps1
```

## Production Environment

Set these on the host, not in committed files:

```text
APP_ENV=production
SITE_URL=https://your-domain.example
DB_HOST=...
DB_NAME=...
DB_USER=...
DB_PASS=...
BACKUP_DIR=...
APP_LOG_DIR=...
HEALTH_CHECK_TOKEN=...
MFA_SECRET_KEY=...
WHATSAPP_NUMBER=...
ALERT_WEBHOOK_URL=...
```

On Prabhu Host/cPanel, use `config/local.php` from `config/local.example.php` if the control panel does not expose environment variables.

Required PHP extensions:

```text
pdo
pdo_mysql
json
fileinfo
gd
```

## After Deploy

1. Open `/health.php` and confirm `status` is `ok`.
2. Run smoke tests against the live domain:

```bash
APP_BASE_URL=https://your-domain.example php scripts/smoke-test.php
```

3. Run the E2E and monitor checks:

```bash
APP_BASE_URL=https://your-domain.example php scripts/e2e-test.php
APP_BASE_URL=https://your-domain.example php scripts/monitor-health.php
php scripts/prabhu-host-preflight.php
```

4. Test manually:

- Home page loads and hero fits first viewport.
- Shop page opens and product cards load images.
- Product detail page can add an item to bag.
- Cart quantity update/remove works.
- Checkout creates a WhatsApp order.
- Admin login works.
- Admin product image upload works.

## If Something Breaks

1. Put the site behind maintenance mode at the host if available.
2. Restore the last known good database backup only after confirming the target database name.
3. Run:

```bash
php scripts/validate-database.php
php scripts/check-stock-consistency.php
```

4. If stock mismatches are found and verified, run:

```bash
php scripts/check-stock-consistency.php --fix
```

5. Follow the rollback process in `docs/OPERATIONS_RUNBOOK.md` and record the incident notes before retrying.
