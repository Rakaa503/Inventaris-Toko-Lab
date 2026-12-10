ALTER TABLE `email_otps`
    ADD COLUMN `session_hash` CHAR(64) NOT NULL AFTER `email`,
    ADD COLUMN `last_sent_at` DATETIME NOT NULL AFTER `expires_at`,
    ADD UNIQUE KEY `uq_email_otp_scope` (`email`, `purpose`, `session_hash`);