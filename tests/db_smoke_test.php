<?php

require __DIR__ . '/../app/Core/Database.php';

try {
    $pdo = Database::getConnection();
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $normalized = array_map('strtolower', $tables);

    echo "CONNECT_OK\n";
    echo 'TABLE_COUNT=' . count($tables) . "\n";
    echo 'HAS_PERSONA=' . (in_array('persona', $normalized, true) ? 'yes' : 'no') . "\n";
    echo 'HAS_CITAMEDICA=' . (in_array('citamedica', $normalized, true) ? 'yes' : 'no') . "\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
