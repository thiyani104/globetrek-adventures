<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Payment.php';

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
$paymentModel = new Payment($db);

// Load all transactions
$payments = $paymentModel->getAllPayments();

// Calculate initial metrics
$grossRevenue = 0.00;
$refundedAmount = 0.00;
$netRevenue = 0.00;
$totalTransactions = count($payments);
$methodCounts = [
    'credit_card' => ['count' => 0, 'revenue' => 0.00],
    'stripe' => ['count' => 0, 'revenue' => 0.00],
    'paypal' => ['count' => 0, 'revenue' => 0.00],
    'bank_transfer' => ['count' => 0, 'revenue' => 0.00]
];

foreach ($payments as $p) {
    $amount = (float)$p['amount'];
    if ($p['status'] === 'completed') {
        $grossRevenue += $amount;
        $netRevenue += $amount;
        
        $mKey = $p['payment_method'];
        if (isset($methodCounts[$mKey])) {
            $methodCounts[$mKey]['count']++;
            $methodCounts[$mKey]['revenue'] += $amount;
        }
    } elseif ($p['status'] === 'refunded') {
        $grossRevenue += $amount; // Refunded payments were originally gross
        $refundedAmount += $amount;
        // net remains unchanged or lowered: gross was increased but net is lower, so net is gross - refunded.
    }
}
$netRevenue = $grossRevenue - $refundedAmount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GlobeTrek Adventures financial metrics and payments report dashboard.">
    <title>Financial Reports & Refunds | Admin Panel | GlobeTrek Adventures</title>
    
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
        .bar-container {
            height: 12px;
            background-color: #f1f3f5;
            border-radius: 6px;
            overflow: hidden;
        }
        .bar-fill {
            height: 100%;
            background-color: var(--primary-teal);
            border-radius: 6px;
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
                    <li class="nav-item"><a class="nav-link text-white" href="invoices.php">Invoices</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise" href="payment_reports.php">Payment Reports</a></li>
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
            <h1 class="display-6 fw-extrabold" style="font-family: var(--font-heading);">Financial Operations</h1>
            <p class="lead mb-0 text-white-50">Audit transaction history logs, trigger simulated payment gateway refunds, and export statements.</p>
        </div>
    </header>

    <!-- Main Workspace -->
    <main class="container mb-5">
        
        <!-- Summary Stats Card Deck -->
        <div class="row g-3 mb-5">
            <div class="col-md-3">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <span class="text-muted small block uppercase tracking-wide">Gross Revenue</span>
                    <span class="fs-3 fw-extrabold text-dark" id="summary-gross">$<?= number_format($grossRevenue, 2) ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <span class="text-muted small block uppercase tracking-wide">Refunds Issued</span>
                    <span class="fs-3 fw-extrabold text-danger" id="summary-refunds">$<?= number_format($refundedAmount, 2) ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <span class="text-muted small block uppercase tracking-wide">Net Sales Revenue</span>
                    <span class="fs-3 fw-extrabold text-primary-teal" id="summary-net">$<?= number_format($netRevenue, 2) ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card p-4 shadow-sm text-center">
                    <span class="text-muted small block uppercase tracking-wide">Transactions</span>
                    <span class="fs-3 fw-extrabold text-info" id="summary-transactions"><?= $totalTransactions ?></span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- LEFT: REPORT FILTERS & METHOD BAR GRAPH -->
            <section class="col-xl-4">
                <!-- Date Filter -->
                <div class="card border-0 rounded-4 shadow-sm p-4 bg-white mb-4">
                    <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-chart-line text-primary-teal me-2"></i>Sales report filter</h2>
                    
                    <form id="payment-reports-form" novalidate>
                        <div class="mb-3">
                            <label for="start-date" class="form-label small fw-semibold text-muted">Start Date</label>
                            <input type="date" class="form-control" id="start-date" required>
                        </div>
                        <div class="mb-3">
                            <label for="end-date" class="form-label small fw-semibold text-muted">End Date</label>
                            <input type="date" class="form-control" id="end-date" required>
                        </div>
                        <button type="submit" class="btn-premium-primary w-100 py-2.5 mt-2">
                            <i class="fa-solid fa-file-invoice-dollar me-2"></i>Compile report
                        </button>
                    </form>
                </div>

                <!-- Method breakdown display -->
                <div class="card border-0 rounded-4 shadow-sm p-4 bg-white" id="report-summary-container">
                    <h3 class="h6 fw-bold mb-4 text-uppercase text-muted border-bottom pb-2">Revenue by Method</h3>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Method</th>
                                    <th>Count</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody id="methods-breakdown-body">
                                <?php foreach ($methodCounts as $method => $data): ?>
                                    <tr>
                                        <td><strong class="text-dark text-capitalize"><?= str_replace('_', ' ', $method) ?></strong></td>
                                        <td><?= $data['count'] ?></td>
                                        <td class="fw-bold text-success text-end">$<?= number_format($data['revenue'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- RIGHT: DETAILED LEDGER TABLE -->
            <section class="col-xl-8">
                <div class="card border-0 rounded-4 shadow-sm p-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3 px-2">
                        <h2 class="h5 fw-bold m-0" style="font-family: var(--font-heading);"><i class="fa-solid fa-receipt text-primary-teal me-2"></i>Detailed Payment Ledger</h2>
                    </div>

                    <div class="table-responsive" id="daily-ledger-container">
                        <table class="table table-hover align-middle small">
                            <thead class="table-dark">
                                <tr>
                                    <th>Invoice & Client</th>
                                    <th>Tour Title</th>
                                    <th>Date</th>
                                    <th>Ref & Method</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($payments)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No transactions registered in database.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($payments as $p): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($p['invoice_number']) ?></div>
                                                <div class="text-muted font-body small"><?= htmlspecialchars($p['customer_name']) ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($p['package_title']) ?></div>
                                                <div class="text-muted small">Travels: <?= date('M d, Y', strtotime($p['travel_date'])) ?></div>
                                            </td>
                                            <td class="small"><?= date('M d, Y H:i', strtotime($p['payment_date'])) ?></td>
                                            <td>
                                                <div class="text-uppercase small"><?= str_replace('_', ' ', $p['payment_method']) ?></div>
                                                <div class="text-muted font-monospace small" style="font-size:0.75rem;"><?= htmlspecialchars($p['transaction_reference']) ?></div>
                                            </td>
                                            <td class="fw-bold text-primary-teal">$<?= number_format((float)$p['amount'], 2) ?></td>
                                            <td>
                                                <span class="badge px-2 py-1 text-capitalize <?= $p['status'] === 'completed' ? 'bg-success' : ($p['status'] === 'pending' ? 'bg-warning text-dark' : ($p['status'] === 'refunded' ? 'bg-secondary' : 'bg-danger')) ?>">
                                                    <?= htmlspecialchars($p['status']) ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($p['status'] === 'completed'): ?>
                                                    <button class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" onclick="triggerRefund(<?= $p['id'] ?>, '$<?= number_format((float)$p['amount'], 2) ?>')">
                                                        <i class="fa-solid fa-rotate-left me-1"></i>Refund
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted small">No Action</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

    </main>

    <!-- Footer -->
    <footer class="footer-dark py-4 text-center text-muted small mt-auto">
        <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
    </footer>

    <!-- Bootstrap Bundle with Popper JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom Payment Script -->
    <script src="../../public/js/payment.js"></script>
</body>
</html>
