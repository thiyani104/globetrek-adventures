<?php
session_start();
require_once __DIR__ . '/../../controllers/BookingController.php';

// Force login
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header("Location: ../auth/login.php");
    exit;
}

$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

$database = new Database();
$db = $database->getConnection();
$bookingModel = new Booking($db);
$booking = $bookingModel->getBookingDetails($bookingId);

// Verify booking exists and belongs to the logged in user (or Admin/Staff)
$roleId = $_SESSION['role'] ?? '';
$isStaff = ($roleId === 'admin' || $roleId === 'staff' || ($_SESSION['role_id'] ?? 0) === 1 || ($_SESSION['role_id'] ?? 0) === 2);

if (!$booking || ($booking['user_id'] !== $userId && !$isStaff)) {
    header("Location: ../packages/index.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Traveler';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="View your GlobeTrek Adventures booking confirmation details and invoices.">
    <title>Booking Confirmed | GlobeTrek Adventures</title>
    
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
        .confirm-card {
            border-radius: 20px;
            border: 1px solid rgba(64, 224, 208, 0.2);
            background: var(--white);
        }
        .success-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: var(--mint-ice);
            color: var(--primary-teal);
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0"></ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white small">Welcome, <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Workspace -->
    <main class="container py-5" style="margin-top: 80px;">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                
                <div class="card confirm-card p-4 p-md-5 shadow-lg text-center mb-4">
                    <!-- Success Animation Placeholder -->
                    <div class="success-icon mb-4">
                        <i class="fa-solid fa-circle-check fa-3x"></i>
                    </div>
                    
                    <h1 class="display-6 fw-extrabold text-dark mb-2" style="font-family: var(--font-heading);">Booking Confirmed!</h1>
                    <p class="text-muted lead mb-4">Thank you for your order. Your reservation is registered and pending review.</p>
                    
                    <div class="row g-3 text-start border rounded p-4 mb-4 bg-light">
                        <div class="col-sm-6">
                            <span class="text-muted small block">Booking ID</span>
                            <span class="fw-bold text-dark fs-6">#GT-<?= str_pad((string)$booking['id'], 6, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small block">Tour Package</span>
                            <span class="fw-bold text-dark fs-6"><?= htmlspecialchars($booking['package_title']) ?></span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small block">Travel Date</span>
                            <span class="fw-bold text-dark fs-6"><?= date('F d, Y', strtotime($booking['travel_date'])) ?></span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small block">Total Price</span>
                            <span class="fw-bold text-primary-teal fs-5">$<?= number_format((float)$booking['total_price'], 2) ?></span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small block">Invoice Number & Status</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($booking['invoice_number']) ?></span>
                            <span class="badge <?= ($booking['invoice_status'] ?? 'unpaid') === 'paid' ? 'bg-success' : 'bg-danger' ?> text-capitalize px-2 py-0.5 ms-1"><?= htmlspecialchars($booking['invoice_status'] ?? 'unpaid') ?></span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small block">Booking Status</span>
                            <span class="badge <?= $booking['status'] === 'confirmed' ? 'bg-success' : ($booking['status'] === 'pending' ? 'bg-warning text-dark' : ($booking['status'] === 'completed' ? 'bg-info' : 'bg-danger')) ?> text-capitalize px-2 py-1"><?= htmlspecialchars($booking['status']) ?></span>
                        </div>
                    </div>

                    <!-- Traveler List -->
                    <div class="text-start mb-4">
                        <h3 class="h5 fw-bold mb-3 text-dark" style="font-family: var(--font-heading);"><i class="fa-solid fa-users text-primary-teal me-2"></i>Registered Travelers</h3>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped small">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Passport</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($booking['travelers'] as $t): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></td>
                                            <td><?= htmlspecialchars($t['email'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($t['phone'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($t['passport_number'] ?? 'N/A') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <a href="../../index.php" class="btn-premium-primary px-4 py-2.5"><i class="fa-solid fa-house me-2"></i>Back to Home</a>
                        <?php if (($booking['invoice_status'] ?? 'unpaid') === 'unpaid'): ?>
                            <a href="../payments/checkout.php?booking_id=<?= $booking['id'] ?>" class="btn btn-success rounded-pill px-4 py-2.5 fw-semibold"><i class="fa-solid fa-credit-card me-2"></i>Pay Now</a>
                        <?php endif; ?>
                        <button onclick="window.print();" class="btn btn-outline-secondary rounded-pill px-4 py-2.5 fw-semibold"><i class="fa-solid fa-print me-2"></i>Print Confirmation</button>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-dark py-4 text-center text-muted small">
        <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
    </footer>

</body>
</html>
