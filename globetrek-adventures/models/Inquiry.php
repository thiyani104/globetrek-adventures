<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

class Inquiry
{
    /** @var PDO */
    private static ?PDO $db = null;

    private static function getDb(): PDO
    {
        if (self::$db === null) {
            $database = new Database();
            self::$db = $database->getConnection();
        }
        return self::$db;
    }

    /** Create a new inquiry */
    public static function create(array $data): bool
    {
        $sql = "INSERT INTO inquiries (user_id, guest_name, guest_email, subject, message, priority, status, created_at) 
                VALUES (:user_id, :guest_name, :guest_email, :subject, :message, :priority, :status, NOW())";
        $stmt = self::getDb()->prepare($sql);
        return $stmt->execute([
            ':user_id'     => $data['user_id'] ?? null,
            ':guest_name'  => $data['guest_name'] ?? null,
            ':guest_email' => $data['guest_email'] ?? null,
            ':subject'     => $data['subject'],
            ':message'     => $data['message'],
            ':priority'    => $data['priority'] ?? 'medium',
            ':status'      => $data['status'] ?? 'open',
        ]);
    }

    /** Get all inquiries (admin/management monitor view) */
    public static function getAll(): array
    {
        $sql = "SELECT i.*, COALESCE(u.name, i.guest_name, 'Anonymous') AS customer_name, u.email AS registered_email 
                FROM inquiries i 
                LEFT JOIN users u ON i.user_id = u.id 
                ORDER BY i.created_at DESC";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Get inquiries for a specific registered customer */
    public static function getByCustomer(int $userId): array
    {
        $sql = "SELECT * FROM inquiries WHERE user_id = :uid ORDER BY created_at DESC";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Get active inquiries for staff workspace view */
    public static function getOpenForStaff(): array
    {
        $sql = "SELECT i.*, COALESCE(u.name, i.guest_name, 'Guest') AS customer_name, COALESCE(u.email, i.guest_email) AS customer_email 
                FROM inquiries i 
                LEFT JOIN users u ON i.user_id = u.id 
                WHERE i.status != 'closed' 
                ORDER BY CASE i.priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END, i.created_at ASC";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Add a staff response context update */
    public static function addReply(int $inquiryId, string $response): bool
    {
        $sql = "UPDATE inquiries SET response = :response, status = 'in_progress', updated_at = NOW() WHERE id = :id";
        $stmt = self::getDb()->prepare($sql);
        return $stmt->execute([
            ':response' => $response,
            ':id'       => $inquiryId,
        ]);
    }

    /** Update status parameter tags cleanly */
    public static function updateStatus(int $inquiryId, string $status): bool
    {
        $sql = "UPDATE inquiries SET status = :status, updated_at = NOW() WHERE id = :id";
        $stmt = self::getDb()->prepare($sql);
        return $stmt->execute([
            ':status' => $status,
            ':id'     => $inquiryId,
        ]);
    }

    /** Count pending inquiries for a user */
    public static function countPending(int $userId): int
    {
        $sql = "SELECT COUNT(*) FROM inquiries WHERE user_id = :uid AND status IN ('open','in_progress')";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }
}