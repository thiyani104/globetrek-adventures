<?php
// helpers/CSRF.php
// Simple CSRF token generation and validation utilities

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_check(string $token): bool {
    return hash_equals($_SESSION['_csrf'] ?? '', $token);
}
?>
