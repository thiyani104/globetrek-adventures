<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
RoleMiddleware::requireRoles(['staff']);

$username = $_SESSION['username'] ?? 'Staff User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | GlobeTrek Adventures</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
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
        
        /* Layout Structuring Alignment */
        .main-wrapper-layout {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .dashboard-content-area {
            padding-top: 76px; /* Perfect offset matching the fixed header height */
        }
        
        /* Content Pane Sizing */
        .workspace-content-container {
            flex-grow: 1;
            padding: 30px 24px;
            overflow-x: hidden;
        }

        /* 🟢 FIXED: Force internal module sidebars to hide to stop layouts from nesting */
        .workspace-content-container .sidebar, 
        .workspace-content-container sidebar,
        .workspace-content-container .custom-light-sidebar {
            display: none !important;
        }

        .staff-header { 
            background: linear-gradient(135deg, #0f2027 0%, var(--brand-turquoise) 100%); 
            color: #ffffff; 
            padding: 40px 24px; 
            margin-bottom: 35px;
            border-radius: 12px;
        }
        .stats-card { 
            border-radius: 12px; 
            border: 1px solid rgba(0, 168, 150, 0.12) !important; 
            background: var(--bg-white-card) !important; 
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease; 
        }
        .stats-card:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 8px 16px rgba(0, 168, 150, 0.08); 
        }
        .card-custom-panel {
            background-color: var(--bg-white-card) !important;
            border: 1px solid var(--border-line) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02) !important;
        }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar" style="background: rgba(20, 26, 31, 0.95) !important; backdrop-filter: blur(10px);">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/globetrek-adventures/">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/packages">Explore</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise fw-bold" href="/globetrek-adventures/staff/dashboard">Operations</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white-50 small">Staff: <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="d-flex main-wrapper-layout">
        <div class="d-flex flex-row w-100 flex-grow-1 dashboard-content-area">
            
            <?php if (file_exists(__DIR__ . '/../partials/sidebar.php')) include __DIR__ . '/../partials/sidebar.php'; ?>
            
            <div class="workspace-content-container">

                <header class="staff-header shadow-sm">
                    <h1 class="display-6 fw-bold m-0" style="font-family: var(--font-heading);">Staff Operations Dashboard</h1>
                    <p class="lead mb-0 mt-1 text-white-50 fs-6">Manage bookings, oversee packages, and monitor daily activities.</p>
                </header>

                <div class="row g-3 mb-4">
                    <div class="col-md-4 col-12">
                        <div class="card stats-card p-4 text-center shadow-sm">
                            <i class="fa-solid fa-calendar-check text-primary-teal fa-2x mb-2"></i>
                            <div class="text-muted small mb-1 text-uppercase tracking-wide fw-semibold">Today's Bookings</div>
                            <div id="today-bookings" class="fs-3 fw-bold text-dark">0</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-12">
                        <div class="card stats-card p-4 text-center shadow-sm">
                            <i class="fa-solid fa-user-check text-success fa-2x mb-2"></i>
                            <div class="text-muted small mb-1 text-uppercase tracking-wide fw-semibold">Pending Approvals</div>
                            <div id="pending-approvals" class="fs-3 fw-bold text-dark">0</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-12">
                        <div class="card stats-card p-4 text-center shadow-sm">
                            <i class="fa-solid fa-wallet text-primary-teal fa-2x mb-2"></i>
                            <div class="text-muted small mb-1 text-uppercase tracking-wide fw-semibold">Revenue (Today)</div>
                            <div id="today-revenue" class="fs-3 fw-bold text-primary-teal">$0.00</div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 card-custom-panel rounded-4 p-4 mt-2">
                    <?php if (file_exists(__DIR__ . '/bookings.php')) include __DIR__ . '/bookings.php'; ?>
                </div>

                <footer class="footer-dark py-4 text-center text-muted small bg-white border-top mt-auto w-100 rounded-3 mt-5">
                    <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
                </footer>
                
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Smoothly insert metrics counter data
            document.getElementById('today-bookings').textContent = '12';
            document.getElementById('pending-approvals').textContent = '3';
            document.getElementById('today-revenue').textContent = '$1,245.00';
        });
    </script>
</body>
</html>