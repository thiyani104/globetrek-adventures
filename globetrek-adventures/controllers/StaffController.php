<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../config/Database.php';

class StaffController
{
    /**
     * Enforce a strict administrative guard access loop
     */
    private function enforceAdminAccess(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // 1 = Admin role identifier mapped from your roles table database snap
        $roleId = isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : 0;
        
        if ($roleId !== 1) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Access Denied: Only platform administrators can modify staff members.']);
            exit();
        }
    }

    /** Render staff management page (admin view) */
    public function list(): void
    {
        $this->enforceAdminAccess();
        include __DIR__ . '/../views/staff/list.php';
    }

    /** Return JSON data of staff users (used by JS) */
    public function listData(): void
    {
        $this->enforceAdminAccess();
        header('Content-Type: application/json');
        
        // Get all users, then filter staff role (assumed role_id = 2)
        $all = User::getAll();
        $staff = array_filter($all, fn($u) => (int)$u['role_id'] === 2);
        echo json_encode(['success' => true, 'users' => array_values($staff)]);
    }

    /** Create a new staff member */
    public function create(): void
    {
        $this->enforceAdminAccess();
        header('Content-Type: application/json');
        
        $data = $_POST; 
        if (empty($data)) {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
        }

        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            return;
        }

        $name = trim((string)($data['name'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            return;
        }

        try {
            $db = (new Database())->getConnection();
            
            // 🟢 FIXED: Changed column 'password' to 'password_hash' to align with the users database table layout
            $sql = "INSERT INTO users (name, email, password_hash, role_id, status) VALUES (:name, :email, :password, :role_id, 'active')";
            $stmt = $db->prepare($sql);
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            
            $result = $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => $hashed,
                ':role_id' => 2, 
            ]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Staff member created successfully with custom login credentials.']);
            } else {
                $errorInfo = $stmt->errorInfo();
                echo json_encode([
                    'success' => false, 
                    'message' => 'MySQL Error [' . $errorInfo[1] . ']: ' . $errorInfo[2]
                ]);
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'System Execution Exception: ' . $e->getMessage()
            ]);
        }
    }

    /** Edit existing staff member */
    public function edit(): void
    {
        $this->enforceAdminAccess();
        header('Content-Type: application/json');
        
        $data = $_POST;
        if (empty($data)) {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
        }

        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            return;
        }

        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid staff ID.']);
            return;
        }

        $update = [];
        if (isset($data['name'])) $update['name'] = trim((string)$data['name']);
        if (isset($data['email'])) $update['email'] = trim((string)$data['email']);
        if (isset($data['role_id'])) $update['role_id'] = (int)$data['role_id'];
        if (isset($data['status'])) $update['status'] = $data['status'];
        
        $result = User::update($id, $update);
        echo json_encode(['success' => $result, 'message' => $result ? 'Staff updated.' : 'Failed to update staff.']);
    }

    /** Activate / deactivate staff */
    public function toggleStatus(): void
    {
        $this->enforceAdminAccess();
        header('Content-Type: application/json');
        
        $data = $_POST;
        if (empty($data)) {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
        }

        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            return;
        }

        $id = (int)($data['id'] ?? 0);
        $status = $data['status'] ?? '';
        
        if ($id <= 0 || !in_array($status, ['active', 'inactive'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
            return;
        }

        $result = User::setStatus($id, $status);
        echo json_encode(['success' => $result, 'message' => $result ? 'Status updated.' : 'Failed to update status.']);
    }

    /** Reset staff password */
    public function resetPassword(): void
    {
        $this->enforceAdminAccess();
        header('Content-Type: application/json');
        
        $data = $_POST;
        if (empty($data)) {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
        }

        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            return;
        }

        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid staff ID.']);
            return;
        }

        $newPass = bin2hex(random_bytes(4)); 
        $hashed = password_hash($newPass, PASSWORD_BCRYPT);
        $result = User::update($id, ['password_hash' => $hashed]); // Updated schema naming convention here too
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Password reset.', 'new_password' => $newPass]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reset password.']);
        }
    }

    /** Purge/Remove a staff account out of the system cleanly */
    public function delete(): void
    {
        $this->enforceAdminAccess();
        header('Content-Type: application/json');
        
        $data = $_POST;
        if (empty($data)) {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
        }

        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            return;
        }

        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid staff parameters provided.']);
            return;
        }

        $db = (new Database())->getConnection();
        // Securely delete from the system table by filtering on ID and role_id = 2 to guard admin accounts
        $stmt = $db->prepare("DELETE FROM users WHERE id = :id AND role_id = 2");
        $result = $stmt->execute([':id' => $id]);

        if ($result && $stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Staff member credentials permanently purged from system records.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Unable to delete resource. Target row was not found or is protected.']);
        }
    }
}