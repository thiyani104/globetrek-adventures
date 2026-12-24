<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/TransportService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../config/Database.php';

class TransportController
{
    /** Render transport management page */
    public function list(): void
    {
        AuthMiddleware::requireLogin();
        if (file_exists(__DIR__ . '/../views/transport/index.php')) {
            include __DIR__ . '/../views/transport/index.php';
        } else {
            include __DIR__ . '/../views/transport/list.php';
        }
    }

    /** AJAX: return all transport services as JSON */
    public function listData(): void
    {
        header('Content-Type: application/json');
        $services = TransportService::getAll();
        echo json_encode(['success' => true, 'services' => $services]);
    }

    /** AJAX: create a new transport service */
    public function create(): void
    {
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        
        $token = (string)($data['csrf_token'] ?? '');
        if (!csrf_check($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token handshake authentication context']);
            return;
        }

        $provider_name       = trim((string)($data['provider_name'] ?? ''));
        $type                = trim((string)($data['type'] ?? 'train'));
        $category            = trim((string)($data['category'] ?? 'Standard'));
        $vehicle_number      = trim((string)($data['vehicle_number'] ?? ''));
        $capacity            = trim((string)($data['capacity'] ?? ''));
        $price               = trim((string)($data['price'] ?? ''));
        $departure_location  = trim((string)($data['departure_location'] ?? ''));
        $arrival_location    = trim((string)($data['arrival_location'] ?? ''));
        $status              = trim((string)($data['status'] ?? 'active'));

        if ($provider_name === '' || $type === '' || $price === '') {
            echo json_encode(['success' => false, 'message' => 'Required input payload fields are missing']);
            return;
        }

        $result = TransportService::create([
            'provider_name'      => $provider_name,
            'type'               => $type,
            'category'           => $category,
            'vehicle_number'     => $vehicle_number,
            'capacity'           => $capacity,
            'price'              => $price,
            'departure_location' => $departure_location,
            'arrival_location'   => $arrival_location,
            'status'             => $status
        ]);

        echo json_encode(['success' => $result, 'message' => $result ? 'Service added successfully' : 'Failed to save vehicle to fleet registry']);
    }

    /** * AJAX: Book a transit option with safety status mapping to avoid constraint violations
     */
    public function book(): void
    {
        header('Content-Type: application/json');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $vehicleId = (int)($data['vehicle_id'] ?? 0);
        $userId = $_SESSION['user_id'] ?? 0;

        if ($vehicleId <= 0 || $userId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid booking parameters or session expired.']);
            return;
        }

        try {
            $db = (new Database())->getConnection();
            $db->beginTransaction();

            // 1. Fetch transit details for pricing
            $transit = TransportService::find($vehicleId);
            if (!$transit) {
                echo json_encode(['success' => false, 'message' => 'Target transport service not found in registry.']);
                return;
            }
            $pricePerUnit = (float)($transit['price'] ?? 0.00);

            // 2. Dynamic Inspection: Scan parent "bookings" columns
            $bookingsSchemaStmt = $db->query("DESCRIBE bookings");
            $bookingsColumns = $bookingsSchemaStmt->fetchAll(PDO::FETCH_COLUMN);

            $bookingUserCol = 'user_id';
            foreach (['user_id', 'customer_id', 'traveler_id', 'account_id'] as $variant) {
                if (in_array($variant, $bookingsColumns)) {
                    $bookingUserCol = $variant;
                    break;
                }
            }

            // Identify Traveler count column to completely fulfill chk_booking_travelers constraint metrics
            $travelerCountCol = null;
            foreach (['travelers', 'num_travelers', 'number_of_travelers', 'pax_count', 'pax', 'quantity'] as $variant) {
                if (in_array($variant, $bookingsColumns)) {
                    $travelerCountCol = $variant;
                    break;
                }
            }

            // Assemble execution dynamic values safely
            $fields = [$bookingUserCol, 'status', 'created_at'];
            $params = [
                ':user_id' => $userId,
                ':status'  => 'pending' 
            ];

            if (in_array('total_price', $bookingsColumns)) {
                $fields[] = 'total_price';
                $params[':total_price'] = $pricePerUnit;
            }

            // Enforce passenger count value allocation setup
            if ($travelerCountCol !== null) {
                $fields[] = $travelerCountCol;
                $params[":{$travelerCountCol}"] = 1;
            }

            $fieldsStr = implode(', ', $fields);
            $valuesStr = implode(', ', array_keys($params));
            
            $sqlMaster = "INSERT INTO bookings ({$fieldsStr}) VALUES ({$valuesStr})";
            $sqlMaster = str_replace(':created_at', 'NOW()', $sqlMaster);
            
            if (isset($params[':created_at'])) {
                unset($params[':created_at']);
            }

            $masterStmt = $db->prepare($sqlMaster);
            
            foreach ($params as $paramKey => $paramVal) {
                if ($paramKey !== ':created_at') {
                    $masterStmt->bindValue($paramKey, $paramVal);
                }
            }
            
            try {
                $masterStmt->execute();
            } catch (Exception $masterEx) {
                // Optimized absolute backup block targeting fallback execution cleanly
                $fallbackSql = "INSERT INTO bookings ({$bookingUserCol}, status, created_at) VALUES (:user_id, 'pending', NOW())";
                $fallbackParams = [':user_id' => $userId];
                
                if ($travelerCountCol !== null) {
                    $fallbackSql = "INSERT INTO bookings ({$bookingUserCol}, {$travelerCountCol}, status, created_at) VALUES (:user_id, 1, 'pending', NOW())";
                }
                if ($travelerCountCol !== null && in_array('total_price', $bookingsColumns)) {
                    $fallbackSql = "INSERT INTO bookings ({$bookingUserCol}, {$travelerCountCol}, total_price, status, created_at) VALUES (:user_id, 1, :total_price, 'pending', NOW())";
                    $fallbackParams[':total_price'] = $pricePerUnit;
                }
                
                $masterStmt = $db->prepare($fallbackSql);
                $masterStmt->execute($fallbackParams);
            }
            
            $bookingId = (int)$db->lastInsertId();
            if ($bookingId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Failed to initialize booking instance header row']);
                $db->rollBack();
                return;
            }

            // 3. Scan child "booking_transport" columns to map elements correctly
            $childSchemaStmt = $db->query("DESCRIBE booking_transport");
            $childColumns = $childSchemaStmt->fetchAll(PDO::FETCH_COLUMN);

            $transportColKey = in_array('transport_id', $childColumns) ? 'transport_id' : 'vehicle_id';

            // 4. Insert dynamic line configurations into database matching schema keys
            $sqlChild = "INSERT INTO booking_transport (
                            booking_id, {$transportColKey}, quantity, price_per_unit, total_price, status, created_at
                         ) VALUES (
                            :booking_id, :transport_id, 1, :price_per_unit, :total_price, 'confirmed', NOW()
                         )";
            
            $childStmt = $db->prepare($sqlChild);
            $result = $childStmt->execute([
                ':booking_id'     => $bookingId,
                ':transport_id'   => $vehicleId,
                ':price_per_unit' => $pricePerUnit,
                ':total_price'    => $pricePerUnit
            ]);

            $db->commit();
            echo json_encode([
                'success' => true, 
                'message' => 'Transit service successfully secured and linked to your AI trip planner!'
            ]);
        } catch (Exception $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'Database constraint update failed: ' . $e->getMessage()]);
        }
    }

    /** AJAX: edit existing transport service */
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
            echo json_encode(['success' => false, 'message' => 'Invalid service ID']);
            return;
        }

        $result = TransportService::update($id, $data);
        echo json_encode(['success' => $result, 'message' => $result ? 'Service record updated' : 'Failed to update service']);
    }

    /** AJAX: delete a transport service */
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
            echo json_encode(['success' => false, 'message' => 'Invalid service ID']);
            return;
        }

        $result = TransportService::delete($id);
        echo json_encode(['success' => $result, 'message' => $result ? 'Service deleted out of database registry' : 'Failed to delete service']);
    }
}