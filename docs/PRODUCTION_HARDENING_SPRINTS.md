# Production Hardening Sprint Plan

Target: controlled launch for roughly 10k-20k users with 90/100+ scores across production readiness, security, performance, accessibility, code quality, and maintainability.

## Phase 1 - Launch Blockers

Goal: make the current app safe to deploy for a controlled launch.

- Block direct web access to operational directories and repository metadata.
- Keep release artifacts outside the deployed document root.
- Fix storefront JavaScript load order so add-to-cart and cart AJAX work reliably.
- Validate cart quantities server-side.
- Rate-limit checkout order creation.
- Re-run PHP lint, unit tests, static production checks, and secret scan.

Exit score target:

- Production readiness: 75+
- Security: 70+
- Performance: 75+
- Code quality: 72+
- Accessibility: 65+
- Maintainability: 70+

## Phase 2 - Security And Data Integrity

Goal: close the highest-risk security and commerce correctness gaps.

- [x] Add a public `public/` document root or equivalent deploy package that excludes source-only files.
- [x] Add admin MFA using TOTP or WebAuthn.
- [x] Add stronger checkout abuse controls by IP and customer identifier.
- [x] Add database constraints for non-negative prices, quantities, totals, and stock thresholds.
- [x] Add safer customer matching rules to avoid accidental profile merges.
- [x] Harden CSP by removing inline styles where practical.
- [x] Make health checks environment-aware and avoid detailed public status.
- [x] Expand secret scanning to release packages and common token formats.

Exit score target:

- Production readiness: 82+
- Security: 82+
- Performance: 78+
- Code quality: 76+
- Accessibility: 70+
- Maintainability: 74+

## Phase 3 - UX, Accessibility, And Performance

Goal: make the customer and admin experience robust, fast, and accessible.

- [x] Add product listing pagination or lazy loading.
- [x] Load featured products with SQL `LIMIT`.
- [x] Store product image dimensions at upload time instead of reading files during requests.
- [x] Add explicit labels, table scopes, captions, and `lang` attributes across admin pages.
- [x] Fix admin mobile table layouts.
- [x] Add accessible loading, empty, and error states for every mutating flow.
- [x] Optimize image sizes and define cache-busting strategy.
- [x] Replace duplicated inline admin CSS with shared layout/components.

Exit score target:

- Production readiness: 86+
- Security: 84+
- Performance: 88+
- Code quality: 84+
- Accessibility: 86+
- Maintainability: 82+

## Phase 4 - Operations And Test Maturity

Goal: make the app predictable to run, recover, and evolve.

- [x] Add Docker or a documented reproducible runtime with required PHP extensions.
- [x] Add database backup and restore drills to the release checklist.
- [x] Add E2E tests for product detail, add-to-cart, cart update, checkout, and admin login rendering.
- [x] Add integration tests for product CRUD and inventory reservation/cancellation/reactivation.
- [x] Add structured application logs and production error tracking.
- [x] Add uptime monitoring and alerting for health, checkout failures, and admin errors.
- [x] Add dependency update process for vendored frontend assets.
- [x] Add staging deployment checklist and rollback procedure.

Exit score target:

- Production readiness: 90+
- Security: 90+
- Performance: 90+
- Code quality: 90+
- Accessibility: 90+
- Maintainability: 90+

## Current First Sprint Checklist

- [x] Web-block operational paths.
- [x] Fix cart and product-detail JavaScript initialization.
- [x] Enforce cart quantity limits.
- [x] Rate-limit checkout order creation.
- [x] Run local regression checks.
- [x] Re-score after changes.

## Current Second And Third Sprint Checklist

- [x] Dedicated `public/` router and public document-root deployment option.
- [x] Admin TOTP MFA enrollment and login verification.
- [x] Persistent checkout/MFA abuse throttling.
- [x] Database integrity migration for non-negative commerce values.
- [x] Safer customer matching by preferring email over phone-only merging.
- [x] Token-gated production health details.
- [x] Storefront pagination and bounded homepage featured query.
- [x] Stored product image dimensions, upload resizing, and backfill script.
- [x] Admin accessibility improvements for labels, captions, scoped table headers, and `lang`.
- [x] Shared admin CSS with no PHP inline styles.
- [x] File-mtime asset cache busting and static cache headers.
- [x] Regression checks that catch missing Phase 2/3 helpers.

## Current Fourth Sprint Checklist

- [x] Docker runtime with PHP extensions, Apache public docroot, and MariaDB service.
- [x] Shared JSON logging with request ids and sanitized context.
- [x] Health monitor script with optional webhook alerting.
- [x] Catalog integration coverage for product create, update, and delete behavior.
- [x] Inventory integration coverage for order reservation, cancellation, and reactivation.
- [x] HTTP E2E coverage for product detail, add-to-cart, cart update, checkout, and admin login rendering.
- [x] Backup/restore drill, staging, rollback, monitoring, and dependency update runbook.
