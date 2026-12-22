<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require ROOT_PATH . '/vendor/autoload.php';

$pdo = Database::getConnection();
$name = '008_add_order_qr_scan.sql';

$pdo->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        migration VARCHAR(191) NOT NULL,
        executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_schema_migrations_name (migration)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$database = $pdo->query('SELECT DATABASE()')->fetchColumn();

if (!is_string($database) || $database === '') {
    throw new RuntimeException('Database aktif tidak ditemukan.');
}

$check = $pdo->prepare("
    SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = :database
      AND TABLE_NAME = 'orders'
      AND COLUMN_NAME IN ('qr_token', 'qr_scanned_at')
");

$check->execute(['database' => $database]);
$columns = [];

foreach ($check->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $columns[$row['COLUMN_NAME']] = $row;
}

if (!isset($columns['qr_token'])) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN qr_token CHAR(64) NULL");
} elseif (
    strtolower((string) $columns['qr_token']['DATA_TYPE']) !== 'char'
    || (int) $columns['qr_token']['CHARACTER_MAXIMUM_LENGTH'] !== 64
) {
    throw new RuntimeException('Struktur orders.qr_token tidak sesuai.');
}

if (!isset($columns['qr_scanned_at'])) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN qr_scanned_at DATETIME NULL");
} elseif (strtolower((string) $columns['qr_scanned_at']['DATA_TYPE']) !== 'datetime') {
    throw new RuntimeException('Struktur orders.qr_scanned_at tidak sesuai.');
}

$indexCheck = $pdo->prepare("
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = :database
      AND TABLE_NAME = 'orders'
      AND INDEX_NAME = 'uq_orders_qr_token'
");

$indexCheck->execute(['database' => $database]);

if ((int) $indexCheck->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE orders ADD UNIQUE KEY uq_orders_qr_token (qr_token)");
}

// Isi token acak untuk seluruh invoice lama yang belum memilikinya.
$select = $pdo->query("
    SELECT id
    FROM orders
    WHERE qr_token IS NULL OR qr_token = ''
");

$update = $pdo->prepare("
    UPDATE orders
    SET qr_token = :token
    WHERE id = :id AND qr_token IS NULL
");

foreach ($select->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $update->execute([
        'token' => bin2hex(random_bytes(32)),
        'id' => $id,
    ]);
}

$missing = (int) $pdo->query("
    SELECT COUNT(*) FROM orders
    WHERE qr_token IS NULL OR qr_token = ''
")->fetchColumn();

if ($missing !== 0) {
    throw new RuntimeException('Masih ada invoice tanpa QR token.');
}

$record = $pdo->prepare("
    INSERT INTO schema_migrations (migration)
    VALUES (:name)
    ON DUPLICATE KEY UPDATE migration = VALUES(migration)
");

$record->execute(['name' => $name]);

echo "Migration 008 berhasil.\n";
echo "Database: {$database}\n";
echo "Kolom orders.qr_token: CHAR(64) UNIQUE\n";
echo "Kolom orders.qr_scanned_at: DATETIME NULL\n";
