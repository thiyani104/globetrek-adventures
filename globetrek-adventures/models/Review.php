<?php
declare(strict_types=1);

class Review {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Check if a customer has a completed booking for a tour package.
     */
    public function canUserReview(int $userId, int $packageId): bool {
        $sql = "SELECT COUNT(*) 
                FROM bookings 
                WHERE user_id = :user_id 
                  AND package_id = :package_id 
                  AND status = 'completed' 
                  AND deleted_at IS NULL";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':package_id' => $packageId
            ]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("Error in canUserReview: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve the customer's review for a package if it exists.
     */
    public function hasReviewed(int $userId, int $packageId): ?array {
        $sql = "SELECT * FROM reviews WHERE user_id = :user_id AND package_id = :package_id LIMIT 1";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':package_id' => $packageId
            ]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return $res ? $res : null;
        } catch (PDOException $e) {
            error_log("Error in hasReviewed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new package review in state 'pending_moderation'.
     */
    public function createReview(array $data): bool {
        $sql = "INSERT INTO reviews (user_id, package_id, rating, comment, status, created_at, updated_at)
                VALUES (:user_id, :package_id, :rating, :comment, 'pending_moderation', NOW(), NOW())";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':user_id' => $data['user_id'],
                ':package_id' => $data['package_id'],
                ':rating' => $data['rating'],
                ':comment' => $data['comment']
            ]);
        } catch (PDOException $e) {
            error_log("Error in createReview: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update an existing review, returning its status back to 'pending_moderation'.
     */
    public function updateReview(int $reviewId, int $userId, int $rating, string $comment): bool {
        $sql = "UPDATE reviews 
                SET rating = :rating, comment = :comment, status = 'pending_moderation', updated_at = NOW() 
                WHERE id = :id AND user_id = :user_id";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':rating' => $rating,
                ':comment' => $comment,
                ':id' => $reviewId,
                ':user_id' => $userId
            ]);
        } catch (PDOException $e) {
            error_log("Error in updateReview: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a review (by its authoring customer).
     */
    public function deleteReview(int $reviewId, int $userId): bool {
        $sql = "DELETE FROM reviews WHERE id = :id AND user_id = :user_id";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':id' => $reviewId,
                ':user_id' => $userId
            ]);
        } catch (PDOException $e) {
            error_log("Error in deleteReview: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch approved reviews for a specific package.
     */
    public function getPackageReviews(int $packageId, string $sortBy = 'newest'): array {
        $sql = "SELECT r.*, u.name AS customer_name 
                FROM reviews r
                JOIN users u ON r.user_id = u.id
                WHERE r.package_id = :package_id AND r.status = 'approved'";
        
        if ($sortBy === 'highest_rating') {
            $sql .= " ORDER BY r.rating DESC, r.created_at DESC";
        } else {
            $sql .= " ORDER BY r.created_at DESC";
        }

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':package_id' => $packageId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getPackageReviews: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compute average score, count, and percentage distribution (5-star, 4-star, etc.)
     */
    public function getRatingSummary(int $packageId): array {
        try {
            // Count total approved reviews and average rating
            $statSql = "SELECT COUNT(*) AS total_count, COALESCE(AVG(rating), 0.00) AS avg_rating
                        FROM reviews 
                        WHERE package_id = :package_id AND status = 'approved'";
            $statStmt = $this->db->prepare($statSql);
            $statStmt->execute([':package_id' => $packageId]);
            $stats = $statStmt->fetch(PDO::FETCH_ASSOC);

            $totalCount = (int)$stats['total_count'];
            $avgRating = (float)$stats['avg_rating'];

            // Initialize star frequencies mapping
            $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

            if ($totalCount > 0) {
                $distSql = "SELECT rating, COUNT(*) AS rating_count
                            FROM reviews
                            WHERE package_id = :package_id AND status = 'approved'
                            GROUP BY rating";
                $distStmt = $this->db->prepare($distSql);
                $distStmt->execute([':package_id' => $packageId]);
                $rows = $distStmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rows as $row) {
                    $r = (int)$row['rating'];
                    if (isset($distribution[$r])) {
                        $distribution[$r] = (int)$row['rating_count'];
                    }
                }
            }

            return [
                'total_reviews' => $totalCount,
                'avg_rating' => round($avgRating, 1),
                'distribution' => $distribution
            ];
        } catch (PDOException $e) {
            error_log("Error in getRatingSummary: " . $e->getMessage());
            return [
                'total_reviews' => 0,
                'avg_rating' => 0.0,
                'distribution' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]
            ];
        }
    }

    /**
     * Permanently delete a review (Admin action).
     */
    public function adminDelete(int $reviewId): bool {
        $sql = "DELETE FROM reviews WHERE id = :id";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':id' => $reviewId]);
        } catch (PDOException $e) {
            error_log("Error in adminDelete: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Moderate a review status (approve / flag).
     */
    public function adminUpdateStatus(int $reviewId, string $status): bool {
        $validStatuses = ['approved', 'pending_moderation', 'flagged'];
        if (!in_array($status, $validStatuses, true)) {
            return false;
        }

        $sql = "UPDATE reviews SET status = :status, updated_at = NOW() WHERE id = :id";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':status' => $status, ':id' => $reviewId]);
        } catch (PDOException $e) {
            error_log("Error in adminUpdateStatus: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch all reviews with names for admin moderation portal.
     */
    public function getAllReviews(array $filters = []): array {
        $sql = "SELECT r.*, u.name AS customer_name, u.email AS customer_email, tp.title AS package_title
                FROM reviews r
                JOIN users u ON r.user_id = u.id
                JOIN tour_packages tp ON r.package_id = tp.id
                WHERE 1=1";
        
        $params = [];
        if (!empty($filters['status'])) {
            $sql .= " AND r.status = :status";
            $params[':status'] = $filters['status'];
        }

        $sql .= " ORDER BY r.created_at DESC";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in getAllReviews: " . $e->getMessage());
            return [];
        }
    }
}
