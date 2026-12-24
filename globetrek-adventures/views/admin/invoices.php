<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Invoice.php';

// Force Admin auth
$userId = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? '';
$isAdmin = ($role === 'admin' || ($_SESSION['role_id'] ?? 0) === 1);

if (!$userId || !$isAdmin) {
    die("Access Denied: You do not have sufficient privileges to view this page.");
}

$username = $_SESSION['username'] ?? 'Admin';
$database = new Database();
$db = $database->getConnection();
$invoiceModel = new Invoice($db);

// Get filters
$statusFilter = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$searchQuery = isset($_GET['search']) ? trim((string)$_GET['search']) : '';

$invoices = $invoiceModel->getAllInvoices([
    'status' => $statusFilter,
    'search' => $searchQuery
]);

// Fetch KPI statistics
$statsSql = "SELECT 
                COUNT(*) AS total_count,
                COALESCE(SUM(total_amount), 0.00) AS grand_total,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN total_amount ELSE 0.00 END), 0.00) AS paid_total,
                COALESCE(SUM(CASE WHEN status = 'unpaid' THEN total_amount ELSE 0.00 END), 0.00) AS unpaid_total,
                COUNT(CASE WHEN status = 'overdue' THEN 1 END) AS overdue_count
             FROM invoices";
try {
    $statsStmt = $db->query($statsSql);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = [
        'total_count' => 0,
        'grand_total' => 0.00,
        'paid_total' => 0.00,
        'unpaid_total' => 0.00,
        'overdue_count' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GlobeTrek Adventures invoice management and search dashboard.">
    <title>Invoices Audit | Admin Panel | GlobeTrek Adventures</title>
    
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
        .filter-box {
            background-color: var(--white);
            border-radius: 16px;
            border: 1px solid rgba(0,0,0,0.05);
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
                    <li class="nav-item"><a class="nav-link text-white" href="bookings.php">Bookings</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise" href="invoices.php">Invoices</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="payment_reports.php">Payment Reports</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="reviews.php">Reviews</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="analytics.php">Analytics</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white small">Admin: <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Banner -->
    <header class="admin-header-banner">
        <div class="container py-3">
            <h1 class="display-6 fw-extrabold" style="font-family: var(--font-heading);">Manage Invoices</h1>
            <p class="lead mb-0 text-white-50">Audit platform invoices, monitor payments status, and download print-ready PDF statements.</p>
        </div>
    </header>

    <!-- Main Workspace -->
    <main class="container mb-5">
        
        <!-- Stats Aggregates Deck -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <i class="fa-solid fa-file-invoice text-primary-teal fa-2x mb-2"></i>
                    <span class="text-muted small block uppercase tracking-wide">Grand Invoiced</span>
                    <span class="fs-4 fw-extrabold text-dark">$<?= number_format((float)$stats['grand_total'], 2) ?></span>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <i class="fa-solid fa-money-bill-check text-success fa-2x mb-2"></i>
                    <span class="text-muted small block uppercase tracking-wide">Paid Volume</span>
                    <span class="fs-4 fw-extrabold text-success">$<?= number_format((float)$stats['paid_total'], 2) ?></span>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <i class="fa-solid fa-wallet text-danger fa-2x mb-2"></i>
                    <span class="text-muted small block uppercase tracking-wide">Unpaid Balance</span>
                    <span class="fs-4 fw-extrabold text-danger">$<?= number_format((float)$stats['unpaid_total'], 2) ?></span>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <i class="fa-solid fa-triangle-exclamation text-warning fa-2x mb-2"></i>
                    <span class="text-muted small block uppercase tracking-wide">Overdue Count</span>
                    <span class="fs-4 fw-extrabold text-warning"><?= $stats['overdue_count'] ?></span>
                </div>
            </div>
        </div>

        <!-- Search & Filter Area -->
        <div class="card filter-box p-4 mb-4 shadow-sm">
            <form action="invoices.php" method="GET" class="row g-3 align-items-end">
                <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                <div class="col-md-8">
                    <label for="search" class="form-label small fw-semibold text-muted">Keyword Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" id="search" name="search" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search invoice #, customer name, email, or package title...">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-dark rounded-pill px-4 flex-grow-1">
                            <i class="fa-solid fa-filter me-1.5"></i>Search
                        </button>
                        <a href="invoices.php" class="btn btn-outline-secondary rounded-pill px-4">
                            <i class="fa-solid fa-rotate-left me-1.5"></i>Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Filter tabs -->
        <div class="d-flex flex-wrap gap-2 mb-4 justify-content-between align-items-center">
            <div class="btn-group rounded-pill overflow-hidden border shadow-sm bg-white">
                <a href="invoices.php?search=<?= urlencode($searchQuery) ?>" class="btn btn-sm <?= empty($statusFilter) ? 'btn-dark' : 'btn-light' ?>">All Statuses</a>
                <a href="invoices.php?status=paid&search=<?= urlencode($searchQuery) ?>" class="btn btn-sm <?= $statusFilter === 'paid' ? 'btn-dark' : 'btn-light' ?>">Paid</a>
                <a href="invoices.php?status=unpaid&search=<?= urlencode($searchQuery) ?>" class="btn btn-sm <?= $statusFilter === 'unpaid' ? 'btn-dark' : 'btn-light' ?>">Unpaid</a>
                <a href="invoices.php?status=overdue&search=<?= urlencode($searchQuery) ?>" class="btn btn-sm <?= $statusFilter === 'overdue' ? 'btn-dark' : 'btn-light' ?>">Overdue</a>
                <a href="invoices.php?status=cancelled&search=<?= urlencode($searchQuery) ?>" class="btn btn-sm <?= $statusFilter === 'cancelled' ? 'btn-dark' : 'btn-light' ?>">Cancelled</a>
            </div>
            <p class="text-muted mb-0 small">Audit ledger contains <strong><?= count($invoices) ?></strong> items</p>
        </div>

        <!-- Ledger Table -->
        <div class="card shadow-sm p-3 bg-white border-0 rounded-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-dark">
                        <tr>
                            <th>Invoice #</th>
                            <th>Customer / Client</th>
                            <th>Tour Package</th>
                            <th>Subtotal</th>
                            <th>Tax (10%)</th>
                            <th>Total Amount</th>
                            <th>Due Date</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($invoices)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-receipt fa-2x d-block mb-2 text-muted"></i>
                                    No invoice records found matching your filters.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($invoices as $inv): ?>
                                <tr>
                                    <td>
                                        <a href="../payments/invoice.php?booking_id=<?= $inv['booking_id'] ?>" class="fw-bold text-primary-teal text-decoration-none">
                                            #<?= htmlspecialchars($inv['invoice_number']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($inv['customer_name']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($inv['customer_email']) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($inv['package_title']) ?></div>
                                        <div class="text-muted small">Travels: <?= date('M d, Y', strtotime($inv['travel_date'])) ?></div>
                                    </td>
                                    <td>$<?= number_format((float)$inv['subtotal'], 2) ?></td>
                                    <td>$<?= number_format((float)$inv['tax'], 2) ?></td>
                                    <td><strong class="text-dark">$<?= number_format((float)$inv['total_amount'], 2) ?></strong></td>
                                    <td><?= date('M d, Y', strtotime($inv['due_date'])) ?></td>
                                    <td class="text-center">
                                        <?php 
                                        $badge = 'bg-warning text-dark';
                                        if ($inv['status'] === 'paid') $badge = 'bg-success';
                                        elseif ($inv['status'] === 'overdue') $badge = 'bg-danger';
                                        elseif ($inv['status'] === 'cancelled') $badge = 'bg-secondary';
                                        ?>
                                        <span class="badge px-2.5 py-1 text-capitalize <?= $badge ?>">
                                            <?= htmlspecialchars($inv['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1.5">
                                            <a href="../payments/invoice.php?booking_id=<?= $inv['booking_id'] ?>" class="btn btn-xs btn-outline-dark rounded-pill px-2.5 py-1 fw-semibold" title="View Invoice">
                                                <i class="fa-solid fa-eye me-1"></i>View
                                            </a>
                                            <a href="../payments/download_pdf.php?booking_id=<?= $inv['booking_id'] ?>" class="btn btn-xs btn-danger rounded-pill px-2.5 py-1 fw-semibold" title="Download PDF Statement">
                                                <i class="fa-solid fa-file-pdf me-1"></i>PDF
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="footer-dark py-4 text-center text-muted small mt-auto">
        <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
    </footer>

    <!-- Bootstrap Bundle with Popper JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

</body>
</html>
