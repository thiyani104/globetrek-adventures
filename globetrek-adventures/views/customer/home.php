<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your customized travel itineraries, active bookings, wishlists, and notifications.">
    <title>Customer Dashboard | GlobeTrek Adventures</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    
    <style>
        .page-header-banner {
            background: linear-gradient(135deg, var(--neutral-obsidian) 0%, var(--primary-teal) 100%);
            color: var(--white);
            padding: 100px 0 40px 0;
            margin-bottom: 40px;
        }
        .dashboard-widget-card {
            background-color: var(--white);
            border-radius: 16px;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .dashboard-widget-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(64, 224, 208, 0.15) !important;
        }
        .icon-shape {
            width: 48px;
            height: 48px;
            background-color: var(--mint-ice);
            color: var(--primary-teal);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link text-white" href="/globetrek-adventures/">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="/globetrek-adventures/packages">Explore</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="/globetrek-adventures/#planner-section">AI Planner</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="/globetrek-adventures/#about">About Us</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($is_logged_in): ?>
                        <span class="me-2 text-white small">Welcome, <strong class="text-white"><?= htmlspecialchars($_SESSION['name'] ?? $username) ?></strong></span>
                        <a href="/globetrek-adventures/dashboard" class="btn btn-sm btn-info rounded-pill px-3 active" style="background-color: var(--accent-turquoise); border:none; color: var(--neutral-obsidian);">Dashboard</a>
                        <a href="/globetrek-adventures/login" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                    <?php else: ?>
                        <a href="/globetrek-adventures/login" class="btn btn-sm btn-outline-light rounded-pill px-3">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <header class="page-header-banner">
        <div class="container text-center text-md-start py-3">
            <h1 class="display-5 fw-extrabold" style="font-family: var(--font-heading);">Welcome, <?= htmlspecialchars($_SESSION['name'] ?? 'Customer') ?></h1>
            <p class="lead mb-0 text-white-50">Track your upcoming journeys, view processing booking requests, and manage notifications from one central engine panel.</p>
        </div>
    </header>

    <main class="container mb-5">
        <div class="row g-4">
            
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card dashboard-widget-card h-100 shadow-sm">
                    <div class="card-body p-4 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase tracking-wider d-block mb-1">Upcoming Trips</span>
                            <h3 class="display-5 fw-extrabold text-dark mb-0" style="font-family: var(--font-heading);"><?= $data['upcomingTrips'] ?? 0 ?></h3>
                        </div>
                        <div class="icon-shape shadow-sm">
                            <i class="fa-solid fa-plane-departure fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card dashboard-widget-card h-100 shadow-sm">
                    <div class="card-body p-4 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase tracking-wider d-block mb-1">Total Bookings</span>
                            <h3 class="display-5 fw-extrabold text-dark mb-0" style="font-family: var(--font-heading);"><?= $data['totalBookings'] ?? 0 ?></h3>
                        </div>
                        <div class="icon-shape shadow-sm" style="background-color: rgba(40, 167, 69, 0.1); color: #28a745;">
                            <i class="fa-solid fa-passport fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card dashboard-widget-card h-100 shadow-sm">
                    <div class="card-body p-4 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase tracking-wider d-block mb-1">Pending Inquiries</span>
                            <h3 class="display-5 fw-extrabold text-dark mb-0" style="font-family: var(--font-heading);"><?= $data['pendingInquiries'] ?? 0 ?></h3>
                        </div>
                        <div class="icon-shape shadow-sm" style="background-color: rgba(255, 193, 7, 0.1); color: #ffc107;">
                            <i class="fa-solid fa-circle-question fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-md-6 col-lg-6">
                <div class="card dashboard-widget-card h-100 shadow-sm">
                    <div class="card-body p-4 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase tracking-wider d-block mb-1">Wishlist Items</span>
                            <h3 class="display-5 fw-extrabold text-dark mb-0" style="font-family: var(--font-heading);"><?= $data['wishlistCount'] ?? 0 ?></h3>
                        </div>
                        <div class="icon-shape shadow-sm" style="background-color: rgba(23, 162, 184, 0.1); color: #17a2b8;">
                            <i class="fa-solid fa-heart text-danger fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-12 col-md-6 col-lg-6">
                <div class="card dashboard-widget-card h-100 shadow-sm">
                    <div class="card-body p-4 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase tracking-wider d-block mb-1">Unread Notifications</span>
                            <h3 class="display-5 fw-extrabold text-dark mb-0" style="font-family: var(--font-heading);"><?= $data['notificationCount'] ?? 0 ?></h3>
                        </div>
                        <div class="icon-shape shadow-sm" style="background-color: rgba(220, 53, 69, 0.1); color: #dc3545;">
                            <i class="fa-solid fa-bell fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🟢 FIXED: Integrated Dynamic Destination Form Selector Interface Module -->
            <div class="col-12">
                <div class="card border-0 p-4 rounded-4 bg-white shadow-sm mt-2">
                    <h4 class="h5 fw-bold text-dark mb-3" style="font-family: var(--font-heading);">
                        <i class="fa-solid fa-map-location-dot me-2 text-primary-teal"></i>Plan Next Journey
                    </h4>
                    <form action="/globetrek-adventures/packages" method="GET">
                        <div class="row align-items-end g-3">
                            <div class="col-12 col-md-8 col-lg-9">
                                <label for="dashboard_destination_id" class="form-label fw-semibold small text-muted">Select Target Destination</label>
                                <select class="form-select text-dark bg-light border-0 py-2.5" id="dashboard_destination_id" name="destination_id" required>
                                    <option value="">-- Choose a Location --</option>
                                    <?php if (!empty($destinations) && is_array($destinations)): ?>
                                        <optgroup label="🇱🇰 Sri Lanka Gems">
                                            <?php foreach ($destinations as $dest): ?>
                                                <?php if (strtolower($dest['country']) === 'sri lanka' && $dest['status'] === 'active'): ?>
                                                    <option value="<?= (int)$dest['id'] ?>">
                                                        <?= htmlspecialchars($dest['name']) ?>
                                                    </option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </optgroup>
                                        <optgroup label="🌏 Archived International Locations">
                                            <?php foreach ($destinations as $dest): ?>
                                                <?php if (strtolower($dest['country']) !== 'sri lanka' || $dest['status'] === 'inactive'): ?>
                                                    <option value="<?= (int)$dest['id'] ?>" disabled class="text-muted text-decoration-line-through">
                                                        <?= htmlspecialchars($dest['name']) ?> (Inactive Archive)
                                                    </option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php else: ?>
                                        <option value="" disabled>No active locations found in system registry.</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-4 col-lg-3">
                                <button type="submit" class="btn btn-premium-primary w-100 py-2.5 rounded-3 fw-bold" style="background: linear-gradient(135deg, var(--primary-teal) 0%, var(--accent-turquoise) 100%); border: none; color: var(--neutral-obsidian);">
                                    Find Packages <i class="fa-solid fa-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
        </div>
    </main>

    <footer class="footer-dark mt-5 bg-white border-top">
        <div class="container py-4">
            <div class="row gy-4 text-start">
                <div class="col-lg-4">
                    <a class="navbar-brand d-flex align-items-center mb-3 text-dark" href="/globetrek-adventures/">
                        <i class="fa-solid fa-earth-americas me-2 text-accent-turquoise fs-4"></i>
                        <span class="fw-bold tracking-tight" style="font-family: var(--font-heading); color: var(--neutral-obsidian);">GLOBETREK</span>
                    </a>
                    <p class="small text-muted mb-0">GlobeTrek Adventures designs customized, modern, intelligent travel systems that eliminate planning fatigue and emphasize exploration comfort.</p>
                </div>
                <div class="col-6 col-lg-3 offset-lg-2">
                    <h4 class="h6 fw-bold text-dark mb-3 text-uppercase">Platform</h4>
                    <ul class="list-unstyled d-flex flex-column gap-2 small">
                        <li><a href="/globetrek-adventures/" class="footer-link text-decoration-none text-muted">Home</a></li>
                        <li><a href="/globetrek-adventures/packages" class="footer-link text-decoration-none text-muted">Explore Tours</a></li>
                        <li><a href="/globetrek-adventures/#planner-section" class="footer-link text-decoration-none text-muted">AI Planner</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-3">
                    <h4 class="h6 fw-bold text-dark mb-3 text-uppercase">Contact</h4>
                    <p class="small text-muted mb-0">info@globetrek-adventures.com</p>
                    <p class="small text-muted">+1 (800) 555-TREK</p>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center small text-muted">
                <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures Inc. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>