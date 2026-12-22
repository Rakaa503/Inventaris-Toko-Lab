<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require ROOT_PATH . '/vendor/autoload.php';

$pdo = Database::getConnection();
$db = $pdo->query('SELECT DATABASE()')->fetchColumn();

echo "DATABASE: {$db}\n\n";

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

foreach (['orders', 'order_items', 'payments', 'schema_migrations'] as $table) {
    echo $table . ': ' . (in_array($table, $tables, true) ? 'ADA' : 'TIDAK ADA') . "\n";
}

if (!in_array('orders', $tables, true)) {
    exit("\nPEMERIKSAAN BERHENTI: tabel orders tidak ditemukan.\n");
}

echo "\n=== STRUKTUR ORDERS ===\n";
foreach ($pdo->query('SHOW COLUMNS FROM orders')->fetchAll(PDO::FETCH_ASSOC) as $column) {
    echo $column['Field'] . ' | ' . $column['Type'] . ' | ' . $column['Null'] . ' | ' . ($column['Default'] ?? 'NULL') . "\n";
}

echo "\n=== INDEX ORDERS ===\n";
foreach ($pdo->query('SHOW INDEX FROM orders')->fetchAll(PDO::FETCH_ASSOC) as $index) {
    echo $index['Key_name'] . ' | ' . $index['Column_name'] . "\n";
}

if (in_array('schema_migrations', $tables, true)) {
    echo "\n=== STATUS MIGRATION 005 ===\n";
    $stmt = $pdo->prepare(
        'SELECT migration, executed_at FROM schema_migrations WHERE migration = :name'
    );
    $stmt->execute(['name' => '005_add_order_type_and_expiry.sql']);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo $result
        ? "SUDAH TERCATAT: {$result['executed_at']}\n"
        : "BELUM TERCATAT\n";
}
