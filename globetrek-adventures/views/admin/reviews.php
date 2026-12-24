<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Review.php';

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
$reviewModel = new Review($db);

$statusFilter = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$reviews = $reviewModel->getAllReviews(['status' => $statusFilter]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GlobeTrek Adventures reviews moderation and ratings administration portal.">
    <title>Moderate Reviews | Admin Panel | GlobeTrek Adventures</title>
    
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
                    <li class="nav-item"><a class="nav-link text-white" href="payment_reports.php">Payment Reports</a></li>
                    <li class="nav-item"><a class="nav-link active text-gradient-teal-turquoise" href="reviews.php">Reviews</a></li>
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
            <h1 class="display-6 fw-extrabold" style="font-family: var(--font-heading);">Manage Reviews</h1>
            <p class="lead mb-0 text-white-50">Moderate tour package reviews, approve comments, and flag or remove inappropriate posts.</p>
        </div>
    </header>

    <!-- Main Workspace -->
    <main class="container mb-5">
        
        <!-- Status Filter tabs -->
        <div class="d-flex flex-wrap gap-2 mb-4 justify-content-between align-items-center">
            <div class="btn-group rounded-pill overflow-hidden border shadow-sm">
                <a href="reviews.php" class="btn btn-sm <?= empty($statusFilter) ? 'btn-dark' : 'btn-light' ?>">All Reviews</a>
                <a href="reviews.php?status=pending_moderation" class="btn btn-sm <?= $statusFilter === 'pending_moderation' ? 'btn-dark' : 'btn-light' ?>">Pending Moderation</a>
                <a href="reviews.php?status=approved" class="btn btn-sm <?= $statusFilter === 'approved' ? 'btn-dark' : 'btn-light' ?>">Approved</a>
                <a href="reviews.php?status=flagged" class="btn btn-sm <?= $statusFilter === 'flagged' ? 'btn-dark' : 'btn-light' ?>">Flagged</a>
            </div>
            <p class="text-muted mb-0 small">Showing <strong><?= count($reviews) ?></strong> review entries</p>
        </div>

        <!-- Ledger Table -->
        <div class="card shadow-sm p-3 bg-white border-0 rounded-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-dark">
                        <tr>
                            <th>User / Client</th>
                            <th>Tour Package</th>
                            <th class="text-center">Score</th>
                            <th>Comment / Feedback</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th class="text-center">Quick Moderation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reviews)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No reviews found matching the status filter.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reviews as $r): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($r['customer_name']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($r['customer_email']) ?></div>
                                    </td>
                                    <td><strong class="text-dark"><?= htmlspecialchars($r['package_title']) ?></strong></td>
                                    <td class="text-center">
                                        <div class="fw-bold text-warning fs-6">
                                            <?= $r['rating'] ?> <i class="fa-solid fa-star"></i>
                                        </div>
                                    </td>
                                    <td class="max-width-300">
                                        <p class="mb-0 text-muted" style="white-space: pre-wrap;"><?= htmlspecialchars($r['comment']) ?></p>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <?php 
                                        $badge = 'bg-warning text-dark';
                                        if ($r['status'] === 'approved') $badge = 'bg-success';
                                        elseif ($r['status'] === 'flagged') $badge = 'bg-danger';
                                        ?>
                                        <span class="badge px-2.5 py-1 text-capitalize <?= $badge ?>">
                                            <?= str_replace('_', ' ', $r['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1.5">
                                            <?php if ($r['status'] === 'pending_moderation'): ?>
                                                <!-- Approve check mark -->
                                                <button class="btn btn-sm btn-success rounded-circle p-2 px-2.5" onclick="adminModerateReview(<?= $r['id'] ?>, 'approved')" title="Approve Review">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                                <!-- Flag cross -->
                                                <button class="btn btn-sm btn-danger rounded-circle p-2 px-2.5" onclick="adminModerateReview(<?= $r['id'] ?>, 'flagged')" title="Flag/Hide Review">
                                                    <i class="fa-solid fa-ban"></i>
                                                </button>
                                            <?php elseif ($r['status'] === 'approved'): ?>
                                                <!-- Flag Button -->
                                                <button class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 fw-semibold" onclick="adminModerateReview(<?= $r['id'] ?>, 'flagged')">
                                                    Flag / Hide
                                                </button>
                                            <?php else: ?>
                                                <!-- Approve Button -->
                                                <button class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold" onclick="adminModerateReview(<?= $r['id'] ?>, 'approved')">
                                                    Approve
                                                </button>
                                            <?php endif; ?>
                                            
                                            <!-- Permanent delete trash icon -->
                                            <button class="btn btn-sm btn-danger rounded-circle p-2 px-2.5" onclick="adminDeleteReview(<?= $r['id'] ?>)" title="Permanently Delete Review">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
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
    <footer class="footer-dark py-4 text-center text-muted small">
        <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
    </footer>

    <!-- Bootstrap Bundle with Popper JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Reviews handler -->
    <script src="../../public/js/review.js"></script>
</body>
</html>
