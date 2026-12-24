<?php
session_start();
require_once __DIR__ . '/../../controllers/BookingController.php';

// Force Admin auth
$userId = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? '';
$isAdmin = ($role === 'admin' || ($_SESSION['role_id'] ?? 0) === 1);

if (!$userId || !$isAdmin) {
    die("Access Denied: You do not have sufficient privileges to view this page.");
}

$database = new Database();
$db = $database->getConnection();
$bookingModel = new Booking($db);
$bookings = $bookingModel->getAllBookings();

// Compute stats
$totalBookings = count($bookings);
$totalRevenue = 0.00;
$pendingBookings = 0;
$confirmedBookings = 0;

foreach ($bookings as $b) {
    if ($b['status'] !== 'cancelled') {
        $totalRevenue += (float)$b['total_price'];
    }
    if ($b['status'] === 'pending') {
        $pendingBookings++;
    } elseif ($b['status'] === 'confirmed') {
        $confirmedBookings++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GlobeTrek Adventures admin dashboard and sales reporting portal.">
    <title>Admin Dashboard & Reports | GlobeTrek Adventures</title>
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <!-- Google Fonts (Outfit & Inter) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <!-- Custom Style Sheet -->
    <link rel="stylesheet" href="../../public/css/main.css">
    
    <style>
        .admin-header-banner {
            background: linear-gradient(135deg, var(--neutral-obsidian) 0%, var(--primary-teal) 100%);
            color: var(--white);
            padding: 100px 0 40px 0;
            margin-bottom: 40px;
        }
        .stats-card {
            border-radius: 16px;
            border: 1px solid rgba(64, 224, 208, 0.15);
            background: var(--white);
            transition: var(--transition-smooth);
        }
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 139, 139, 0.08);
        }
    </style>
</head>
<body class="bg-light">

    <!-- Sticky Glassmorphic Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link text-white" href="../../index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="../packages/index.php">Explore</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="dashboard.php">Operations</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise" href="bookings.php">Bookings</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="invoices.php">Invoices</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="payment_reports.php">Payment Reports</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="reviews.php">Reviews</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="analytics.php">Analytics</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white small">Admin: <strong class="text-white"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Banner -->
    <header class="admin-header-banner">
        <div class="container py-3">
            <h1 class="display-6 fw-extrabold" style="font-family: var(--font-heading);">Admin Console</h1>
            <p class="lead mb-0 text-white-50">Review system stats, run date range bookings reports, and audit transactions.</p>
        </div>
    </header>

    <!-- Main Workspace -->
    <main class="container mb-5">
        
        <!-- Summary Stats Cards -->
        <div class="row g-3 mb-5">
            <div class="col-md-3">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <span class="text-muted small block uppercase tracking-wide">Total Bookings</span>
                    <span class="fs-2 fw-extrabold text-dark"><?= $totalBookings ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <span class="text-muted small block uppercase tracking-wide">Grand Revenue</span>
                    <span class="fs-2 fw-extrabold text-primary-teal">$<?= number_format($totalRevenue, 2) ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <span class="text-muted small block uppercase tracking-wide">Pending Review</span>
                    <span class="fs-2 fw-extrabold text-warning"><?= $pendingBookings ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <span class="text-muted small block uppercase tracking-wide">Confirmed Trips</span>
                    <span class="fs-2 fw-extrabold text-success"><?= $confirmedBookings ?></span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Report Generator Pane -->
            <section class="col-xl-4">
                <div class="card border-0 rounded-4 shadow-sm p-4 bg-white mb-4">
                    <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-chart-line text-primary-teal me-2"></i>Sales Report Generator</h2>
                    
                    <form id="report-form" novalidate>
                        <div class="mb-3">
                            <label for="start-date" class="form-label small fw-semibold text-muted">Start Date</label>
                            <input type="date" class="form-control" id="start-date" required>
                        </div>
                        <div class="mb-3">
                            <label for="end-date" class="form-label small fw-semibold text-muted">End Date</label>
                            <input type="date" class="form-control" id="end-date" required>
                        </div>
                        <button type="submit" class="btn-premium-primary w-100 py-2.5 mt-2" id="btn-generate-report">
                            <i class="fa-solid fa-file-invoice-dollar me-2"></i>Generate Report
                        </button>
                    </form>
                </div>
                
                <!-- Dynamic Report Result summary -->
                <div id="report-summary-card" class="card border-0 rounded-4 shadow-sm p-4 bg-white d-none">
                    <h3 class="h6 fw-bold mb-3 text-uppercase text-muted">Report Summary</h3>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="small text-muted">Bookings</span>
                        <span id="rep-summary-bookings" class="fw-bold">0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="small text-muted">Travelers</span>
                        <span id="rep-summary-travelers" class="fw-bold">0</span>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2">
                        <span class="small text-muted fw-bold">Revenue</span>
                        <span id="rep-summary-revenue" class="fw-extrabold text-primary-teal">$0.00</span>
                    </div>
                </div>
            </section>

            <!-- Bookings List / Report Display Table -->
            <section class="col-xl-8">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3 px-2">
                        <h2 class="h5 fw-bold m-0" id="table-title" style="font-family: var(--font-heading);">System Booking Ledger</h2>
                    </div>
                    
                    <div class="table-responsive" id="table-container">
                        <table class="table table-hover align-middle small" id="bookings-table">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Customer</th>
                                    <th>Package</th>
                                    <th>Travel Date</th>
                                    <th>Invoice</th>
                                    <th>Total Price</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $b): ?>
                                    <tr>
                                        <td class="fw-bold">#GT-<?= str_pad((string)$b['id'], 6, '0', STR_PAD_LEFT) ?></td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($b['customer_name']) ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars($b['customer_email']) ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($b['package_title']) ?></td>
                                        <td><?= date('M d, Y', strtotime($b['travel_date'])) ?></td>
                                        <td>
                                            <?php if (!empty($b['invoice_number'])): ?>
                                                <a href="../payments/invoice.php?booking_id=<?= $b['id'] ?>" class="fw-semibold text-primary-teal text-decoration-none">
                                                    <?= htmlspecialchars($b['invoice_number']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold text-primary-teal">$<?= number_format((float)$b['total_price'], 2) ?></td>
                                        <td>
                                            <span class="badge px-2.5 py-1 text-capitalize <?= $b['status'] === 'confirmed' ? 'bg-success' : ($b['status'] === 'pending' ? 'bg-warning text-dark' : ($b['status'] === 'completed' ? 'bg-info' : 'bg-danger')) ?>">
                                                <?= $b['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

    </main>

    <!-- Footer -->
    <footer class="footer-dark py-4 text-center text-muted small">
        <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
    </footer>

    <!-- Bootstrap Bundle with Popper JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom Booking JS Handler -->
    <script src="../../public/js/booking.js"></script>
</body>
</html>
