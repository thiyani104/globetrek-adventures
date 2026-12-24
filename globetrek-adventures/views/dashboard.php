<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
AuthMiddleware::requireLogin();

// Force login
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header("Location: /globetrek-adventures/login");
    exit;
}

$username = $_SESSION['username'] ?? 'Traveler';
$role = $_SESSION['role'] ?? '';

require_once __DIR__ . '/../config/Database.php';

$database = new Database();
$db = $database->getConnection();

// Fetch customer bookings with invoice details
$bookingsSql = "SELECT b.*, tp.title AS package_title, d.name AS destination_name, d.country AS destination_country, 
                       i.invoice_number, i.status AS invoice_status, i.total_amount AS invoice_total
                FROM bookings b
                JOIN tour_packages tp ON b.package_id = tp.id
                JOIN destinations d ON tp.destination_id = d.id
                LEFT JOIN invoices i ON b.id = i.booking_id
                WHERE b.user_id = :user_id AND b.deleted_at IS NULL
                ORDER BY b.booking_date DESC";

$bookings = [];
try {
    $stmt = $db->prepare($bookingsSql);
    $stmt->execute([':user_id' => $userId]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching user bookings on dashboard: " . $e->getMessage());
}

// Fetch customer payment history safely with class presence checks
$payments = [];
if (class_exists('Payment')) {
    try {
        $paymentModel = new Payment($db);
        $payments = $paymentModel->getCustomerPaymentHistory($userId);
    } catch (Exception $e) {
        error_log("Error executing payment history lookup: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="View and manage your GlobeTrek Adventures active bookings, invoices, and payments.">
    <title>Customer Dashboard | GlobeTrek Adventures</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="../public/css/main.css">
    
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
        .text-primary-teal {
            color: var(--brand-turquoise) !important;
            font-weight: 700;
        }
        .dashboard-header-banner {
            background: linear-gradient(135deg, #0f2027 0%, var(--brand-turquoise) 100%);
            color: #ffffff;
            padding: 40px 24px;
            margin-bottom: 35px;
            border-radius: 12px;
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
        .workspace-content-container {
            padding: 24px;
            flex-grow: 1;
        }
        .dashboard-card {
            border-radius: 16px;
            border: 1px solid rgba(0, 168, 150, 0.12) !important;
            background: var(--bg-white-card) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            margin-bottom: 30px;
        }
        
        /* High-Visibility Custom Badges overrides */
        .status-confirmed-badge { background-color: rgba(0, 168, 150, 0.1) !important; color: #007a6e !important; border: 1px solid rgba(0, 168, 150, 0.3); font-weight: 700; }
        .status-pending-badge { background-color: rgba(245, 158, 11, 0.12) !important; color: #d97706 !important; border: 1px solid rgba(245, 158, 11, 0.3); font-weight: 700; }
        .status-paid-badge { background: rgba(0, 168, 150, 0.08) !important; color: #00a896 !important; font-weight: 600; }
        .status-unpaid-badge { background: rgba(239, 68, 68, 0.08) !important; color: #ef4444 !important; font-weight: 600; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar" style="background: rgba(20, 26, 31, 0.95) !important; backdrop-filter: blur(10px);">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/globetrek-adventures/">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/packages">Explore</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise fw-bold" href="/globetrek-adventures/dashboard">Dashboard</a></li>
                    <?php if ($role === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/admin/dashboard">Admin panel</a></li>
                    <?php elseif ($role === 'staff'): ?>
                        <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/staff/dashboard">Staff portal</a></li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white-50 small">Welcome, <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="/globetrek-adventures/wishlist" class="btn btn-sm btn-outline-info rounded-pill px-3 me-1" style="color: #00e5ff; border-color: #00e5ff;">
                        <i class="fa-solid fa-heart text-danger me-1"></i>Wishlist 
                    </a>
                    <a href="/globetrek-adventures/login" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-wrapper-layout">
        
        <?php if (file_exists(__DIR__ . '/partials/sidebar.php')) include __DIR__ . '/partials/sidebar.php'; ?>
        
        <div class="dashboard-content-area text-start">
            <div class="workspace-content-container">

                <header class="dashboard-header-banner shadow-sm">
                    <h1 class="display-6 fw-extrabold m-0" style="font-family: var(--font-heading);">My Travel Hub</h1>
                    <p class="lead mb-0 mt-1 text-white-50 fs-6">Manage your adventure reservations, print invoice vouchers, and checkout securely.</p>
                </header>

                <main class="container-fluid p-0">
                    <div class="row g-4">
                        
                        <section class="col-lg-8">
                            <div class="card dashboard-card p-4">
                                <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-plane-departure text-primary-teal me-2"></i>My Bookings</h2>
                                
                                <?php if (empty($bookings)): ?>
                                    <div class="text-center py-5 border rounded bg-white">
                                        <i class="fa-solid fa-suitcase-rolling fa-3x text-muted mb-3"></i>
                                        <h3 class="h6 fw-semibold text-dark">No Adventure Bookings Yet</h3>
                                        <p class="text-muted small max-width-400 mx-auto">You have not booked any travel packages yet. Explore our curated AI packages and book your next dream escape!</p>
                                        <a href="/globetrek-adventures/packages" class="btn btn-brand-teal btn-sm px-4 mt-2 rounded-pill text-white fw-bold">Explore Packages</a>
                                    </div>
                                <?php else: ?>
                                    <div class="row g-3">
                                        <?php foreach ($bookings as $b): ?>
                                            <div class="col-12 border rounded-3 p-3 bg-light bg-opacity-40 mb-3">
                                                <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3">
                                                    <div>
                                                        <span class="text-muted small">Booking Ref:</span>
                                                        <strong class="text-dark font-monospace">#GT-<?= str_pad((string)$b['id'], 6, '0', STR_PAD_LEFT) ?></strong>
                                                    </div>
                                                    <div>
                                                        <span class="badge text-uppercase px-2.5 py-1.5 <?= $b['status'] === 'confirmed' ? 'status-confirmed-badge' : 'status-pending-badge' ?>">
                                                            Booking: <?= htmlspecialchars($b['status']) ?>
                                                        </span>
                                                        <span class="badge text-uppercase px-2.5 py-1.5 ms-1 <?= $b['invoice_status'] === 'paid' ? 'status-paid-badge' : 'status-unpaid-badge' ?>">
                                                            Invoice: <?= htmlspecialchars($b['invoice_status'] ?? 'unpaid') ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="row g-2 text-start">
                                                    <div class="col-sm-6">
                                                        <span class="text-light-muted small d-block">Tour Package</span>
                                                        <span class="fw-bold text-dark d-block" style="font-size: 1.05rem;"><?= htmlspecialchars($b['package_title']) ?></span>
                                                        <span class="small text-muted d-block mt-0.5"><i class="fa-solid fa-location-dot me-1 text-secondary"></i><?= htmlspecialchars($b['destination_name'] . ', ' . $b['destination_country']) ?></span>
                                                    </div>
                                                    <div class="col-sm-3 col-6">
                                                        <span class="text-light-muted small d-block">Travel Date</span>
                                                        <span class="fw-semibold text-dark font-monospace"><?= date('M d, Y', strtotime($b['travel_date'])) ?></span>
                                                    </div>
                                                    <div class="col-sm-3 col-6 text-sm-end">
                                                        <span class="text-light-muted small d-block">Amount Due</span>
                                                        <span class="fw-bold text-primary-teal fs-5 font-monospace">$<?= number_format((float)$b['invoice_total'], 2) ?></span>
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-end gap-2 mt-3 pt-2 border-top">
                                                    <a href="/globetrek-adventures/package?id=<?= $b['package_id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-medium">
                                                        <i class="fa-solid fa-circle-info me-1.5"></i>Details
                                                    </a>
                                                    <?php if ($b['invoice_status'] === 'unpaid' && $b['status'] !== 'cancelled'): ?>
                                                        <a href="/globetrek-adventures/package/book" class="btn btn-sm btn-info text-white rounded-pill px-4 fw-bold shadow-sm" style="background-color: var(--brand-turquoise); border: none;">
                                                            <i class="fa-solid fa-credit-card me-1.5"></i>Pay Invoice
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="col-lg-4">
                            <div class="card dashboard-card p-4">
                                <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-receipt text-primary-teal me-2"></i>Recent Payments</h2>
                                
                                <?php if (empty($payments)): ?>
                                    <div class="text-center py-4">
                                        <i class="fa-solid fa-ban text-muted opacity-50 mb-2 fa-lg"></i>
                                        <p class="text-muted small m-0">No transactions recorded found.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($payments as $p): ?>
                                            <div class="list-group-item px-0 py-3 border-light-subtle">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="fw-bold text-dark small">Invoice: <?= htmlspecialchars($p['invoice_number']) ?></span>
                                                    <span class="badge text-uppercase fs-10 px-2 py-0.5 bg-success bg-opacity-10 text-success border border-success border-opacity-20">
                                                        <?= htmlspecialchars($p['status']) ?>
                                                    </span>
                                                </div>
                                                <div class="d-flex justify-content-between text-muted small mt-1.5">
                                                    <span class="font-monospace" style="font-size: 0.8rem;"><?= date('M d, Y', strtotime($p['payment_date'])) ?> via <?= strtoupper(str_replace('_', ' ', $p['payment_method'])) ?></span>
                                                    <strong class="text-primary-teal font-monospace">$<?= number_format((float)$p['amount'], 2) ?></strong>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </section>

                    </div>
                </main>

                <footer class="footer-dark py-4 text-center text-muted small bg-white border-top w-100 rounded-3 mt-5">
                    <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
                </footer>
                
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../public/js/wishlist.js"></script>
</body>
</html>