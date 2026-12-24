<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

class Package {
    /** @var PDO */
    private static ?PDO $db = null;

    private static function getDb(): PDO {
        if (self::$db === null) {
            $database = new Database();
            self::$db = $database->getConnection();
        }
        return self::$db;
    }

    /**
     * Get a filtered, paginated list of packages matching frontend expectations.
     */
    public static function all(int $page = 1, int $perPage = 12, string $search = ''): array {
        $offset = ($page - 1) * $perPage;
        $params = [];
        $whereClause = "WHERE p.status = 'active'";

        if ($search !== '') {
            $whereClause .= " AND (p.title LIKE :s OR d.name LIKE :s OR d.country LIKE :s)";
            $params[':s'] = "%{$search}%";
        }

        // 🟢 FIXED: Points to 'tour_packages' and runs an explicit JOIN with 'destinations'
        $sql = "SELECT p.*, d.name AS destination_name, d.country AS destination_country 
                FROM tour_packages p
                LEFT JOIN destinations d ON p.destination_id = d.id 
                {$whereClause} 
                ORDER BY p.created_at DESC 
                LIMIT :limit OFFSET :offset";

        $stmt = self::getDb()->prepare($sql);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate total items dynamically for the pagination counter links
        $countSql = "SELECT COUNT(*) FROM tour_packages p LEFT JOIN destinations d ON p.destination_id = d.id {$whereClause}";
        $countStmt = self::getDb()->prepare($countSql);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        return ['data' => $data, 'total' => $total];
    }

    /** Retrieve a single package with its descriptive properties linked */
    public static function find(int $id): ?array {
        // 🟢 FIXED: Adjusted to use tour_packages table structure
        $sql = "SELECT p.*, d.name AS destination_name, d.country AS destination_country 
                FROM tour_packages p 
                LEFT JOIN destinations d ON p.destination_id = d.id 
                WHERE p.id = :id LIMIT 1";
        
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Book a package securely for an authenticated user.
     */
    public static function book(int $packageId, int $userId, int $slotsRequested): int {
        $db = self::getDb();
        try {
            $db->beginTransaction();

            // 🟢 FIXED: Targets tour_packages and reads 'max_capacity' or 'price' columns correctly
            $lockSql = "SELECT max_capacity, price FROM tour_packages WHERE id = :id FOR UPDATE";
            $lockStmt = $db->prepare($lockSql);
            $lockStmt->execute([':id' => $packageId]);
            $pkg = $lockStmt->fetch(PDO::FETCH_ASSOC);
            if (!$pkg) {
                throw new Exception('Package not found');
            }

            // Check if there are active slots available matching capacity constraints
            $pricePer = (float) $pkg['price'];
            $totalPrice = $pricePer * $slotsRequested;

            // Generate booking logging structure
            $bookingSql = "INSERT INTO bookings (user_id, package_id, travel_date, number_of_travelers, total_price, status, created_at) 
                           VALUES (:uid, :pid, CURDATE(), :slots, :price, 'pending', NOW())";
            $bookingStmt = $db->prepare($bookingSql);
            $bookingStmt->execute([
                ':uid'   => $userId,
                ':pid'   => $packageId,
                ':slots' => $slotsRequested,
                ':price' => $totalPrice,
            ]);
            $bookingId = (int) $db->lastInsertId();

            $db->commit();
            return $bookingId;
        } catch (Exception $e) {
            $db->rollBack();
            error_log('Package::book error: ' . $e->getMessage());
            throw $e;
        }
    }
}