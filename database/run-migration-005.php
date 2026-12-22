<?php

declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require ROOT_PATH . '/vendor/autoload.php';

$pdo = Database::getConnection();
$name = '005_add_order_type_and_expiry.sql';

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

$columnCheck = $pdo->prepare(
    'SELECT COUNT(*)
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = :database
       AND TABLE_NAME = :table
       AND COLUMN_NAME IN (:column_one, :column_two)'
);

$columnCheck->execute([
    'database' => $database,
    'table' => 'orders',
    'column_one' => 'order_type',
    'column_two' => 'payment_due_at',
]);

$columnCount = (int) $columnCheck->fetchColumn();

$indexCheck = $pdo->prepare(
    'SELECT COUNT(*)
     FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = :database
       AND TABLE_NAME = :table
       AND INDEX_NAME = :index_name'
);

$indexCheck->execute([
    'database' => $database,
    'table' => 'orders',
    'index_name' => 'idx_orders_payment_expiry',
]);

$indexExists = (int) $indexCheck->fetchColumn() > 0;

$recordCheck = $pdo->prepare(
    'SELECT COUNT(*) FROM schema_migrations WHERE migration = :name'
);
$recordCheck->execute(['name' => $name]);
$recorded = (int) $recordCheck->fetchColumn() > 0;

$schemaComplete = $columnCount === 2 && $indexExists;
$schemaEmpty = $columnCount === 0 && !$indexExists;

if ($recorded) {
    if (!$schemaComplete) {
        throw new RuntimeException(
            'Migration tercatat tetapi struktur database tidak lengkap.'
        );
    }

    exit("Migration 005 sudah tercatat dan strukturnya lengkap.\n");
}

if ($schemaComplete) {
    $insert = $pdo->prepare(
        'INSERT INTO schema_migrations (migration) VALUES (:name)'
    );
    $insert->execute(['name' => $name]);

    exit("Struktur 005 sudah ada. Catatan migration berhasil dipulihkan.\n");
}

if (!$schemaEmpty) {
    throw new RuntimeException(
        'Struktur migration 005 terdeteksi parsial. Database tidak diubah.'
    );
}

$file = __DIR__ . '/migrations/' . $name;
$sql = file_get_contents($file);

if ($sql === false) {
    throw new RuntimeException('File migration tidak dapat dibaca.');
}

$sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
$sql = trim($sql);

if ($sql === '') {
    throw new RuntimeException('File migration kosong.');
}

$pdo->exec($sql);

// Verifikasi hasil ALTER sebelum mencatat migration.
$columnCheck->execute([
    'database' => $database,
    'table' => 'orders',
    'column_one' => 'order_type',
    'column_two' => 'payment_due_at',
]);

$columnCount = (int) $columnCheck->fetchColumn();

$indexCheck->execute([
    'database' => $database,
    'table' => 'orders',
    'index_name' => 'idx_orders_payment_expiry',
]);

if ($columnCount !== 2 || (int) $indexCheck->fetchColumn() < 1) {
    throw new RuntimeException(
        'Verifikasi struktur gagal. Catatan migration belum dibuat.'
    );
}

$insert = $pdo->prepare(
    'INSERT INTO schema_migrations (migration) VALUES (:name)'
);
$insert->execute(['name' => $name]);

echo "Migration berhasil: {$name}\n";
