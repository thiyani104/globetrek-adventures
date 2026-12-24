<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Review.php';
require_once __DIR__ . '/../helpers/RoleHelper.php';

class ReviewController {
    private Review $reviewModel;

    public function __construct() {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                throw new Exception("Unable to establish a database connection.");
            }
            $this->reviewModel = new Review($db);
        } catch (Exception $e) {
            error_log("Database initialization error in ReviewController: " . $e->getMessage());
            $this->sendResponse(false, "System error initializing review components.", 500);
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

        // Check authentication for all review actions
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            $this->sendResponse(false, "You must be signed in to perform this action.", 401);
        }

        switch ($action) {
            case 'create':
                $this->create($data, $userId);
                break;
            case 'update':
                $this->update($data, $userId);
                break;
            case 'delete':
                $this->delete($data, $userId);
                break;
            case 'moderate':
                $this->moderate($data);
                break;
            case 'admin_delete':
                $this->adminDelete($data);
                break;
            default:
                $this->sendResponse(false, "Action parameter unrecognized.", 400);
        }
    }

    /**
     * Create review.
     */
    private function create(array $data, int $userId): void {
        $packageId = isset($data['package_id']) ? (int)$data['package_id'] : 0;
        $rating = isset($data['rating']) ? (int)$data['rating'] : 0;
        $comment = isset($data['comment']) ? trim((string)$data['comment']) : '';

        if ($packageId <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
            $this->sendResponse(false, "Rating (1-5 stars) and review comment text are required.", 400);
        }

        // 1. Business rule check: Completed booking required
        if (!$this->reviewModel->canUserReview($userId, $packageId)) {
            $this->sendResponse(false, "Action Denied: Only customers with completed bookings for this package can write reviews.", 403);
        }

        // 2. Business rule check: One review limit
        if ($this->reviewModel->hasReviewed($userId, $packageId) !== null) {
            $this->sendResponse(false, "Action Denied: You have already submitted a review for this package. Please edit your existing review.", 409);
        }

        // 3. Create review record
        $success = $this->reviewModel->createReview([
            'user_id' => $userId,
            'package_id' => $packageId,
            'rating' => $rating,
            'comment' => $comment
        ]);

        if ($success) {
            $this->sendResponse(true, "Your review has been submitted for moderation and will appear shortly!");
        } else {
            $this->sendResponse(false, "Database error recording your review.", 500);
        }
    }

    /**
     * Update review.
     */
    private function update(array $data, int $userId): void {
        $reviewId = isset($data['review_id']) ? (int)$data['review_id'] : 0;
        $rating = isset($data['rating']) ? (int)$data['rating'] : 0;
        $comment = isset($data['comment']) ? trim((string)$data['comment']) : '';

        if ($reviewId <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
            $this->sendResponse(false, "Rating (1-5 stars) and review comment text are required.", 400);
        }

        $success = $this->reviewModel->updateReview($reviewId, $userId, $rating, $comment);
        if ($success) {
            $this->sendResponse(true, "Your review has been successfully updated and re-queued for moderation!");
        } else {
            $this->sendResponse(false, "Failed to update review. Verify details or check ownership.", 500);
        }
    }

    /**
     * Delete review.
     */
    private function delete(array $data, int $userId): void {
        $reviewId = isset($data['review_id']) ? (int)$data['review_id'] : 0;
        if ($reviewId <= 0) {
            $this->sendResponse(false, "Invalid review ID.", 400);
        }

        $success = $this->reviewModel->deleteReview($reviewId, $userId);
        if ($success) {
            $this->sendResponse(true, "Your review has been successfully removed.");
        } else {
            $this->sendResponse(false, "Failed to remove review. Check permissions.", 500);
        }
    }

    /**
     * Moderate review status (Admin only).
     */
    private function moderate(array $data): void {
        $role = getCurrentRole(); // unified role retrieval
        $isAdmin = ($role === 'admin');
        if (!$isAdmin) {
            $this->sendResponse(false, "Access Denied: Admin privileges required.", 403);
        }

        $reviewId = isset($data['review_id']) ? (int)$data['review_id'] : 0;
        $status = isset($data['status']) ? trim((string)$data['status']) : '';

        if ($reviewId <= 0 || !in_array($status, ['approved', 'flagged'], true)) {
            $this->sendResponse(false, "Invalid moderation parameters.", 400);
        }

        $success = $this->reviewModel->adminUpdateStatus($reviewId, $status);
        if ($success) {
            $this->sendResponse(true, "Review status successfully updated to: " . strtoupper($status));
        } else {
            $this->sendResponse(false, "Database error moderating review.", 500);
        }
    }

    /**
     * Delete review permanently (Admin only).
     */
    private function adminDelete(array $data): void {
        $role = getCurrentRole();
        $isAdmin = ($role === 'admin');
        if (!$isAdmin) {
            $this->sendResponse(false, "Access Denied: Admin privileges required.", 403);
        }

        $reviewId = isset($data['review_id']) ? (int)$data['review_id'] : 0;
        if ($reviewId <= 0) {
            $this->sendResponse(false, "Invalid review ID.", 400);
        }

        $success = $this->reviewModel->adminDelete($reviewId);
        if ($success) {
            $this->sendResponse(true, "Review permanently deleted from system.");
        } else {
            $this->sendResponse(false, "Database error deleting review.", 500);
        }
    }

    /**
     * Send standard JSON response.
     */
    private function sendResponse(bool $success, string $message, int $statusCode = 200): void {
        http_response_code($statusCode);
        echo json_encode([
            'success' => $success,
            'message' => $message
        ]);
        exit;
    }
}

// Check direct API execution
if (basename($_SERVER['SCRIPT_FILENAME']) === 'ReviewController.php') {
    $controller = new ReviewController();
    $controller->handleRequest();
}
