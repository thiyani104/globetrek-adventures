<?php
/**
 * Migration: add category and image_url columns to transport_services.
 * Also creates an index on category for faster filtering.
 */
require_once __DIR__ . '/../config/Database.php';

$database = new Database();
$pdo = $database->getConnection();

try {
    $sql = "
        ALTER TABLE `transport_services`
        ADD COLUMN `category` ENUM('Taxi','Luxury Car','Van','Mini Bus','Bike') NOT NULL AFTER `type`,
        ADD COLUMN `image_url` VARCHAR(255) NULL AFTER `category`;
    ";
    $pdo->exec($sql);
    // Index for quick category lookup
    $pdo->exec('CREATE INDEX idx_transport_category ON transport_services(`category`)');
    echo "[OK] transport_services altered with category and image_url.\n";
} catch (Exception $e) {
    echo "[ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
