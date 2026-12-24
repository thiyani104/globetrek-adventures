<?php
// scripts/init_roles.php
// Ensure the roles table exists and populate default roles.

require_once __DIR__ . '/../config/Database.php';

try {
    $db = (new Database())->getConnection();
    // Create roles table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS roles (\n        id INT PRIMARY KEY,\n        name VARCHAR(50) NOT NULL UNIQUE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $db->exec($sql);
    // Insert default roles (id=>name)
    $defaultRoles = [1 => 'admin', 2 => 'staff', 3 => 'customer'];
    foreach ($defaultRoles as $id => $name) {
        $stmt = $db->prepare('SELECT id FROM roles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) {
            $ins = $db->prepare('INSERT INTO roles (id, name) VALUES (:id, :name)');
            $ins->execute([':id' => $id, ':name' => $name]);
            echo "Inserted role $name (id $id)\n";
        }
    }
    echo "Roles table ready.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
