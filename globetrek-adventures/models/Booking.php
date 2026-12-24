<?php
declare(strict_types=1);

class Booking {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Create a booking atomically using MySQL Transactions.
     * Inserts booking header, traveler details list, invoice record, and audit log.
     */
    public function createBooking(array $bookingData, array $travelers): int {
        try {
            $this->db->beginTransaction();

            // 1. Insert into bookings
            $bookingSql = "INSERT INTO bookings (user_id, package_id, travel_date, number_of_travelers, total_price, status, created_at)
                           VALUES (:user_id, :package_id, :travel_date, :number_of_travelers, :total_price, 'pending', NOW())";
            $bookingStmt = $this->db->prepare($bookingSql);
            $bookingStmt->execute([
                ':user_id' => $bookingData['user_id'],
                ':package_id' => $bookingData['package_id'],
                ':travel_date' => $bookingData['travel_date'],
                ':number_of_travelers' => count($travelers),
                ':total_price' => $bookingData['total_price']
            ]);

            $bookingId = (int)$this->db->lastInsertId();

            // 2. Insert travelers list in loop
            $travelerSql = "INSERT INTO booking_travelers (booking_id, first_name, last_name, email, phone, passport_number, special_requirements, created_at)
                            VALUES (:booking_id, :first_name, :last_name, :email, :phone, :passport_number, :special_requirements, NOW())";
            $travelerStmt = $this->db->prepare($travelerSql);

            foreach ($travelers as $t) {
                $travelerStmt->execute([
                    ':booking_id' => $bookingId,
                    ':first_name' => trim((string)$t['first_name']),
                    ':last_name' => trim((string)$t['last_name']),
                    ':email' => !empty($t['email']) ? trim((string)$t['email']) : null,
                    ':phone' => !empty($t['phone']) ? trim((string)$t['phone']) : null,
                    ':passport_number' => !empty($t['passport_number']) ? trim((string)$t['passport_number']) : null,
                    ':special_requirements' => !empty($t['special_requirements']) ? trim((string)$t['special_requirements']) : null
                ]);
            }

            // 3. Generate invoice record (10% tax rate implied)
            $totalAmount = (float)$bookingData['total_price'];
            $tax = $totalAmount * 0.10;
            $subtotal = $totalAmount - $tax;
            $invoiceNumber = 'INV-' . date('Y') . '-' . str_pad((string)rand(1000, 9999), 4, '0', STR_PAD_LEFT) . str_pad((string)$bookingId, 3, '0', STR_PAD_LEFT);
            
            // Set invoice due date to 7 days from now
            $dueDate = date('Y-m-d H:i:s', strtotime('+7 days'));

            $invoiceSql = "INSERT INTO invoices (booking_id, invoice_number, due_date, subtotal, tax, discount, total_amount, status, created_at)
                           VALUES (:booking_id, :invoice_number, :due_date, :subtotal, :tax, 0.00, :total_amount, 'unpaid', NOW())";
            $invoiceStmt = $this->db->prepare($invoiceSql);
            $invoiceStmt->execute([
                ':booking_id' => $bookingId,
                ':invoice_number' => $invoiceNumber,
                ':due_date' => $dueDate,
                ':subtotal' => $subtotal,
                ':tax' => $tax,
                ':total_amount' => $totalAmount
            ]);

            // 4. Insert Audit Log
            $logSql = "INSERT INTO activity_logs (user_id, action, ip_address, user_agent, details, created_at)
                       VALUES (:user_id, 'BOOKING_CREATE', :ip_address, :user_agent, :details, NOW())";
            $logStmt = $this->db->prepare($logSql);
            $logStmt->execute([
                ':user_id' => $bookingData['user_id'],
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                ':details' => "Created Booking ID $bookingId for Package ID " . $bookingData['package_id'] . " (Invoice: $invoiceNumber)."
            ]);

            $this->db->commit();
            return $bookingId;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in createBooking: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get bookings placed by a specific Customer.
     */
    public function getCustomerBookings(int $userId): array {
        $sql = "SELECT b.*, p.title AS package_title, d.name AS destination_name, d.country AS destination_country
                FROM bookings b
                JOIN tour_packages p ON b.package_id = p.id
                JOIN destinations d ON p.destination_id = d.id
                WHERE b.user_id = :user_id AND b.deleted_at IS NULL
                ORDER BY b.booking_date DESC";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getCustomerBookings: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all bookings for Admin and Staff views with dynamic filtering.
     */
    public function getAllBookings(array $filters = []): array {
        $sql = "SELECT b.*, u.name AS customer_name, u.email AS customer_email, p.title AS package_title, i.invoice_number, i.status AS invoice_status
                FROM bookings b
                JOIN users u ON b.user_id = u.id
                JOIN tour_packages p ON b.package_id = p.id
                LEFT JOIN invoices i ON b.id = i.booking_id
                WHERE b.deleted_at IS NULL";
        
        $params = [];
        if (!empty($filters['status'])) {
            $sql .= " AND b.status = :status";
            $params[':status'] = $filters['status'];
        }

        $sql .= " ORDER BY b.booking_date DESC";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getAllBookings: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get single booking details including traveler roster and invoice.
     */
    public function getBookingDetails(int $bookingId): ?array {
        $sql = "SELECT b.*, u.name AS customer_name, u.email AS customer_email, p.title AS package_title, p.price AS package_price,
                       i.invoice_number, i.subtotal, i.tax, i.total_amount, i.status AS invoice_status
                FROM bookings b
                JOIN users u ON b.user_id = u.id
                JOIN tour_packages p ON b.package_id = p.id
                LEFT JOIN invoices i ON b.id = i.booking_id
                WHERE b.id = :id AND b.deleted_at IS NULL";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $bookingId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking) {
                return null;
            }

            // Get travelers list
            $travStmt = $this->db->prepare("SELECT * FROM booking_travelers WHERE booking_id = :booking_id");
            $travStmt->execute([':booking_id' => $bookingId]);
            $booking['travelers'] = $travStmt->fetchAll(PDO::FETCH_ASSOC);

            return $booking;
        } catch (PDOException $e) {
            error_log("Error in getBookingDetails: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update booking status and log the action.
     */
    public function updateStatus(int $bookingId, string $status, int $operatorId): bool {
        $validStatuses = ['pending', 'confirmed', 'cancelled', 'completed'];
        if (!in_array($status, $validStatuses, true)) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $sql = "UPDATE bookings SET status = :status, updated_at = NOW() WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':status' => $status, ':id' => $bookingId]);

            // Sync invoice status if cancelled/completed
            if ($status === 'cancelled') {
                $invSql = "UPDATE invoices SET status = 'cancelled', updated_at = NOW() WHERE booking_id = :booking_id";
                $invStmt = $this->db->prepare($invSql);
                $invStmt->execute([':booking_id' => $bookingId]);
            }

            // Log activity
            $logSql = "INSERT INTO activity_logs (user_id, action, ip_address, user_agent, details, created_at)
                       VALUES (:user_id, 'BOOKING_STATUS_UPDATE', :ip_address, :user_agent, :details, NOW())";
            $logStmt = $this->db->prepare($logSql);
            $logStmt->execute([
                ':user_id' => $operatorId,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                ':details' => "Updated Booking ID $bookingId status to: " . strtoupper($status) . "."
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in updateStatus: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch booking reports data aggregated between two dates.
     */
    public function getReportData(string $startDate, string $endDate): array {
        $sql = "SELECT DATE(b.booking_date) AS booking_day, COUNT(b.id) AS total_bookings,
                       SUM(b.number_of_travelers) AS total_travelers, SUM(b.total_price) AS total_revenue
                FROM bookings b
                WHERE b.booking_date BETWEEN :start_date AND :end_date AND b.status != 'cancelled' AND b.deleted_at IS NULL
                GROUP BY DATE(b.booking_date)
                ORDER BY booking_day ASC";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':start_date' => $startDate . ' 00:00:00',
                ':end_date' => $endDate . ' 23:59:59'
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getReportData: " . $e->getMessage());
            return [];
        }
    }
    /**
     * Count upcoming trips (future travel_date) for a customer.
     */
    public function countUpcomingTrips(int $userId): int {
        $sql = "SELECT COUNT(*) FROM bookings WHERE user_id = :uid AND travel_date >= CURDATE() AND status != 'cancelled' AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Count total bookings (including past and future) for a customer.
     */
    public function countBookings(int $userId): int {
        $sql = "SELECT COUNT(*) FROM bookings WHERE user_id = :uid AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }
}
