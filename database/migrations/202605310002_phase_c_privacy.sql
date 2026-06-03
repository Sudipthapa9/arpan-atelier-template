ALTER TABLE customers
    ADD COLUMN IF NOT EXISTS anonymized_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS pii_redacted_at TIMESTAMP NULL DEFAULT NULL AFTER stock_restored_at;

ALTER TABLE contact_messages
    ADD COLUMN IF NOT EXISTS redacted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at;

ALTER TABLE newsletter_subscribers
    ADD COLUMN IF NOT EXISTS unsubscribed_at TIMESTAMP NULL DEFAULT NULL AFTER is_active;
