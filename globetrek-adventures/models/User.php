<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

/**
 * User model provides basic CRUD helpers for admin management.
 */
class User
{
    /** @var PDO */
    private static ?PDO $db = null;

    private static function getDb(): PDO
    {
        if (self::$db === null) {
            $database = new Database();
            self::$db = $database->getConnection();
        }
        return self::$db;
    }

    /** Fetch all users with role name */
    public static function getAll(): array
    {
        $sql = "SELECT u.id, u.name, u.email, u.status, r.name AS role_name, u.role_id " .
               "FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.id ASC";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Search users by name or email */
    public static function search(string $term): array
    {
        $sql = "SELECT u.id, u.name, u.email, u.status, r.name AS role_name, u.role_id " .
               "FROM users u JOIN roles r ON u.role_id = r.id " .
               "WHERE u.name LIKE :term OR u.email LIKE :term ORDER BY u.id ASC";
        $stmt = self::getDb()->prepare($sql);
        $like = '%' . $term . '%';
        $stmt->execute([':term' => $like]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Get a single user by ID */
    public static function getById(int $id): ?array
    {
        $sql = "SELECT u.id, u.name, u.email, u.status, r.name AS role_name, u.role_id " .
               "FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = :id";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    /** Update user fields */
    public static function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];
        if (isset($data['name'])) {
            $fields[] = 'name = :name';
            $params[':name'] = $data['name'];
        }
        if (isset($data['email'])) {
            $fields[] = 'email = :email';
            $params[':email'] = $data['email'];
        }
        if (isset($data['role_id'])) {
            $fields[] = 'role_id = :role_id';
            $params[':role_id'] = $data['role_id'];
        }
        if (isset($data['status'])) {
            $fields[] = 'status = :status';
            $params[':status'] = $data['status'];
        }
        if (empty($fields)) {
            return false;
        }
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = self::getDb()->prepare($sql);
        return $stmt->execute($params);
    }

    /** Activate or deactivate a user */
    public static function setStatus(int $id, string $status): bool
    {
        $sql = "UPDATE users SET status = :status WHERE id = :id";
        $stmt = self::getDb()->prepare($sql);
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }
}
?>
