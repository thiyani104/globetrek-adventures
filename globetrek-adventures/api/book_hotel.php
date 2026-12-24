<?php
declare(strict_types=1);

// Initialize session tracking to access the active user identifier states securely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Map database credentials directly from your config architecture directory root
require_once __DIR__ . '/../config/Database.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

// 1. Enforce POST Request Boundaries
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST pipeline.']);
    exit();
}

// 2. Authentication Gate: Enforce that only logged-in sessions can issue check-ins
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required. Please log in to complete bookings.']);
    exit();
}

// 3. Decode Incoming JSON Payload Content
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// 4. Input Parameter Property Integrity Verification Guard Check
if (empty($input['hotel_name']) || !isset($input['price_per_night']) || trim((string)$input['price_per_night']) === '') {
    echo json_encode(['success' => false, 'message' => 'Incomplete parameter request tracking payloads.']);
    exit();
}

try {
    // 5. Establish PDO Database Connections
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("Database interface pipeline link offline.");
    }

    // 6. Prepare and Execute the SQL Statement Loop
    $stmt = $db->prepare("INSERT INTO hotel_bookings (user_id, hotel_name, price_per_night) VALUES (:user_id, :name, :price)");
    $success = $stmt->execute([
        ':user_id' => (int)$userId,
        ':name'    => trim((string)$input['hotel_name']),
        ':price'   => (float)$input['price_per_night']
    ]);

    if ($success) {
        // 7. Extract the fresh database row primary key token to pass onward onto the printing router canvas
        $newBookingId = $db->lastInsertId();
        
        echo json_encode([
            'success'    => true,
            'booking_id' => (int)$newBookingId,
            'message'    => 'Partner accommodations successfully written to database logs!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to log reservation rows inside tracking tables.']);
    }

} catch (Exception $e) {
    error_log("Error in api/book_hotel.php execution run: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Internal server processing error: ' . $e->getMessage()]);
}
exit();