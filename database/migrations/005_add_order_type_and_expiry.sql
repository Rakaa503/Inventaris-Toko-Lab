ALTER TABLE orders
    ADD COLUMN order_type ENUM('satuan', 'borongan')
        NOT NULL DEFAULT 'satuan' AFTER status,
    ADD COLUMN payment_due_at DATETIME NULL AFTER notes,
    ADD INDEX idx_orders_payment_expiry (status, payment_due_at);
