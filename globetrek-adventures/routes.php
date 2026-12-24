<?php
declare(strict_types=1);

// Central routing file for GlobeTrek Adventures
// All URLs are relative to the project base (http://localhost/globetrek-adventures)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RoleMiddleware.php';

// Load Core Controllers
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/AdminUserController.php';

// Load Feature Controllers (Ensures no "Class not found" errors)
require_once __DIR__ . '/controllers/StaffController.php';
require_once __DIR__ . '/controllers/InquiryController.php';
require_once __DIR__ . '/controllers/HotelController.php';
require_once __DIR__ . '/controllers/TransportController.php';
require_once __DIR__ . '/controllers/PackageController.php'; 

// 🟢 SAFE PLACEHOLDER FOR CSRF VERIFICATION CRASHES
if (!function_exists('csrf_check')) {
    function csrf_check(string $token): bool {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        return hash_equals((string)$sessionToken, $token);
    }
}

$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = '/globetrek-adventures';
$path = substr($uri, strlen($base));

if ($path === '' || $path === '/') {
    include __DIR__ . '/index.php';
    exit;
}

switch ($path) {
    // -----------------------------------------------------------------
    // Public routes (Auth routing split logic applied)
    // -----------------------------------------------------------------
    case '/login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth = new AuthController();
            $auth->handleRequest();
        } else {
            include __DIR__ . '/views/auth/login.php';
        }
        break;
        
    case '/register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth = new AuthController();
            $auth->handleRequest();
        } else {
            include __DIR__ . '/views/auth/register.php';
        }
        break;

    // -----------------------------------------------------------------
    // Authenticated routes – protected by AuthMiddleware and RoleMiddleware
    // -----------------------------------------------------------------
    case '/dashboard': 
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new DashboardController())->showCustomer();
        break;

    case '/staff/dashboard': 
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff']);
        (new DashboardController())->showStaff();
        break;

    case '/admin/dashboard': 
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new DashboardController())->showAdmin();
        break;

    // -----------------------------------------------------------------
    // Admin User Management
    // -----------------------------------------------------------------
    case '/admin/users':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        include __DIR__ . '/views/admin/users.php';
        break;
        
    case '/admin/users/edit':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new AdminUserController())->edit();
        break;
        
    case '/admin/users/toggle-status':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new AdminUserController())->toggleStatus();
        break;

    // -----------------------------------------------------------------
    // Staff Management routes (admin only)
    // -----------------------------------------------------------------
    case '/staff/manage':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new StaffController())->list();
        break;
        
    case '/staff/list-data':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new StaffController())->listData();
        break;
        
    case '/staff/create':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new StaffController())->create();
        break;
        
    case '/staff/delete':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new StaffController())->delete();
        break;
        
    case '/staff/edit':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new StaffController())->edit();
        break;
        
    case '/staff/toggle-status':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new StaffController())->toggleStatus();
        break;
        
    case '/staff/reset-password':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new StaffController())->resetPassword();
        break;

    // -----------------------------------------------------------------
    // Inquiry Management routes
    // -----------------------------------------------------------------
    case '/inquiry/submit':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new InquiryController())->viewSubmit();
        break;
        
    case '/inquiry/submit-action':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new InquiryController())->submit();
        break;
        
    case '/inquiry/track':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new InquiryController())->viewTrack();
        break;
        
    case '/inquiry/track-data':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new InquiryController())->trackData();
        break;
        
    case '/inquiries': 
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new InquiryController())->myInquiries();
        break;

    case '/staff/inquiries':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff']);
        (new InquiryController())->staffInbox();
        break;
        
    case '/staff/inquiries/list':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff']);
        (new InquiryController())->listStaff();
        break;
        
    case '/staff/inquiry/reply':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff']);
        (new InquiryController())->reply();
        break;
        
    case '/staff/inquiry/close':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff']);
        (new InquiryController())->close();
        break;

    case '/admin/inquiries':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new InquiryController())->adminMonitor();
        break;
        
    case '/admin/inquiries/data':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        (new InquiryController())->adminData();
        break;

    // -----------------------------------------------------------------
    // Hotel Management 
    // -----------------------------------------------------------------
    case '/hotels':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin', 'customer']);
        (new HotelController())->list();
        break;
        
    case '/hotels/data':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin', 'customer']);
        (new HotelController())->listData();
        break;
        
    case '/hotels/create':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin']);
        (new HotelController())->create();
        break;
        
    case '/hotels/edit':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin']);
        (new HotelController())->edit();
        break;
        
    case '/hotels/delete':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin']);
        (new HotelController())->delete();
        break;

    case '/hotels/book':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new HotelController())->book();
        break;

    // -----------------------------------------------------------------
    // Transport Management
    // -----------------------------------------------------------------
    case '/transport':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin', 'customer']);
        (new TransportController())->list();
        break;
        
    case '/transport/data':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin', 'customer']);
        (new TransportController())->listData();
        break;
        
    case '/transport/create':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin']);
        (new TransportController())->create();
        break;
        
    case '/transport/edit':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin']);
        (new TransportController())->edit();
        break;
        
    case '/transport/delete':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff', 'admin']);
        (new TransportController())->delete();
        break;
        
    case '/transport/book':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new TransportController())->book();
        break;

    // -----------------------------------------------------------------
    // Tour Packages
    // -----------------------------------------------------------------
    case '/packages':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new PackageController())->list();
        break;
        
    case '/package':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        (new PackageController())->detail($id);
        break;
        
    case '/package/book':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new PackageController())->book();
        break;
        
    case '/package/history':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        (new PackageController())->history();
        break;

    // -----------------------------------------------------------------
    // Miscellaneous Customer Resources & Wishlist Handlers
    // -----------------------------------------------------------------
    case '/bookings':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        if (class_exists('BookingController')) {
            (new BookingController())->myBookings();
        } else {
            echo "<h1>My Bookings Feature Coming Soon</h1>";
        }
        break;
        
    case '/staff/bookings':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['staff']);
        include __DIR__ . '/views/staff/bookings.php';
        break;

    case '/wishlist':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        // 🟢 FIXED: Loads the view template page layout cleanly, bypassing class conditional constraints
        include __DIR__ . '/views/wishlist/index.php';
        break;

    case '/wishlist/action':
        AuthMiddleware::requireLogin();
        // 🟢 FIXED: Route endpoint added to intercept asynchronous AJAX Fetch requests from heart icons
        require_once __DIR__ . '/controllers/WishlistController.php';
        break;
        
    case '/notifications':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        if (class_exists('NotificationController')) {
            (new NotificationController())->myNotifications();
        } else {
            echo "<h1>Notifications Feature Coming Soon</h1>";
        }
        break;
        
    case '/profile':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        if (class_exists('UserController')) {
            (new UserController())->profile();
        } else {
            echo "<h1>Profile Feature Coming Soon</h1>";
        }
        break;
        
    case '/profile/update':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['customer']);
        if (class_exists('UserController')) {
            (new UserController())->updateProfile();
        } else {
            echo "<h1>Profile Feature Coming Soon</h1>";
        }
        break;

    case '/admin/reports':
        AuthMiddleware::requireLogin();
        RoleMiddleware::requireRoles(['admin']);
        include __DIR__ . '/views/admin/reports.php';
        break;

    default:
        http_response_code(404);
        echo '<h1>404 – Page Not Found</h1>';
        break;
}