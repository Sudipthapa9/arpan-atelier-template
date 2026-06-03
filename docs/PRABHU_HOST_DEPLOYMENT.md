# Prabhu Host Deployment Guide

This project can run on Prabhu Host shared/cPanel hosting when PHP, MySQL/MariaDB, SSL, and cron jobs are configured correctly.

## Recommended cPanel Layout

Keep source files outside `public_html`:

```text
/home/CPANEL_USER/arpan-atelier-app/      full project files
/home/CPANEL_USER/public_html/            contents of arpan-atelier-app/public
/home/CPANEL_USER/arpan-atelier-var/      logs and sessions
```

In cPanel, set the domain document root to the project's `public` folder when possible. If Prabhu Host support must do this, ask them to point the domain document root to:

```text
/home/CPANEL_USER/arpan-atelier-app/public
```

## Private Config

Create this file on the host and never commit it:

```text
/home/CPANEL_USER/arpan-atelier-app/config/local.php
```

Use [config/local.example.php](../config/local.example.php) as the template.

Required production values:

```text
APP_ENV=production
SITE_URL=https://your-domain.com
APP_TRUSTED_HOSTS=your-domain.com,www.your-domain.com
DB_HOST=localhost
DB_NAME=...
DB_USER=...
DB_PASS=...
HEALTH_CHECK_TOKEN=...
MFA_SECRET_KEY=at-least-32-private-characters
WHATSAPP_NUMBER=9779800000000
APP_LOG_DIR=/home/CPANEL_USER/arpan-atelier-var/logs
APP_SESSION_DIR=/home/CPANEL_USER/arpan-atelier-var/sessions
ORDER_RESERVATION_TTL_SECONDS=86400
```

## Deploy Steps

1. Upload the project outside `public_html`.
2. Create the private `config/local.php`.
3. Import `database.sql` in cPanel phpMyAdmin or MySQL.
4. Run migrations:

```bash
php scripts/migrate.php
```

5. Run host preflight:

```bash
php scripts/prabhu-host-preflight.php
```

6. Create the first admin:

```bash
php scripts/create-admin.php
```

7. Run launch checks:

```bash
php scripts/production-check.php
APP_BASE_URL=https://your-domain.com php scripts/smoke-test.php
APP_BASE_URL=https://your-domain.com php scripts/e2e-test.php
APP_BASE_URL=https://your-domain.com php scripts/launch-report.php
```

## cPanel Cron Jobs

Add these from cPanel Cron Jobs:

```bash
*/30 * * * * /usr/local/bin/php /home/CPANEL_USER/arpan-atelier-app/scripts/expire-pending-orders.php
* * * * * /usr/local/bin/php /home/CPANEL_USER/arpan-atelier-app/scripts/monitor-health.php
0 2 1 * * /usr/local/bin/php /home/CPANEL_USER/arpan-atelier-app/scripts/privacy-retention.php --dry-run
```

Adjust the PHP binary path if Prabhu Host shows a different path in cPanel Terminal.

## Full GO Rule

This project is full GO on Prabhu Host only after:

- `php scripts/prabhu-host-preflight.php` passes on the host.
- SSL is active and the domain loads over HTTPS.
- Product image upload works in admin.
- Existing products have images assigned and `/uploads/products/...` files load over HTTPS.
- One live checkout creates an order and redirects to WhatsApp.
- Admin MFA enrollment works.
- Cron jobs are installed.
- A database backup and restore drill has been completed.
