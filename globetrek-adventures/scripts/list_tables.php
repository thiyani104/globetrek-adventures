<?php
require_once __DIR__ . '/../config/Database.php';
$db = new Database();
$pdo = $db->getConnection();
$stmt = $pdo->query('SHOW TABLES');
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) {
    echo $t . "\n";
}
?>
