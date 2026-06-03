# Phase 2 Production Readiness

Phase 2 targets a practical production launch for a 20-30k user storefront. This phase is not hyperscale work; it protects admin access, customer write endpoints, canonical URLs, session storage, and inventory reservations.

## Phase 2 Scope

1. Strengthen sessions and host handling.
   - Sessions use strict mode.
   - The app defaults to a writable `var/sessions` directory.
   - `SITE_URL` is required to be HTTPS in production.
   - `APP_TRUSTED_HOSTS` controls canonical host fallback when `SITE_URL` is unavailable.

2. Harden public write endpoints.
   - Contact, newsletter, cart add, cart update, cart remove, checkout, and admin login use persistent rate limiting.
   - Production proxy headers are trusted only when `TRUST_PROXY_HEADERS=1` is explicitly set.

3. Prevent abandoned order stock loss.
   - `scripts/expire-pending-orders.php` cancels stale `pending_whatsapp` orders.
   - Expiry restores size-level stock, syncs aggregate product stock, and writes order status history.
   - `ORDER_RESERVATION_TTL_SECONDS` controls the reservation window. Default: 86400 seconds.

4. Keep production CSP usable.
   - Script execution remains nonce-restricted.
   - Inline styles remain allowed until the admin UI is fully moved to external CSS in Phase 3.

5. Add launch guardrails.
   - Production check verifies Phase 2 helpers and scripts.
   - Launch report includes pending-order expiry dry run.

## Required Production Environment

```text
APP_ENV=production
SITE_URL=https://your-domain.example
APP_TRUSTED_HOSTS=your-domain.example,www.your-domain.example
DB_HOST=...
DB_NAME=...
DB_USER=...
DB_PASS=...
HEALTH_CHECK_TOKEN=...
MFA_SECRET_KEY=...
APP_LOG_DIR=/path/outside/public/root
APP_SESSION_DIR=/path/outside/public/root/sessions
ORDER_RESERVATION_TTL_SECONDS=86400
```

Set `TRUST_PROXY_HEADERS=1` only when the app is behind a trusted load balancer or reverse proxy that overwrites forwarded headers.

## Scheduler

Run pending order expiry every 15-30 minutes:

```bash
php scripts/expire-pending-orders.php
```

Before enabling it, verify:

```bash
php scripts/expire-pending-orders.php --dry-run
```

## Phase 2 Acceptance Commands

```bash
php scripts/lint-php.php
php scripts/secret-scan.php
php tests/unit.php
php scripts/production-check.php
php scripts/validate-database.php
php scripts/check-stock-consistency.php
php scripts/test-integration.php
php scripts/expire-pending-orders.php --dry-run
APP_BASE_URL=http://127.0.0.1:8088 php scripts/smoke-test.php
APP_BASE_URL=http://127.0.0.1:8088 php scripts/e2e-test.php
```

## Phase 2 Go/No-Go Rule

Phase 2 is **Go** for a 20-30k user production launch only when all acceptance commands pass on staging with production-like environment variables.

Phase 2 is still **No-Go** for a massive-scale launch. That requires Phase 4 capacity, CDN, observability, and disaster recovery work.
