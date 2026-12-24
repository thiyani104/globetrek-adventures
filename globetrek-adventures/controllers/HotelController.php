<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

class HotelController
{
    /** Render hotel management page */
    public function list(): void
    {
        include __DIR__ . '/../views/hotel/list.php';
    }

    /** AJAX: return all hotels as JSON */
    public function listData(): void
    {
        header('Content-Type: application/json');
        $hotels = Hotel::getAll();
        echo json_encode(['success' => true, 'hotels' => $hotels]);
    }

    /** AJAX: create a new hotel */
    public function create(): void
    {
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            return;
        }
        // Required fields
        $required = ['name', 'address', 'city', 'state', 'zip', 'rating', 'description'];
        foreach ($required as $field) {
            if (trim($data[$field] ?? '') === '') {
                echo json_encode(['success' => false, 'message' => "Field $field is required"]);
                return;
            }
        }
        $result = Hotel::create([
            'name' => trim($data['name']),
            'address' => trim($data['address']),
            'city' => trim($data['city']),
            'state' => trim($data['state']),
            'zip' => trim($data['zip']),
            'rating' => trim($data['rating']),
            'description' => trim($data['description']),
        ]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Hotel added' : 'Failed to add hotel']);
    }

    /** AJAX: edit existing hotel */
    public function edit(): void
    {
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            return;
        }
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid hotel ID']);
            return;
        }
        $update = [];
        foreach (['name','address','city','state','zip','rating','description'] as $field) {
            if (isset($data[$field])) {
                $update[$field] = trim($data[$field]);
            }
        }
        $result = Hotel::update($id, $update);
        echo json_encode(['success' => $result, 'message' => $result ? 'Hotel updated' : 'Failed to update hotel']);
    }

    /** AJAX: delete a hotel */
    public function delete(): void
    {
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            return;
        }
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid hotel ID']);
            return;
        }
        $result = Hotel::delete($id);
        echo json_encode(['success' => $result, 'message' => $result ? 'Hotel deleted' : 'Failed to delete hotel']);
    }
}
?>
