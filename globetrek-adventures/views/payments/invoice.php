<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Payment.php';
require_once __DIR__ . '/../../models/Booking.php';

// Force login
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header("Location: ../auth/login.php");
    exit;
}

$paymentId = isset($_GET['payment_id']) ? (int)$_GET['payment_id'] : 0;
$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

$database = new Database();
$db = $database->getConnection();
$paymentModel = new Payment($db);
$bookingModel = new Booking($db);

$details = null;

if ($paymentId > 0) {
    $details = $paymentModel->getPaymentDetails($paymentId);
} elseif ($bookingId > 0) {
    // Attempt to load from booking
    $booking = $bookingModel->getBookingDetails($bookingId);
    if ($booking) {
        // Find if there is a payment
        $stmt = $db->prepare("SELECT id FROM payments WHERE booking_id = :booking_id ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([':booking_id' => $bookingId]);
        $payRecord = $stmt->fetch();
        if ($payRecord) {
            $details = $paymentModel->getPaymentDetails((int)$payRecord['id']);
        } else {
            // Mock a payment-like structure from booking details for unpaid invoice
            $details = [
                'id' => 0,
                'booking_id' => $booking['id'],
                'amount' => (float)$booking['total_amount'],
                'payment_method' => 'unpaid',
                'transaction_reference' => 'N/A',
                'status' => 'pending',
                'payment_date' => null,
                'customer_name' => $booking['customer_name'],
                'customer_email' => $booking['customer_email'],
                'customer_phone' => $booking['customer_phone'] ?? 'N/A',
                'travel_date' => $booking['travel_date'],
                'number_of_travelers' => $booking['number_of_travelers'],
                'package_title' => $booking['package_title'],
                'package_price' => $booking['package_price'],
                'invoice_number' => $booking['invoice_number'],
                'invoice_issue_date' => $booking['issue_date'] ?? date('Y-m-d H:i:s'),
                'invoice_due_date' => $booking['due_date'],
                'subtotal' => $booking['subtotal'],
                'tax' => $booking['tax'],
                'discount' => $booking['discount'],
                'invoice_total' => $booking['total_amount'],
                'invoice_status' => $booking['invoice_status']
            ];
        }
    }
}

if (!$details) {
    header("Location: ../dashboard.php");
    exit;
}

// Check authorization (Must own the booking or be Staff/Admin)
$roleId = $_SESSION['role'] ?? '';
$isStaff = ($roleId === 'admin' || $roleId === 'staff' || ($_SESSION['role_id'] ?? 0) === 1 || ($_SESSION['role_id'] ?? 0) === 2);

// Check booking owner
$ownerSql = "SELECT user_id FROM bookings WHERE id = :id";
$ownerStmt = $db->prepare($ownerSql);
$ownerStmt->execute([':id' => $details['booking_id']]);
$ownerId = $ownerStmt->fetchColumn();

if ($ownerId !== $userId && !$isStaff) {
    header("Location: ../dashboard.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Traveler';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Official Invoice Voucher - GlobeTrek Adventures.">
    <title>Invoice - <?= htmlspecialchars($details['invoice_number']) ?> | GlobeTrek Adventures</title>
    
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
        .invoice-card {
            border: 1px solid rgba(0,0,0,0.08);
            border-radius: 16px;
            background: var(--white);
            position: relative;
            overflow: hidden;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 8rem;
            font-weight: 900;
            opacity: 0.04;
            pointer-events: none;
            user-select: none;
            white-space: nowrap;
            z-index: 1;
        }
        .watermark-paid {
            color: #198754;
            opacity: 0.07;
        }
        .watermark-unpaid {
            color: #dc3545;
            opacity: 0.07;
        }
        .watermark-refunded {
            color: #6c757d;
            opacity: 0.07;
        }
        @media print {
            body {
                background-color: #fff !important;
            }
            .navbar, .footer-dark, .btn-no-print {
                display: none !important;
            }
            .invoice-card {
                border: 0 !important;
                box-shadow: none !important;
                margin-top: 0 !important;
            }
            .watermark {
                opacity: 0.08 !important;
            }
        }
    </style>
</head>
<body class="bg-light">

    <!-- Sticky Glassmorphic Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled btn-no-print" id="main-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../index.php">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0"></ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="../dashboard.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Back to Hub</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Workspace -->
    <main class="container py-5" style="margin-top: 80px;">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                
                <div class="card invoice-card p-4 p-sm-5 shadow-sm mb-4">
                    <!-- Status Watermark Overlay -->
                    <?php if (($details['invoice_status'] ?? 'unpaid') === 'paid'): ?>
                        <div class="watermark watermark-paid">PAID</div>
                    <?php elseif (($details['invoice_status'] ?? 'unpaid') === 'cancelled' || ($details['status'] ?? '') === 'refunded'): ?>
                        <div class="watermark watermark-refunded">REFUNDED</div>
                    <?php else: ?>
                        <div class="watermark watermark-unpaid">UNPAID</div>
                    <?php endif; ?>

                    <!-- Invoice Header -->
                    <div class="row justify-content-between mb-5">
                        <div class="col-sm-6 text-start">
                            <h1 class="h3 fw-extrabold text-gradient-teal-turquoise tracking-tight mb-2" style="font-family: var(--font-heading);">
                                <i class="fa-solid fa-earth-americas me-2"></i>GLOBETREK ADVENTURES
                            </h1>
                            <div class="text-muted small">
                                <div>100 Adventure Parkway, Suite 500</div>
                                <div>San Francisco, CA 94103</div>
                                <div>support@globetrek.com | +1 (800) 555-8735</div>
                            </div>
                        </div>
                        <div class="col-sm-5 text-sm-end mt-4 mt-sm-0">
                            <h2 class="h5 fw-bold text-dark mb-1">INVOICE STATEMENT</h2>
                            <div class="fw-semibold text-primary-teal mb-3">#<?= htmlspecialchars($details['invoice_number']) ?></div>
                            <div class="small text-muted">
                                <div><strong>Issue Date:</strong> <?= date('M d, Y', strtotime($details['invoice_issue_date'])) ?></div>
                                <div><strong>Due Date:</strong> <?= date('M d, Y', strtotime($details['invoice_due_date'])) ?></div>
                                <?php if (!empty($details['payment_date'])): ?>
                                    <div><strong>Payment Date:</strong> <?= date('M d, Y H:i', strtotime($details['payment_date'])) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Client and Transaction Metadata -->
                    <div class="row g-4 mb-5 text-start">
                        <div class="col-sm-6">
                            <h3 class="h6 text-uppercase fw-bold text-muted border-bottom pb-2 mb-3">Billed To</h3>
                            <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($details['customer_name']) ?></div>
                            <div class="text-muted small">
                                <div>Email: <?= htmlspecialchars($details['customer_email']) ?></div>
                                <div>Phone: <?= htmlspecialchars($details['customer_phone']) ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <h3 class="h6 text-uppercase fw-bold text-muted border-bottom pb-2 mb-3">Payment Summary</h3>
                            <div class="small text-muted">
                                <div><strong>Payment Method:</strong> 
                                    <span class="text-uppercase"><?= str_replace('_', ' ', $details['payment_method']) ?></span>
                                </div>
                                <div><strong>Transaction ID:</strong> <?= htmlspecialchars($details['transaction_reference']) ?></div>
                                <div><strong>Invoice Status:</strong> 
                                    <span class="badge <?= ($details['invoice_status'] ?? 'unpaid') === 'paid' ? 'bg-success' : 'bg-danger' ?> text-capitalize px-2 py-0.5">
                                        <?= htmlspecialchars($details['invoice_status'] ?? 'unpaid') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Itemized Ledger -->
                    <h3 class="h6 text-uppercase fw-bold text-muted border-bottom pb-2 mb-3 text-start">Line Items</h3>
                    <div class="table-responsive mb-4">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Description</th>
                                    <th class="text-center">Rate</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-start">
                                        <div class="fw-bold"><?= htmlspecialchars($details['package_title']) ?></div>
                                        <div class="text-muted small">Travel Date: <?= date('M d, Y', strtotime($details['travel_date'])) ?></div>
                                    </td>
                                    <td class="text-center">$<?= number_format((float)$details['package_price'], 2) ?></td>
                                    <td class="text-center"><?= $details['number_of_travelers'] ?></td>
                                    <td class="text-end fw-semibold">$<?= number_format((float)$details['package_price'] * $details['number_of_travelers'], 2) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Invoice Calculation Aggregates -->
                    <div class="row justify-content-end text-end mb-4">
                        <div class="col-md-5 col-sm-7">
                            <div class="d-flex justify-content-between mb-2 small text-muted">
                                <span>Subtotal</span>
                                <span class="fw-semibold text-dark">$<?= number_format((float)$details['subtotal'], 2) ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 small text-muted">
                                <span>VAT / Tax (10%)</span>
                                <span class="fw-semibold text-dark">$<?= number_format((float)$details['tax'], 2) ?></span>
                            </div>
                            <?php if ((float)$details['discount'] > 0): ?>
                                <div class="d-flex justify-content-between mb-2 small text-danger">
                                    <span>Discount</span>
                                    <span class="fw-semibold">-$<?= number_format((float)$details['discount'], 2) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between border-top pt-2 fs-5">
                                <span class="fw-bold text-dark">Total Paid</span>
                                <strong class="text-primary-teal">$<?= number_format((float)$details['invoice_total'], 2) ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- Terms & Notes -->
                    <div class="border-top pt-4 text-start small text-muted">
                        <h4 class="h6 fw-bold text-dark mb-1">Customer Terms & Notes</h4>
                        <p class="mb-0">Please keep this invoice statement voucher as confirmation of your reservation booking. For adjustments, guide assignments, or refunds, contact GlobeTrek support referencing your Invoice Number.</p>
                    </div>
                </div>

                <!-- Printable action buttons -->
                <div class="d-flex gap-2 justify-content-center btn-no-print mb-5">
                    <a href="../dashboard.php" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-semibold">
                        <i class="fa-solid fa-arrow-left me-2"></i>My Dashboard
                    </a>
                    <?php if (($details['invoice_status'] ?? 'unpaid') === 'unpaid'): ?>
                        <a href="checkout.php?booking_id=<?= $details['booking_id'] ?>" class="btn btn-success rounded-pill px-4 py-2 fw-semibold">
                            <i class="fa-solid fa-credit-card me-2"></i>Pay Now
                        </a>
                    <?php endif; ?>
                    <a href="download_pdf.php?booking_id=<?= $details['booking_id'] ?>" class="btn btn-danger rounded-pill px-4 py-2 fw-semibold">
                        <i class="fa-solid fa-file-pdf me-2"></i>Download PDF
                    </a>
                    <button onclick="window.print();" class="btn btn-dark rounded-pill px-4 py-2 fw-semibold">
                        <i class="fa-solid fa-print me-2"></i>Print Invoice
                    </button>
                </div>

            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-dark py-4 text-center text-muted small btn-no-print">
        <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures. All rights reserved.</p>
    </footer>

    <!-- Bootstrap Bundle with Popper JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

</body>
</html>
