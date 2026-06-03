# Arpan Atelier Deployment Checklist

Use this checklist before connecting the store to a real domain, real customers, or live order handling.

## Server

- [ ] Use HTTPS and force HTTPS at the hosting/server level.
- [ ] Point the domain to the public project root only.
- [ ] Disable directory listing.
- [ ] Keep PHP `display_errors` off in production.
- [ ] Write server and PHP logs outside the public web root.
- [ ] Set `APP_LOG_DIR` outside the public web root and confirm JSON logs are written.
- [ ] On Prabhu Host/cPanel, keep the full app outside `public_html` and point the domain document root to `public/` when possible.
- [ ] Configure an external uptime monitor or scheduled `php scripts/monitor-health.php`.
- [ ] Confirm `uploads/` cannot execute PHP, HTML, or script files.
- [ ] Confirm `.htaccess` rules are supported, or recreate the same rules in Nginx/hosting config.

## Environment

- [ ] Set `APP_ENV=production`.
- [ ] Set `SITE_URL` to the final HTTPS domain, for example `https://example.com`.
- [ ] Set production database credentials with environment variables:
  - `DB_HOST`
  - `DB_NAME`
  - `DB_USER`
  - `DB_PASS`
- [ ] Set `HEALTH_CHECK_TOKEN` for detailed private health checks.
- [ ] Set `MFA_SECRET_KEY` to a private value of at least 32 characters.
- [ ] Set `WHATSAPP_NUMBER` and test the generated checkout redirect.
- [ ] Set `ALERT_WEBHOOK_URL` if using webhook-based operational alerts.
- [ ] Set `APP_TRUSTED_HOSTS` to the production domain and approved aliases.
- [ ] Set `ORDER_RESERVATION_TTL_SECONDS` for abandoned WhatsApp order expiry.
- [ ] If using cPanel local config, create `config/local.php` from `config/local.example.php` and keep it off Git.
- [ ] Do not commit or deploy `.env`, `.log`, `.bak`, `.old`, exported customer data, or local backup files.
- [ ] Do not leave production database credentials inside PHP files.

## Database

- [ ] Import `database.sql` into a fresh production database.
- [ ] Run `php scripts/migrate.php`.
- [ ] Confirm `database/migrations/202606020001_phase5_mfa_secret_encryption.sql` has run before admin MFA enrollment.
- [ ] Create the first admin with `php scripts/create-admin.php`.
- [ ] Confirm every admin user has the lowest practical role.
- [ ] Replace demo catalog data with real launch products, images, prices, and stock.
- [ ] Confirm there are no demo orders or demo customer records before launch.
- [ ] Create a database user with only the permissions the app needs.
- [ ] Take a full database backup before every production update.
- [ ] Complete a restore drill on a non-production database and record restore duration.
- [ ] Run `php scripts/check-stock-consistency.php` after catalog imports.
- [ ] Run `php scripts/validate-database.php` after restores, imports, and migrations.
- [ ] Run `php scripts/privacy-retention.php --dry-run` monthly and review what would be redacted.
- [ ] Run `php scripts/expire-pending-orders.php --dry-run`, then schedule `php scripts/expire-pending-orders.php` every 15-30 minutes.

## Admin

- [ ] Use a strong admin password.
- [ ] Confirm disabled admin accounts cannot access the dashboard with an old session.
- [ ] Keep `/admin` private and avoid sharing the admin URL publicly.
- [ ] Test admin login, logout, product add/edit, category management, image upload, order view, and contact messages.
- [ ] Review admin activity after launch for unexpected access.

## Storefront

- [ ] Test home, shop, product detail, cart, checkout, privacy, and terms pages.
- [ ] Run `php scripts/test.php`.
- [ ] Run `php scripts/test-integration.php`.
- [ ] Run `php scripts/ops-drill.php`.
- [ ] On Prabhu Host, run `php scripts/prabhu-host-preflight.php`.
- [ ] Run `php scripts/launch-report.php` against staging.
- [ ] Run `php scripts/smoke-test.php` against the running staging site.
- [ ] Run `APP_BASE_URL=https://staging-domain php scripts/e2e-test.php` against staging.
- [ ] Test mobile, tablet, and desktop layouts.
- [ ] Test cart add, update, remove, and checkout flows.
- [ ] Verify product images load and are optimized.
- [ ] Verify stock and size values are correct.
- [ ] Verify WhatsApp/order confirmation text and contact email are correct.
- [ ] Confirm product cards and product detail pages load real product images, not only the logo fallback.

## SEO & Accessibility

- [ ] Set `SITE_URL` to the real production domain before launch.
- [ ] Open `/sitemap.php` and confirm product/category URLs are listed.
- [ ] Update `robots.txt` sitemap URL to the final production domain if the host requires absolute sitemap URLs.
- [ ] Check every public page has a useful title, meta description, and one clear `h1`.
- [ ] Test keyboard navigation from the skip link through nav, product cards, forms, cart, and checkout.
- [ ] Confirm visible focus states are easy to see on ivory backgrounds.
- [ ] Run Lighthouse or PageSpeed on home, shop, product detail, cart, and checkout.

## Final Security Check

- [ ] Run the built-in local checks before pushing:

```bash
php scripts/test.php
php scripts/launch-report.php
```

- [ ] Confirm no production credentials are present in `README.md`, PHP files, SQL dumps, logs, or screenshots.
- [ ] Rotate any credential that was ever committed publicly.
- [ ] Confirm rollback steps in `docs/OPERATIONS_RUNBOOK.md` are still accurate for the current host.
