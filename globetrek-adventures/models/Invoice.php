<?php
declare(strict_types=1);

class Invoice {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Get specific invoice details by its primary ID.
     */
    public function getInvoiceDetails(int $invoiceId): ?array {
        $sql = "SELECT i.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                       b.travel_date, b.number_of_travelers, tp.title AS package_title, tp.price AS package_price,
                       p.payment_method, p.transaction_reference, p.payment_date, p.status AS payment_status
                FROM invoices i
                JOIN bookings b ON i.booking_id = b.id
                JOIN users u ON b.user_id = u.id
                JOIN tour_packages tp ON b.package_id = tp.id
                LEFT JOIN payments p ON b.id = p.booking_id AND p.status = 'completed'
                WHERE i.id = :id
                ORDER BY p.created_at DESC
                LIMIT 1";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $invoiceId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return $res ? $res : null;
        } catch (PDOException $e) {
            error_log("Error in getInvoiceDetails: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get invoice details by its linked Booking ID.
     */
    public function getInvoiceByBookingId(int $bookingId): ?array {
        $sql = "SELECT i.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                       b.travel_date, b.number_of_travelers, tp.title AS package_title, tp.price AS package_price,
                       p.payment_method, p.transaction_reference, p.payment_date, p.status AS payment_status
                FROM invoices i
                JOIN bookings b ON i.booking_id = b.id
                JOIN users u ON b.user_id = u.id
                JOIN tour_packages tp ON b.package_id = tp.id
                LEFT JOIN payments p ON b.id = p.booking_id AND p.status = 'completed'
                WHERE i.booking_id = :booking_id
                ORDER BY p.created_at DESC
                LIMIT 1";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':booking_id' => $bookingId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return $res ? $res : null;
        } catch (PDOException $e) {
            error_log("Error in getInvoiceByBookingId: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch all invoices with filters (Admin/Staff panel support).
     */
    public function getAllInvoices(array $filters = []): array {
        $sql = "SELECT i.*, u.name AS customer_name, u.email AS customer_email, tp.title AS package_title, b.travel_date
                FROM invoices i
                JOIN bookings b ON i.booking_id = b.id
                JOIN users u ON b.user_id = u.id
                JOIN tour_packages tp ON b.package_id = tp.id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND i.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (i.invoice_number LIKE :search 
                           OR u.name LIKE :search 
                           OR u.email LIKE :search 
                           OR tp.title LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= " ORDER BY i.created_at DESC";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getAllInvoices: " . $e->getMessage());
            return [];
        }
    }
}
