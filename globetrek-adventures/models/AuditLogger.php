<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

class AuditLogger {
    /**
     * Create a log entry in the activity_logs table.
     */
    public static function log(?int $userId, ?string $userRole, string $action, string $details): bool {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                return false;
            }

            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Browser';
            
            // Limit user agent details length to fit in database column
            $userAgent = mb_strimwidth($userAgent, 0, 255, '');

            // Determine user role if null
            if ($userId !== null && $userRole === null) {
                $stmt = $db->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = :id");
                $stmt->execute([':id' => $userId]);
                $roleName = $stmt->fetchColumn();
                $userRole = $roleName ? strtolower((string)$roleName) : 'guest';
            } elseif ($userRole === null) {
                $userRole = 'guest';
            }

            $sql = "INSERT INTO activity_logs (user_id, user_role, action, ip_address, user_agent, details, created_at)
                    VALUES (:user_id, :user_role, :action, :ip_address, :user_agent, :details, NOW())";
            
            $stmt = $db->prepare($sql);
            return $stmt->execute([
                ':user_id' => $userId,
                ':user_role' => strtolower($userRole),
                ':action' => strtoupper($action),
                ':ip_address' => $ipAddress,
                ':user_agent' => $userAgent,
                ':details' => $details
            ]);
        } catch (Exception $e) {
            error_log("Error in AuditLogger::log: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch logs with filters.
     */
    public static function getLogs(array $filters = []): array {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                return [];
            }

            $sql = "SELECT al.*, u.name AS user_name, u.email AS user_email
                    FROM activity_logs al
                    LEFT JOIN users u ON al.user_id = u.id
                    WHERE 1=1";
            $params = [];

            if (!empty($filters['action'])) {
                $sql .= " AND al.action = :action";
                $params[':action'] = $filters['action'];
            }

            if (!empty($filters['role'])) {
                $sql .= " AND al.user_role = :role";
                $params[':role'] = $filters['role'];
            }

            if (!empty($filters['start_date'])) {
                $sql .= " AND al.created_at >= :start_date";
                $params[':start_date'] = $filters['start_date'] . ' 00:00:00';
            }

            if (!empty($filters['end_date'])) {
                $sql .= " AND al.created_at <= :end_date";
                $params[':end_date'] = $filters['end_date'] . ' 23:59:59';
            }

            if (!empty($filters['search'])) {
                $sql .= " AND (al.details LIKE :search 
                               OR al.ip_address LIKE :search 
                               OR al.action LIKE :search 
                               OR u.name LIKE :search 
                               OR u.email LIKE :search)";
                $params[':search'] = '%' . $filters['search'] . '%';
            }

            $sql .= " ORDER BY al.created_at DESC";

            if (isset($filters['limit']) && isset($filters['offset'])) {
                $sql .= " LIMIT :limit OFFSET :offset";
                $stmt = $db->prepare($sql);
                foreach ($params as $key => $val) {
                    $stmt->bindValue($key, $val);
                }
                $stmt->bindValue(':limit', (int)$filters['limit'], PDO::PARAM_INT);
                $stmt->bindValue(':offset', (int)$filters['offset'], PDO::PARAM_INT);
                $stmt->execute();
            } else {
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
            }

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error in AuditLogger::getLogs: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Count total logs matching filters.
     */
    public static function getLogsCount(array $filters = []): int {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                return 0;
            }

            $sql = "SELECT COUNT(*)
                    FROM activity_logs al
                    LEFT JOIN users u ON al.user_id = u.id
                    WHERE 1=1";
            $params = [];

            if (!empty($filters['action'])) {
                $sql .= " AND al.action = :action";
                $params[':action'] = $filters['action'];
            }

            if (!empty($filters['role'])) {
                $sql .= " AND al.user_role = :role";
                $params[':role'] = $filters['role'];
            }

            if (!empty($filters['start_date'])) {
                $sql .= " AND al.created_at >= :start_date";
                $params[':start_date'] = $filters['start_date'] . ' 00:00:00';
            }

            if (!empty($filters['end_date'])) {
                $sql .= " AND al.created_at <= :end_date";
                $params[':end_date'] = $filters['end_date'] . ' 23:59:59';
            }

            if (!empty($filters['search'])) {
                $sql .= " AND (al.details LIKE :search 
                               OR al.ip_address LIKE :search 
                               OR al.action LIKE :search 
                               OR u.name LIKE :search 
                               OR u.email LIKE :search)";
                $params[':search'] = '%' . $filters['search'] . '%';
            }

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Error in AuditLogger::getLogsCount: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get unique action types for filter dropdown.
     */
    public static function getUniqueActions(): array {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if ($db) {
                $stmt = $db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action ASC");
                return $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
            return [];
        } catch (Exception $e) {
            error_log("Error in getUniqueActions: " . $e->getMessage());
            return [];
        }
    }
}
