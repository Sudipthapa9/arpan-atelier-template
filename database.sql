-- Arpan Atelier ecommerce database
-- Import this file into MySQL/MariaDB before running the PHP app.

CREATE DATABASE IF NOT EXISTS clothing_ecommerce
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE clothing_ecommerce;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS schema_migrations;
DROP TABLE IF EXISTS rate_limit_events;
DROP TABLE IF EXISTS admin_login_attempts;
DROP TABLE IF EXISTS admin_activity_log;
DROP TABLE IF EXISTS payment_logs;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS product_sizes;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS newsletter_subscribers;
DROP TABLE IF EXISTS contact_messages;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
    admin_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL UNIQUE,
    full_name VARCHAR(255) NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 1,
    role VARCHAR(40) NOT NULL DEFAULT 'owner',
    mfa_secret TEXT NULL,
    mfa_enabled_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admin_active (is_active),
    INDEX idx_admin_mfa_enabled (mfa_enabled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schema_migrations (
    version VARCHAR(32) PRIMARY KEY,
    description VARCHAR(255) NOT NULL,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    description TEXT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category_active (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    description TEXT NULL,
    price DECIMAL(10,2) UNSIGNED NOT NULL,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 5,
    image VARCHAR(255) NULL,
    image_width INT UNSIGNED NULL,
    image_height INT UNSIGNED NULL,
    svg_icon TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON DELETE SET NULL,
    INDEX idx_products_category (category_id),
    INDEX idx_products_active (is_active, deleted_at),
    INDEX idx_products_featured (is_featured, is_active, deleted_at),
    INDEX idx_products_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_sizes (
    size_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    size VARCHAR(20) NOT NULL,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_sizes_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE CASCADE,
    UNIQUE KEY uq_product_size (product_id, size),
    INDEX idx_product_sizes_stock (stock_quantity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
    customer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(30) NOT NULL,
    address TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    anonymized_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uq_customer_email (email),
    INDEX idx_customer_phone (phone),
    INDEX idx_customers_anonymized (anonymized_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT UNSIGNED NULL,
    customer_name VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    customer_email VARCHAR(255) NULL,
    shipping_address TEXT NOT NULL,
    subtotal DECIMAL(10,2) UNSIGNED NOT NULL,
    tax DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00,
    shipping_cost DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) UNSIGNED NOT NULL,
    status ENUM('pending_whatsapp','confirmed','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending_whatsapp',
    payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    payment_method VARCHAR(50) NOT NULL DEFAULT 'whatsapp',
    transaction_id VARCHAR(255) NULL,
    customer_notes TEXT NULL,
    admin_notes TEXT NULL,
    stock_restored_at DATETIME NULL,
    pii_redacted_at TIMESTAMP NULL DEFAULT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer
        FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON DELETE SET NULL,
    INDEX idx_orders_status_date (status, order_date),
    INDEX idx_orders_payment_status (payment_status),
    INDEX idx_orders_customer_phone (customer_phone),
    INDEX idx_orders_customer_date (customer_id, order_date),
    INDEX idx_orders_number_date (order_number, order_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(255) NOT NULL,
    product_slug VARCHAR(255) NULL,
    product_price DECIMAL(10,2) UNSIGNED NOT NULL,
    product_image VARCHAR(255) NULL,
    size VARCHAR(20) NULL,
    quantity INT UNSIGNED NOT NULL,
    subtotal DECIMAL(10,2) UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE SET NULL,
    INDEX idx_order_items_order (order_id),
    INDEX idx_order_items_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_logs (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    payment_gateway VARCHAR(50) NOT NULL,
    transaction_id VARCHAR(255) NULL,
    request_data TEXT NULL,
    response_data TEXT NULL,
    status VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payment_logs_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE,
    INDEX idx_payment_logs_order (order_id),
    INDEX idx_payment_logs_transaction (transaction_id),
    INDEX idx_payment_logs_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_status_history (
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

CREATE TABLE newsletter_subscribers (
    subscriber_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at TIMESTAMP NULL,
    INDEX idx_newsletter_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
    message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(30) NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    redacted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_contact_status (status, created_at),
    INDEX idx_contact_email (email),
    INDEX idx_contact_phone (phone),
    INDEX idx_contact_redacted (redacted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_activity_log (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NULL,
    entity_id INT UNSIGNED NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_admin_activity_admin
        FOREIGN KEY (admin_id) REFERENCES admins(admin_id)
        ON DELETE CASCADE,
    INDEX idx_admin_activity_admin (admin_id),
    INDEX idx_admin_activity_entity (entity_type, entity_id),
    INDEX idx_admin_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_login_attempts (
    attempt_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    was_successful TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_login_attempts_lookup (username, ip_address, was_successful, attempted_at),
    INDEX idx_admin_login_attempts_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limit_events (
    event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(80) NOT NULL,
    identity_hash CHAR(64) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_limit_lookup (action, identity_hash, created_at),
    INDEX idx_rate_limit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create the first admin with:
-- php scripts/create-admin.php

INSERT INTO categories (category_id, name, slug, description, sort_order) VALUES
(1, 'Outerwear', 'outerwear', 'Layering pieces, jackets, blazers, and coats.', 10),
(2, 'Essentials', 'essentials', 'Everyday staples designed for repeat wear.', 20),
(3, 'Bottoms', 'bottoms', 'Trousers, pants, and lower-body wardrobe staples.', 30),
(4, 'Accessories', 'accessories', 'Finishing touches for a complete look.', 40);

INSERT INTO products
    (product_id, category_id, name, slug, description, price, stock_quantity, low_stock_threshold, svg_icon, is_active, is_featured)
VALUES
(1, 1, 'Midnight Blazer', 'midnight-blazer', 'A refined blazer with clean tailoring, structured shoulders, and a modern evening profile.', 495.00, 35, 5, 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01', 1, 1),
(2, 2, 'Classic Tee', 'classic-tee', 'A soft premium cotton t-shirt with a relaxed fit, clean neckline, and durable stitching.', 85.00, 70, 8, 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 1, 1),
(3, 3, 'Tailored Trousers', 'tailored-trousers', 'Slim tailored trousers cut for daily comfort and clean office-to-evening styling.', 285.00, 40, 5, 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z', 1, 1),
(4, 4, 'Leather Weekender', 'leather-weekender', 'A spacious travel bag with a polished silhouette, sturdy handles, and everyday utility.', 650.00, 15, 3, 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10', 1, 0),
(5, 4, 'Diamond Cufflinks', 'diamond-cufflinks', 'Minimal cufflinks with a formal finish for shirts, suits, and eveningwear.', 195.00, 20, 4, 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z', 1, 0),
(6, 1, 'Wool Overcoat', 'wool-overcoat', 'A warm longline coat with a clean drape and timeless cold-weather silhouette.', 695.00, 18, 4, 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 1, 1),
(7, 4, 'Swiss Timepiece', 'swiss-timepiece', 'A precise automatic watch with a classic strap and refined everyday presence.', 1295.00, 10, 2, 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 1, 1),
(8, 4, 'Designer Sunglasses', 'designer-sunglasses', 'Polished sunglasses with clean lines, full UV protection, and a versatile frame.', 325.00, 22, 4, 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z', 1, 0);

UPDATE products
SET image = CASE slug
    WHEN 'midnight-blazer' THEN 'arpan-black-cropped-blazer.jpg'
    WHEN 'classic-tee' THEN 'arpan-cream-ribbed-tank.jpg'
    WHEN 'tailored-trousers' THEN 'arpan-taupe-tailored-trousers.jpg'
    WHEN 'leather-weekender' THEN 'arpan-black-mini-shoulder-bag.jpg'
    WHEN 'diamond-cufflinks' THEN 'arpan-espresso-leather-belt.jpg'
    WHEN 'wool-overcoat' THEN 'arpan-charcoal-long-coat.jpg'
    WHEN 'swiss-timepiece' THEN 'arpan-black-silk-slip-dress.jpg'
    WHEN 'designer-sunglasses' THEN 'arpan-ivory-tie-neck-blouse.jpg'
    ELSE image
END
WHERE slug IN (
    'midnight-blazer',
    'classic-tee',
    'tailored-trousers',
    'leather-weekender',
    'diamond-cufflinks',
    'wool-overcoat',
    'swiss-timepiece',
    'designer-sunglasses'
);

INSERT INTO product_sizes (product_id, size, stock_quantity) VALUES
(1, 'XS', 5), (1, 'S', 8), (1, 'M', 10), (1, 'L', 7), (1, 'XL', 5),
(2, 'XS', 10), (2, 'S', 15), (2, 'M', 20), (2, 'L', 15), (2, 'XL', 10),
(3, '28', 5), (3, '30', 10), (3, '32', 12), (3, '34', 8), (3, '36', 5),
(4, 'ONE SIZE', 15),
(5, 'ONE SIZE', 20),
(6, 'M', 6), (6, 'L', 8), (6, 'XL', 4),
(7, 'ONE SIZE', 10),
(8, 'ONE SIZE', 22);

CREATE OR REPLACE VIEW v_active_products AS
SELECT
    p.product_id,
    p.name,
    p.slug,
    p.price,
    p.stock_quantity,
    c.name AS category_name,
    c.slug AS category_slug,
    p.is_featured,
    p.created_at
FROM products p
LEFT JOIN categories c ON p.category_id = c.category_id
WHERE p.is_active = 1
  AND p.deleted_at IS NULL;

CREATE OR REPLACE VIEW v_order_summary AS
SELECT
    o.order_id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.total_amount,
    o.status,
    o.payment_status,
    o.payment_method,
    o.order_date,
    COUNT(oi.item_id) AS item_count
FROM orders o
LEFT JOIN order_items oi ON o.order_id = oi.order_id
GROUP BY
    o.order_id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.total_amount,
    o.status,
    o.payment_status,
    o.payment_method,
    o.order_date;

CREATE OR REPLACE VIEW v_low_stock_products AS
SELECT
    p.product_id,
    p.name,
    ps.size,
    ps.stock_quantity,
    p.low_stock_threshold
FROM products p
INNER JOIN product_sizes ps ON p.product_id = ps.product_id
WHERE ps.stock_quantity <= p.low_stock_threshold
  AND p.is_active = 1
  AND p.deleted_at IS NULL;
