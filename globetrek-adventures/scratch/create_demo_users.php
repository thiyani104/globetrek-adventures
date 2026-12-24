<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/CSRF.php'; // just in case

$database = new Database();
$db = $database->getConnection();

$users = [
    [
        'role_id' => 1,
        'name' => 'Admin User',
        'email' => 'admin@globetrek.com',
        'password' => 'adminpass',
        'role' => 'admin'
    ],
    [
        'role_id' => 2,
        'name' => 'Staff User',
        'email' => 'staff@globetrek.com',
        'password' => 'staffpass',
        'role' => 'staff'
    ],
    [
        'role_id' => 3,
        'name' => 'Demo Customer',
        'email' => 'traveler@globetrek.com',
        'password' => 'adventure',
        'role' => 'customer'
    ]
];

foreach ($users as $user) {
    $hashed = password_hash($user['password'], PASSWORD_BCRYPT);
    $stmt = $db->prepare('INSERT INTO users (role_id, name, email, password_hash, status, created_at) VALUES (:role_id, :name, :email, :password, "active", NOW())');
    $stmt->execute([
        ':role_id' => $user['role_id'],
        ':name' => $user['name'],
        ':email' => $user['email'],
        ':password' => $hashed
    ]);
    echo "Created {$user['role']} user: {$user['email']} / {$user['password']}\n";
}
?>
