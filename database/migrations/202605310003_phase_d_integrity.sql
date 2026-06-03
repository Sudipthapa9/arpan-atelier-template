CREATE TABLE IF NOT EXISTS order_status_history (
    history_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    admin_id INT UNSIGNED NULL,
    old_status VARCHAR(40) NULL,
    new_status VARCHAR(40) NOT NULL,
    old_payment_status VARCHAR(40) NULL,
    new_payment_status VARCHAR(40) NULL,
    note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_status_history_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_status_history_admin
        FOREIGN KEY (admin_id) REFERENCES admins(admin_id)
        ON DELETE SET NULL,
    INDEX idx_order_status_history_order (order_id, created_at),
    INDEX idx_order_status_history_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE orders
    ADD INDEX IF NOT EXISTS idx_orders_customer_date (customer_id, order_date),
    ADD INDEX IF NOT EXISTS idx_orders_number_date (order_number, order_date);

ALTER TABLE customers
    ADD INDEX IF NOT EXISTS idx_customers_anonymized (anonymized_at);

ALTER TABLE contact_messages
    ADD INDEX IF NOT EXISTS idx_contact_redacted (redacted_at);
