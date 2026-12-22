<?php

declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require ROOT_PATH . '/vendor/autoload.php';

$pdo = Database::getConnection();
$name = '006_add_payment_verification_status.sql';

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
    'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = :database
       AND TABLE_NAME = :table
       AND COLUMN_NAME = :column'
);

$columnCheck->execute([
    'database' => $database,
    'table' => 'payments',
    'column' => 'payment_status',
]);

$column = $columnCheck->fetch(PDO::FETCH_ASSOC);

if (!$column) {
    throw new RuntimeException(
        'Kolom payments.payment_status tidak ditemukan. Database tidak diubah.'
    );
}

$currentType = strtolower((string) $column['COLUMN_TYPE']);

$oldType = "enum('pending','paid','failed')";
$newType = "enum('pending','awaiting_verification','paid','failed')";

$recordCheck = $pdo->prepare(
    'SELECT COUNT(*) FROM schema_migrations WHERE migration = :name'
);
$recordCheck->execute(['name' => $name]);
$recorded = (int) $recordCheck->fetchColumn() > 0;

if ($recorded) {
    if ($currentType !== $newType) {
        throw new RuntimeException(
            'Migration tercatat tetapi enum payment_status tidak sesuai.'
        );
    }

    exit("Migration 006 sudah tercatat dan enum sudah benar.\n");
}

if ($currentType === $newType) {
    $insert = $pdo->prepare(
        'INSERT INTO schema_migrations (migration) VALUES (:name)'
    );
    $insert->execute(['name' => $name]);

    exit("Enum 006 sudah sesuai. Catatan migration berhasil dipulihkan.\n");
}

if ($currentType !== $oldType) {
    throw new RuntimeException(
        "Enum payment_status tidak sesuai kondisi awal yang diharapkan: {$currentType}. Database tidak diubah."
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

// Satu statement ALTER TABLE; tidak perlu split berdasarkan semicolon.
$pdo->exec($sql);

$columnCheck->execute([
    'database' => $database,
    'table' => 'payments',
    'column' => 'payment_status',
]);

$column = $columnCheck->fetch(PDO::FETCH_ASSOC);

if (!$column || strtolower((string) $column['COLUMN_TYPE']) !== $newType) {
    throw new RuntimeException(
        'Verifikasi enum gagal. Catatan migration belum dibuat.'
    );
}

$insert = $pdo->prepare(
    'INSERT INTO schema_migrations (migration) VALUES (:name)'
);
$insert->execute(['name' => $name]);

echo "Migration berhasil: {$name}\n";
echo "payment_status: {$newType}\n";