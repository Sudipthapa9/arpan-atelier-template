ALTER TABLE admins
    ADD COLUMN IF NOT EXISTS mfa_secret VARCHAR(64) NULL AFTER role,
    ADD COLUMN IF NOT EXISTS mfa_enabled_at DATETIME NULL AFTER mfa_secret;

ALTER TABLE admins
    ADD INDEX IF NOT EXISTS idx_admin_mfa_enabled (mfa_enabled_at);
