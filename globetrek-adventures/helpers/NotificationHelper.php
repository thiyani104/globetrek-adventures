<?php
/**
 * Simple Notification helper – inserts a row into the `notifications` table.
 * Assumes the `notifications` table exists (see database/schema.sql).
 */
class NotificationHelper
{
    /** @var PDO */
    private static ?PDO $db = null;

    private static function getDb(): PDO
    {
        if (self::$db === null) {
            require_once __DIR__ . '/../config/Database.php';
            $database = new Database();
            self::$db = $database->getConnection();
        }
        return self::$db;
    }

    /**
     * Send a notification to a user.
     *
     * @param int    $userId  Destination user ID
     * @param string $title   Short title
     * @param string $message Full message body
     */
    public static function send(int $userId, string $title, string $message): void
    {
        $sql = "INSERT INTO notifications (user_id, title, message, created_at) VALUES (:uid, :title, :msg, NOW())";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute([
            ':uid'   => $userId,
            ':title' => $title,
            ':msg'   => $message,
        ]);
    }
}
?>
