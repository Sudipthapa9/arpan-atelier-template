# Arpan Atelier

Arpan Atelier is a PHP and MySQL clothing store built for a refined ivory storefront, simple cart flow, WhatsApp-assisted checkout, and an admin dashboard for products, orders, customers, categories, and contact messages.

## Current Features

- Responsive ivory storefront with home, shop, product detail, cart, checkout, privacy, and terms pages.
- Product catalog with categories, featured products, slugs, images, stock, sizes, and sorting.
- AJAX cart actions for adding, updating, and removing items without a full page refresh.
- Checkout flow that stores customer and order data for admin use.
- Order creation verifies current product price, active status, and stock from the database before writing the order.
- Contact form and newsletter endpoints.
- Admin login, dashboard, product management, category management, order management, customer directory, and contact message management.
- Product image uploads are validated and re-encoded to strip risky metadata.
- Basic production hardening through secure headers, prepared SQL statements, CSRF tokens, session settings, and environment-based database credentials.

## Requirements

- PHP 8.0 or newer
- MySQL 5.7 or newer
- PDO MySQL extension
- GD extension for product image processing
- Apache, Nginx, XAMPP, or PHP's built-in development server

Docker is supported for a reproducible runtime:

```bash
docker compose up --build
```

The app is then available at `http://localhost:8080`.

## Local Setup

1. Create the database:

