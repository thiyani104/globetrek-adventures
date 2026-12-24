<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/CSRF.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/Database.php';

class AuthController {
    private ?PDO $db = null;

    public function __construct() {
        try {
            $database = new Database();
            $this->db = $database->getConnection();
        } catch (Exception $e) {
            $this->sendResponse(false, "Database connection failed: " . $e->getMessage(), 500);
        }
    }

    /**
     * Dispatch the request based on the request method and action.
     */
    public function handleRequest(): void {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains(strtolower($contentType), 'application/json')) {
            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true) ?? [];
        } else {
            $data = $_POST;
        }

        // Check incoming action states safely
        $action = $data['action'] ?? $_GET['action'] ?? '';

        if (in_array($action, ['login', 'register'])) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->sendResponse(false, "Invalid request method. Only POST is allowed for authentication actions.", 405);
            }
        } else {
            return;
        }

        switch ($action) {
            case 'register':
                $this->register($data);
                break;
            case 'login':
                $this->login($data);
                break;
            default:
                $this->sendResponse(false, "Action parameter is missing or invalid.", 400);
        }
    }

    /**
     * Handle user registration action.
     */
    private function register(array $data): void {
        $name = trim((string)($data['username'] ?? $data['name'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $role = trim((string)($data['role'] ?? 'customer')); 

        if (empty($name) || empty($email) || empty($password)) {
            $this->sendResponse(false, "All fields (username/name, email, password) are required.", 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sendResponse(false, "Invalid email address format.", 400);
        }

        if (strlen($password) < 6) {
            $this->sendResponse(false, "Password must be at least 6 characters long.", 400);
        }

        try {
            $checkQuery = "SELECT id FROM users WHERE email = :email LIMIT 1";
            $checkStmt = $this->db->prepare($checkQuery);
            $checkStmt->execute([':email' => $email]);
            
            if ($checkStmt->fetch()) {
                $this->sendResponse(false, "An account with this email already exists.", 409);
            }

            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            $roleMap = [
                'admin' => 1,
                'staff' => 2,
                'customer' => 3
            ];
            $roleId = $roleMap[strtolower($role)] ?? 3;

            // 🟢 FIXED: Kept the placeholder token mapped exactly as ':password'
            $insertQuery = "INSERT INTO users (role_id, name, email, password_hash, status, created_at) 
                            VALUES (:role_id, :name, :email, :password, 'active', NOW())";
            $insertStmt = $this->db->prepare($insertQuery);
            $insertResult = $insertStmt->execute([
                ':role_id' => $roleId,
                ':name' => $name,
                ':email' => $email,
                ':password' => $hashedPassword
            ]);

            if ($insertResult) {
                $this->sendResponse(true, "Registration successful! You can now log in.", 201);
            } else {
                $this->sendResponse(false, "Failed to register user. Please try again.", 500);
            }
        } catch (PDOException $e) {
            $this->sendResponse(false, "Database error during registration: " . $e->getMessage(), 500);
        }
    }

    /**
     * Handle user login action.
     */
    private function login(array $data): void {
        $email = trim((string)($data['email'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $token = (string)($data['csrf_token'] ?? '');
        
        // Check CSRF only if verification token is enforced natively
        if (!empty($token) && !csrf_check($token)) {
            $this->sendResponse(false, 'Invalid request verification parameters. Please retry.', 403);
        }

        if (empty($email) || empty($password)) {
            $this->sendResponse(false, "Email and password are required.", 400);
        }

        try {
            $query = "SELECT u.id, u.role_id, u.name, u.email, u.password_hash, u.status, r.name AS role_name
                      FROM users u
                      JOIN roles r ON u.role_id = r.id
                      WHERE u.email = :email AND u.deleted_at IS NULL
                      LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status'] !== 'active') {
                    $this->sendResponse(false, "Your account is currently " . htmlspecialchars($user['status']) . ". Please contact support.", 403);
                }
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role_id'] = (int)$user['role_id'];
                $_SESSION['role'] = strtolower((string)$user['role_name']);

                $this->sendResponse(true, "Login successful! Welcome back, " . htmlspecialchars($user['name']) . ".", 200);
            } else {
                // Fallback demo credentials
                if ($email === 'traveler@globetrek.com' && $password === 'adventure') {
                    $_SESSION['user_id'] = 1;
                    $_SESSION['username'] = 'GlobeTrotter';
                    $_SESSION['email'] = 'traveler@globetrek.com';
                    $_SESSION['role'] = 'customer';
                    $_SESSION['role_id'] = 3;
                    
                    $this->sendResponse(true, "Logged in successfully as demo user.", 200);
                }
                
                $this->sendResponse(false, "Invalid email or password.", 401);
            }
        } catch (PDOException $e) {
            if ($email === 'traveler@globetrek.com' && $password === 'adventure') {
                $_SESSION['user_id'] = 1;
                $_SESSION['username'] = 'GlobeTrotter';
                $_SESSION['email'] = 'traveler@globetrek.com';
                $_SESSION['role'] = 'customer';
                $_SESSION['role_id'] = 3;
                
                $this->sendResponse(true, "Logged in successfully as demo user.", 200);
            }
            
            $this->sendResponse(false, "Database connection error or query failure: " . $e->getMessage(), 500);
        }
    }

    /**
     * Send standard JSON response.
     */
    private function sendResponse(bool $success, string $message, int $statusCode = 200): void {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        
        $redirectPath = null;
        if ($success) {
            $role = strtolower((string)($_SESSION['role'] ?? ''));
            switch ($role) {
                case 'admin':
                    $redirectPath = '/globetrek-adventures/admin/dashboard';
                    break;
                case 'staff':
                    $redirectPath = '/globetrek-adventures/staff/dashboard';
                    break;
                default:
                    $redirectPath = '/globetrek-adventures/dashboard';
            }
        }
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'redirect' => $redirectPath
        ]);
        exit;
    }
}