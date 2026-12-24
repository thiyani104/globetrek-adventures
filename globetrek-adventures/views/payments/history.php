<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Payment.php';

// Force login
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Traveler';
$database = new Database();
$db = $database->getConnection();
$paymentModel = new Payment($db);
$payments = $paymentModel->getCustomerPaymentHistory($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="View your GlobeTrek Adventures payment transactions history.">
    <title>Payment History | GlobeTrek Adventures</title>
    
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
        .history-header-banner {
            background: linear-gradient(135deg, var(--neutral-obsidian) 0%, var(--primary-teal) 100%);
            color: var(--white);
            padding: 100px 0 40px 0;
            margin-bottom: 40px;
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
                    <li class="nav-item"><a class="nav-link text-white" href="../dashboard.php">Dashboard</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white small">Welcome, <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Banner -->
    <header class="history-header-banner">
        <div class="container py-3">
            <h1 class="display-6 fw-extrabold" style="font-family: var(--font-heading);">Billing Transactions</h1>
            <p class="lead mb-0 text-white-50">View details and download invoices for your past payments.</p>
        </div>
    </header>

    <!-- Main Workspace -->
    <main class="container mb-5">
        <div class="card border-0 rounded-4 shadow-sm p-4 bg-white">
            <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-receipt text-primary-teal me-2"></i>My Payment Log</h2>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Invoice Number</th>
                            <th>Tour Package</th>
                            <th>Payment Method</th>
                            <th>Reference Code</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">You have not made any payments yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><?= date('M d, Y H:i', strtotime($p['payment_date'])) ?></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($p['invoice_number']) ?></td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($p['package_title']) ?></div>
                                        <div class="text-muted small">Travels: <?= date('M d, Y', strtotime($p['travel_date'])) ?></div>
                                    </td>
                                    <td class="text-uppercase small"><?= str_replace('_', ' ', $p['payment_method']) ?></td>
                                    <td class="text-muted font-monospace small"><?= htmlspecialchars($p['transaction_reference']) ?></td>
                                    <td class="fw-bold text-primary-teal">$<?= number_format((float)$p['amount'], 2) ?></td>
                                    <td>
                                        <span class="badge px-2.5 py-1 text-capitalize <?= $p['status'] === 'completed' ? 'bg-success' : ($p['status'] === 'pending' ? 'bg-warning text-dark' : ($p['status'] === 'refunded' ? 'bg-secondary' : 'bg-danger')) ?>">
                                            <?= htmlspecialchars($p['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="invoice.php?payment_id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-teal rounded-pill px-3 fw-semibold">
                                            <i class="fa-solid fa-file-invoice me-1"></i>View Invoice
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-start mt-3">
                <a href="../dashboard.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3.5 py-2 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1.5"></i>Back to Hub
                </a>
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
