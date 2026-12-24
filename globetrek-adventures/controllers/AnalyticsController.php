<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Analytics.php';

class AnalyticsController {
    private Analytics $analyticsModel;

    public function __construct() {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                throw new Exception("Unable to establish database connection.");
            }
            $this->analyticsModel = new Analytics($db);
        } catch (Exception $e) {
            error_log("Database initialization error in AnalyticsController: " . $e->getMessage());
            $this->sendResponse(false, "System error initializing analytics components.", 500);
        }
    }

    /**
     * Dispatch incoming actions.
     */
    public function handleRequest(): void {
        session_start();
        header('Content-Type: application/json');

        // Check authentication: Only Admin can access analytics
        $userId = $_SESSION['user_id'] ?? null;
        $role = $_SESSION['role'] ?? '';
        $isAdmin = ($role === 'admin' || ($_SESSION['role_id'] ?? 0) === 1);

        if (!$userId || !$isAdmin) {
            $this->sendResponse(false, "Access Denied: Administrative privileges required.", 403);
        }

        $action = $_GET['action'] ?? '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = file_get_contents('php://input');
            $data = json_decode($input, true) ?? [];
            $action = $data['action'] ?? $action;
        }

        switch ($action) {
            case 'get_analytics_data':
                $this->getAnalyticsData();
                break;
            default:
                $this->sendResponse(false, "Action parameter unrecognized.", 400);
        }
    }

    /**
     * Compile and output all JSON analytics aggregates.
     */
    private function getAnalyticsData(): void {
        $kpis = $this->analyticsModel->getKPIs();
        
        $charts = [
            'revenue' => $this->analyticsModel->getMonthlyRevenue(),
            'bookings' => $this->analyticsModel->getMonthlyBookings(),
            'destinations' => $this->analyticsModel->getPopularDestinations(),
            'packages' => $this->analyticsModel->getPackagePerformance(),
            'growth' => $this->analyticsModel->getCustomerGrowth(),
            'distribution' => $this->analyticsModel->getBookingStatusDistribution()
        ];

        echo json_encode([
            'success' => true,
            'kpis' => $kpis,
            'charts' => $charts
        ]);
        exit;
    }

    /**
     * Send structured JSON response.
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
if (basename($_SERVER['SCRIPT_FILENAME']) === 'AnalyticsController.php') {
    $controller = new AnalyticsController();
    $controller->handleRequest();
}
