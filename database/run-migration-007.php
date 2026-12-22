<?php

declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require ROOT_PATH . '/vendor/autoload.php';

$pdo = Database::getConnection();
$name = '007_add_order_shipping_data.sql';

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

$recordCheck = $pdo->prepare(
    'SELECT COUNT(*) FROM schema_migrations WHERE migration = :name'
);
$recordCheck->execute(['name' => $name]);

$recorded = (int) $recordCheck->fetchColumn() > 0;

$columns = [
    'recipient_name' => [
        'type' => 'varchar',
        'length' => 120,
        'after' => 'user_id',
    ],
    'recipient_phone' => [
        'type' => 'varchar',
        'length' => 25,
        'after' => 'recipient_name',
    ],
    'shipping_address' => [
        'type' => 'varchar',
        'length' => 500,
        'after' => 'recipient_phone',
    ],
];

$inspect = $pdo->prepare(
    'SELECT DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = :database
       AND TABLE_NAME = :table
       AND COLUMN_NAME = :column'
);

$state = [];

foreach ($columns as $column => $definition) {
    $inspect->execute([
        'database' => $database,
        'table' => 'orders',
        'column' => $column,
    ]);

    $row = $inspect->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        if (
            strtolower((string) $row['DATA_TYPE']) !== $definition['type']
            || (int) $row['CHARACTER_MAXIMUM_LENGTH'] !== $definition['length']
        ) {
            throw new RuntimeException(
                "Struktur orders.{$column} tidak sesuai. Database tidak diubah."
            );
        }

        $state[$column] = $row;
    } else {
        $state[$column] = null;
    }
}

if ($recorded) {
    foreach ($state as $column => $row) {
        if (!$row || $row['IS_NULLABLE'] !== 'NO') {
            throw new RuntimeException(
                "Migration tercatat tetapi orders.{$column} belum sesuai."
            );
        }
    }

    exit("Migration 007 sudah tercatat dan struktur sudah benar.\n");
}

// Tambahkan kolom yang belum tersedia. Kolom sementara nullable
// agar data pesanan lama tetap aman.
foreach ($columns as $column => $definition) {
    if ($state[$column] !== null) {
        continue;
    }

    $sql = sprintf(
        'ALTER TABLE orders ADD COLUMN `%s` VARCHAR(%d) NULL AFTER `%s`',
        $column,
        $definition['length'],
        $definition['after']
    );

    $pdo->exec($sql);
}

// Isi nilai penanda hanya untuk pesanan lama yang belum memiliki data.
$pdo->exec("
    UPDATE orders
    SET
        recipient_name = COALESCE(recipient_name, 'Data pesanan lama'),
        recipient_phone = COALESCE(recipient_phone, '-'),
        shipping_address = COALESCE(
            shipping_address,
            'Data pengiriman belum tersedia'
        )
");

// Jadikan seluruh kolom wajib diisi.
foreach ($columns as $column => $definition) {
    $pdo->exec(sprintf(
        'ALTER TABLE orders MODIFY COLUMN `%s` VARCHAR(%d) NOT NULL',
        $column,
        $definition['length']
    ));
}

// Verifikasi struktur akhir.
foreach ($columns as $column => $definition) {
    $inspect->execute([
        'database' => $database,
        'table' => 'orders',
        'column' => $column,
    ]);

    $row = $inspect->fetch(PDO::FETCH_ASSOC);

    if (
        !$row
        || strtolower((string) $row['DATA_TYPE']) !== 'varchar'
        || (int) $row['CHARACTER_MAXIMUM_LENGTH'] !== $definition['length']
        || $row['IS_NULLABLE'] !== 'NO'
    ) {
        throw new RuntimeException(
            "Verifikasi orders.{$column} gagal. Migration belum dicatat."
        );
    }
}

$insert = $pdo->prepare(
    'INSERT INTO schema_migrations (migration) VALUES (:name)'
);
$insert->execute(['name' => $name]);

echo "Migration berhasil: {$name}\n";
echo "Database: {$database}\n";
echo "Kolom recipient_name: VARCHAR(120) NOT NULL\n";
echo "Kolom recipient_phone: VARCHAR(25) NOT NULL\n";
echo "Kolom shipping_address: VARCHAR(500) NOT NULL\n";
