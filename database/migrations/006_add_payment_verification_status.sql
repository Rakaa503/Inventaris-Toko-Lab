ALTER TABLE payments
MODIFY COLUMN payment_status
ENUM('pending', 'awaiting_verification', 'paid', 'failed')
NOT NULL DEFAULT 'pending';