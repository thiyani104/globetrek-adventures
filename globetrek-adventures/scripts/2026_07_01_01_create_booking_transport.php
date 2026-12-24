<?php
/**
 * Migration: create booking_transport pivot table linking package bookings to transport services.
 * Run via scripts/migrate_transport_module.php
 */
require_once __DIR__ . '/../config/Database.php';

$database = new Database();
$pdo = $database->getConnection();

try {
    // Ensure foreign key checks are enabled
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $sql = "
        CREATE TABLE IF NOT EXISTS `booking_transport` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `booking_id` INT NOT NULL,
            `transport_id` INT NOT NULL,
            `quantity` INT NOT NULL DEFAULT 1,
            `price_per_unit` DECIMAL(10,2) NOT NULL,
            `total_price` DECIMAL(10,2) NOT NULL,
            `status` ENUM('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `fk_bt_booking` (`booking_id`),
            KEY `fk_bt_transport` (`transport_id`),
            CONSTRAINT `fk_bt_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT `fk_bt_transport` FOREIGN KEY (`transport_id`) REFERENCES `transport_services` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT `chk_bt_quantity` CHECK (`quantity` > 0),
            CONSTRAINT `chk_bt_total_price` CHECK (`total_price` >= 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);
    echo "[OK] booking_transport table created successfully.\n";
} catch (Exception $e) {
    echo "[ERROR] Failed to create booking_transport: " . $e->getMessage() . "\n";
    exit(1);
}
?>
