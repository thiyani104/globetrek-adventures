<?php
// API endpoint for Package Management CRUD
// GET  /api/packages.php               -> list all packages
// POST /api/packages.php               -> create new package (JSON body)
// DELETE /api/packages.php?id={id}    -> delete package

require_once __DIR__ . '/../config/Database.php';

$database = new Database();
$pdo = $database->getConnection();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT id, title, destination, duration_days, cost FROM packages');
    $stmt->execute();
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'packages' => $packages]);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!isset($input['title'], $input['destination'], $input['duration_days'], $input['cost'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    $stmt = $pdo->prepare('INSERT INTO packages (title, destination, duration_days, cost) VALUES (:title, :dest, :duration, :cost)');
    $stmt->execute([
        ':title' => $input['title'],
        ':dest' => $input['destination'],
        ':duration' => $input['duration_days'],
        ':cost' => $input['cost']
    ]);
    echo json_encode(['success' => true, 'message' => 'Package added']);
    exit;
}

if ($method === 'DELETE') {
    parse_str($_SERVER['QUERY_STRING'], $qs);
    $id = $qs['id'] ?? null;
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Missing id']);
        exit;
    }
    $stmt = $pdo->prepare('DELETE FROM packages WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Package deleted']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Package not found']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
