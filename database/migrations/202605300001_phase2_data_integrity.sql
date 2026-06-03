CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(32) PRIMARY KEY,
    description VARCHAR(255) NOT NULL,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE admins
    ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 1 AFTER full_name;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS stock_restored_at DATETIME NULL AFTER admin_notes;

ALTER TABLE order_items
    ADD COLUMN IF NOT EXISTS product_slug VARCHAR(255) NULL AFTER product_name;

ALTER TABLE products
    ADD INDEX IF NOT EXISTS idx_products_slug_active (slug, is_active, deleted_at);

ALTER TABLE product_sizes
    ADD INDEX IF NOT EXISTS idx_product_sizes_product_size_stock (product_id, size, stock_quantity);

ALTER TABLE orders
    ADD INDEX IF NOT EXISTS idx_orders_number (order_number),
    ADD INDEX IF NOT EXISTS idx_orders_customer_date (customer_id, order_date);

ALTER TABLE customers
    ADD INDEX IF NOT EXISTS idx_customers_phone_email (phone, email);
