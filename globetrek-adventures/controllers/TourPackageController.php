<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/TourPackage.php';

class TourPackageController {
    private TourPackage $model;

    public function __construct() {
        try {
            $database = new Database();
            $db = $database->getConnection();
            if (!$db) {
                throw new Exception("Unable to establish a secure database connection.");
            }
            $this->model = new TourPackage($db);
        } catch (Exception $e) {
            // Log error internally and terminate gracefully to protect stack details
            error_log("Database initialization error in TourPackageController: " . $e->getMessage());
            die("System Error: We are currently experiencing technical difficulties. Please try again later.");
        }
    }

    /**
     * Coordinate filters and return data for package browse/search UI.
     */
    public function browse(array $request): array {
        // Sanitize and structure search parameters
        $filters = [
            'destination_id' => isset($request['destination_id']) && $request['destination_id'] !== '' ? (int)$request['destination_id'] : null,
            'category_id' => isset($request['category_id']) && $request['category_id'] !== '' ? (int)$request['category_id'] : null,
            'search' => isset($request['search']) ? trim(strip_tags((string)$request['search'])) : '',
            'min_price' => isset($request['min_price']) && $request['min_price'] !== '' ? max(0.0, (float)$request['min_price']) : null,
            'max_price' => isset($request['max_price']) && $request['max_price'] !== '' ? max(0.0, (float)$request['max_price']) : null,
        ];

        // Pagination math
        $limit = 6; // Number of cards per page
        $page = isset($request['page']) ? max(1, (int)$request['page']) : 1;
        $offset = ($page - 1) * $limit;

        // Fetch counts and records from DB
        $totalItems = $this->model->getTotalCount($filters);
        $totalPages = max(1, (int)ceil($totalItems / $limit));
        
        // Correct page boundary overflow
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $limit;
        }

        $packages = $this->model->getFilteredPackages($filters, $limit, $offset);

        // Fetch metadata collections for dropdown filter options
        $destinations = $this->model->getAllDestinations();
        $categories = $this->model->getAllCategories();

        return [
            'packages' => $packages,
            'destinations' => $destinations,
            'categories' => $categories,
            'filters' => $filters,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_items' => $totalItems,
                'limit' => $limit
            ]
        ];
    }

    /**
     * Coordinate single package retrieval by integer ID.
     */
    public function detail(int $id): ?array {
        if ($id <= 0) {
            return null;
        }

        $package = $this->model->getPackageDetails($id);
        if (!$package) {
            return null;
        }

        // Retrieve remaining capacity dynamically
        $availableSeats = $this->model->getAvailableSeats($id);

        return [
            'package' => $package,
            'available_seats' => $availableSeats
        ];
    }
}
