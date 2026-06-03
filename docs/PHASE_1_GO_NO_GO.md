# Phase 1 Go/No-Go Remediation

Phase 1 is the release-blocker phase. The goal is not visual polish; it is to remove the defects that make a production Go/No-Go decision untrustworthy.

## Phase 1 Scope

1. Enforce admin MFA during login.
   - Password-only login must not create a fully authenticated admin session when MFA is enabled.
   - MFA-enabled admins must be routed through `admin/mfa.php`.
   - Admins without MFA enrollment must be forced into `admin/mfa.php?setup=1` before dashboard access.

2. Repair checkout/cart E2E reliability.
   - E2E requests must preserve session cookies.
   - Missing CSRF tokens must fail immediately with the real root cause.
   - Add-to-cart, cart update, checkout, order creation, and WhatsApp redirect must be covered by E2E.

3. Fix CI truthfulness.
   - Database-free CI must run only lint, secret scan, unit tests, and static production checks.
   - Database CI must import schema, run migrations, validate the database, run integration tests, smoke tests, and E2E checkout.

4. Fix hardened public routing.
   - The `public/` router must support the same customer-facing routes as root `.htaccess`: `/shop`, `/shop/{category}`, `/product/{slug}`, `/bag`, `/checkout`, `/privacy`, `/terms`, and `/admin`.

5. Fix Docker build packaging.
   - Runtime images must not include `.git`, `.env`, backups, logs, release zips, docs, tests, or local var data.

6. Add regression guardrails.
   - `scripts/production-check.php` must fail if MFA enforcement, public route controls, or Docker ignore rules disappear.
   - `scripts/launch-report.php` must include E2E checkout before declaring launch readiness.

## Phase 1 Acceptance Commands

Run these before calling Phase 1 complete:

```bash
php scripts/lint-php.php
php scripts/secret-scan.php
php tests/unit.php
php scripts/production-check.php
php scripts/test-integration.php
APP_BASE_URL=http://127.0.0.1:8088 php scripts/smoke-test.php
APP_BASE_URL=http://127.0.0.1:8088 php scripts/e2e-test.php
```

The last three commands require a running MySQL database with `database.sql` imported and a running local web server.

## Phase 1 Go/No-Go Rule

Phase 1 is **Go** only when all acceptance commands pass and the E2E checkout test creates an order and redirects to WhatsApp.

If the database is unavailable, Phase 1 is **No-Go / blocked by environment**, not passed.

## Later Phases

Phase 2: security hardening beyond blockers, including encrypted MFA secrets, persistent rate limiting for all public writes, stricter session policy, and host allowlisting.

Phase 3: accessibility and UI consistency, including contrast fixes, native size radios, mobile admin tables, and removal of inline admin styles.

Phase 4: scale and operations, including CDN image strategy, log shipping, backups/restore drills, uptime monitors, and retention automation.
