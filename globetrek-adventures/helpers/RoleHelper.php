<?php
declare(strict_types=1);
/**
 * Helper for unified role retrieval.
 *
 * Primary source: $_SESSION['role'] (string).
 * Fallback: integer $_SESSION['role_id'] mapped to role name.
 */
function getCurrentRole(): string
{
    if (!empty($_SESSION['role']) && is_string($_SESSION['role'])) {
        return strtolower($_SESSION['role']);
    }
    $map = [
        1 => 'admin',
        2 => 'staff',
        3 => 'customer',
    ];
    $roleId = $_SESSION['role_id'] ?? null;
    if (is_int($roleId) || ctype_digit((string)$roleId)) {
        $roleId = (int)$roleId;
        return $map[$roleId] ?? '';
    }
    return '';
}
/**
 * @deprecated Use getCurrentRole() instead of directly accessing $_SESSION['role_id'].
 */
function getCurrentRoleId(): ?int
{
    return $_SESSION['role_id'] ?? null;
}
?>
