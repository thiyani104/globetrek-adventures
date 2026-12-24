<?php
require_once __DIR__ . '/../config/Database.php';
$db = new Database();
$pdo = $db->getConnection();
// Check if the cost column already exists
$stmt = $pdo->query("SHOW COLUMNS FROM packages LIKE 'cost'");
$exists = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$exists) {
    $pdo->exec("ALTER TABLE packages ADD COLUMN cost DECIMAL(10,2) NOT NULL DEFAULT 0.00");
    echo "Column 'cost' added.\n";
} else {
    echo "Column 'cost' already exists.\n";
}
?>
