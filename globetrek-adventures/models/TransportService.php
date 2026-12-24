<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';

class TransportService
{
    /** @var PDO */
    private static ?PDO $db = null;

    private static function getDb(): PDO
    {
        if (self::$db === null) {
            $database = new Database();
            self::$db = $database->getConnection();
        }
        return self::$db;
    }

    /** Get all transport services */
    public static function getAll(): array
    {
        $sql = "SELECT * FROM transport_services ORDER BY id DESC";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** Find a single service by ID */
    public static function find(int $id): ?array
    {
        $sql = "SELECT * FROM transport_services WHERE id = :id LIMIT 1";
        $stmt = self::getDb()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /** Create a new transport service with expanded table schema columns */
    public static function create(array $data): bool
    {
        $sql = "INSERT INTO transport_services (
                    provider_name, type, category, vehicle_number, capacity, price, 
                    departure_location, arrival_location, status, created_at
                ) VALUES (
                    :provider_name, :type, :category, :vehicle_number, :capacity, :price, 
                    :departure_location, :arrival_location, :status, NOW()
                )";
                
        $stmt = self::getDb()->prepare($sql);
        return $stmt->execute([
            ':provider_name'       => $data['provider_name'],
            ':type'                => $data['type'] ?? 'train',
            ':category'            => $data['category'] ?? 'Standard',
            ':vehicle_number'      => $data['vehicle_number'] ?? 'N/A',
            ':capacity'            => (int)($data['capacity'] ?? 4),
            ':price'               => (float)($data['price'] ?? 0.00),
            ':departure_location'  => $data['departure_location'] ?? 'Flexible',
            ':arrival_location'    => $data['arrival_location'] ?? 'Flexible',
            ':status'              => $data['status'] ?? 'active',
        ]);
    }

    /** Update an existing transport service adaptively */
    public static function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];

        $allowedFields = [
            'provider_name', 'type', 'category', 'vehicle_number', 
            'capacity', 'price', 'departure_location', 'arrival_location', 'status'
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "{$field} = :{$field}";
                if ($field === 'capacity') {
                    $params[":{$field}"] = (int)$data[$field];
                } elseif ($field === 'price') {
                    $params[":{$field}"] = (float)$data[$field];
                } else {
                    $params[":{$field}"] = (string)$data[$field];
                }
            }
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE transport_services SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id";
        $stmt = self::getDb()->prepare($sql);
        return $stmt->execute($params);
    }

    /** Delete a transport service record */
    public static function delete(int $id): bool
    {
        $sql = "DELETE FROM transport_services WHERE id = :id";
        $stmt = self::getDb()->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}