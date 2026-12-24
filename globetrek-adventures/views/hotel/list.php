<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Read user authorization tags dynamically from active session states
$userRole = $_SESSION['role'] ?? 'customer';
$isStaffOrAdmin = ($userRole === 'admin' || $userRole === 'staff');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isStaffOrAdmin ? 'Hotel Management Workspace' : 'Explore Partner Hotels' ?> | GlobeTrek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <style>
        .hotel-wrapper-main {
            padding-top: 110px;
        }
        .hotel-card-custom {
            border: none;
            border-radius: 16px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .hotel-card-custom:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.08) !important;
        }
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
                    <li class="nav-item"><a class="nav-link text-gradient-teal-turquoise active" href="/globetrek-adventures/hotels">Hotels</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <span class="me-2 text-white small">Welcome, <strong class="text-white"><?= htmlspecialchars($_SESSION['username'] ?? 'Guest') ?></strong></span>
                    <a href="/globetrek-adventures/dashboard" class="btn btn-sm btn-info rounded-pill px-3">Dashboard</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="container hotel-wrapper-main mb-5">
        <input type="hidden" id="user-role-flag" value="<?= htmlspecialchars($userRole) ?>">

        <?php if ($isStaffOrAdmin): ?>
            <div class="row g-4">
                <div class="col-xl-4">
                    <div class="card p-4 border-0 shadow-sm bg-white rounded-4 sticky-top" style="top: 130px;">
                        <h4 class="fw-bold mb-1 text-dark" style="font-family: var(--font-heading);">Register New Hotel</h4>
                        <p class="text-muted small mb-4">Input hotel row fields to populate available partner options.</p>
                        
                        <form id="add-hotel-form" novalidate>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted">Hotel Name</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Grand Heritage Hotel" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted">Geographical Location</label>
                                <input type="text" name="location" class="form-control" placeholder="e.g. Colombo, Sri Lanka" required>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-bold text-muted">Star Rating</label>
                                    <select name="star_rating" class="form-select">
                                        <option value="5" selected>5 Stars</option>
                                        <option value="4">4 Stars</option>
                                        <option value="3">3 Stars</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold text-muted">Price / Night ($)</label>
                                    <input type="number" name="price_per_night" class="form-control" placeholder="150" min="0" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted">Contact Hotline Phone</label>
                                <input type="text" name="contact_phone" class="form-control" placeholder="+94 11 234 5678">
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-bold text-muted">Operational Email Address</label>
                                <input type="email" name="email" class="form-control" placeholder="stay@hotelpartner.com">
                            </div>
                            
                            <button type="submit" class="btn btn-premium-primary w-100 py-2.5 rounded-pill fw-bold border-0">
                                <i class="fa-solid fa-circle-plus me-2"></i>Insert System Record
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-xl-8">
                    <div class="card p-4 border-0 shadow-sm bg-white rounded-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h3 class="h4 fw-bold m-0 text-dark" style="font-family: var(--font-heading);">System Registered Partners</h3>
                                <p class="text-muted small mb-0">Live audit of hotels active within the trip planner configuration engine.</p>
                            </div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm border border-light-subtle"><i class="fa-solid fa-hotel text-primary-teal me-1"></i> Partner Audit</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr class="text-start">
                                        <th>ID</th>
                                        <th>Hotel Identity</th>
                                        <th>Location</th>
                                        <th>Rating</th>
                                        <th>Base Rate</th>
                                        <th>Contact Hotline</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="hotel-table-body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="text-start mb-4">
                <h3 class="h4 fw-bold text-dark mb-1" style="font-family: var(--font-heading);">Explore Premium Partner Lodging</h3>
                <p class="text-muted small">Select luxury accommodations linked directly with your customizable dynamic trip schedules.</p>
            </div>
            
            <div id="hotel-customer-grid" class="row g-4"></div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="/globetrek-adventures/public/js/hotel_management.js"></script>
</body>
</html>