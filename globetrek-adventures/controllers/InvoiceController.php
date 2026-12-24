<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../vendor/dompdf/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class InvoiceController {
    private Invoice $invoiceModel;

    public function __construct() {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                throw new Exception("Unable to establish database connection.");
            }
            $this->invoiceModel = new Invoice($db);
        } catch (Exception $e) {
            error_log("Database initialization error in InvoiceController: " . $e->getMessage());
            die("System error initializing invoicing components.");
        }
    }

    /**
     * 🟢 ADDED: Handle the live /invoice/print popup preview window rendering route mapping
     */
    public function print(): void {
        // Enforce session initialization boundaries for identity check guards
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $currentUserId = $_SESSION['user_id'] ?? null;
        $currentUserRole = $_SESSION['role'] ?? 'customer';

        if (!$currentUserId) {
            http_response_code(401);
            echo '<h1>401 - Authentication Required</h1>';
            echo '<p>Please log back into your GlobeTrek dashboard profile session to pull invoice receipts.</p>';
            return;
        }

        // Pull structural booking variables out of global request queries securely
        $bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
        
        $invoiceData = $this->invoiceModel->getInvoiceByBookingId($bookingId);
        if (!$invoiceData) {
            http_response_code(404);
            echo '<h1>404 - Invoice Data Statement Group Not Found</h1>';
            return;
        }

        // Security Authorization Check: Only package owner or operational management teams can access
        $isStaff = ($currentUserRole === 'admin' || $currentUserRole === 'staff');
        $bookingOwnerId = $this->getBookingOwnerId($bookingId);
        
        if ($bookingOwnerId !== (int)$currentUserId && !$isStaff) {
            http_response_code(403);
            echo '<h1>403 - Forbidden Access Denied</h1>';
            return;
        }

        // Direct the render view mapping pointer safely to your display template layout
        // FIXED: Dynamically matches the path layout pattern to standard views
        include __DIR__ . '/../views/bookings/invoice_print.php';
    }

    /**
     * Download Invoice as PDF.
     */
    public function downloadPDF(int $bookingId, int $currentUserId, string $currentUserRole): void {
        // 1. Fetch invoice details
        $invoice = $this->invoiceModel->getInvoiceByBookingId($bookingId);
        if (!$invoice) {
            die("Invoice not found for the specified Booking ID.");
        }

        // 2. Security Check: Only booking owner or staff/admin can view/download
        $isStaff = ($currentUserRole === 'admin' || $currentUserRole === 'staff');
        // Verify owner
        $bookingOwnerId = $this->getBookingOwnerId($bookingId);
        if ($bookingOwnerId !== $currentUserId && !$isStaff) {
            die("Access Denied: You do not have permission to download this invoice.");
        }

        // 3. Render PDF template content
        ob_start();
        require __DIR__ . '/../views/invoices/pdf_template.php';
        $html = ob_get_clean();

        // 4. Initialize and configure Dompdf
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', false); 
        $options->set('isRemoteEnabled', true); 
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // 5. Stream the PDF
        $filename = "invoice-" . strtolower($invoice['invoice_number']) . ".pdf";
        $dompdf->stream($filename, [
            "Attachment" => true 
        ]);
        exit;
    }

    /**
     * Helper to retrieve user ID of booking owner.
     */
    private function getBookingOwnerId(int $bookingId): ?int {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if ($db) {
                $stmt = $db->prepare("SELECT user_id FROM bookings WHERE id = :booking_id");
                $stmt->execute([':booking_id' => $bookingId]);
                $res = $stmt->fetchColumn();
                return $res ? (int)$res : null;
            }
            return null;
        } catch (Exception $e) {
            error_log("Error in getBookingOwnerId: " . $e->getMessage());
            return null;
        }
    }
}
