CREATE TABLE IF NOT EXISTS rate_limit_events (
    event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(80) NOT NULL,
    identity_hash CHAR(64) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_limit_lookup (action, identity_hash, created_at),
    INDEX idx_rate_limit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE products
    MODIFY price DECIMAL(10,2) UNSIGNED NOT NULL,
    MODIFY stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    MODIFY low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 5;

ALTER TABLE product_sizes
    MODIFY stock_quantity INT UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE orders
    MODIFY subtotal DECIMAL(10,2) UNSIGNED NOT NULL,
    MODIFY tax DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00,
    MODIFY shipping_cost DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00,
    MODIFY total_amount DECIMAL(10,2) UNSIGNED NOT NULL;

ALTER TABLE order_items
    MODIFY product_price DECIMAL(10,2) UNSIGNED NOT NULL,
    MODIFY quantity INT UNSIGNED NOT NULL,
    MODIFY subtotal DECIMAL(10,2) UNSIGNED NOT NULL;

ALTER TABLE products
    ADD CONSTRAINT chk_products_price_nonnegative CHECK (price >= 0),
    ADD CONSTRAINT chk_products_stock_nonnegative CHECK (stock_quantity >= 0),
    ADD CONSTRAINT chk_products_low_stock_nonnegative CHECK (low_stock_threshold >= 0);

ALTER TABLE product_sizes
    ADD CONSTRAINT chk_product_sizes_stock_nonnegative CHECK (stock_quantity >= 0);

ALTER TABLE orders
    ADD CONSTRAINT chk_orders_totals_nonnegative CHECK (
        subtotal >= 0
        AND tax >= 0
        AND shipping_cost >= 0
        AND total_amount >= 0
    );

ALTER TABLE order_items
    ADD CONSTRAINT chk_order_items_quantity_positive CHECK (quantity > 0),
    ADD CONSTRAINT chk_order_items_totals_nonnegative CHECK (
        product_price >= 0
        AND subtotal >= 0
    );
