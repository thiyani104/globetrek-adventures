<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../controllers/PackageController.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['package_id']) ? (int)$_GET['package_id'] : 0);

if (!isset($package) || empty($package)) {
    header("Location: /globetrek-adventures/packages");
    exit;
}

$available_seats = $available_seats ?? (int)($package['slots_available'] ?? 10);
$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : '';

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Wishlist.php';
require_once __DIR__ . '/../../models/Review.php';

$wishlistModel = null;
$reviewModel = null;

try {
    $database = new Database();
    $db = $database->getConnection();
    if ($db) {
        if ($is_logged_in) {
            $wishlistModel = new Wishlist($db);
        }
        $reviewModel = new Review($db);
    }
} catch (Exception $e) {
    error_log("DB connection error in detail.php: " . $e->getMessage());
}

$totalReviews = 0;
$avgRating = 0.0;
$distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$reviewsList = [];
$canReview = false;
$hasReviewed = null;

if ($reviewModel) {
    $ratingSummary = $reviewModel->getRatingSummary($id);
    $totalReviews = $ratingSummary['total_reviews'];
    $avgRating = $ratingSummary['avg_rating'];
    $distribution = $ratingSummary['distribution'];

    $sortBy = isset($_GET['sort']) ? trim((string)$_GET['sort']) : 'newest';
    if (!in_array($sortBy, ['newest', 'highest_rating'], true)) {
        $sortBy = 'newest';
    }
    $reviewsList = $reviewModel->getPackageReviews($id, $sortBy);

    if ($is_logged_in) {
        $canReview = $reviewModel->canUserReview($_SESSION['user_id'], $id);
        $hasReviewed = $reviewModel->hasReviewed($_SESSION['user_id'], $id);
    }
}

