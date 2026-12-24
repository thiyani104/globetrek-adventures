<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/RoleHelper.php';

class AdminController {
    private Admin $adminModel;

    public function __construct() {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                throw new Exception("Unable to establish a secure database connection.");
            }
            $this->adminModel = new Admin($db);
        } catch (Exception $e) {
            error_log("Database initialization error in AdminController: " . $e->getMessage());
            $this->sendResponse(false, "System error initializing admin backend components.", 500);
        }
    }

    /**
     * Dispatch incoming POST routes for AJAX Fetch actions.
     */
    public function handleRequest(): void {
        session_start();
        header('Content-Type: application/json');

        // Force Admin authentication
        $role = getCurrentRole(); // unified role retrieval
        $isAdmin = ($role === 'admin'); // role_id fallback deprecated

        if (!$userId || !$isAdmin) {
            $this->sendResponse(false, "Unauthorized access. Administrator privileges required.", 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendResponse(false, "Invalid request method.", 405);
        }

        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?? [];
        $action = $data['action'] ?? $_GET['action'] ?? '';

        switch ($action) {
            case 'get_analytics':
                $this->getAnalytics();
                break;
            case 'user_list':
                $this->listUsers($data);
                break;
            case 'user_save':
                $this->saveUser($data);
                break;
            case 'user_delete':
                $this->deleteUser($data);
                break;
            case 'log_audit':
                $this->getLogs();
                break;
            default:
                $this->sendResponse(false, "Action parameter unrecognized.", 400);
        }
    }

    /**
     * Compile consolidated analytics data for Chart.js.
     */
    private function getAnalytics(): void {
        try {
            $kpis = $this->adminModel->getKPIMetrics();
            $revenueTrend = $this->adminModel->getMonthlyRevenueTrend();
            $popularity = $this->adminModel->getPackagePopularity();
            $categories = $this->adminModel->getCategorySplit();

            echo json_encode([
                'success' => true,
                'kpis' => $kpis,
                'charts' => [
                    'revenue' => $revenueTrend,
                    'packages' => $popularity,
                    'categories' => $categories
                ]
            ]);
            exit;
        } catch (Exception $e) {
            $this->sendResponse(false, "Failed to load dashboard analytics: " . $e->getMessage(), 500);
        }
    }

    /**
     * List user accounts.
     */
    private function listUsers(array $data): void {
        $roleId = isset($data['role_id']) ? (int)$data['role_id'] : 0;
        $users = $this->adminModel->getUsers($roleId);
        echo json_encode([
            'success' => true,
            'users' => $users
        ]);
        exit;
    }

    /**
     * Save/Edit user account details.
     */
    private function saveUser(array $data): void {
        $name = isset($data['name']) ? trim((string)$data['name']) : '';
        $email = isset($data['email']) ? trim((string)$data['email']) : '';
        $roleId = isset($data['role_id']) ? (int)$data['role_id'] : 0;
        $status = isset($data['status']) ? trim((string)$data['status']) : '';
        $id = isset($data['id']) ? (int)$data['id'] : 0;

        if (empty($name) || empty($email) || $roleId <= 0 || empty($status)) {
            $this->sendResponse(false, "All fields (Name, Email, Role, and Status) are required.", 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sendResponse(false, "Please provide a valid email address.", 400);
        }

        // Validate status options
        $validStatuses = ['active', 'inactive', 'suspended'];
        if (!in_array($status, $validStatuses, true)) {
            $this->sendResponse(false, "Invalid user status setting.", 400);
        }

        try {
            $success = $this->adminModel->saveUser($data);
            if ($success) {
                $msg = $id > 0 ? "User account updated successfully." : "New user account created successfully.";
                $this->sendResponse(true, $msg, 200);
            } else {
                $this->sendResponse(false, "Error saving user details in database.", 500);
            }
        } catch (Exception $e) {
            $this->sendResponse(false, $e->getMessage(), 500);
        }
    }

    /**
     * Soft delete user account.
     */
    private function deleteUser(array $data): void {
        $id = isset($data['id']) ? (int)$data['id'] : 0;
        if ($id <= 0) {
            $this->sendResponse(false, "Invalid user ID mapping.", 400);
        }

        // Prevent self-deletion
        if ($id === (int)$_SESSION['user_id']) {
            $this->sendResponse(false, "Action Denied: You cannot delete your own logged-in account.", 400);
        }

        $success = $this->adminModel->deleteUser($id);
        if ($success) {
            $this->sendResponse(true, "User account has been successfully deactivated.", 200);
        } else {
            $this->sendResponse(false, "Database error deactivating user account.", 500);
        }
    }

    /**
     * Get system activity logs.
     */
    private function getLogs(): void {
        try {
            $logs = $this->adminModel->getSystemLogs(80);
            echo json_encode([
                'success' => true,
                'logs' => $logs
            ]);
            exit;
        } catch (Exception $e) {
            $this->sendResponse(false, "Error retrieving system logs: " . $e->getMessage(), 500);
        }
    }

    /**
     * Send standard JSON response.
     */
    private function sendResponse(bool $success, string $message, int $statusCode = 200): void {
        http_response_code($statusCode);
        echo json_encode([
            'success' => $success,
            'message' => $message
        ]);
        exit;
    }
}

// Check direct API execution
if (basename($_SERVER['SCRIPT_FILENAME']) === 'AdminController.php') {
    $controller = new AdminController();
    $controller->handleRequest();
}
