<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
RoleMiddleware::requireRoles(['admin']);

// Assume database connection and data fetching happens here or via controller injection
// $users = $adminModel->getAllUsers(); 

$username = $_SESSION['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - User Management | GlobeTrek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-light-canvas: #f4f7f6;
            --bg-white-card: #ffffff;
            --brand-turquoise: #00a896;
            --text-dark-charcoal: #2d3748;
            --text-secondary-muted: #64748b;
            --border-line: #e2e8f0;
        }
        body { 
            background-color: var(--bg-light-canvas) !important; 
            color: var(--text-dark-charcoal) !important; 
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        
        /* 🟢 FIXED: Split Layout Flex Grid Core to align with light sidebar */
        .main-wrapper-layout {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: row;
        }
        .dashboard-content-area {
            padding-top: 76px; /* Offsets top fixed header navbar perfectly */
            flex-grow: 1;
            width: calc(100% - 240px);
            display: flex;
            flex-direction: column;
        }
        .workspace-content-container {
            padding: 40px 24px;
            flex-grow: 1;
        }

        .text-primary-teal { 
            color: var(--brand-turquoise) !important; 
            font-weight: 700;
        }
        .admin-card-light { 
            background: var(--bg-white-card) !important; 
            border: 1px solid rgba(0, 168, 150, 0.1) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }
        
        /* Table Customizations matching the cohesive design system */
        .table-custom-light {
            --bs-table-bg: var(--bg-white-card);
            color: var(--text-dark-charcoal) !important;
            --bs-table-border-color: var(--border-line);
        }
        .table-custom-light thead th {
            color: var(--text-dark-charcoal) !important;
            font-weight: 700;
            background-color: #f8fafc;
            border-bottom: 2px solid var(--brand-turquoise) !important;
            padding: 12px 8px;
        }
        
        .form-control-search {
            border: 1px solid #cbd5e1 !important;
            border-radius: 20px 0 0 20px !important;
        }
        .btn-search-custom {
            background-color: transparent !important;
            border: 1px solid #cbd5e1 !important;
            border-left: none !important;
            color: var(--brand-turquoise) !important;
            border-radius: 0 20px 20px 0 !important;
            font-weight: 600;
        }
        .btn-search-custom:hover {
            background-color: var(--brand-turquoise) !important;
            color: #ffffff !important;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar" style="background: rgba(20, 26, 31, 0.95) !important; backdrop-filter: blur(10px); z-index: 1050;">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/globetrek-adventures/">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/packages">Explore</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise fw-bold" href="/globetrek-adventures/admin/dashboard">Operations</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white-50 small">Admin: <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-wrapper-layout">
        
        <?php if (file_exists(__DIR__ . '/../partials/sidebar.php')) include __DIR__ . '/../partials/sidebar.php'; ?>
        
        <div class="dashboard-content-area text-start">
            <div class="workspace-content-container">
                
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                    <div>
                        <h2 class="fw-bold text-primary-teal m-0"><i class="fa-solid fa-user-gear me-2"></i>User Management</h2>
                        <p class="text-muted small m-0 mt-1">Monitor user account registries, switch access authorization privileges, or edit roles.</p>
                    </div>
                    
                    <div class="d-flex" style="max-width: 300px;">
                        <input type="text" id="user-search" class="form-control form-control-sm form-control-search" placeholder="Search accounts by email...">
                        <button class="btn btn-sm btn-search-custom px-3"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                </div>

                <div class="card border-0 admin-card-light rounded-4 p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small table-custom-light m-0">
                            <thead>
                                <tr>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th class="text-end" style="padding-right: 24px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-semibold text-dark">admin@globetrek.com</td>
                                    <td><span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-20 px-2.5 py-1 text-capitalize">Admin</span></td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-20 px-2.5 py-1 text-capitalize">Active</span></td>
                                    <td class="text-end" style="padding-right: 24px;">
                                        <button class="btn btn-sm btn-primary rounded-pill px-3 me-1 fw-semibold shadow-sm">Edit</button>
                                        <button class="btn btn-sm btn-warning text-dark rounded-pill px-3 fw-semibold shadow-sm">Deactivate</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold text-dark">elena@globetrek.com</td>
                                    <td><span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-20 px-2.5 py-1 text-capitalize">Staff</span></td>
                                    <td><span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-20 px-2.5 py-1 text-capitalize">Inactive</span></td>
                                    <td class="text-end" style="padding-right: 24px;">
                                        <button class="btn btn-sm btn-primary rounded-pill px-3 me-1 fw-semibold shadow-sm">Edit</button>
                                        <button class="btn btn-sm btn-success rounded-pill px-3 fw-semibold shadow-sm">Activate</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold text-dark">kenji@globetrek.com</td>
                                    <td><span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-20 px-2.5 py-1 text-capitalize">Staff</span></td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-20 px-2.5 py-1 text-capitalize">Active</span></td>
                                    <td class="text-end" style="padding-right: 24px;">
                                        <button class="btn btn-sm btn-primary rounded-pill px-3 me-1 fw-semibold shadow-sm">Edit</button>
                                        <button class="btn btn-sm btn-warning text-dark rounded-pill px-3 fw-semibold shadow-sm">Deactivate</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold text-dark">traveler@globetrek.com</td>
                                    <td><span class="badge bg-dark bg-opacity-10 text-dark border border-dark border-opacity-20 px-2.5 py-1 text-capitalize">Customer</span></td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-20 px-2.5 py-1 text-capitalize">Active</span></td>
                                    <td class="text-end" style="padding-right: 24px;">
                                        <button class="btn btn-sm btn-primary rounded-pill px-3 me-1 fw-semibold shadow-sm">Edit</button>
                                        <button class="btn btn-sm btn-warning text-dark rounded-pill px-3 fw-semibold shadow-sm">Deactivate</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>