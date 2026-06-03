# Phase 5 Security Final Gate

Status: complete locally.

Phase 5 closed the remaining admin MFA secret exposure risk before the 20,000 to 30,000 user launch target.

## Completed

- Admin TOTP secrets are encrypted at rest when `MFA_SECRET_KEY` is configured.
- Existing plain MFA secrets remain readable and are upgraded to encrypted storage after successful setup or verification.
- Production config now requires `MFA_SECRET_KEY`.
- `database.sql` and the Phase 5 migration widen `admins.mfa_secret` for encrypted payloads.
- Production readiness checks now enforce the crypto helper, schema, migration, and environment requirements.

## Required Production Action

Set `MFA_SECRET_KEY` to a private value of at least 32 characters before creating or verifying production admin MFA.

Run:

```powershell
php scripts\migrate.php
php scripts\production-check.php
php scripts\launch-report.php
```
