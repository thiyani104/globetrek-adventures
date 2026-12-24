<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
RoleMiddleware::requireRoles(['staff', 'admin']);

require_once __DIR__ . '/../../controllers/BookingController.php';
require_once __DIR__ . '/../../config/Database.php';

$database = new Database();
$db = $database->getConnection();
$bookingModel = new Booking($db);

$statusFilter = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$bookings = $bookingModel->getAllBookings(['status' => $statusFilter]);

// DETECT CONTEXT: Check if this file is embedded inside another view script
$is_embedded = (basename($_SERVER['SCRIPT_NAME']) === 'dashboard.php' || defined('EMBEDDED_VIEW'));
?>
<?php if (!$is_embedded): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GlobeTrek Adventures staff booking operations dashboard.">
    <title>Manage Bookings | Staff Portal | GlobeTrek Adventures</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="../../public/css/main.css">
    <style>
        .staff-header-banner {
            background: linear-gradient(135deg, var(--neutral-obsidian) 0%, var(--primary-teal) 100%);
            color: var(--white);
            padding: 40px 0;
            margin-bottom: 40px;
        }
        .main-wrapper-layout { width: 100%; min-height: 100vh; display: flex; flex-direction: column; }
        .dashboard-content-area { padding-top: 56px; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/globetrek-adventures/">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link text-white" href="/globetrek-adventures/">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="/globetrek-adventures/packages">Explore</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise" href="/globetrek-adventures/staff/dashboard">Operations</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white small">Staff: <strong class="text-white"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></strong></span>
                    <a href="/globetrek-adventures/login" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="d-flex main-wrapper-layout">
        <div class="d-flex flex-row w-100 flex-grow-1 dashboard-content-area">
            <?php include __DIR__ . '/../partials/sidebar.php'; ?>
            <div class="flex-grow-1 p-0 overflow-auto text-start">
                <header class="staff-header-banner">
                    <div class="container-fluid px-4">
                        <h1 class="display-6 fw-extrabold" style="font-family: var(--font-heading);">Staff Operations</h1>
                        <p class="lead mb-0 text-white-50">Review and approve reservation orders, check invoices, and update traveler records.</p>
                    </div>
                </header>
                <main class="container-fluid px-4 mb-5">
<?php endif; ?>

                <div class="d-flex flex-wrap gap-2 mb-4 justify-content-between align-items-center">
                    <div class="btn-group rounded-pill overflow-hidden border shadow-sm">
                        <a href="bookings" class="btn btn-sm <?= empty($statusFilter) ? 'btn-dark' : 'btn-light' ?>">All Bookings</a>
                        <a href="bookings?status=pending" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-dark' : 'btn-light' ?>">Pending</a>
                        <a href="bookings?status=confirmed" class="btn btn-sm <?= $statusFilter === 'confirmed' ? 'btn-dark' : 'btn-light' ?>">Confirmed</a>
                        <a href="bookings?status=completed" class="btn btn-sm <?= $statusFilter === 'completed' ? 'btn-dark' : 'btn-light' ?>">Completed</a>
                        <a href="bookings?status=cancelled" class="btn btn-sm <?= $statusFilter === 'cancelled' ? 'btn-dark' : 'btn-light' ?>">Cancelled</a>
                    </div>
                    <p class="text-muted mb-0 small">Auditing <strong><?= count($bookings) ?></strong> transactions</p>
                </div>
                
                <div class="card shadow-sm p-3 bg-white border-0 rounded-4 w-100">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Customer</th>
                                    <th>Package Title</th>
                                    <th>Travel Date</th>
                                    <th>Total Price</th>
                                    <th>Invoice Number</th>
                                    <th>Status</th>
                                    <th class="text-center">Quick Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($bookings)): ?>
                                    <tr><td colspan="8" class="text-center py-4 text-muted">No booking records found matching the status filter.</td></tr>
                                <?php else: foreach ($bookings as $b): ?>
                                    <tr>
                                        <td class="fw-bold">#GT-<?= str_pad((string)$b['id'], 6, '0', STR_PAD_LEFT) ?></td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($b['customer_name']) ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars($b['customer_email']) ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($b['package_title']) ?></td>
                                        <td><?= date('M d, Y', strtotime($b['travel_date'])) ?></td>
                                        <td class="fw-bold text-primary-teal">$<?= number_format((float)$b['total_price'], 2) ?></td>
                                        <td>
                                            <span class="d-block text-uppercase"><?= htmlspecialchars($b['invoice_number'] ?? 'N/A') ?></span>
                                            <span class="badge <?= ($b['invoice_status'] ?? '') === 'paid' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?> font-body" style="font-size:0.7rem;">
                                                <?= htmlspecialchars($b['invoice_status'] ?? 'unpaid') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge px-2.5 py-1 text-capitalize <?= $b['status'] === 'confirmed' ? 'bg-success' : ($b['status'] === 'pending' ? 'bg-warning text-dark' : ($b['status'] === 'completed' ? 'bg-info' : 'bg-danger')) ?>">
                                                <?= $b['status'] ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <?php if ($b['status'] === 'pending'): ?>
                                                    <button class="btn btn-sm btn-success rounded-circle p-1 px-2" onclick="changeBookingStatus(<?= $b['id'] ?>, 'confirmed')" title="Approve Booking"><i class="fa-solid fa-check py-1"></i></button>
                                                    <button class="btn btn-sm btn-danger rounded-circle p-1 px-2" onclick="changeBookingStatus(<?= $b['id'] ?>, 'cancelled')" title="Reject Booking"><i class="fa-solid fa-xmark py-1"></i></button>
                                                <?php elseif ($b['status'] === 'confirmed'): ?>
                                                    <button class="btn btn-sm btn-outline-info rounded-pill px-3 py-1 fw-semibold" onclick="changeBookingStatus(<?= $b['id'] ?>, 'completed')">Complete Trip</button>
                                                <?php else: ?>
                                                    <span class="text-muted small font-body">No Actions</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

<?php if (!$is_embedded): ?>
                </main>
                <footer class="footer-dark py-4 text-center text-muted small mt-auto bg-white border-top w-100">
                    <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
                </footer>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../public/js/booking.js"></script>
</body>
</html>
<?php endif; ?>