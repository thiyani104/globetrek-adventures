<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class AuthMiddleware {
    const SESSION_TIMEOUT = 1800; // 30 minutes

    /**
     * Initialize session timeout check.
     */
    public static function checkSessionTimeout(): void {
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > self::SESSION_TIMEOUT) {
                // Session expired
                session_unset();
                session_destroy();
                header('Location: /globetrek-adventures/views/auth/login.php?timeout=1');
                exit;
            }
        }
        $_SESSION['last_activity'] = time();
    }

    /**
     * Enforce that a user is logged in.
     */
    public static function requireLogin(): void {
        if (empty($_SESSION['user_id'])) {
            header('Location: /globetrek-adventures/views/auth/login.php');
            exit;
        }
    }

    /**
     * Enforce that the current user has one of the allowed roles.
     * @param array $allowedRoles List of role strings e.g. ['admin','staff']
     */
    public static function requireRoles(array $allowedRoles): void {
        self::requireLogin();
        $role = strtolower((string)($_SESSION['role'] ?? ''));
        if (!in_array($role, $allowedRoles, true)) {
            // Unauthorized access
            header('Location: /globetrek-adventures/views/auth/login.php?unauthorized=1');
            exit;
        }
    }
}
?>