$suggested_hotel = [
    'name' => 'GlobeTrek Partner Resort',
    'rating' => 4,
    'price' => 180,
    'phone' => '+1 (800) 555-TREK',
    'desc' => 'Our verified partner resort offering premium amenities, breakfast buffets, and local transportation shuttle access.'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($package['title']) ?> | GlobeTrek Adventures</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    
    <style>
        .package-detail-header {
            background: linear-gradient(135deg, var(--neutral-obsidian) 0%, var(--primary-teal) 100%);
            color: var(--white);
            padding: 120px 0 60px 0;
        }
        .detail-card {
            border-radius: 16px;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .timeline-step {
            position: relative;
            padding-left: 35px;
            margin-bottom: 25px;
        }
        .timeline-step::before {
            content: ''; position: absolute; left: 10px; top: 5px; bottom: -30px; width: 2px; background-color: var(--mint-ice);
        }
        .timeline-step:last-child::before { display: none; }
        .timeline-marker {
            position: absolute; left: 0; top: 2px; width: 22px; height: 22px; border-radius: 50%; background-color: var(--primary-teal); border: 4px solid var(--mint-ice); z-index: 2;
        }
    </style>
</head>
<body class="bg-light text-start">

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
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($is_logged_in): ?>
                        <span class="me-2 text-white small">Welcome, <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                        <a href="/globetrek-adventures/dashboard" class="btn btn-sm btn-info rounded-pill px-3">Dashboard</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <header class="package-detail-header">
        <div class="container py-3">
            <h1 class="display-5 fw-extrabold" style="font-family: var(--font-heading);"><?= htmlspecialchars($package['title']) ?></h1>
            <p class="lead mb-0"><i class="fa-solid fa-location-dot text-accent-turquoise me-2"></i><?= htmlspecialchars($package['destination_name'] ?? $package['destination'] ?? 'Sri Lanka') ?></p>
        </div>
    </header>

    <main class="container my-5">
        <div class="row g-4">
            
            <section class="col-lg-8">
                
                <div id="booking-interface-section" class="card detail-card p-4 p-md-5 mb-4 shadow-sm border-0 bg-white rounded-4 d-none">
                    <h2 class="h4 fw-bold mb-3" style="font-family: var(--font-heading); text-transform: uppercase; color: var(--neutral-obsidian);">
                        <i class="fa-solid fa-user-gear me-2 text-primary-teal"></i>Traveler Configurations
                    </h2>
                    <p class="text-muted small mb-4">Please input matching first names, last names, and accurate passport IDs below to finalize the registration logic statements.</p>
                    
                    <form id="booking-form" novalidate>
                        <input type="hidden" id="package-id" value="<?= (int)$package['id'] ?>">
                        <input type="hidden" id="price-per-person" value="<?= (float)($package['price_per_person'] ?? $package['price'] ?? 0) ?>">
                        <input type="hidden" id="travel-date" value="<?= $package['start_date'] ?? date('Y-m-d') ?>">
                        
                        <div class="mb-4">
                            <label for="traveler-count" class="form-label small fw-bold text-dark">Number of Travelers</label>
                            <select id="traveler-count" class="form-select w-auto py-2 border-secondary-subtle">
                                <option value="1" selected>1 Person</option>
                                <option value="2">2 People</option>
                                <option value="3">3 People</option>
                                <option value="4">4 People</option>
                            </select>
                        </div>

                        <div id="traveler-forms-container" class="mb-4"></div>
                        <div id="assignment-payment-gateway-section" class="d-none card p-4 border-0 bg-white shadow-sm rounded-3 border-top border-4 border-info mb-4 animate-fade-in">
    <h5 class="h6 fw-bold text-dark mb-3"><i class="fa-solid fa-shield-card text-info me-2"></i>GlobeTrek Sandbox Payment Gateway</h5>
    <p class="text-muted small mb-3">Assignment Testing Sandbox: Enter any realistic dummy financial parameters to validate the transaction engine pipeline states.</p>
    
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label small fw-semibold text-muted">Cardholder Full Name</label>
            <input type="text" id="pay-card-name" class="form-control form-control-sm text-dark bg-light border-0 py-2" placeholder="e.g. Thiyani Perera">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold text-muted">Dummy Card Number</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text border-0 bg-light text-muted"><i class="fa-solid fa-credit-card"></i></span>
                <input type="text" id="pay-card-number" class="form-control text-dark bg-light border-0 py-2" placeholder="4242 •••• •••• 4242" maxlength="19">
            </div>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold text-muted">Expiration Date</label>
            <input type="text" id="pay-card-expiry" class="form-control text-dark bg-light border-0 py-2" placeholder="MM/YY" maxlength="5">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold text-muted">Security CVC</label>
            <input type="password" id="pay-card-cvc" class="form-control text-dark bg-light border-0 py-2" placeholder="•••" maxlength="3">
        </div>
    </div>
</div>

                        <div class="card p-4 border-0 bg-light rounded-3 shadow-sm mb-4">
                            <h5 class="h6 fw-bold text-dark mb-3 border-bottom pb-2">Billing Breakdown Statement</h5>
                            <div class="d-flex justify-content-between mb-2 small text-muted"><span>Base Count Slots</span> <span id="summary-count" class="fw-bold text-dark">1</span></div>
                            <div class="d-flex justify-content-between mb-2 small text-muted"><span>Subtotal Gross</span> <span id="summary-subtotal" class="fw-bold text-dark">$0.00</span></div>
                            <div class="d-flex justify-content-between mb-2 small text-muted"><span>Local Operational Tax (10%)</span> <span id="summary-tax" class="fw-bold text-dark">$0.00</span></div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center"><span class="fw-bold text-dark">Net Amount Total</span> <span id="summary-total" class="fs-4 fw-extrabold text-primary-teal">$0.00</span></div>
                        </div>

                        <button type="submit" class="btn-premium-primary w-100 py-3 rounded-pill fw-bold border-0 text-center shadow-sm">
                            <i class="fa-solid fa-credit-card me-2"></i>Process Booking & Generate Invoice
                        </button>
                    </form>
                </div>

                <div id="package-info-section">
                    <div class="row g-3 mb-4 text-center">
                        <div class="col-4"><div class="card p-3 shadow-sm bg-white border-0 rounded-3"><span class="text-muted small">Duration</span><span class="fs-5 fw-bold text-dark"><?= $package['duration_days'] ?> Days</span></div></div>
                        <div class="col-4"><div class="card p-3 shadow-sm bg-white border-0 rounded-3"><span class="text-muted small">Nights</span><span class="fs-5 fw-bold text-dark"><?= $package['duration_nights'] ?? 1 ?> Nights</span></div></div>
                        <div class="col-4"><div class="card p-3 shadow-sm bg-white border-0 rounded-3"><span class="text-muted small">Capacity</span><span class="fs-5 fw-bold text-dark"><?= $package['max_capacity'] ?? 10 ?> Max</span></div></div>
                    </div>

                    <div class="card detail-card p-4 p-md-5 mb-4 shadow-sm border-0 bg-white rounded-4">
                        <h2 class="h4 fw-bold mb-3" style="font-family: var(--font-heading);">About this Trip</h2>
                        <p class="text-muted" style="line-height: 1.7;"><?= nl2br(htmlspecialchars($package['description'] ?? '')) ?></p>
                    </div>

                    <div class="card detail-card p-4 p-md-5 mb-4 shadow-sm border-0 bg-white rounded-4">
                        <h2 class="h4 fw-bold mb-4" style="font-family: var(--font-heading);">Tour Itinerary</h2>
                        <div class="timeline-step"><div class="timeline-marker"></div><h4 class="h6 fw-bold text-dark mb-1">Day 1: Arrival & Welcome</h4><p class="text-muted small">Arrive, check-in at hotel, welcome dinner presentation.</p></div>
                        <div class="timeline-step"><div class="timeline-marker"></div><h4 class="h6 fw-bold text-dark mb-1">Day 2: Full-Day Guided Excursion</h4><p class="text-muted small">Comprehensive guided tours across key historical paths.</p></div>
                        <div class="timeline-step"><div class="timeline-marker"></div><h4 class="h6 fw-bold text-dark mb-1">Day 3: Departure</h4><p class="text-muted small">Souvenir shopping, check-out and shuttle routing transfer.</p></div>
                    </div>

                    <div class="card detail-card p-4 p-md-5 mb-4 shadow-sm border-0 bg-white rounded-4" id="reviews-section">
                        <h2 class="h4 fw-bold mb-3" style="font-family: var(--font-heading);">Customer Reviews & Ratings</h2>
                        <div class="display-3 fw-bold text-dark mb-2"><?= number_format($avgRating, 1) ?></div>
                        <p class="text-muted small">Based on <?= $totalReviews ?> approved reviews</p>
                    </div>
                </div>
            </section>

            <aside class="col-lg-4 text-start">
                <div class="card detail-card p-4 shadow-sm border-0 bg-white rounded-4 sticky-top" style="top: 100px; z-index: 10;">
                    <span class="text-muted small block">Total Price per Traveler</span>
                    <span class="display-5 fw-extrabold text-gradient-teal-turquoise mb-4 block" style="font-family: var(--font-heading); font-weight: 800;">$<?= number_format((float)($package['price_per_person'] ?? $package['price'] ?? 0), 2) ?></span>
                    
                    <div class="border rounded p-3 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold text-muted">Availability</span>
                            <span class="badge bg-success px-2.5 py-1"><?= $available_seats ?> Seats Left</span>
                        </div>
                    </div>

                    <?php if ($available_seats > 0): ?>
                        <div class="d-flex flex-column gap-2">
                            <button type="button" id="triggerBookingViewBtn" class="btn-premium-primary w-100 py-3 text-center border-0 fs-6 rounded-pill shadow-sm fw-bold">
                                <i class="fa-solid fa-calendar-check me-2"></i>Book Trip Now
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script src="/globetrek-adventures/public/js/booking.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const triggerBtn = document.getElementById('triggerBookingViewBtn');
            const infoSection = document.getElementById('package-info-section');
            const bookingSection = document.getElementById('booking-interface-section');

            if (triggerBtn) {
                triggerBtn.addEventListener('click', function() {
                    // 🟢 Toggle layouts instantly when user clicks the sidebar action button
                    if (infoSection && bookingSection) {
                        infoSection.classList.add('d-none');
                        bookingSection.classList.remove('d-none');
                        bookingSection.scrollIntoView({ behavior: 'smooth' });
                    }
                });
            }
        });
    </script>
</body>
</html>