ALTER TABLE orders
    ADD COLUMN recipient_name VARCHAR(120) NULL AFTER user_id,
    ADD COLUMN recipient_phone VARCHAR(25) NULL AFTER recipient_name,
    ADD COLUMN shipping_address VARCHAR(500) NULL AFTER recipient_phone;

UPDATE orders
SET
    recipient_name = 'Data pesanan lama',
    recipient_phone = '-',
    shipping_address = 'Data pengiriman belum tersedia'
WHERE recipient_name IS NULL
   OR recipient_phone IS NULL
   OR shipping_address IS NULL;

ALTER TABLE orders
    MODIFY COLUMN recipient_name VARCHAR(120) NOT NULL,
    MODIFY COLUMN recipient_phone VARCHAR(25) NOT NULL,
    MODIFY COLUMN shipping_address VARCHAR(500) NOT NULL;
