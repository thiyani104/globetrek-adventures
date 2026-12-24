<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../helpers/CSRF.php';
require_once __DIR__ . '/../models/User.php';

/**
 * AdminUserController handles CRUD operations for user management by admins.
 */
class AdminUserController {
    /** Render the user list view */
    public function list(): void {
        // Admin protection
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        // Include the view – it will fetch users itself via the User model.
        include __DIR__ . '/../views/admin/users.php';
    }

    /** Search users – expects POST with "search" field */
    public function search(): void {
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        header('Content-Type: application/json');
        $term = trim((string)($_POST['search'] ?? ''));
        $users = User::search($term);
        echo json_encode(['success' => true, 'users' => $users]);
        exit;
    }

    /** Edit a user – expects POST with csrf_token, id and fields */
    public function edit(): void {
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        header('Content-Type: application/json');
        $data = $_POST;
        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid user ID.']);
            exit;
        }
        $updateData = [];
        if (isset($data['name'])) $updateData['name'] = trim($data['name']);
        if (isset($data['email'])) $updateData['email'] = trim($data['email']);
        if (isset($data['role_id'])) $updateData['role_id'] = (int)$data['role_id'];
        if (isset($data['status'])) $updateData['status'] = trim($data['status']);
        $result = User::update($id, $updateData);
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'User updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update user.']);
        }
        exit;
    }

    /** Activate or deactivate a user – expects POST with csrf_token, id, status */
    public function toggleStatus(): void {
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        header('Content-Type: application/json');
        $data = $_POST;
        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }
        $id = (int)($data['id'] ?? 0);
        $status = trim($data['status'] ?? '');
        if ($id <= 0 || ($status !== 'active' && $status !== 'inactive')) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
            exit;
        }
        $result = User::setStatus($id, $status);
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Status updated.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update status.']);
        }
        exit;
    }
}
?>
