<?php
declare(strict_types=1);

class TourPackage {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Get tour packages applying filters, pagination, and sorting.
     */
    public function getFilteredPackages(array $filters, int $limit, int $offset): array {
        $sql = "SELECT p.*, d.name AS destination_name, d.country AS destination_country, c.name AS category_name
                FROM tour_packages p
                JOIN destinations d ON p.destination_id = d.id
                JOIN package_categories c ON p.category_id = c.id
                WHERE p.deleted_at IS NULL AND p.status = 'active'";

        $params = [];

        if (!empty($filters['destination_id'])) {
            $sql .= " AND p.destination_id = :destination_id";
            $params[':destination_id'] = (int)$filters['destination_id'];
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND p.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $sql .= " AND p.price >= :min_price";
            $params[':min_price'] = (float)$filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $sql .= " AND p.price <= :max_price";
            $params[':max_price'] = (float)$filters['max_price'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (p.title LIKE :search OR p.description LIKE :search_desc)";
            $params[':search'] = '%' . $filters['search'] . '%';
            $params[':search_desc'] = '%' . $filters['search'] . '%';
        }

        $sql .= " ORDER BY p.price ASC LIMIT :limit OFFSET :offset";

        try {
            $stmt = $this->db->prepare($sql);
            
            // Bind value parameters
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            
            // Bind pagination parameters as integers
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getFilteredPackages: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Count total packages matching filters (for pagination math).
     */
    public function getTotalCount(array $filters): int {
        $sql = "SELECT COUNT(*) FROM tour_packages p
                JOIN destinations d ON p.destination_id = d.id
                JOIN package_categories c ON p.category_id = c.id
                WHERE p.deleted_at IS NULL AND p.status = 'active'";

        $params = [];

        if (!empty($filters['destination_id'])) {
            $sql .= " AND p.destination_id = :destination_id";
            $params[':destination_id'] = (int)$filters['destination_id'];
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND p.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $sql .= " AND p.price >= :min_price";
            $params[':min_price'] = (float)$filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $sql .= " AND p.price <= :max_price";
            $params[':max_price'] = (float)$filters['max_price'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (p.title LIKE :search OR p.description LIKE :search_desc)";
            $params[':search'] = '%' . $filters['search'] . '%';
            $params[':search_desc'] = '%' . $filters['search'] . '%';
        }

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error in getTotalCount: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get details of a single package by ID (with Category and Destination).
     */
    public function getPackageDetails(int $id): ?array {
        $sql = "SELECT p.*, d.name AS destination_name, d.country AS destination_country, d.description AS destination_desc, c.name AS category_name
                FROM tour_packages p
                JOIN destinations d ON p.destination_id = d.id
                JOIN package_categories c ON p.category_id = c.id
                WHERE p.id = :id AND p.deleted_at IS NULL AND p.status = 'active'";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return $res ? $res : null;
        } catch (PDOException $e) {
            error_log("Error in getPackageDetails: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Dynamically compute remaining available seats for a package.
     */
    public function getAvailableSeats(int $packageId): int {
        try {
            // Get package maximum capacity
            $capacitySql = "SELECT max_capacity FROM tour_packages WHERE id = :id AND deleted_at IS NULL";
            $capStmt = $this->db->prepare($capacitySql);
            $capStmt->execute([':id' => $packageId]);
            $capacity = $capStmt->fetchColumn();

            if ($capacity === false) {
                return 0;
            }

            // Sum up booked seats for this package (excluding cancelled bookings)
            $bookedSql = "SELECT SUM(number_of_travelers) FROM bookings WHERE package_id = :package_id AND status != 'cancelled' AND deleted_at IS NULL";
            $bookedStmt = $this->db->prepare($bookedSql);
            $bookedStmt->execute([':package_id' => $packageId]);
            $bookedSeats = (int)$bookedStmt->fetchColumn();

            return max(0, (int)$capacity - $bookedSeats);
        } catch (PDOException $e) {
            error_log("Error in getAvailableSeats: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get all active destinations for dropdown select filters.
     */
    public function getAllDestinations(): array {
        try {
            $stmt = $this->db->query("SELECT id, name, country FROM destinations WHERE deleted_at IS NULL AND status = 'active' ORDER BY country ASC, name ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getAllDestinations: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all active package categories for filters.
     */
    public function getAllCategories(): array {
        try {
            $stmt = $this->db->query("SELECT id, name FROM package_categories ORDER BY name ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getAllCategories: " . $e->getMessage());
            return [];
        }
    }
}
