<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require ROOT_PATH . '/vendor/autoload.php';

$pdo = Database::getConnection();

foreach (['items', 'orders', 'order_items', 'payments'] as $table) {
    echo "\n========== {$table} ==========\n";

    $stmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo $row['Create Table'] . "\n";
}
