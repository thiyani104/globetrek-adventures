<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Package.php';
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class PackageController {
    /** Show package catalog */
    public function list(): void {
        // BYPASSED: Feature flag check removed to ensure the tour packages render instantly
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $search = $_GET['search'] ?? '';
        $perPage = 12;
        
        $result = Package::all($page, $perPage, $search);
        $packages = $result['data'];
        $total = $result['total'];
        $totalPages = (int)ceil($total / $perPage);
        
        // FIXED: Point to your correct view file folder location
        include __DIR__ . '/../views/packages/index.php';
    }

    /** Show single package detail */
    public function detail(?int $id = null): void {
        // 🟢 FIXED: Fallback to directly check raw global array keys if argument is null/missing
        if ($id === null || $id <= 0) {
            if (isset($_GET['package_id']) && $_GET['package_id'] !== '') {
                $id = (int)$_GET['package_id'];
            } elseif (isset($_GET['id']) && $_GET['id'] !== '') {
                $id = (int)$_GET['id'];
            } elseif (isset($_REQUEST['package_id']) && $_REQUEST['package_id'] !== '') {
                $id = (int)$_REQUEST['package_id'];
            }
        }

        // Strict guard to prevent database crashes or empty lookups
        if ($id === null || $id <= 0) {
            http_response_code(400);
            echo '<h1>400 – Invalid Package Identifier</h1>';
            echo '<p style="color:#666; font-family:sans-serif; margin-left:20px;">Debug info: No valid package identification number detected in request parameters.</p>';
            return;
        }

        $package = Package::find($id);
        if (!$package) {
            http_response_code(404);
            echo '<h1>404 – Tour Package Not Found</h1>';
            return;
        }
        
        // FIXED: Point to your correct view file location
        include __DIR__ . '/../views/packages/detail.php';
    }

    /** Process AJAX booking request */
    public function book(): void {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['package_id'], $data['slots'])) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid payload']);
            return;
        }
        
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Authentication required']);
            return;
        }

        try {
            $bookingId = Package::book((int)$data['package_id'], (int)$userId, (int)$data['slots']);
            header('Content-Type: application/json');
            http_response_code(201);
            
            // 🟢 FIXED: Enhanced payload response to include explicit booking_id and redirect parameters for the dynamic PDF generator
            echo json_encode([
                'success' => true, 
                'booking_id' => $bookingId, 
                'redirect' => '/globetrek-adventures/dashboard',
                'message' => 'Booking created successfully'
            ]);
        } catch (Exception $e) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}