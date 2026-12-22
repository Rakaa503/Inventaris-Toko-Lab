ALTER TABLE orders
    ADD COLUMN qr_token CHAR(64) NULL,
    ADD COLUMN qr_scanned_at DATETIME NULL,
    ADD UNIQUE KEY uq_orders_qr_token (qr_token);
