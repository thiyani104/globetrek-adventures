<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

class Hotel {
    /**
     * Fetch all active hotels from database rows.
     */
    public static function getAll(): array {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) return [];
            
            $stmt = $db->prepare("SELECT id, name, location, star_rating, price_per_night, contact_phone, email, status FROM hotels WHERE status = 'active' ORDER BY id DESC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error in Hotel::getAll: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create a new hotel row entry inside the database.
     */
    public static function create(array $data): bool {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) return false;

            $stmt = $db->prepare("INSERT INTO hotels (name, location, star_rating, price_per_night, contact_phone, email, status) 
                                  VALUES (:name, :location, :star_rating, :price_per_night, :contact_phone, :email, 'active')");
            return $stmt->execute([
                ':name' => $data['name'],
                ':location' => $data['location'],
                ':star_rating' => (int)$data['star_rating'],
                ':price_per_night' => (float)$data['price_per_night'],
                ':contact_phone' => $data['contact_phone'],
                ':email' => $data['email']
            ]);
        } catch (PDOException $e) {
            error_log("Error in Hotel::create: " . $e->getMessage());
            return false;
        }
    }

    /**
     * soft-delete or remove a hotel by toggle state.
     */
    public static function delete(int $id): bool {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) return false;

            $stmt = $db->prepare("UPDATE hotels SET status = 'inactive' WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error in Hotel::delete: " . $e->getMessage());
            return false;
        }
    }
}