<?php
declare(strict_types=1);

class Notification {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Return the number of unread notifications for a given user.
     * Updated to check the 'is_read' column (0 for unread).
     */
    public function getUnreadCount(int $userId): int {
        $sql = "SELECT COUNT(*) 
                FROM notifications 
                WHERE user_id = :uid 
                AND is_read = 0";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        
        return (int) $stmt->fetchColumn();
    }
}
?>