<?php
declare(strict_types=1);
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../models/Inquiry.php';
require_once __DIR__ . '/../models/Wishlist.php';
require_once __DIR__ . '/../models/Notification.php';

class DashboardController {
    /** Show customer dashboard */

    public function showCustomer(): void {
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        // Load feature flags
        $features = require __DIR__ . '/../config/features.php';
        $useNew = $features['customer_home_new'] ?? false;
        if ($useNew) {
            // Initialize models
            $db = (new Database())->getConnection();
            $bookingModel = new Booking($db);
            $inquiryModel = new Inquiry($db);
            $wishlistModel = new Wishlist($db);
            $notificationModel = new Notification($db);
            $userId = $_SESSION['user_id'] ?? 0;
            $data = [
                'upcomingTrips'    => $bookingModel->countUpcomingTrips($userId),
                'totalBookings'    => $bookingModel->countBookings($userId),
                'pendingInquiries' => $inquiryModel->countPending($userId),
                'wishlistCount'    => $wishlistModel->getWishlistCount($userId),
                'notificationCount'=> $notificationModel->getUnreadCount($userId),
            ];
            // Pass data to view
            include __DIR__ . '/../views/customer/home.php';
        } else {
            // Legacy dashboard view
            include __DIR__ . '/../views/dashboard.php';
        }
    }

    /** Show staff dashboard */
    public function showStaff(): void {
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff']);
        include __DIR__ . '/../views/staff/dashboard.php';
    }

    /** Show admin dashboard */
    public function showAdmin(): void {
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        include __DIR__ . '/../views/admin/dashboard.php';
    }
}
?>
