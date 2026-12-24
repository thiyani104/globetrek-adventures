<?php
// scripts/seed_test_users.php
// Seed testing accounts for admin, staff, and customer.
// Run via CLI: php C:/wamp64/www/globetrek-adventures/scripts/seed_test_users.php

require_once __DIR__ . '/../config/Database.php';

try {
    $db = (new Database())->getConnection();
    // Ensure roles exist (id => name)
    $roles = [
        1 => 'admin',
        2 => 'staff',
        3 => 'customer',
    ];
    // Insert roles if missing
    $existingRoles = [];
    $stmt = $db->query('SELECT id, name FROM roles');
    foreach ($stmt->fetchAll() as $row) {
        $existingRoles[$row['id']] = $row['name'];
    }
    foreach ($roles as $id => $name) {
        if (!isset($existingRoles[$id])) {
            $insertRole = $db->prepare('INSERT INTO roles (id, name) VALUES (:id, :name)');
            $insertRole->execute([':id' => $id, ':name' => $name]);
        }
    }

    $users = [
        [
            'role_id'   => 1,
            'name'      => 'Admin User',
            'email'     => 'admin@globetrek.local',
            'password'  => 'AdminPass123!',
            'status'    => 'active',
        ],
        [
            'role_id'   => 2,
            'name'      => 'Staff User',
            'email'     => 'staff@globetrek.local',
            'password'  => 'StaffPass123!',
            'status'    => 'active',
        ],
        [
            'role_id'   => 3,
            'name'      => 'Customer User',
            'email'     => 'traveler@globetrek.local',
            'password'  => 'CustomerPass123!',
            'status'    => 'active',
        ],
    ];

    foreach ($users as $u) {
        // Check if user already exists
        $check = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $check->execute([':email' => $u['email']]);
        if ($check->fetch()) {
            echo "User {$u['email']} already exists, skipping.\n";
            continue;
        }
        $hashed = password_hash($u['password'], PASSWORD_BCRYPT);
        $stmt = $db->prepare(
            'INSERT INTO users (role_id, name, email, password_hash, status, created_at) VALUES (:role_id, :name, :email, :password_hash, :status, NOW())'
        );
        $stmt->execute([
            ':role_id'       => $u['role_id'],
            ':name'          => $u['name'],
            ':email'         => $u['email'],
            ':password_hash' => $hashed,
            ':status'        => $u['status'],
        ]);
        echo "Created {$u['email']} (role_id {$u['role_id']}).\n";
    }

    echo "Seeding complete.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
