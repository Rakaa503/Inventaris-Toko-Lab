CREATE TABLE IF NOT EXISTS `email_otps` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(150) COLLATE utf8mb4_unicode_ci NOT NULL,
    `purpose` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'registration',
    `code_hash` VARCHAR(255) NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `expires_at` DATETIME NOT NULL,
    `verified_at` DATETIME DEFAULT NULL,
    `consumed_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_email_otps_email_purpose` (`email`, `purpose`),
    KEY `idx_email_otps_expires_at` (`expires_at`)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;