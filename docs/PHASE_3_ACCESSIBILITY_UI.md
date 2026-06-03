# Phase 3 Accessibility and UI Readiness

Status: complete locally.

Phase 3 focused on storefront usability defects that can block real customers even when backend checks pass.

## Completed

- Product size selection now uses native radio inputs instead of custom ARIA radio buttons.
- Size options keep the existing visual treatment while supporting keyboard and screen reader behavior.
- Size selector focus is visible through `:focus-within`.
- Repeated low-contrast gold text on light backgrounds was darkened to `#7a5d22`.
- Admin links that open new tabs now use `rel="noopener"`.

## Verification

Run these checks before considering Phase 3 stable:

```powershell
php scripts\lint-php.php
php scripts\production-check.php
php scripts\smoke-test.php
php scripts\e2e-test.php
```

The storefront should still be visually reviewed on mobile and desktop before launch.
