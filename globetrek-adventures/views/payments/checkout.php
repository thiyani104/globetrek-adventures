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

// Verify booking exists, matches current user, and is unpaid
if (!$booking) {
    header("Location: ../dashboard.php");
    exit;
}

$roleId = $_SESSION['role'] ?? '';
$isStaff = ($roleId === 'admin' || $roleId === 'staff' || ($_SESSION['role_id'] ?? 0) === 1 || ($_SESSION['role_id'] ?? 0) === 2);
if ($booking['user_id'] !== $userId && !$isStaff) {
    header("Location: ../dashboard.php");
    exit;
}

if ($booking['invoice_status'] === 'paid') {
    header("Location: ../bookings/confirm.php?booking_id=" . $bookingId);
    exit;
}

$username = $_SESSION['username'] ?? 'Traveler';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Secure checkout and payment gateway for your GlobeTrek Adventures booking.">
    <title>Secure Checkout | GlobeTrek Adventures</title>
    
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
        .checkout-container {
            margin-top: 100px;
        }
        .method-card {
            border: 2px solid #dee2e6;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .method-card:hover {
            border-color: var(--primary-teal);
            background-color: var(--mint-ice);
        }
        input[name="payment_method"]:checked + .method-card {
            border-color: var(--primary-teal);
            background-color: var(--mint-ice);
            box-shadow: 0 0 10px rgba(0, 139, 139, 0.15);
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
                    <a href="../dashboard.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Dashboard</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Workspace -->
    <main class="container checkout-container mb-5">
        <div class="row g-4">
            
            <!-- LEFT: BILLING OVERVIEW -->
            <section class="col-lg-5 order-lg-2">
                <div class="card border-0 rounded-4 shadow-sm p-4 bg-white">
                    <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-file-invoice-dollar text-primary-teal me-2"></i>Invoice Details</h2>
                    
                    <div class="border-bottom pb-3 mb-3">
                        <span class="text-muted small">Tour Booking</span>
                        <h3 class="h6 fw-bold text-dark mb-0"><?= htmlspecialchars($booking['package_title']) ?></h3>
                        <span class="small text-muted"><i class="fa-solid fa-calendar-day me-1"></i>Date: <?= date('F d, Y', strtotime($booking['travel_date'])) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="small text-muted">Subtotal</span>
                        <span class="fw-semibold text-dark">$<?= number_format((float)$booking['subtotal'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="small text-muted">VAT (10%)</span>
                        <span class="fw-semibold text-dark">$<?= number_format((float)$booking['tax'], 2) ?></span>
                    </div>
                    <?php if ((float)$booking['discount'] > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-danger">
                            <span class="small">Discount</span>
                            <span class="fw-semibold">-$<?= number_format((float)$booking['discount'], 2) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-between border-top pt-3 mt-3 fs-5">
                        <span class="fw-bold text-dark">Total Amount Due</span>
                        <strong class="text-primary-teal">$<?= number_format((float)$booking['total_amount'], 2) ?></strong>
                    </div>

                    <div class="alert alert-info mt-4 small border-0 py-2.5 rounded-3 mb-0">
                        <i class="fa-solid fa-circle-info me-2 text-primary-teal"></i>Invoice reference: <strong class="text-dark"><?= htmlspecialchars($booking['invoice_number']) ?></strong>
                    </div>
                </div>
            </section>

            <!-- RIGHT: PAYMENT METHODS FORM -->
            <section class="col-lg-7 order-lg-1">
                <div class="card border-0 rounded-4 shadow-sm p-4 bg-white">
                    <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-shield-halved text-success me-2"></i>Secure Payment Gateway</h2>
                    
                    <form id="checkout-form" novalidate>
                        <!-- Hidden inputs for validation -->
                        <input type="hidden" id="booking-id" value="<?= $bookingId ?>">
                        <input type="hidden" id="total-amount" value="<?= (float)$booking['total_amount'] ?>">

                        <!-- Payment Method Radio Grid -->
                        <label class="form-label fw-bold text-muted small mb-3">SELECT PAYMENT METHOD</label>
                        <div class="row g-2 mb-4">
                            <!-- Card Payment -->
                            <div class="col-sm-6">
                                <label class="w-100">
                                    <input type="radio" name="payment_method" value="credit_card" class="d-none" checked>
                                    <div class="method-card p-3 text-center">
                                        <i class="fa-solid fa-credit-card fa-2x mb-2 text-primary-teal"></i>
                                        <div class="fw-bold small text-dark">Credit Card</div>
                                    </div>
                                </label>
                            </div>
                            <!-- PayPal -->
                            <div class="col-sm-6">
                                <label class="w-100">
                                    <input type="radio" name="payment_method" value="paypal" class="d-none">
                                    <div class="method-card p-3 text-center">
                                        <i class="fa-brands fa-paypal fa-2x mb-2 text-primary-teal"></i>
                                        <div class="fw-bold small text-dark">PayPal</div>
                                    </div>
                                </label>
                            </div>
                            <!-- Stripe -->
                            <div class="col-sm-6">
                                <label class="w-100">
                                    <input type="radio" name="payment_method" value="stripe" class="d-none">
                                    <div class="method-card p-3 text-center">
                                        <i class="fa-brands fa-stripe fa-2x mb-2 text-primary-teal"></i>
                                        <div class="fw-bold small text-dark">Stripe Checkout</div>
                                    </div>
                                </label>
                            </div>
                            <!-- Bank Transfer -->
                            <div class="col-sm-6">
                                <label class="w-100">
                                    <input type="radio" name="payment_method" value="bank_transfer" class="d-none">
                                    <div class="method-card p-3 text-center">
                                        <i class="fa-solid fa-building-columns fa-2x mb-2 text-primary-teal"></i>
                                        <div class="fw-bold small text-dark">Bank Transfer</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- DYNAMIC METHOD PARAMETERS FORM -->
                        <div class="payment-method-fields border rounded-3 p-4 bg-light mb-4">
                            
                            <!-- Credit Card / Stripe Inputs -->
                            <div id="card-details-container" class="g-3 row">
                                <h3 class="h6 fw-bold border-bottom pb-2 mb-3"><i class="fa-solid fa-circle-nodes me-2 text-primary-teal"></i>Enter Card Details</h3>
                                <div class="col-12 mb-3">
                                    <label for="card-name" class="form-label small fw-semibold text-muted">Cardholder Name</label>
                                    <input type="text" class="form-control" id="card-name" placeholder="John Doe">
                                    <div class="invalid-feedback">Cardholder name is required.</div>
                                </div>
                                <div class="col-12 mb-3">
                                    <label for="card-number" class="form-label small fw-semibold text-muted">Card Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><i class="fa-regular fa-credit-card text-muted"></i></span>
                                        <input type="text" class="form-control border-start-0" id="card-number" placeholder="0000 0000 0000 0000">
                                        <div class="invalid-feedback">Valid card number is required.</div>
                                    </div>
                                    <span class="text-muted fs-10 mt-1 d-block"><i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>Academic note: Cards ending in <strong>0000</strong> simulate decline checkout.</span>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label for="card-expiry" class="form-label small fw-semibold text-muted">Expiration Date</label>
                                    <input type="text" class="form-control" id="card-expiry" placeholder="MM/YY">
                                    <div class="invalid-feedback">Expiration is required.</div>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label for="card-cvv" class="form-label small fw-semibold text-muted">CVV Code</label>
                                    <input type="text" class="form-control" id="card-cvv" placeholder="123">
                                    <div class="invalid-feedback">CVV code is required.</div>
                                </div>
                            </div>

                            <!-- PayPal Inputs -->
                            <div id="paypal-details-container" class="d-none">
                                <h3 class="h6 fw-bold border-bottom pb-2 mb-3"><i class="fa-brands fa-paypal me-2 text-primary-teal"></i>PayPal Redirect Verification</h3>
                                <p class="text-muted small mb-3">Upon clicking pay, you will be redirected to the secure sandbox gateway of PayPal.</p>
                                <div class="mb-3">
                                    <label for="paypal-email" class="form-label small fw-semibold text-muted">PayPal Account Email</label>
                                    <input type="email" class="form-control" id="paypal-email" placeholder="customer@paypal.com">
                                    <div class="invalid-feedback">Valid PayPal email is required.</div>
                                </div>
                            </div>

                            <!-- Bank Transfer Inputs -->
                            <div id="bank-details-container" class="d-none">
                                <h3 class="h6 fw-bold border-bottom pb-2 mb-3"><i class="fa-solid fa-building-columns me-2 text-primary-teal"></i>Direct Wire Bank Details</h3>
                                <div class="border rounded p-3 bg-white mb-3 text-start small">
                                    <div><strong>Bank:</strong> GlobeTrek Merchant Bank</div>
                                    <div><strong>Routing No:</strong> 021000021</div>
                                    <div><strong>Account No:</strong> 10988772322A</div>
                                    <div class="mt-1 text-muted">Please transfer the amount using booking reference <strong>#GT-<?= str_pad((string)$booking['id'], 6, '0', STR_PAD_LEFT) ?></strong>.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="bank-account" class="form-label small fw-semibold text-muted">Your Bank Account Number (Verification)</label>
                                    <input type="text" class="form-control" id="bank-account" placeholder="e.g. 123456789">
                                    <div class="invalid-feedback">Routing/Account number is required.</div>
                                </div>
                            </div>

                        </div>

                        <!-- Pay Button -->
                        <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold shadow-sm" id="btn-pay">
                            <i class="fa-solid fa-lock me-2"></i>Pay secure $<?= number_format((float)$booking['total_amount'], 2) ?>
                        </button>
                    </form>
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
    
    <!-- Custom Checkout Script -->
    <script src="../../public/js/payment.js"></script>
</body>
</html>
