<?php
// API endpoint for Transport Management CRUD
// GET  /api/transport_services.php               -> list all services
// POST /api/transport_services.php               -> create new service (JSON body)
// DELETE /api/transport_services.php?id={id}    -> delete service

require_once __DIR__ . '/../config/Database.php';

$database = new Database();
$pdo = $database->getConnection();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT id, provider_name, vehicle_type, capacity, price_per_km FROM transport_services');
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'services' => $services]);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!isset($input['provider_name'], $input['vehicle_type'], $input['capacity'], $input['price_per_km'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    $stmt = $pdo->prepare('INSERT INTO transport_services (provider_name, vehicle_type, capacity, price_per_km) VALUES (:provider, :vehicle, :capacity, :price)');
    $stmt->execute([
        ':provider' => $input['provider_name'],
        ':vehicle' => $input['vehicle_type'],
        ':capacity' => $input['capacity'],
        ':price' => $input['price_per_km']
    ]);
    echo json_encode(['success' => true, 'message' => 'Transport service added']);
    exit;
}

if ($method === 'DELETE') {
    parse_str($_SERVER['QUERY_STRING'], $qs);
    $id = $qs['id'] ?? null;
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Missing id']);
        exit;
    }
    $stmt = $pdo->prepare('DELETE FROM transport_services WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Transport service deleted']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Service not found']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
