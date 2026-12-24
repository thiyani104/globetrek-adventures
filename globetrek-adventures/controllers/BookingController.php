<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Package.php'; // Synced with active Package model naming
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../helpers/RoleHelper.php';

class BookingController {
    private Booking $bookingModel;
    private TourPackage $packageModel;

    public function __construct() {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                throw new Exception("Unable to establish a secure database connection.");
            }
            $this->bookingModel = new Booking($db);
            $this->packageModel = new TourPackage($db);
        } catch (Exception $e) {
            error_log("Database initialization error in BookingController: " . $e->getMessage());
            $this->sendResponse(false, "System error initializing backend components.", 500);
        }
    }

    /**
     * Dispatch incoming POST routes for AJAX Fetch actions.
     */
    public function handleRequest(): void {
        // FIXED: Safe session wrapper prevents duplicate session notice warnings
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendResponse(false, "Invalid request method.", 405);
        }

        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?? [];
        $action = $data['action'] ?? $_GET['action'] ?? '';

        switch ($action) {
            case 'create':
                $this->createBooking($data);
                break;
            case 'update_status':
                $this->updateStatus($data);
                break;
            case 'generate_report':
                $this->generateReport($data);
                break;
            default:
                $this->sendResponse(false, "Action parameter unrecognized.", 400);
        }
    }

    /**
     * Handle Customer travel booking placement.
     */
    private function createBooking(array $data): void {
        // 1. Role-based Authentication check
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            // FIXED: Using clean login path route destination
            $this->sendResponse(false, "You must be signed in to place a booking. Redirecting to login page...", 401, '/globetrek-adventures/login');
        }

        // 2. Validate inputs
        $packageId = isset($data['package_id']) ? (int)$data['package_id'] : 0;
        $travelDate = isset($data['travel_date']) ? trim((string)$data['travel_date']) : '';
        $travelers = isset($data['travelers']) && is_array($data['travelers']) ? $data['travelers'] : [];

        if ($packageId <= 0 || empty($travelDate) || empty($travelers)) {
            $this->sendResponse(false, "Invalid booking parameters. Package, travel date, and travelers are required.", 400);
        }

        // Validate travel date is in the future
        if (strtotime($travelDate) < strtotime(date('Y-m-d'))) {
            $this->sendResponse(false, "Travel date cannot be in the past.", 400);
        }

        // Validate traveler names
        foreach ($travelers as $index => $t) {
            $fname = trim((string)($t['first_name'] ?? ''));
            $lname = trim((string)($t['last_name'] ?? ''));
            if (empty($fname) || empty($lname)) {
                $this->sendResponse(false, "First name and Last name are required for traveler #" . ($index + 1) . ".", 400);
            }
        }

        // 3. Query Package pricing details
        $package = $this->packageModel->getPackageDetails($packageId);
        if (!$package) {
            $this->sendResponse(false, "Selected package does not exist or is inactive.", 404);
        }

        // Check available capacity
        $availableSeats = $this->packageModel->getAvailableSeats($packageId);
        if ($availableSeats < count($travelers)) {
            $this->sendResponse(false, "Failed to place booking. Only $availableSeats available seats left for this package.", 409);
        }

        // Calculate total price
        $totalPrice = (float)$package['price'] * count($travelers);

        // 4. Create database transaction records
        try {
            $bookingData = [
                'user_id' => $userId,
                'package_id' => $packageId,
                'travel_date' => $travelDate,
                'total_price' => $totalPrice
            ];

            $bookingId = $this->bookingModel->createBooking($bookingData, $travelers);
            // FIXED: Point redirect response destination straight to your customer bookings routing path
            $this->sendResponse(true, "Booking placed successfully! Your invoice has been generated.", 201, '/globetrek-adventures/bookings?success=1');
        } catch (Exception $e) {
            $this->sendResponse(false, "Transaction failed: " . $e->getMessage(), 500);
        }
    }

    /**
     * Handle Staff/Admin status update.
     */
    private function updateStatus(array $data): void {
        $userId = $_SESSION['user_id'] ?? null;
        $role = getCurrentRole(); // unified role retrieval
        $isAuthorized = ($role === 'admin' || $role === 'staff');
        if (!$userId || !$isAuthorized) {
            $this->sendResponse(false, "Unauthorized access. Staff/Admin privileges required.", 403);
        }

        $bookingId = isset($data['booking_id']) ? (int)$data['booking_id'] : 0;
        $status = isset($data['status']) ? trim((string)$data['status']) : '';

        if ($bookingId <= 0 || empty($status)) {
            $this->sendResponse(false, "Booking ID and target status parameters are required.", 400);
        }

        // 2. Perform database update
        $success = $this->bookingModel->updateStatus($bookingId, $status, $userId);
        if ($success) {
            $this->sendResponse(true, "Booking status updated to " . strtoupper($status) . " successfully.", 200);
        } else {
            $this->sendResponse(false, "Failed to update booking status. Verify parameters.", 500);
        }
    }

    /**
     * Handle Admin reporting calls.
     */
    private function generateReport(array $data): void {
        // 1. Authorization check (Admin only)
        $userId = $_SESSION['user_id'] ?? null;
        $role = getCurrentRole();
        $isAdmin = ($role === 'admin');
        if (!$userId || !$isAdmin) {
            $this->sendResponse(false, "Unauthorized access. Administrator privileges required.", 403);
        }

        $startDate = isset($data['start_date']) ? trim((string)$data['start_date']) : '';
        $endDate = isset($data['end_date']) ? trim((string)$data['end_date']) : '';

        if (empty($startDate) || empty($endDate)) {
            $this->sendResponse(false, "Start date and End date filters are required.", 400);
        }

        // 2. Retrieve statistics
        $report = $this->bookingModel->getReportData($startDate, $endDate);
        
        // Compute grand totals
        $totalBookings = 0;
        $totalTravelers = 0;
        $totalRevenue = 0.00;

        foreach ($report as $day) {
            $totalBookings += (int)$day['total_bookings'];
            $totalTravelers += (int)$day['total_travelers'];
            $totalRevenue += (float)$day['total_revenue'];
        }

        echo json_encode([
            'success' => true,
            'report' => $report,
            'summary' => [
                'total_bookings' => $totalBookings,
                'total_travelers' => $totalTravelers,
                'total_revenue' => $totalRevenue
            ]
        ]);
        exit;
    }

    /**
     * Send standard JSON response.
     */
    private function sendResponse(bool $success, string $message, int $statusCode = 200, ?string $redirect = null): void {
        http_response_code($statusCode);
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'redirect' => $redirect
        ]);
        exit;
    }
}

// Check if file is executed directly to listen to incoming API routes
if (basename($_SERVER['SCRIPT_FILENAME']) === 'BookingController.php') {
    $controller = new BookingController();
    $controller->handleRequest();
}