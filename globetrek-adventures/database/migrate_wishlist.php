<?php
$host = 'localhost';
$username = 'root';
$password = '';
$dbName = 'globetrek_db';

try {
    echo "Connecting to MySQL server at $host...\n";
    $conn = new PDO("mysql:host=$host;dbname=$dbName;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "Connected successfully to database '$dbName'!\n";

    $sql = "CREATE TABLE IF NOT EXISTS `wishlist` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `package_id` INT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT `fk_wishlist_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_wishlist_packages` FOREIGN KEY (`package_id`) REFERENCES `tour_packages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `uq_user_package` UNIQUE (`user_id`, `package_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    echo "Executing wishlist table creation SQL...\n";
    $conn->exec($sql);
    echo "Migration Completed: Table 'wishlist' created successfully in database!\n";

} catch (Exception $e) {
    echo "Migration Failed: " . $e->getMessage() . "\n";
    exit(1);
}
