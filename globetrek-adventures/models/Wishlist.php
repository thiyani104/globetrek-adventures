<?php
declare(strict_types=1);

class Wishlist {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Add a tour package to user's wishlist.
     */
    public function add(int $userId, int $packageId): bool {
        // Try the singular 'wishlist' table first, fall back to plural if needed
        try {
            $sql = "INSERT INTO wishlist (user_id, package_id, created_at) VALUES (:user_id, :package_id, NOW())";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':user_id' => $userId,
                ':package_id' => $packageId
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return true; // Duplicate entry means it's already wishlisted
            }
            
            // Fallback attempt to the 'wishlists' table variant
            try {
                $sql = "INSERT INTO wishlists (user_id, package_id) VALUES (:user_id, :package_id)";
                $stmt = $this->db->prepare($sql);
                return $stmt->execute([
                    ':user_id' => $userId,
                    ':package_id' => $packageId
                ]);
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') return true;
                error_log("Error in Wishlist::add fallback: " . $ex->getMessage());
                return false;
            }
        }
    }

    /**
     * Remove a tour package from user's wishlist.
     */
    public function remove(int $userId, int $packageId): bool {
        try {
            $sql = "DELETE FROM wishlist WHERE user_id = :user_id AND package_id = :package_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId, ':package_id' => $packageId]);
            
            // Also run against plural table variant to ensure total removal
            $sqlPlural = "DELETE FROM wishlists WHERE user_id = :user_id AND package_id = :package_id";
            $stmtPlural = $this->db->prepare($sqlPlural);
            $stmtPlural->execute([':user_id' => $userId, ':package_id' => $packageId]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Error in Wishlist::remove: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if a tour package is wishlisted by a user.
     */
    public function isWishlisted(int $userId, int $packageId): bool {
        try {
            $sql = "SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id AND package_id = :package_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId, ':package_id' => $packageId]);
            if ((int)$stmt->fetchColumn() > 0) return true;

            // Fallback plural verification check
            $sqlPlural = "SELECT COUNT(*) FROM wishlists WHERE user_id = :user_id AND package_id = :package_id";
            $stmtPlural = $this->db->prepare($sqlPlural);
            $stmtPlural->execute([':user_id' => $userId, ':package_id' => $packageId]);
            return (int)$stmtPlural->fetchColumn() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Get details of all packages in a user's wishlist.
     */
    public function getUserWishlist(int $userId): array {
        // Detect which table has rows or structure
        $targetTable = 'wishlist';
        try {
            $this->db->query("SELECT 1 FROM wishlist LIMIT 1");
        } catch (Exception $e) {
            $targetTable = 'wishlists';
        }

        $sql = "SELECT w.id AS wishlist_id, p.id AS package_id, p.title, p.price, p.duration_days, p.description,
                       d.name AS destination_name, d.country AS destination_country, c.name AS category_name
                FROM {$targetTable} w
                JOIN tour_packages p ON w.package_id = p.id
                JOIN destinations d ON p.destination_id = d.id
                JOIN package_categories c ON p.category_id = c.id
                WHERE w.user_id = :user_id AND p.deleted_at IS NULL AND p.status = 'active'";
                
        if ($targetTable === 'wishlist') {
            $sql .= " ORDER BY w.created_at DESC";
        }
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in Wishlist::getUserWishlist: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get the count of packages in a user's wishlist.
     */
    public function getWishlistCount(int $userId): int {
        try {
            $sql = "SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            try {
                $sql = "SELECT COUNT(*) FROM wishlists WHERE user_id = :user_id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([':user_id' => $userId]);
                return (int)$stmt->fetchColumn();
            } catch (PDOException $ex) {
                return 0;
            }
        }
    }
}