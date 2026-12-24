<?php
require_once __DIR__ . '/../helpers/RoleHelper.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class RoleMiddleware {
    /**
     * Ensure the current logged‑in user has one of the allowed roles.
     * If not, redirect to login with an unauthorized flag.
     *
     * @param array $allowedRoles List of role strings (e.g. ['admin','staff'])
     */
    public static function requireRoles(array $allowedRoles): void {
        // Ensure a session exists (AuthMiddleware already does this, but we double‑check)
        if (empty($_SESSION['user_id'])) {
            header('Location: /globetrek-adventures/views/auth/login.php?unauthorized=1');
            exit;
        }

        $role = strtolower((string)($_SESSION['role'] ?? ''));
        if (!in_array($role, $allowedRoles, true)) {
            // Unauthorized – send them back to login with a flag
            header('Location: /globetrek-adventures/views/auth/login.php?unauthorized=1');
            exit;
        }
    }

    /**
     * Check if the logged‑in user has a specific permission.
     * This reads the `role_permissions` table.
     *
     * @param string $resource The resource name (e.g. 'booking')
     * @param string $action   The action name (e.g. 'manage')
     * @return bool
     */
    public static function hasPermission(string $resource, string $action): bool {
        // NOTE: Direct usage of $_SESSION['role_id'] is deprecated. Prefer $_SESSION['role'] and use RoleHelper::getRoleIdFromString() when needed.
        if (empty($_SESSION['role_id'])) {
            return false;
        }
        // Use the Database helper – assume it exists and returns a PDO instance
        require_once __DIR__ . '/../config/Database.php';
        $db = (new Database())->getConnection();
        $stmt = $db->prepare(
            "SELECT 1 FROM role_permissions WHERE role_id = :role_id AND (resource = :resource OR resource = '*') AND (action = :action OR action = '*') LIMIT 1"
        );
        $stmt->execute([
            ':role_id'   => $_SESSION['role_id'],
            ':resource'  => $resource,
            ':action'    => $action,
        ]);
        return (bool)$stmt->fetchColumn();
    }
}
?>
