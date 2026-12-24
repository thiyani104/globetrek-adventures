<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../helpers/RoleHelper.php';

class PaymentController {
    private Payment $paymentModel;
    private Booking $bookingModel;

    public function __construct() {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                throw new Exception("Unable to establish a secure database connection.");
            }
            $this->paymentModel = new Payment($db);
            $this->bookingModel = new Booking($db);
        } catch (Exception $e) {
            error_log("Database initialization error in PaymentController: " . $e->getMessage());
            $this->sendResponse(false, "System error initializing backend components.", 500);
        }
    }

    /**
     * Dispatch incoming POST routes for AJAX Fetch actions.
     */
    public function handleRequest(): void {
        session_start();
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendResponse(false, "Invalid request method.", 405);
        }

        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?? [];
        $action = $data['action'] ?? $_GET['action'] ?? '';

        switch ($action) {
            case 'process':
                $this->processPayment($data);
                break;
            case 'refund':
                $this->refund($data);
                break;
            case 'generate_report':
                $this->generateReport($data);
                break;
            default:
                $this->sendResponse(false, "Action parameter unrecognized.", 400);
        }
    }

    /**
     * Process simulated payment gateway submission.
     */
    private function processPayment(array $data): void {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            $this->sendResponse(false, "Authentication required to make payments.", 401);
        }

        $bookingId = isset($data['booking_id']) ? (int)$data['booking_id'] : 0;
        $amount = isset($data['amount']) ? (float)$data['amount'] : 0.00;
        $method = isset($data['payment_method']) ? trim((string)$data['payment_method']) : '';

        if ($bookingId <= 0 || $amount <= 0 || empty($method)) {
            $this->sendResponse(false, "Invalid payment parameters. Booking, amount, and payment method are required.", 400);
        }

        // Verify booking exists, matches current user, and get invoice total
        $booking = $this->bookingModel->getBookingDetails($bookingId);
        if (!$booking) {
            $this->sendResponse(false, "Booking reference not found.", 404);
        }

        // Check ownership (unless Staff/Admin is processing for user, but usually customer pays)
        $role = getCurrentRole(); // unified role retrieval
        $isStaff = ($role === 'admin' || $role === 'staff');
        if ($booking['user_id'] !== $userId && !$isStaff) {
            $this->sendResponse(false, "Access Denied: You do not own this booking.", 403);
        }

        // Check if invoice is already paid
        if ($booking['invoice_status'] === 'paid') {
            $this->sendResponse(false, "This booking has already been paid.", 400);
        }

        // Prevent tampering: Compare payment amount with invoice total amount
        $invoiceTotal = (float)$booking['total_amount'];
        if (abs($amount - $invoiceTotal) > 0.01) {
            $this->sendResponse(false, "Payment amount mismatch. Expected: $" . number_format($invoiceTotal, 2), 400);
        }

        // Validate method specific parameters
        $transactionRef = '';
        $gatewaySuccess = true;
        $declineReason = '';

        if ($method === 'credit_card' || $method === 'stripe') {
            $cardNumber = isset($data['card_number']) ? preg_replace('/\D/', '', (string)$data['card_number']) : '';
            $cardName = isset($data['card_name']) ? trim((string)$data['card_name']) : '';
            $expiry = isset($data['card_expiry']) ? trim((string)$data['card_expiry']) : '';
            $cvv = isset($data['card_cvv']) ? preg_replace('/\D/', '', (string)$data['card_cvv']) : '';

            if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19 || empty($cardName) || empty($expiry) || strlen($cvv) < 3) {
                $this->sendResponse(false, "Invalid credit card details. Please verify your inputs.", 400);
            }

            // SIMULATED GATEWAY RULE: Cards ending in '0000' are declined
            if (str_ends_with($cardNumber, '0000')) {
                $gatewaySuccess = false;
                $declineReason = "Card Declined: Insufficient Funds (Simulated Decline).";
            }
            $transactionRef = 'ch_' . ($method === 'stripe' ? 'stripe' : 'cc') . '_' . substr(md5($cardNumber . time()), 0, 16);
        } elseif ($method === 'paypal') {
            $paypalEmail = isset($data['paypal_email']) ? trim((string)$data['paypal_email']) : '';
            if (empty($paypalEmail) || !filter_var($paypalEmail, FILTER_VALIDATE_EMAIL)) {
                $this->sendResponse(false, "A valid PayPal email address is required.", 400);
            }
            $transactionRef = 'ch_paypal_' . substr(md5($paypalEmail . time()), 0, 16);
        } elseif ($method === 'bank_transfer') {
            $bankAccount = isset($data['bank_account']) ? trim((string)$data['bank_account']) : '';
            if (empty($bankAccount) || strlen($bankAccount) < 6) {
                $this->sendResponse(false, "A valid routing/account number is required for verification.", 400);
            }
            $transactionRef = 'ch_bank_' . substr(md5($bankAccount . time()), 0, 16);
        } else {
            $this->sendResponse(false, "Unsupported payment method: " . htmlspecialchars($method), 400);
        }

        // 1. Create a pending payment record
        try {
            $paymentId = $this->paymentModel->createPayment([
                'booking_id' => $bookingId,
                'amount' => $amount,
                'payment_method' => $method,
                'transaction_reference' => $transactionRef,
                'status' => 'pending'
            ]);
        } catch (Exception $e) {
            $this->sendResponse(false, "Database error recording transaction: " . $e->getMessage(), 500);
        }

        // 2. Gateway execution branches
        if ($gatewaySuccess) {
            // Confirm the transaction (updates booking to confirmed, invoice to paid, payment to completed)
            $syncSuccess = $this->paymentModel->confirmPayment($paymentId, $bookingId, $amount, $userId);
            if ($syncSuccess) {
                $this->sendResponse(true, "Transaction completed successfully! Your booking is now confirmed.", 201, 'invoice.php?payment_id=' . $paymentId);
            } else {
                $this->sendResponse(false, "Payment succeeded at gateway but system synchronization failed.", 500);
            }
        } else {
            // Mark payment record as failed
            $this->paymentModel->failPayment($paymentId, $declineReason, $userId);
            $this->sendResponse(false, $declineReason, 402);
        }
    }

    /**
     * Process refund request (Staff/Admin only).
     */
    private function refund(array $data): void {
        $userId = $_SESSION['user_id'] ?? null;
        $role = getCurrentRole();
        $isStaff = ($role === 'admin' || $role === 'staff');

        if (!$userId || !$isStaff) {
            $this->sendResponse(false, "Unauthorized access. Staff/Admin privileges required.", 403);
        }

        $paymentId = isset($data['payment_id']) ? (int)$data['payment_id'] : 0;
        if ($paymentId <= 0) {
            $this->sendResponse(false, "Invalid payment ID.", 400);
        }

        $success = $this->paymentModel->refundPayment($paymentId, $userId);
        if ($success) {
            $this->sendResponse(true, "Payment has been refunded successfully. Booking and invoices cancelled.", 200);
        } else {
            $this->sendResponse(false, "Failed to process refund. Ensure the payment is completed first.", 500);
        }
    }

    /**
     * Generate financial summary reports (Admin only).
     */
    private function generateReport(array $data): void {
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

        $report = $this->paymentModel->getFinancialReport($startDate, $endDate);
        $methodsBreakdown = $this->paymentModel->getRevenueByMethod($startDate, $endDate);

        // Compute grand metrics
        $grossRevenue = 0.00;
        $refundedAmount = 0.00;
        $netRevenue = 0.00;
        $totalTransactions = 0;

        foreach ($report as $day) {
            $grossRevenue += (float)$day['gross_amount'];
            $refundedAmount += (float)$day['refunded_amount'];
            $netRevenue += (float)$day['net_revenue'];
            $totalTransactions += (int)$day['transaction_count'];
        }

        echo json_encode([
            'success' => true,
            'report' => $report,
            'methods' => $methodsBreakdown,
            'summary' => [
                'gross_revenue' => $grossRevenue,
                'refunded_amount' => $refundedAmount,
                'net_revenue' => $netRevenue,
                'total_transactions' => $totalTransactions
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

// Route handler
if (basename($_SERVER['SCRIPT_FILENAME']) === 'PaymentController.php') {
    $controller = new PaymentController();
    $controller->handleRequest();
}
