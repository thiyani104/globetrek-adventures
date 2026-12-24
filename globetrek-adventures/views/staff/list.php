<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Bulletproof scope validation initialization gate to completely clear the token warning
if (function_exists('csrf_token')) {
    $csrf = csrf_token();
} else {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrf = $_SESSION['csrf_token'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Management | GlobeTrek Console</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <meta name="csrf-token" content="<?=htmlspecialchars((string)$csrf)?>">
    <script src="/globetrek-adventures/public/js/staff-management.js" defer></script>
</head>
<body class="bg-light text-start" style="padding-top: 40px;">

<div class="container py-5">
    <div class="card p-4 border-0 shadow-sm bg-white rounded-4">
        
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h1 class="h3 fw-bold m-0 text-dark" style="font-family: var(--font-heading);"><i class="fa-solid fa-users-gear text-primary-teal me-2"></i>Staff Management Workspace</h1>
                <p class="text-muted small mb-0">Platform administrator authorization console to manage custom internal operational guide profiles.</p>
            </div>
            <button class="btn btn-premium-primary rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                <i class="fa-solid fa-user-plus me-1"></i>Add Staff Member
            </button>
        </div>

        <div class="row g-2 mb-4 justify-content-start">
            <div class="col-md-6 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass small"></i></span>
                    <input type="text" id="search-input" class="form-control bg-light border-start-0 ps-0" placeholder="Search staff profiles by name or email address...">
                    <button id="search-btn" class="btn btn-dark px-4 font-heading fw-semibold">Search</button>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="staff-table">
                <thead class="table-light">
                <tr>
                    <th scope="col" style="width: 12%;">ID</th>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col" style="width: 12%;">Status</th>
                    <th scope="col" class="text-end" style="width: 30%;">Actions</th>
                </tr>
                </thead>
                <tbody>
                    </tbody>
            </table>
        </div>

    </div>
</div>

<div class="modal fade" id="addStaffModal" tabindex="-1" aria-labelledby="addStaffModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold" id="addStaffModalLabel"><i class="fa-solid fa-circle-plus text-gradient-teal-turquoise me-2"></i>Register New Staff Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="add-staff-form" novalidate>
                <div class="modal-body p-4 text-start">
                    
                    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars((string)$csrf)?>">

                    <div class="mb-3">
                        <label for="add-name" class="form-label small fw-bold text-muted">Full Name</label>
                        <input type="text" class="form-control" id="add-name" name="name" placeholder="e.g. Elena Rostova" required>
                        <div class="invalid-feedback">Profile name is required.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="add-email" class="form-label small fw-bold text-muted">Email Address</label>
                        <input type="email" class="form-control" id="add-email" name="email" placeholder="e.g. guide@globetrek.local" required>
                        <div class="invalid-feedback">Valid operational email is required.</div>
                    </div>
                    
                    <div class="mb-2">
                        <label for="add-password" class="form-label small fw-bold text-muted">Temporary Password</label>
                        <input type="password" class="form-control" id="add-password" name="password" placeholder="••••••••" required>
                        <div class="invalid-feedback">Initial login credential password configuration required.</div>
                    </div>

                </div>
                <div class="modal-footer bg-light border-top-0 py-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-premium-primary rounded-pill px-4 fw-bold" id="btn-save-staff">Create Credentials</button>
                </div>
            </form>

        </div>
    </div>
</div>

<div class="modal fade" id="editStaffModal" tabindex="-1" aria-labelledby="editStaffModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <form id="edit-staff-form" class="m-0" novalidate>
                <div class="modal-header bg-dark text-white py-3">
                    <h5 class="modal-title fw-bold" id="editStaffModalLabel"><i class="fa-solid fa-user-pen text-gradient-teal-turquoise me-2"></i>Modify Operations Profile</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    
                    <input type="hidden" id="edit-id" name="id">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted" for="edit-name">Profile Name</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted" for="edit-email">Email Mapping</label>
                        <input type="email" class="form-control" id="edit-email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted" for="edit-role-id">Enforced System Role Key</label>
                        <input type="number" class="form-control bg-light" id="edit-role-id" name="role_id" value="2" min="2" max="2" readonly>
                    </div>
                    
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-muted" for="edit-status">Operational Status</label>
                        <select class="form-select" id="edit-status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars((string)$csrf)?>">
                </div>
                <div class="modal-footer bg-light border-top-0 py-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-premium-primary rounded-pill px-4 fw-bold">Save Modifications</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>