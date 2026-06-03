CREATE TABLE IF NOT EXISTS admin_login_attempts (
    attempt_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    was_successful TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_login_attempts_lookup (username, ip_address, was_successful, attempted_at),
    INDEX idx_admin_login_attempts_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE admins
    ADD COLUMN IF NOT EXISTS role VARCHAR(40) NOT NULL DEFAULT 'owner' AFTER must_change_password;
