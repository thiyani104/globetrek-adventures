<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Wishlist.php';

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: /globetrek-adventures/login');
    exit;
}

$db = (new Database())->getConnection();
$wishlistModel = new Wishlist($db);
$savedPackages = $wishlistModel->getUserWishlist((int)$userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Saved Adventures | GlobeTrek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="/globetrek-adventures/public/js/wishlist.js" defer></script>
    <style>
        :root {
            --bg-light-canvas: #f4f7f6;
            --bg-white-card: #ffffff;
            --brand-turquoise: #00a896;
            --text-dark-charcoal: #2d3748;
            --text-secondary-muted: #64748b;
            --border-line: #e2e8f0;
        }
        body {
            background-color: var(--bg-light-canvas) !important;
            color: var(--text-dark-charcoal) !important;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        .text-primary-teal {
            color: var(--brand-turquoise) !important;
            font-weight: 700;
        }
        
        /* Unified Split-Panel Layout Structure */
        .main-wrapper-layout {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: row;
        }
        .dashboard-content-area {
            padding-top: 76px; /* Offset fixed nav bar cleanly */
            flex-grow: 1;
            width: calc(100% - 240px);
            display: flex;
            flex-direction: column;
        }
        .workspace-content-container {
            padding: 40px 24px;
            flex-grow: 1;
        }

        /* Wishlist Grid Cards Styling */
        .wishlist-card {
            background-color: var(--bg-white-card) !important;
            border: 1px solid var(--border-line) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .wishlist-card:hover {
            transform: translateY(-4px);
            border-color: var(--brand-turquoise) !important;
            box-shadow: 0 8px 24px rgba(0, 168, 150, 0.08);
        }
        .custom-heart-btn {
            background: rgba(255, 255, 255, 0.9) !important;
            border: 1px solid var(--border-line) !important;
            backdrop-filter: blur(8px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
        }
        .custom-heart-btn:hover {
            background: #ef4444 !important;
        }
        .custom-heart-btn:hover i {
            color: #ffffff !important;
        }
        .btn-brand-teal {
            background-color: var(--brand-turquoise) !important;
            color: #ffffff !important;
            font-weight: 600;
            border: none;
            transition: all 0.2s ease;
        }
        .btn-brand-teal:hover {
            background-color: #02c39a !important;
            color: #ffffff !important;
        }
        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;  
            overflow: hidden;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar" style="background: rgba(20, 26, 31, 0.95) !important; backdrop-filter: blur(10px);">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/globetrek-adventures/">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/packages">Explore</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/dashboard">Dashboard</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="/globetrek-adventures/login" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-wrapper-layout">
        
        <?php 
        if (file_exists(__DIR__ . '/../partials/sidebar.php')) {
            include __DIR__ . '/../partials/sidebar.php'; 
        }
        ?>
        
        <div class="dashboard-content-area text-start">
            <div class="workspace-content-container">
                
                <div class="mb-5">
                    <h2 class="fw-bold text-primary-teal mb-2" style="letter-spacing: -0.5px;">
                        <i class="fa-solid fa-heart me-2 text-danger"></i>My Saved Adventures
                    </h2>
                    <p class="text-muted mb-0 small">
                        Review, manage, or instantly confirm your curated tour package selections before seasonal rates change.
                    </p>
                </div>

                <?php if (empty($savedPackages)): ?>
                    <div class="text-center py-5 my-5 border border-dashed rounded-4 bg-white" style="border-color: var(--border-line) !important;">
                        <i class="fa-regular fa-heart fa-3x mb-3 opacity-25 text-primary-teal"></i>
                        <h4 class="fw-bold text-dark mb-2">Your Wishlist is Empty</h4>
                        <p class="small text-muted mb-4">
                            Explore our premium tour packages to save your next dream destination grid here.
                        </p>
                        <a href="/globetrek-adventures/packages" class="btn btn-sm btn-brand-teal rounded-pill px-4 py-2">Browse Packages</a>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($savedPackages as $pkg): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 wishlist-card rounded-4 overflow-hidden position-relative p-2">
                                    
                                    <button class="btn wishlist-btn active custom-heart-btn position-absolute top-0 end-0 m-3 rounded-circle d-flex align-items-center justify-content-center" 
                                            data-package-id="<?=$pkg['package_id']?>" style="width:38px; height:38px; z-index:10;">
                                        <i class="fa-solid fa-heart text-danger fs-6"></i>
                                    </button>

                                    <div class="card-body p-4 text-start d-flex flex-column h-100">
                                        <div>
                                            <span class="badge mb-3 px-3 py-2 rounded-pill font-monospace small" style="background: rgba(0, 168, 150, 0.08); color: var(--brand-turquoise);">
                                                <?=htmlspecialchars($pkg['category_name'] ?? 'Adventure')?>
                                            </span>
                                            
                                            <h4 class="fw-bold text-dark mb-2" style="line-height: 1.3; font-size: 1.25rem;">
                                                <?=htmlspecialchars($pkg['title'])?>
                                            </h4>
                                            
                                            <p class="small mb-3 text-primary-teal">
                                                <i class="fa-solid fa-location-dot me-1.5"></i><?=htmlspecialchars($pkg['destination_name'])?>, <?=htmlspecialchars($pkg['destination_country'])?>
                                            </p>
                                            
                                            <p class="small line-clamp-3 mb-4 text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                                                <?=htmlspecialchars($pkg['description'])?>
                                            </p>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-auto" style="border-color: var(--border-line) !important;">
                                            <div>
                                                <small class="d-block font-monospace text-uppercase text-muted mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                                                    <i class="fa-regular fa-clock me-1"></i><?=$pkg['duration_days']?> Days Escape
                                                </small>
                                                <span class="fs-4 fw-bold text-dark font-monospace">$<?=number_format((float)$pkg['price'], 2)?></span>
                                            </div>
                                            <a href="/globetrek-adventures/package?id=<?=$pkg['package_id']?>" class="btn btn-sm btn-brand-teal rounded-pill px-3 py-2 text-white fw-bold">
                                                Secure Journey <i class="fa-solid fa-arrow-right-long ms-1"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>