<?php
/**
 * Transport Management - Staff view
 * Premium teal/obsidian design, synchronized with unified backend schemas.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unified Role Access Guard
$user_role = $_SESSION['role_name'] ?? (isset($_SESSION['role_id']) && (int)$_SESSION['role_id'] === 1 ? 'admin' : ($_SESSION['role'] ?? 'customer'));
$isAdminOrStaff = ($user_role === 'admin' || $user_role === 'staff');

if (!$isAdminOrStaff) {
    header('Location: /globetrek-adventures/views/auth/login.php?unauthorized=1');
    exit;
}

$csrf = $_SESSION['csrf_token'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transport Fleet Operations Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <meta name="csrf-token" content="<?=htmlspecialchars((string)$csrf)?>">
    
    <script src="/globetrek-adventures/public/js/transport_management.js" defer></script>
</head>
<body class="bg-dark text-white" style="padding-top: 20px;">

<?php 
if (file_exists(__DIR__ . '/../partials/sidebar.php')) {
    include __DIR__ . '/../partials/sidebar.php'; 
}
?>

<div class="container my-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="m-0 text-primary-teal" style="font-family: var(--font-heading);"><i class="fa-solid fa-bus-simple me-2"></i>Fleet Administrative Control Registry</h2>
            <p class="text-muted small mb-0">Monitor active transportation modes or register newly deployed logistics vehicles across international corridors.</p>
        </div>
        <button class="btn btn-premium-primary rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fa-solid fa-square-plus me-1.5"></i>Deploy Fresh Vehicle
        </button>
    </div>

    <div class="card p-4 border-0 shadow-sm rounded-4 bg-white bg-opacity-5">
        <div class="table-responsive">
            <table class="table table-hover table-dark align-middle" id="servicesTable" data-role="<?=htmlspecialchars($user_role)?>">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Provider / Vehicle</th>
                        <th>Transit Mode</th>
                        <th>Class Tier</th>
                        <th>Operational Boundaries</th>
                        <th>Max Cap</th>
                        <th>Flat Fee</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="8" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Resolving fleet registry layers...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow bg-dark text-white rounded-4 overflow-hidden">
            <div class="modal-header border-bottom-0 py-3" style="background: #1a1e21;">
                <h5 class="modal-title fw-bold text-primary-teal"><i class="fa-solid fa-truck-ramp-box me-2"></i>Register Fleet Transit Resource</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addForm" novalidate>
                <div class="modal-body p-4 text-start">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Provider Company Name</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" name="provider_name" placeholder="e.g. JR Bullet Train" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Vehicle Unique Identifier Code</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" name="vehicle_number" placeholder="e.g. N700-KYO" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Transit Category Type</label>
                            <select class="form-select bg-secondary text-white border-0" name="type">
                                <option value="train" selected>Train Link</option>
                                <option value="flight">Airline Cruise</option>
                                <option value="car_rental">4x4 Offroad / Rental Car</option>
                                option value="taxi">Private Taxi Cab</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Service Class Tier</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" name="category" placeholder="e.g. First-Class Luxury" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Seating Passenger Capacity</label>
                            <input type="number" class="form-control bg-secondary text-white border-0" name="capacity" value="4" min="1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Departure Hub Station Boundary</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" name="departure_location" placeholder="e.g. Tokyo" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Arrival Terminus Target Boundary</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" name="arrival_location" placeholder="e.g. Kyoto" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Base Package Execution Fee ($ USD)</label>
                            <input type="number" class="form-control fw-bold text-success bg-secondary border-0" name="price" placeholder="0.00" step="0.01" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 py-3" style="background: #1a1e21;">
                    <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-premium-primary rounded-pill px-4 fw-bold">Deploy Fleet Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>