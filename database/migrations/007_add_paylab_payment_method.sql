ALTER TABLE payments
MODIFY COLUMN payment_method
ENUM('bank_transfer','qris','cash','paylab') NOT NULL;
