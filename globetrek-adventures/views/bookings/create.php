<?php
session_start();
require_once __DIR__ . '/../../controllers/TourPackageController.php';

// Force customer login
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header("Location: ../auth/login.php");
    exit;
}

$is_logged_in = true;
$username = $_SESSION['username'] ?? 'Traveler';

$packageId = isset($_GET['package_id']) ? (int)$_GET['package_id'] : 0;
$controller = new TourPackageController();
$data = $controller->detail($packageId);

if (!$data) {
    header("Location: ../packages/index.php");
    exit;
}

$package = $data['package'];
$available_seats = $data['available_seats'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Secure your tour booking for <?= htmlspecialchars($package['title']) ?>. Enter traveler information and check out safely.">
    <title>Book Tour: <?= htmlspecialchars($package['title']) ?> | GlobeTrek Adventures</title>
    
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
        .booking-header {
            background: linear-gradient(135deg, var(--neutral-obsidian) 0%, var(--primary-teal) 100%);
            color: var(--white);
            padding: 110px 0 30px 0;
            margin-bottom: 40px;
        }
        .booking-card {
            border-radius: 16px;
            border: 1px solid rgba(64, 224, 208, 0.15);
            background: var(--white);
        }
    </style>
</head>
<body>

    <!-- Sticky Glassmorphic Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link text-white" href="../../index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="../packages/index.php">Explore</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="../../index.php#planner-section">AI Planner</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white small">Welcome, <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Header Banner -->
    <header class="booking-header">
        <div class="container">
            <h1 class="h2 fw-bold mb-1" style="font-family: var(--font-heading);">Configure Booking</h1>
            <p class="small text-white-50 mb-0"><i class="fa-solid fa-compass me-2 text-accent-turquoise"></i>Complete the traveler registration forms below to secure your vacation seats.</p>
        </div>
    </header>

    <!-- Main Workspace -->
    <main class="container mb-5">
        <div class="row g-4">
            
            <!-- Booking Form -->
            <section class="col-lg-8">
                <div class="card booking-card p-4 p-md-5 shadow-sm">
                    <h2 class="h4 fw-bold mb-4 text-dark" style="font-family: var(--font-heading);"><i class="fa-solid fa-hotel text-primary-teal me-2"></i>Booking Parameters</h2>
                    
                    <form id="booking-form" class="needs-validation" novalidate>
                        <!-- Hidden package ID -->
                        <input type="hidden" id="package-id" value="<?= $package['id'] ?>">
                        <input type="hidden" id="price-per-person" value="<?= $package['price'] ?>">
                        
                        <div class="row g-3 mb-4">
                            <!-- Package title read only -->
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Selected Tour Package</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($package['title']) ?>" readonly>
                            </div>
                            
                            <!-- Travel Date -->
                            <div class="col-md-3">
                                <label for="travel-date" class="form-label small fw-semibold text-muted">Travel Date</label>
                                <input type="date" class="form-control" id="travel-date" name="travel_date" 
                                       min="<?= date('Y-m-d', max(strtotime($package['start_date']), strtotime(date('Y-m-d')))) ?>" 
                                       max="<?= htmlspecialchars($package['end_date']) ?>" required>
                                <div class="invalid-feedback">Please select a valid travel date.</div>
                            </div>

                            <!-- Traveler count select -->
                            <div class="col-md-3">
                                <label for="traveler-count" class="form-label small fw-semibold text-muted">Number of Travelers</label>
                                <select class="form-select" id="traveler-count" name="traveler_count">
                                    <?php 
                                    $maxTravelers = min(6, $available_seats); 
                                    for ($i = 1; $i <= $maxTravelers; $i++): 
                                    ?>
                                        <option value="<?= $i ?>"><?= $i ?> <?= $i === 1 ? 'Traveler' : 'Travelers' ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Traveler details fields wrapper -->
                        <div class="border-top pt-4">
                            <h3 class="h5 fw-bold mb-3" style="font-family: var(--font-heading);"><i class="fa-solid fa-users text-primary-teal me-2"></i>Traveler Information</h3>
                            <div id="traveler-forms-container">
                                <!-- Dynamically generated fields will be inserted here by JavaScript -->
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="border-top pt-4 mt-4">
                            <button type="submit" class="btn-premium-primary py-3 px-5 fs-6" id="btn-submit-booking">
                                <i class="fa-solid fa-credit-card me-2"></i>Confirm and Book
                            </button>
                            <a href="../packages/detail.php?id=<?= $package['id'] ?>" class="btn btn-link text-secondary text-decoration-none ms-3">Cancel</a>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Checkout Summary Sidebar -->
            <aside class="col-lg-4">
                <div class="card booking-card p-4 shadow-sm sticky-top" style="top: 100px; z-index: 10;">
                    <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-basket-shopping text-primary-teal me-2"></i>Order Summary</h2>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Price per person</span>
                        <span class="fw-semibold text-dark">$<?= number_format((float)$package['price'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Travelers count</span>
                        <span class="fw-semibold text-dark" id="summary-count">1</span>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Subtotal</span>
                        <span class="fw-semibold text-dark" id="summary-subtotal">$<?= number_format((float)$package['price'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Estimated Tax (10%)</span>
                        <span class="fw-semibold text-dark" id="summary-tax">$<?= number_format((float)$package['price'] * 0.10, 2) ?></span>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold text-dark fs-6">Grand Total</span>
                        <span class="fs-4 fw-extrabold text-gradient-teal-turquoise" id="summary-total">$<?= number_format((float)$package['price'], 2) ?></span>
                    </div>

                    <!-- Security tags -->
                    <div class="p-3 bg-light rounded text-center small text-muted mb-0">
                        <p class="mb-1"><i class="fa-solid fa-shield-halved text-success me-1"></i> SSL 256-bit Secured checkout</p>
                        <p class="mb-0 small text-black-50">Invoice generation will be triggered instantly.</p>
                    </div>
                </div>
            </aside>
            
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-dark">
        <div class="container">
            <hr class="border-secondary mb-4">
            <div class="text-center small text-muted mb-0">
                <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures Inc. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap Bundle with Popper JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom Booking JS Handler -->
    <script src="../../public/js/booking.js"></script>
</body>
</html>
