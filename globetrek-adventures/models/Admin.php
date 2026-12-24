<?php
declare(strict_types=1);

class Admin {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Fetch user accounts by role (or all).
     */
    public function getUsers(int $roleId = 0): array {
        $sql = "SELECT u.id, u.role_id, u.name, u.email, u.phone, u.status, u.created_at, r.name AS role_name
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.deleted_at IS NULL";
        
        $params = [];
        if ($roleId > 0) {
            $sql .= " AND u.role_id = :role_id";
            $params[':role_id'] = $roleId;
        }
        $sql .= " ORDER BY u.created_at DESC";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getUsers: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Save user account (Insert or Update).
     */
    public function saveUser(array $data): bool {
        $id = isset($data['id']) ? (int)$data['id'] : 0;
        $roleId = (int)$data['role_id'];
        $name = trim((string)$data['name']);
        $email = trim((string)$data['email']);
        $phone = isset($data['phone']) ? trim((string)$data['phone']) : null;
        $status = trim((string)$data['status']);
        $password = isset($data['password']) ? trim((string)$data['password']) : '';

        try {
            // Check email duplicate
            $dupSql = "SELECT COUNT(*) FROM users WHERE email = :email AND deleted_at IS NULL";
            if ($id > 0) {
                $dupSql .= " AND id != :id";
            }
            $dupStmt = $this->db->prepare($dupSql);
            $dupParams = [':email' => $email];
            if ($id > 0) {
                $dupParams[':id'] = $id;
            }
            $dupStmt->execute($dupParams);
            if ((int)$dupStmt->fetchColumn() > 0) {
                throw new Exception("The email address '$email' is already registered in the system.");
            }

            if ($id > 0) {
                // Update
                $sql = "UPDATE users 
                        SET role_id = :role_id, name = :name, email = :email, phone = :phone, status = :status, updated_at = NOW()
                        WHERE id = :id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':role_id' => $roleId,
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':status' => $status,
                    ':id' => $id
                ]);

                // Update password if provided
                if (!empty($password)) {
                    $passHash = password_hash($password, PASSWORD_BCRYPT);
                    $passSql = "UPDATE users SET password_hash = :password_hash WHERE id = :id";
                    $passStmt = $this->db->prepare($passSql);
                    $passStmt->execute([':password_hash' => $passHash, ':id' => $id]);
                }
            } else {
                // Insert (Password is required for new users)
                if (empty($password)) {
                    throw new Exception("Password is required for new user creation.");
                }
                $passHash = password_hash($password, PASSWORD_BCRYPT);

                $sql = "INSERT INTO users (role_id, name, email, password_hash, phone, status, created_at, updated_at)
                        VALUES (:role_id, :name, :email, :password_hash, :phone, :status, NOW(), NOW())";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':role_id' => $roleId,
                    ':name' => $name,
                    ':email' => $email,
                    ':password_hash' => $passHash,
                    ':phone' => $phone,
                    ':status' => $status
                ]);
            }
            return true;
        } catch (Exception $e) {
            error_log("Error in saveUser: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Soft delete user account.
     */
    public function deleteUser(int $id): bool {
        $sql = "UPDATE users SET deleted_at = NOW(), status = 'inactive' WHERE id = :id";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error in deleteUser: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve aggregate KPI metrics for admin summaries.
     */
    public function getKPIMetrics(): array {
        try {
            // 1. Total Customers count
            $custStmt = $this->db->query("SELECT COUNT(*) FROM users WHERE role_id = 3 AND deleted_at IS NULL");
            $totalCustomers = (int)$custStmt->fetchColumn();

            // 2. Active Packages
            $pkgStmt = $this->db->query("SELECT COUNT(*) FROM tour_packages WHERE status = 'active' AND deleted_at IS NULL");
            $activePackages = (int)$pkgStmt->fetchColumn();

            // 3. Pending bookings review queue
            $bookStmt = $this->db->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending' AND deleted_at IS NULL");
            $pendingBookings = (int)$bookStmt->fetchColumn();

            // 4. Net sales revenue (completed payments minus refunded)
            $revStmt = $this->db->query("
                SELECT 
                    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0.00 END) - 
                    SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0.00 END) AS net_revenue
                FROM payments
            ");
            $netRevenue = (float)$revStmt->fetchColumn();

            return [
                'total_customers' => $totalCustomers,
                'active_packages' => $activePackages,
                'pending_bookings' => $pendingBookings,
                'net_revenue' => max(0.00, $netRevenue)
            ];
        } catch (PDOException $e) {
            error_log("Error in getKPIMetrics: " . $e->getMessage());
            return [
                'total_customers' => 0,
                'active_packages' => 0,
                'pending_bookings' => 0,
                'net_revenue' => 0.00
            ];
        }
    }

    /**
     * Revenue aggregation for past 6 months (for Line Chart).
     */
    public function getMonthlyRevenueTrend(): array {
        $sql = "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month_label,
                       SUM(CASE WHEN status = 'completed' THEN amount ELSE 0.00 END) -
                       SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0.00 END) AS net_revenue
                FROM payments
                WHERE payment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
                ORDER BY month_label ASC";
        try {
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getMonthlyRevenueTrend: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Top performing packages by bookings count (for Bar Chart).
     */
    public function getPackagePopularity(): array {
        $sql = "SELECT tp.title AS package_title, COUNT(b.id) AS bookings_count
                FROM bookings b
                JOIN tour_packages tp ON b.package_id = tp.id
                WHERE b.status != 'cancelled' AND b.deleted_at IS NULL
                GROUP BY tp.id
                ORDER BY bookings_count DESC
                LIMIT 5";
        try {
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getPackagePopularity: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Sales share split by package categories (for Pie Chart).
     */
    public function getCategorySplit(): array {
        $sql = "SELECT pc.name AS category_name,
                       SUM(CASE WHEN p.status = 'completed' THEN p.amount ELSE 0.00 END) -
                       SUM(CASE WHEN p.status = 'refunded' THEN p.amount ELSE 0.00 END) AS category_revenue
                FROM payments p
                JOIN bookings b ON p.booking_id = b.id
                JOIN tour_packages tp ON b.package_id = tp.id
                JOIN package_categories pc ON tp.category_id = pc.id
                GROUP BY pc.id
                ORDER BY category_revenue DESC";
        try {
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getCategorySplit: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch security audit activity logs.
     */
    public function getSystemLogs(int $limit = 100): array {
        $sql = "SELECT al.id, al.user_id, al.action, al.ip_address, al.user_agent, al.details, al.created_at, u.name AS user_name
                FROM activity_logs al
                LEFT JOIN users u ON al.user_id = u.id
                ORDER BY al.created_at DESC
                LIMIT :limit";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getSystemLogs: " . $e->getMessage());
            return [];
        }
    }
}
