<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/Hotel.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

// ============================================================================
// GET ROUTE: Fetch List of Active Hotels
// ============================================================================
if ($method === 'GET') {
    $hotels = Hotel::getAll();
    echo json_encode(['success' => true, 'hotels' => $hotels]);
    exit();
}

// ============================================================================
// POST ROUTE: Register a New Hotel Entry
// ============================================================================
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    // Authorization Guard Check: Restrict insertion logic to Admin or Staff roles
    $userRole = $_SESSION['role'] ?? 'customer';
    if ($userRole !== 'admin' && $userRole !== 'staff') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized operation access. Role context verification failed.']);
        exit();
    }

    // 🟢 FIXED: Changed empty() to explicit validation checks to allow zero/cheap pricing metrics without triggering false parameter errors
    if (!isset($input['name'], $input['location'], $input['price_per_night']) || 
        trim((string)$input['name']) === '' || 
        trim((string)$input['location']) === '' || 
        trim((string)$input['price_per_night']) === '') {
        
        echo json_encode(['success' => false, 'message' => 'Missing required parameter fields.']);
        exit();
    }

    // Pass safe values down into the model data layer
    $result = Hotel::create([
        'name' => trim((string)$input['name']),
        'location' => trim((string)$input['location']),
        'star_rating' => (int)($input['star_rating'] ?? 5),
        'price_per_night' => (float)$input['price_per_night'],
        'contact_phone' => trim((string)($input['contact_phone'] ?? '')),
        'email' => trim((string)($input['email'] ?? ''))
    ]);

    echo json_encode([
        'success' => $result, 
        'message' => $result ? 'Hotel added successfully!' : 'Database insertion engine tracking error.'
    ]);
    exit();
}

// ============================================================================
// DELETE ROUTE: Deactivate Existing Hotel Entry
// ============================================================================
if ($method === 'DELETE') {
    // Authorization Guard
    $userRole = $_SESSION['role'] ?? 'customer';
    if ($userRole !== 'admin' && $userRole !== 'staff') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Action forbidden.']);
        exit();
    }

    // Pull the reference primary key identifier from the request query string
    parse_str($_SERVER['QUERY_STRING'], $qs);
    $id = isset($qs['id']) ? (int)$qs['id'] : 0;

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid hotel reference identification parameter.']);
        exit();
    }

    $result = Hotel::delete($id);
    echo json_encode([
        'success' => $result, 
        'message' => $result ? 'Hotel removed successfully.' : 'Deactivation database update pipeline error.'
    ]);
    exit();
}

// Unsupported Fallback Request Methods
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);