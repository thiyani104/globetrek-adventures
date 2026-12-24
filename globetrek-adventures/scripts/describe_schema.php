<?php
require_once __DIR__ . '/../config/Database.php';

$pdo = (new Database())->getConnection();
$tables = ['booking_transport', 'transport_services'];
foreach ($tables as $table) {
    echo "\n--- $table ---\n";
    $stmt = $pdo->query("DESCRIBE `$table`;");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        echo implode(' | ', $row) . "\n";
    }
}
?>
