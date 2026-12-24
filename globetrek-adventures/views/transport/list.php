<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Robust CSRF variable scope mapping initialization loop
if (function_exists('csrf_token')) {
    $csrf = csrf_token();
} else {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrf = $_SESSION['csrf_token'];
}

$user_role = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : (isset($_SESSION['role_id']) && (int)$_SESSION['role_id'] === 1 ? 'admin' : 'customer');
$isAdminOrStaff = ($user_role === 'admin' || $user_role === 'staff');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fleet Registry & Transport Workspace</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <meta name="csrf-token" content="<?=htmlspecialchars((string)$csrf)?>">
    
    <script src="/globetrek-adventures/public/js/transport_management.js" defer></script>
</head>
<body class="bg-light" style="padding-top: 50px;">

<div class="container py-5">
    
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-5 gap-3">
        <div>
            <h1 class="h3 fw-extrabold m-0 text-dark" style="font-family: var(--font-heading);"><i class="fa-solid fa-bus-simple text-gradient-teal-turquoise me-2"></i>GlobeTrek Intercity Transit Options</h1>
            <p class="text-muted small mb-0">Select your preferred transport method or configure international routing corridors safely.</p>
        </div>
        <?php if ($isAdminOrStaff): ?>
            <button class="btn btn-premium-primary rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#addModal"><i class="fa-solid fa-square-plus me-1.5"></i>Deploy Fresh Vehicle</button>
        <?php endif; ?>
    </div>

    <?php if ($isAdminOrStaff): ?>
        <div class="card p-4 border-0 shadow-sm rounded-4 bg-white">
            <h2 class="h5 fw-bold text-dark mb-4 font-heading"><i class="fa-solid fa-sliders text-muted me-2"></i>Fleet Administrative Control Grid</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="servicesTable" data-role="<?=htmlspecialchars($user_role)?>">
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
                    <tbody></tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4 justify-content-start" id="transportCardsGrid" data-role="<?=htmlspecialchars($user_role)?>">
            </div>
    <?php endif; ?>

</div>

<?php if ($isAdminOrStaff): ?>
<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-truck-ramp-box text-gradient-teal-turquoise me-2"></i>Register Fleet Transit Resource</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addForm" novalidate>
                <div class="modal-body p-4 text-start">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Provider Company Name</label>
                            <input type="text" class="form-control" name="provider_name" placeholder="e.g. JR Bullet Train (Shinkansen)" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Vehicle Unique Identifier Code</label>
                            <input type="text" class="form-control" name="vehicle_number" placeholder="e.g. N700-KYO" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Transit Category Type</label>
                            <select class="form-select" name="type">
                                <option value="train" selected>Train Link</option>
                                <option value="flight">Airline Cruise</option>
                                <option value="car_rental">4x4 Offroad / Rental Car</option>
                                <option value="taxi">Private Taxi Cab</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Service Class Tier</label>
                            <input type="text" class="form-control" name="category" placeholder="e.g. First-Class Luxury" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Seating Passenger Capacity</label>
                            <input type="number" class="form-control" name="capacity" value="4" min="1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Departure Hub Station Boundary</label>
                            <input type="text" class="form-control" name="departure_location" placeholder="e.g. Tokyo" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Arrival Terminus Target Boundary</label>
                            <input type="text" class="form-control" name="arrival_location" placeholder="e.g. Kyoto" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Base Package Execution Fee ($ USD)</label>
                            <input type="number" class="form-control fw-bold text-success" name="price" placeholder="0.00" step="0.01" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3 border-top-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-premium-primary rounded-pill px-4 fw-bold">Deploy Fleet Service</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>