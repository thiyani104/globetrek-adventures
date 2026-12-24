<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Wishlist.php';

class WishlistController {
    private Wishlist $wishlistModel;

    public function __construct() {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                throw new Exception("Unable to establish a database connection.");
            }
            $this->wishlistModel = new Wishlist($db);
        } catch (Exception $e) {
            error_log("Database initialization error in WishlistController: " . $e->getMessage());
            $this->sendResponse(false, "System error initializing wishlist backend components.", 500);
        }
    }

    /**
     * Dispatch incoming POST routes for AJAX Fetch actions.
     */
    public function handleRequest(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        header('Content-Type: application/json');

        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?? [];
        
        // 🟢 FIXED: Fallback parsing route ensures parameters are fetched from either POST body or query parameters
        $action = $data['action'] ?? $_GET['action'] ?? '';

        if ($action === 'count') {
            $this->getWishlistCount();
            return;
        }

        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            $this->sendResponse(false, "You must be logged in to manage your wishlist.", 401);
        }

        switch ($action) {
            case 'add':
                $this->addToWishlist($data, (int)$userId);
                break;
            case 'remove':
                $this->removeFromWishlist($data, (int)$userId);
                break;
            case 'check':
                $this->checkWishlist($data, (int)$userId);
                break;
            default:
                $this->sendResponse(false, "Action parameter unrecognized: " . $action, 400);
        }
    }

    private function addToWishlist(array $data, int $userId): void {
        $packageId = isset($data['package_id']) ? (int)$data['package_id'] : 0;
        if ($packageId <= 0) {
            $this->sendResponse(false, "Invalid package ID.", 400);
        }

        $success = $this->wishlistModel->add($userId, $packageId);
        if ($success) {
            $this->sendResponse(true, "Package successfully added to your wishlist!");
        } else {
            $this->sendResponse(false, "Failed to add package to wishlist.", 500);
        }
    }

    private function removeFromWishlist(array $data, int $userId): void {
        $packageId = isset($data['package_id']) ? (int)$data['package_id'] : 0;
        if ($packageId <= 0) {
            $this->sendResponse(false, "Invalid package ID.", 400);
        }

        $success = $this->wishlistModel->remove($userId, $packageId);
        if ($success) {
            $this->sendResponse(true, "Package removed from your wishlist.");
        } else {
            $this->sendResponse(false, "Failed to remove package from wishlist.", 500);
        }
    }

    private function checkWishlist(array $data, int $userId): void {
        $packageId = isset($data['package_id']) ? (int)$data['package_id'] : 0;
        if ($packageId <= 0) {
            $this->sendResponse(false, "Invalid package ID.", 400);
        }

        $isWishlisted = $this->wishlistModel->isWishlisted($userId, $packageId);
        echo json_encode([
            'success' => true,
            'is_wishlisted' => $isWishlisted
        ]);
        exit;
    }

    private function getWishlistCount(): void {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            echo json_encode(['success' => true, 'count' => 0]);
            exit;
        }

        $count = $this->wishlistModel->getWishlistCount((int)$userId);
        echo json_encode(['success' => true, 'count' => $count]);
        exit;
    }

    private function sendResponse(bool $success, string $message, int $statusCode = 200): void {
        http_response_code($statusCode);
        echo json_encode(['success' => $success, 'message' => $message]);
        exit;
    }
}

// 🟢 FIXED: Ensures initialization loop processes requests dynamically on both direct and routed file inclusion steps
$controller = new WishlistController();
$controller->handleRequest();