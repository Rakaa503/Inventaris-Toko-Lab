<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require ROOT_PATH . '/vendor/autoload.php';

$pdo = Database::getConnection();

$pdo->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        migration VARCHAR(191) NOT NULL,
        executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_schema_migrations_name (migration)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$file = __DIR__ . '/migrations/004_create_catalog_checkout.sql';
$name = basename($file);

$check = $pdo->prepare(
    'SELECT COUNT(*) FROM schema_migrations WHERE migration = :name'
);
$check->execute(['name' => $name]);

if ((int) $check->fetchColumn() > 0) {
    exit("Migrasi sudah pernah dijalankan.\n");
}

$sql = file_get_contents($file);

if ($sql === false) {
    throw new RuntimeException('File migrasi tidak dapat dibaca.');
}

$statements = preg_split('/;\s*(?:\r?\n|$)/', trim($sql));

foreach ($statements as $statement) {
    $statement = trim($statement);

    if ($statement !== '') {
        $pdo->exec($statement);
    }
}

$insert = $pdo->prepare(
    'INSERT INTO schema_migrations (migration) VALUES (:name)'
);
$insert->execute(['name' => $name]);

echo "Migrasi berhasil: {$name}\n";