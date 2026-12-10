<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

$pdo = Database::getConnection();

foreach (['users', 'categories', 'items', 'transactions'] as $table) {
    echo PHP_EOL . "========== {$table} ==========" . PHP_EOL;

    try {
        $statement = $pdo->query("SHOW CREATE TABLE `{$table}`");
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        echo $row['Create Table'] ?? 'Schema tidak ditemukan';
        echo PHP_EOL;
    } catch (Throwable $exception) {
        echo "ERROR: " . $exception->getMessage() . PHP_EOL;
    }
}