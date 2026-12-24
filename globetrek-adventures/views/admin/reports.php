<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/Database.php';

// Force Admin auth
$userId = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? '';
$isAdmin = ($role === 'admin' || ($_SESSION['role_id'] ?? 0) === 1);

if (!$userId || !$isAdmin) {
    die("Access Denied: You do not have sufficient privileges to view this page.");
}

$username = $_SESSION['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GlobeTrek Adventures travel analytics dashboard, visualising business trends.">
    <title>Travel Analytics | Admin Panel | GlobeTrek Adventures</title>
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <!-- Custom Style Sheet -->
    <link rel="stylesheet" href="../../public/css/main.css">
    
    <style>
        :root {
            --bg-light-canvas: #f4f7f6;
            --bg-white-card: #ffffff;
            --brand-turquoise: #00a896;
            --text-dark-charcoal: #2d3748;
            --border-line: #e2e8f0;
        }
        body { 
            background-color: var(--bg-light-canvas) !important; 
            color: var(--text-dark-charcoal) !important; 
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        
        /* 🟢 FIXED: Split Layout Master Structure to prevent horizontal crashes and top padding holes */
        .main-wrapper-layout {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: row;
        }
        .dashboard-content-area {
            padding-top: 76px; /* Offsets top fixed glass navbar banner precisely */
            flex-grow: 1;
            width: calc(100% - 240px);
            display: flex;
            flex-direction: column;
        }
        .workspace-content-container {
            padding: 40px 24px;
            flex-grow: 1;
        }

        .admin-header-banner {
            background: linear-gradient(135deg, #0f2027 0%, var(--brand-turquoise) 100%);
            color: #ffffff;
            padding: 40px 24px;
            margin-bottom: 35px;
            border-radius: 12px;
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
        .chart-container-card {
            background-color: var(--bg-white-card) !important;
            border: 1px solid var(--border-line) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
        }
        .chart-box {
            height: 320px;
            position: relative;
        }
        @media print {
            .glass-nav, footer, .btn, .sidebar, #main-navbar { display: none !important; }
            .dashboard-content-area { padding-top: 0 !important; }
            .admin-header-banner { color: #000 !important; background: none !important; border-bottom: 2px solid #ccc; }
        }
    </style>
</head>
<body>

    <!-- Top Fixed Glassmorphic Navigation Menu -->
    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar" style="background: rgba(20, 26, 31, 0.95) !important; backdrop-filter: blur(10px); z-index: 1050;">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link text-white-50" href="../../index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="../packages/index.php">Explore</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise fw-bold" href="analytics.php">Analytics</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white-50 small">Admin: <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Master Layout Split Content Row Frame Wrapper -->
    <div class="main-wrapper-layout">
        
        <!-- Left Side Navigation Sidebar Partial Layout Component -->
        <?php if (file_exists(__DIR__ . '/../partials/sidebar.php')) include __DIR__ . '/../partials/sidebar.php'; ?>
        
        <!-- Right Side Main Data Viewport Container Area -->
        <div class="dashboard-content-area text-start">
            <div class="workspace-content-container">

                <!-- Inner Banner Card Segment -->
                <header class="admin-header-banner shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h1 class="display-6 fw-extrabold m-0" style="font-family: var(--font-heading);">Travel Analytics Dashboard</h1>
                        <p class="lead mb-0 mt-1 text-white-50 fs-6">Visualise sales trends, booking performance, customer growth, and popular destinations.</p>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-sm btn-outline-light rounded-pill px-4 py-2fw-bold">
                            <i class="fa-solid fa-print me-2"></i>Print Report
                        </button>
                    </div>
                </header>

                <!-- KPI Counter Metrics Row Cards Deck -->
                <div class="row g-3 mb-5">
                    <div class="col-md-3 col-6">
                        <div class="card stats-card p-4 text-center">
                            <i class="fa-solid fa-wallet text-success fa-2x mb-2"></i>
                            <span class="text-muted small d-block text-uppercase tracking-wide fw-semibold">Total Sales Revenue</span>
                            <span class="fs-4 fw-extrabold text-primary-teal" id="kpi-revenue">$0.00</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card stats-card p-4 text-center">
                            <i class="fa-solid fa-suitcase-rolling fa-2x mb-2" style="color: var(--brand-turquoise);"></i>
                            <span class="text-muted small d-block text-uppercase tracking-wide fw-semibold">Bookings Volume</span>
                            <span class="fs-4 fw-extrabold text-dark" id="kpi-bookings">0</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card stats-card p-4 text-center">
                            <i class="fa-solid fa-users text-info fa-2x mb-2"></i>
                            <span class="text-muted small d-block text-uppercase tracking-wide fw-semibold">Active Customers</span>
                            <span class="fs-4 fw-extrabold text-dark" id="kpi-customers">0</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card stats-card p-4 text-center">
                            <i class="fa-solid fa-chart-line text-warning fa-2x mb-2"></i>
                            <span class="text-muted small d-block text-uppercase tracking-wide fw-semibold">Booking Conversion</span>
                            <span class="fs-4 fw-extrabold text-dark" id="kpi-conversion">0.0%</span>
                        </div>
                    </div>
                </div>

                <!-- Chart Rendering Canvas Display Blocks Grid Matrix -->
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card border-0 rounded-4 chart-container-card p-4 h-100">
                            <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-money-bill-trend-up me-2" style="color: var(--brand-turquoise);"></i>Monthly Revenue Trends</h3>
                            <div class="chart-box"><canvas id="chart-revenue"></canvas></div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card border-0 rounded-4 chart-container-card p-4 h-100">
                            <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-chart-pie me-2" style="color: var(--brand-turquoise);"></i>Booking Status Distribution</h3>
                            <div class="chart-box"><canvas id="chart-distribution"></canvas></div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card border-0 rounded-4 chart-container-card p-4 h-100">
                            <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-calendar-check me-2" style="color: var(--brand-turquoise);"></i>Monthly Bookings Volume</h3>
                            <div class="chart-box"><canvas id="chart-bookings"></canvas></div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card border-0 rounded-4 chart-container-card p-4 h-100">
                            <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-user-plus me-2" style="color: var(--brand-turquoise);"></i>Customer Growth</h3>
                            <div class="chart-box"><canvas id="chart-growth"></canvas></div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card border-0 rounded-4 chart-container-card p-4 h-100">
                            <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-earth-americas me-2" style="color: var(--brand-turquoise);"></i>Popular Destinations</h3>
                            <div class="chart-box"><canvas id="chart-destinations"></canvas></div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card border-0 rounded-4 chart-container-card p-4 h-100">
                            <h3 class="h6 fw-bold mb-4 text-uppercase text-muted"><i class="fa-solid fa-ranking-star me-2" style="color: var(--brand-turquoise);"></i>Top Tour Packages</h3>
                            <div class="chart-box"><canvas id="chart-packages"></canvas></div>
                        </div>
                    </div>
                </div>

                <!-- Footer elements boundary layout bounds -->
                <footer class="footer-dark py-4 text-center text-muted small bg-white border-top w-100 rounded-3 mt-5">
                    <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
                </footer>

            </div>
        </div>
    </div>

    <!-- Bootstrap & Chart Bundle Dependencies scripts integration -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../../public/js/analytics.js"></script>
</body>
</html>