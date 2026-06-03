# Security Policy

## Production Rules

- Do not commit production database credentials, payment keys, API tokens, server passwords, customer exports, or private logs.
- Set database credentials through environment variables or private `config/local.php` in production:
  - `APP_ENV=production`
  - `DB_HOST`
  - `DB_NAME`
  - `DB_USER`
  - `DB_PASS`
- Keep `config/local.php` private and outside Git; use `config/local.example.php` only as a template.
- Set `MFA_SECRET_KEY` to a private value of at least 32 characters before admin MFA enrollment.
- Create the first admin with `php scripts/create-admin.php`; do not seed reusable admin credentials.
- Use the lowest practical admin role for each person: `owner`, `manager`, `support`, or `viewer`.
- Run `php scripts/test.php` before pushing or deploying so the secret scan runs.
- Keep PHP error display disabled on production servers.
- Keep backups and logs outside the public web root.
- Restrict admin access and use strong passwords.
- Ensure uploaded files cannot execute as PHP or scripts.

## Current Security Controls

- PDO prepared statements are used for database queries.
- Output is escaped through shared helper functions.
- CSRF tokens are used on important forms.
- Admin login uses database-backed IP and username throttling.
- Admin sessions are periodically revalidated against the database, bound to the browser user agent, and denied if the account is disabled.
- Admin roles enforce page-level permissions.
- Admin actions are written to an activity log.
- Order status/payment changes are written to order status history for recovery and audit review.
- Security headers and a CSP baseline are sent from the shared database bootstrap.
- Uploaded product images are re-encoded and upload folders include rules intended to block script execution.
- Database configuration supports environment variables and private shared-host local config.

## Known Launch Risks To Review

- If this repository has ever been public with real credentials, rotate those credentials even after removing them from files.
- Clean URL rewrites depend on hosting configuration. Test them on the production server before advertising clean links.
- Contact and order data are personal data. Back up and protect the database accordingly.
- Use customer/contact redaction tools for privacy requests and old data cleanup. Start retention runs with `php scripts/privacy-retention.php --dry-run`.
- Run `php scripts/validate-database.php` after imports, restores, and migrations to catch stock/order-total integrity issues.

## Reporting Issues

For private security issues, contact the repository owner directly instead of opening a public issue with exploit details.