```sql
CREATE DATABASE clothing_ecommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import the schema:

```bash
mysql -u root -p clothing_ecommerce < database.sql
```

PowerShell users can import with:

```powershell
Get-Content database.sql | C:\xampp\mysql\bin\mysql.exe -u root clothing_ecommerce
```

3. Run migrations after pulling updates:

```bash
php scripts/migrate.php
```

4. Configure database credentials.

The app reads these environment variables when available:

```text
DB_HOST
DB_NAME
DB_USER
DB_PASS
APP_ENV
SITE_URL
APP_TRUSTED_HOSTS
APP_LOG_DIR
APP_SESSION_DIR
HEALTH_CHECK_TOKEN
MFA_SECRET_KEY
WHATSAPP_NUMBER
ALERT_WEBHOOK_URL
ORDER_RESERVATION_TTL_SECONDS
```

For local XAMPP, the defaults in `config/database.php` are usually enough.

5. Start the local server. The preferred document root is `public/`, which blocks source-only files by default:

```bash
php -S localhost:8000 -t public public/index.php
```

6. Open:

```text
http://localhost:8000
```

## Admin

Admin pages live under `/admin`.

The database no longer seeds a default admin account. Create the first owner account from the command line after importing the schema and running migrations:

```bash
php scripts/create-admin.php
```

Use a private password manager and keep admin access limited to trusted team members. Supported roles are:

- `owner`: full admin access.
- `manager`: catalog, orders, customers, messages, and own account.
- `support`: orders, customers, messages, and own account.
- `viewer`: dashboard, customers, and own account.

After the MFA migration is applied, each admin is required to enroll a TOTP authenticator before using the dashboard.

## Important Files

```text
index.php                  Storefront home page
products.php               Product listing page
product-detail.php         Product detail page
cart.php                   Cart page
checkout.php               Checkout page
privacy.php                Privacy policy page
terms.php                  Terms page
config/database.php        Storefront database connection
admin/config/db.php        Admin bridge to shared database config
includes/bootstrap.php     Shared public bootstrap
includes/functions.php     Shared storefront helpers
includes/page-meta.php     Page metadata and URL helpers
includes/header.php        Storefront header, metadata, and navigation
includes/footer.php        Storefront footer
ajax/                      AJAX handlers
admin/                     Admin dashboard
assets/css/accessibility.css Accessibility and motion helpers
assets/css/style.css       Storefront component styles
assets/js/                 Storefront scripts
database.sql               Database schema and seed data
```

## Deployment Notes

Before production launch:

- Set `APP_ENV=production`.
- Point the hosting document root at `public/` when possible.
- Use environment variables for database credentials.
- Set `HEALTH_CHECK_TOKEN` for detailed health checks.
- Set `MFA_SECRET_KEY` to a private value of at least 32 characters before any production MFA enrollment.
- Set `WHATSAPP_NUMBER` to the store WhatsApp number in international format, for example `9779800000000`.
- Set `APP_TRUSTED_HOSTS` to the production domain and approved aliases.
- Set `ORDER_RESERVATION_TTL_SECONDS` and schedule `php scripts/expire-pending-orders.php`.
- On Prabhu Host/cPanel, use `config/local.php` from `config/local.example.php` if environment variables are not available.
- Disable PHP display errors.
- Force HTTPS at the server or hosting level.
- Keep logs, backups, `.env` files, and local database dumps outside the public web root.
- Create the first admin with `php scripts/create-admin.php`; never add default admin credentials to SQL seed files.
- Confirm `uploads/` cannot execute PHP files.
- Test cart, checkout, admin login, product upload, order view, contact form, and mobile layouts.
- Run `php scripts/migrate.php` after deployment and before testing live flows.
- Run `php scripts/test.php` and confirm the secret scan passes before pushing or deploying.
- Run `php scripts/ops-drill.php` before launch or a production update.
- Run `php scripts/check-stock-consistency.php` after imports or bulk catalog updates.
- Back up the database before every deployment.
- Run database validation after every restore or bulk import.
- Optimize product images before launch or after bulk imports:

```powershell
.\scripts\optimize-product-images.ps1
php scripts/update-product-image-extensions.php
```

See [DEPLOYMENT_CHECKLIST.md](DEPLOYMENT_CHECKLIST.md) and [SECURITY.md](SECURITY.md) before going live.
For the exact launch flow, use [docs/LAUNCH_RUNBOOK.md](docs/LAUNCH_RUNBOOK.md).
For Prabhu Host/cPanel deployment, use [docs/PRABHU_HOST_DEPLOYMENT.md](docs/PRABHU_HOST_DEPLOYMENT.md).
For recurring operations, monitoring, restore drills, and rollback, use [docs/OPERATIONS_RUNBOOK.md](docs/OPERATIONS_RUNBOOK.md).
For the current readiness snapshot, see [docs/FINAL_AUDIT.md](docs/FINAL_AUDIT.md).

## Maintenance Scripts

```bash
php scripts/test.php
php scripts/test-integration.php
php scripts/lint-php.php
php scripts/migrate.php
php scripts/check-stock-consistency.php
php scripts/check-stock-consistency.php --fix
php scripts/sync-product-stock.php
php scripts/backfill-product-image-metadata.php
php scripts/validate-database.php
php scripts/privacy-retention.php --dry-run
php scripts/ops-drill.php
php scripts/prabhu-host-preflight.php
php scripts/launch-report.php
php scripts/monitor-health.php
```

Smoke test a running local or staging site:

```bash
php scripts/smoke-test.php
APP_BASE_URL=https://example.com php scripts/smoke-test.php
APP_BASE_URL=http://localhost:8000 php scripts/e2e-test.php
```

GitHub Actions runs `php scripts/test.php` on pushes and pull requests.

Windows/XAMPP backups:

```powershell
.\scripts\backup-database.ps1
.\scripts\restore-database.ps1 -InputFile ..\arpan-atelier-backups\clothing_ecommerce-YYYYMMDD-HHMMSS.sql
```

Backups default to `..\arpan-atelier-backups`, outside the project web root. You can override this with `BACKUP_DIR` or the `-OutputDir` argument.

Structured JSON application logs are written to `APP_LOG_DIR` and mirrored through PHP error logging with a request id. Keep that directory outside the public web root and connect it to your hosting log/alerting system.

Static assets use file modification time query strings and 30-day cache headers. Build a manual upload package without local/private files:

```powershell
.\scripts\build-release.ps1
```

## Security

This project uses PDO prepared statements, output escaping helpers, CSRF protection on key forms, strict admin login throttling, activity logging, CSP/security headers, re-encoded image uploads, and production-aware database configuration. It is still a small custom PHP app, so review hosting, credentials, admin access, backups, and logs carefully before launch.

Do not commit real production credentials, customer exports, payment keys, or private server logs.
