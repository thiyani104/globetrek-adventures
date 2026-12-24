<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../../helpers/RoleHelper.php';

// Enforce admin role using unified helper
$role = getCurrentRole();
if ($role !== 'admin') {
    header('Location: /globetrek-adventures/login?unauthorized=1');
    exit;
}

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';

// Force Admin auth
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: /globetrek-adventures/login?unauthorized=1');
    exit;
}

$database = new Database();
$admin = new Admin($database->getConnection());
$kpis = $admin->getKPIMetrics();

$username = $_SESSION['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GlobeTrek Adventures administrative console, user managers, and sales metrics.">
    <title>Admin Dashboard | GlobeTrek Adventures</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="../public/css/main.css">
    
    <style>
        :root {
            --bg-light-canvas: #f4f7f6; /* Soft premium light gray canvas */
            --bg-white-card: #ffffff;
            --brand-turquoise: #00a896; /* Signature primary teal tone */
            --text-dark-charcoal: #2d3748; /* High-contrast clean dark text */
            --text-secondary-muted: #64748b;
            --border-line: #e2e8f0;
        }
        body {
            background-color: var(--bg-light-canvas) !important;
            color: var(--text-dark-charcoal) !important;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        .text-primary-teal {
            color: var(--brand-turquoise) !important;
        }
        .admin-header-banner {
            background: linear-gradient(135deg, #0f2027 0%, var(--brand-turquoise) 100%);
            color: #ffffff;
            padding: 40px 0;
            margin-bottom: 40px;
        }
        .stats-card {
            border-radius: 16px;
            border: 1px solid rgba(0, 168, 150, 0.12) !important;
            background: var(--bg-white-card) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 168, 150, 0.08);
        }
        .chart-box {
            min-height: 280px;
            position: relative;
        }
        .main-wrapper-layout {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: row;
        }
        .dashboard-content-area {
            padding-top: 76px;
            flex-grow: 1;
            width: calc(100% - 240px);
            display: flex;
            flex-direction: column;
        }
        .card-custom-panel {
            background-color: var(--bg-white-card) !important;
            border: 1px solid var(--border-line) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02) !important;
        }
        .table-admin-heading th {
            background-color: #f8fafc !important;
            color: var(--text-dark-charcoal) !important;
            font-weight: 700;
            border-bottom: 2px solid var(--brand-turquoise) !important;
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
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/transport">Hotels</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/transport">Transport</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/admin/inquiries">Inquiries</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/admin/reports">Reports</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white-50 small">Admin: <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-wrapper-layout">
        
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>
        
        <div class="dashboard-content-area text-start">

            <header class="admin-header-banner">
                <div class="container-fluid px-4">
                    <h1 class="display-6 fw-extrabold" style="font-family: var(--font-heading);">Admin Operations Dashboard</h1>
                    <p class="lead mb-0 text-white-50">Review system activity records, track revenue analytics, and manage platform users.</p>
                </div>
            </header>

            <main class="container-fluid px-4 mb-5 flex-grow-1">
                
                <div class="row g-3 mb-5">
                    <div class="col-md-3 col-6">
                        <div class="card stats-card p-4 shadow-sm text-center">
                            <i class="fa-solid fa-users text-primary-teal fa-2x mb-2"></i>
                            <span class="text-muted small d-block text-uppercase tracking-wide mb-1">Customers</span>
                            <span class="fs-3 fw-extrabold text-dark" id="kpi-customers"><?= $kpis['total_customers'] ?></span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card stats-card p-4 shadow-sm text-center">
                            <i class="fa-solid fa-earth-europe text-info fa-2x mb-2"></i>
                            <span class="text-muted small d-block text-uppercase tracking-wide mb-1">Active Packages</span>
                            <span class="fs-3 fw-extrabold text-dark" id="kpi-packages"><?= $kpis['active_packages'] ?></span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card stats-card p-4 shadow-sm text-center">
                            <i class="fa-solid fa-clock-rotate-left text-warning fa-2x mb-2"></i>
                            <span class="text-muted small d-block text-uppercase tracking-wide mb-1">Pending Bookings</span>
                            <span class="fs-3 fw-extrabold text-dark" id="kpi-bookings"><?= $kpis['pending_bookings'] ?></span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card stats-card p-4 shadow-sm text-center">
                            <i class="fa-solid fa-wallet text-success fa-2x mb-2"></i>
                            <span class="text-muted small d-block text-uppercase tracking-wide mb-1">Net Sales Revenue</span>
                            <span class="fs-3 fw-extrabold text-primary-teal" id="kpi-revenue">$<?= number_format($kpis['net_revenue'], 2) ?></span>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                    <div class="nav nav-tabs border-0" id="admin-tabs" role="tablist">
                        <button class="nav-link active fw-bold text-dark border-0 bg-transparent px-3 py-2" id="nav-overview-tab" data-bs-toggle="tab" data-bs-target="#tab-overview" type="button" role="tab">
                            <i class="fa-solid fa-chart-pie me-1.5 text-primary-teal"></i>Analytics Summary
                        </button>
                        <button class="nav-link fw-bold text-muted border-0 bg-transparent px-3 py-2" id="nav-customers-tab" data-bs-toggle="tab" data-bs-target="#tab-customers" type="button" role="tab">
                            <i class="fa-solid fa-user-group me-1.5 text-primary-teal"></i>Manage Customers
                        </button>
                        <button class="nav-link fw-bold text-muted border-0 bg-transparent px-3 py-2" id="nav-staff-tab" data-bs-toggle="tab" data-bs-target="#tab-staff" type="button" role="tab">
                            <i class="fa-solid fa-user-shield me-1.5 text-primary-teal"></i>Manage Staff & Guides
                        </button>
                        <button class="nav-link fw-bold text-muted border-0 bg-transparent px-3 py-2" id="nav-logs-tab" data-bs-toggle="tab" data-bs-target="#tab-logs" type="button" role="tab">
                            <i class="fa-solid fa-clock-rotate-left me-1.5 text-primary-teal"></i>Security Audit Logs
                        </button>
                    </div>
                </div>

                <div class="tab-content" id="admin-tabs-content">
                    
                    <div class="tab-pane fade show active" id="tab-overview" role="tabpanel">
                        <div class="row g-4 mb-4">
                            <div class="col-lg-8">
                                <div class="card border-0 rounded-4 card-custom-panel p-4 h-100">
                                    <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-money-bill-trend-up text-primary-teal me-2"></i>Net Revenue Trends (Monthly)</h3>
                                    <div class="chart-box">
                                        <canvas id="chart-revenue"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="card border-0 rounded-4 card-custom-panel p-4 h-100">
                                    <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-chart-pie text-primary-teal me-2"></i>Category Split Share</h3>
                                    <div class="chart-box">
                                        <canvas id="chart-categories"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="card border-0 rounded-4 card-custom-panel p-4">
                                    <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-square-poll-vertical text-primary-teal me-2"></i>Top Tour Packages (By Revenue)</h3>
                                    <div class="chart-box">
                                        <canvas id="chart-packages"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-customers" role="tabpanel">
                        <div class="card border-0 card-custom-panel rounded-4 p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="h5 fw-bold mb-0 text-dark"><i class="fa-solid fa-user-group text-primary-teal me-2"></i>Customer Accounts Ledger</h3>
                                <button class="btn btn-sm btn-brand-teal rounded-pill px-4 fw-bold text-white shadow-sm" onclick="triggerAddUser(3)">
                                    <i class="fa-solid fa-plus me-1.5"></i>Create Customer
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle table-light-custom m-0">
                                    <thead class="table-admin-heading">
                                        <tr>
                                            <th>User ID</th>
                                            <th>Full Name</th>
                                            <th>Email Address</th>
                                            <th>Phone Contact</th>
                                            <th>Account Status</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="customer-table-body">
                                        <tr><td colspan="6" class="text-center text-muted py-4">Compiling customer records...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-staff" role="tabpanel">
                        <div class="card border-0 card-custom-panel rounded-4 p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="h5 fw-bold mb-0 text-dark"><i class="fa-solid fa-user-shield text-primary-teal me-2"></i>Operational Staff Accounts</h3>
                                <button class="btn btn-sm btn-brand-teal rounded-pill px-4 fw-bold shadow-sm" onclick="triggerAddUser(2)">
                                    <i class="fa-solid fa-plus me-1.5"></i>Create Staff
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle small table-custom-light m-0">
                                    <thead class="table-admin-heading">
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email Address</th>
                                            <th>Phone Contact</th>
                                            <th>Status</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="staff-table-body">
                                        <tr><td colspan="6" class="text-center text-muted py-4">Loading operational accounts...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-logs" role="tabpanel">
                        <div class="card border-0 card-custom-panel rounded-4 p-4">
                            <h3 class="h5 fw-bold mb-4 text-dark"><i class="fa-solid fa-clock-rotate-left text-primary-teal me-2"></i>System Security Audit Logs</h3>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle small table-custom-light m-0">
                                    <thead class="table-admin-heading">
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>Action Event</th>
                                            <th>Operator User</th>
                                            <th>IP Address</th>
                                            <th>Description Summary Payloads</th>
                                        </tr>
                                    </thead>
                                    <tbody id="logs-table-body">
                                        <tr><td colspan="5" class="text-center text-muted py-4">Compiling firewall metrics audit records...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </main>

            <footer class="footer-dark py-4 text-center text-muted small border-top bg-white mt-auto w-100">
                <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
            </footer>
        </div>
    </div>

    <div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true" style="z-index: 1100;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 card-custom-panel shadow-lg">
                <div class="modal-header border-0 bg-light py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="modal-title fw-bold text-primary-teal m-0" id="userModalLabel">Create User Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="user-form" novalidate>
                    <div class="modal-body p-4 text-start">
                        <input type="hidden" id="user-id" value="0">
                        <div class="mb-3">
                            <label for="user-name" class="form-label small fw-semibold text-muted">Full Name</label>
                            <input type="text" class="form-control" id="user-name" required>
                            <div class="invalid-feedback">Full name profile is required.</div>
                        </div>
                        <div class="mb-3">
                            <label for="user-email" class="form-label small fw-semibold text-muted">Email Address</label>
                            <input type="email" class="form-control" id="user-email" required>
                            <div class="invalid-feedback">Valid email login reference address is required.</div>
                        </div>
                        <div class="mb-3">
                            <label for="user-phone" class="form-label small fw-semibold text-muted">Phone Number</label>
                            <input type="text" class="form-control" id="user-phone" placeholder="+15551234567">
                        </div>
                        <div class="mb-3">
                            <label for="user-role" class="form-label small fw-semibold text-muted">Role Permissions Matrix</label>
                            <select class="form-select" id="user-role" required>
                                <option value="3">Customer / Traveler</option>
                                <option value="2">Staff / Guide Operations</option>
                                <option value="1">System Administrator</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="user-status" class="form-label small fw-semibold text-muted">Account Status Code</label>
                            <select class="form-select" id="user-status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="user-password" class="form-label small fw-semibold text-muted">Password Credentials</label>
                            <input type="password" class="form-control" id="user-password">
                            <span class="text-muted mt-1 d-block id-hint d-none" id="password-hint" style="font-size:0.75rem;">Leave blank if you do not want to alter original password encryption hash keys.</span>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-3 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-brand-teal rounded-pill px-4 fw-bold text-white shadow-sm">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script src="../public/js/admin.js"></script>
</body>
</html>