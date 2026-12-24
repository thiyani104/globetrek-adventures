<?php
declare(strict_types=1);

class Payment {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Create a pending payment record.
     */
    public function createPayment(array $data): int {
        $sql = "INSERT INTO payments (booking_id, amount, payment_method, transaction_reference, status, payment_date, created_at)
                VALUES (:booking_id, :amount, :payment_method, :transaction_reference, :status, NOW(), NOW())";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':booking_id' => $data['booking_id'],
                ':amount' => $data['amount'],
                ':payment_method' => $data['payment_method'],
                ':transaction_reference' => $data['transaction_reference'],
                ':status' => $data['status'] ?? 'pending'
            ]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error in createPayment: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Confirm a payment, updating the payment, invoice, and booking status in a transaction.
     */
    public function confirmPayment(int $paymentId, int $bookingId, float $amount, int $userId): bool {
        try {
            $this->db->beginTransaction();

            // 1. Update Payment status to completed
            $paySql = "UPDATE payments SET status = 'completed', updated_at = NOW() WHERE id = :id";
            $payStmt = $this->db->prepare($paySql);
            $payStmt->execute([':id' => $paymentId]);

            // 2. Update Invoice status to paid
            $invSql = "UPDATE invoices SET status = 'paid', updated_at = NOW() WHERE booking_id = :booking_id";
            $invStmt = $this->db->prepare($invSql);
            $invStmt->execute([':booking_id' => $bookingId]);

            // 3. Update Booking status to confirmed
            $bookSql = "UPDATE bookings SET status = 'confirmed', updated_at = NOW() WHERE id = :id";
            $bookStmt = $this->db->prepare($bookSql);
            $bookStmt->execute([':id' => $bookingId]);

            // 4. Log in activity logs
            $logSql = "INSERT INTO activity_logs (user_id, action, ip_address, user_agent, details, created_at)
                       VALUES (:user_id, 'PAYMENT_CONFIRM', :ip_address, :user_agent, :details, NOW())";
            $logStmt = $this->db->prepare($logSql);
            $logStmt->execute([
                ':user_id' => $userId,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                ':details' => "Payment ID $paymentId of $$amount completed for Booking ID $bookingId. Invoice paid, booking confirmed."
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in confirmPayment: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark a payment record as failed.
     */
    public function failPayment(int $paymentId, string $reason, int $userId): bool {
        $sql = "UPDATE payments SET status = 'failed', updated_at = NOW() WHERE id = :id";
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $paymentId]);

            // Log the failure
            $logSql = "INSERT INTO activity_logs (user_id, action, ip_address, user_agent, details, created_at)
                       VALUES (:user_id, 'PAYMENT_FAILED', :ip_address, :user_agent, :details, NOW())";
            $logStmt = $this->db->prepare($logSql);
            $logStmt->execute([
                ':user_id' => $userId,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                ':details' => "Payment ID $paymentId failed. Reason: $reason."
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in failPayment: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch payment history for a customer.
     */
    public function getCustomerPaymentHistory(int $userId): array {
        $sql = "SELECT p.*, b.travel_date, b.total_price AS booking_total, tp.title AS package_title, i.invoice_number, i.status AS invoice_status
                FROM payments p
                JOIN bookings b ON p.booking_id = b.id
                JOIN tour_packages tp ON b.package_id = tp.id
                LEFT JOIN invoices i ON b.id = i.booking_id
                WHERE b.user_id = :user_id AND b.deleted_at IS NULL
                ORDER BY p.payment_date DESC";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getCustomerPaymentHistory: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch all payments (for Staff/Admin portals).
     */
    public function getAllPayments(array $filters = []): array {
        $sql = "SELECT p.*, u.name AS customer_name, u.email AS customer_email, b.travel_date, tp.title AS package_title, i.invoice_number
                FROM payments p
                JOIN bookings b ON p.booking_id = b.id
                JOIN users u ON b.user_id = u.id
                JOIN tour_packages tp ON b.package_id = tp.id
                LEFT JOIN invoices i ON b.id = i.booking_id
                WHERE 1=1";
        
        $params = [];
        if (!empty($filters['status'])) {
            $sql .= " AND p.status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['method'])) {
            $sql .= " AND p.payment_method = :method";
            $params[':method'] = $filters['method'];
        }

        $sql .= " ORDER BY p.payment_date DESC";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getAllPayments: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get specific payment details.
     */
    public function getPaymentDetails(int $paymentId): ?array {
        $sql = "SELECT p.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                       b.travel_date, b.number_of_travelers, tp.title AS package_title, tp.price AS package_price,
                       i.invoice_number, i.issue_date AS invoice_issue_date, i.due_date AS invoice_due_date,
                       i.subtotal, i.tax, i.discount, i.total_amount AS invoice_total, i.status AS invoice_status
                FROM payments p
                JOIN bookings b ON p.booking_id = b.id
                JOIN users u ON b.user_id = u.id
                JOIN tour_packages tp ON b.package_id = tp.id
                LEFT JOIN invoices i ON b.id = i.booking_id
                WHERE p.id = :id";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $paymentId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return $res ? $res : null;
        } catch (PDOException $e) {
            error_log("Error in getPaymentDetails: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Process a refund for a payment.
     */
    public function refundPayment(int $paymentId, int $operatorId): bool {
        try {
            $this->db->beginTransaction();

            // 1. Get payment details
            $detailsSql = "SELECT booking_id, amount, status FROM payments WHERE id = :id";
            $detailsStmt = $this->db->prepare($detailsSql);
            $detailsStmt->execute([':id' => $paymentId]);
            $payment = $detailsStmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment || $payment['status'] !== 'completed') {
                throw new Exception("Payment record not found or cannot be refunded (status: " . ($payment['status'] ?? 'unknown') . ")");
            }

            $bookingId = (int)$payment['booking_id'];
            $amount = (float)$payment['amount'];

            // 2. Update Payment status to refunded
            $paySql = "UPDATE payments SET status = 'refunded', updated_at = NOW() WHERE id = :id";
            $payStmt = $this->db->prepare($paySql);
            $payStmt->execute([':id' => $paymentId]);

            // 3. Update Invoice status to cancelled (or back to unpaid if partial, here we refund full payment so we cancel)
            $invSql = "UPDATE invoices SET status = 'cancelled', updated_at = NOW() WHERE booking_id = :booking_id";
            $invStmt = $this->db->prepare($invSql);
            $invStmt->execute([':booking_id' => $bookingId]);

            // 4. Update Booking status to cancelled
            $bookSql = "UPDATE bookings SET status = 'cancelled', updated_at = NOW() WHERE id = :id";
            $bookStmt = $this->db->prepare($bookSql);
            $bookStmt->execute([':id' => $bookingId]);

            // 5. Log in activity logs
            $logSql = "INSERT INTO activity_logs (user_id, action, ip_address, user_agent, details, created_at)
                       VALUES (:user_id, 'PAYMENT_REFUND', :ip_address, :user_agent, :details, NOW())";
            $logStmt = $this->db->prepare($logSql);
            $logStmt->execute([
                ':user_id' => $operatorId,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                ':details' => "Refunded Payment ID $paymentId of $$amount for Booking ID $bookingId. Booking and invoice cancelled."
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in refundPayment: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get aggregate financial reports data.
     */
    public function getFinancialReport(string $startDate, string $endDate): array {
        $sql = "SELECT DATE(payment_date) AS payment_day,
                       COUNT(id) AS transaction_count,
                       SUM(CASE WHEN status = 'completed' THEN amount ELSE 0.00 END) AS net_revenue,
                       SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0.00 END) AS refunded_amount,
                       SUM(amount) AS gross_amount
                FROM payments
                WHERE payment_date BETWEEN :start_date AND :end_date
                GROUP BY DATE(payment_date)
                ORDER BY payment_day ASC";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getFinancialReport: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get revenue stats split by payment method.
     */
    public function getRevenueByMethod(string $startDate, string $endDate): array {
        $sql = "SELECT payment_method,
                       COUNT(id) AS transaction_count,
                       SUM(CASE WHEN status = 'completed' THEN amount ELSE 0.00 END) AS method_revenue
                FROM payments
                WHERE payment_date BETWEEN :start_date AND :end_date
                GROUP BY payment_method";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getRevenueByMethod: " . $e->getMessage());
            return [];
        }
    }
}
