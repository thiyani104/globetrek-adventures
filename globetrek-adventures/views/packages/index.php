<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../controllers/PackageController.php';

$is_logged_in = isset($_SESSION['user_id']);
// 🟢 FIXED syntax error: Added missing semicolon at end of statement
$username = $is_logged_in ? $_SESSION['username'] : '';

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Wishlist.php';
$wishlistModel = null;
if ($is_logged_in) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if ($db) {
            $wishlistModel = new Wishlist($db);
        }
    } catch (Exception $e) {
        error_log("Wishlist DB connection error: " . $e->getMessage());
    }
}

// Translate controller variables safely into the pagination and filter arrays expected by this view template
if (!isset($pagination)) {
    $pagination = [
        'total_items'  => $total ?? count($packages ?? []),
        'current_page' => $page ?? 1,
        'total_pages'  => $totalPages ?? 1
    ];
}

if (!isset($filters)) {
    $filters = [
        'search'         => $_GET['search'] ?? '',
        'destination_id' => $_GET['destination_id'] ?? '',
        'category_id'    => $_GET['category_id'] ?? '',
        'min_price'      => $_GET['min_price'] ?? null,
        'max_price'      => $_GET['max_price'] ?? null,
    ];
}

/**
 * Build a query URL retaining active filters while shifting the page offset.
 */
function buildPageUrl(array $filters, int $page): string {
    $params = [];
    foreach ($filters as $key => $val) {
        if ($val !== null && $val !== '') {
            $params[$key] = $val;
        }
    }
    $params['page'] = $page;
    return '/globetrek-adventures/packages?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore GlobeTrek Adventures tour packages. Filter by destination, category, and price to find your dream vacation.">
    <title>Browse Tour Packages | GlobeTrek Adventures</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    
    <style>
        .filter-section {
            background-color: var(--mint-ice);
            border-radius: 16px;
            border: 1px solid rgba(64, 224, 208, 0.2);
        }
        .page-header-banner {
            background: linear-gradient(135deg, var(--neutral-obsidian) 0%, var(--primary-teal) 100%);
            color: var(--white);
            padding: 100px 0 40px 0;
            margin-bottom: 40px;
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
                        <a class="nav-link active text-gradient-teal-turquoise" href="/globetrek-adventures/packages">Explore</a>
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
                        <span class="me-2 text-white small">Welcome, <strong class="text-white"><?= htmlspecialchars($username) ?></strong></span>
                        <a href="/globetrek-adventures/wishlist" class="btn btn-sm btn-outline-info rounded-pill px-3 me-1" style="color: var(--accent-turquoise); border-color: var(--accent-turquoise);">
                            <i class="fa-solid fa-heart text-danger me-1"></i>Wishlist 
                            <span class="badge bg-danger rounded-pill d-none" id="wishlist-badge">0</span>
                        </a>
                        <a href="/globetrek-adventures/login" class="btn btn-sm btn-outline-light rounded-pill px-3">Logout</a>
                    <?php else: ?>
                        <a href="/globetrek-adventures/login" class="btn btn-sm btn-outline-light rounded-pill px-3">Login</a>
                        <a href="/globetrek-adventures/register" class="btn btn-sm btn-info rounded-pill px-3" style="background-color: var(--accent-turquoise); border:none; color: var(--neutral-obsidian);">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <header class="page-header-banner">
        <div class="container text-center text-md-start py-3">
            <h1 class="display-5 fw-extrabold" style="font-family: var(--font-heading);">Explore Packages</h1>
            <p class="lead mb-0 text-white-50">Discover handpicked destinations, historical trails, and personalized itineraries.</p>
        </div>
    </header>

    <main class="container mb-5">
        <div class="row g-4">
            
            <aside class="col-lg-4 col-xl-3">
                <div class="filter-section p-4 shadow-sm sticky-top" style="top: 100px; z-index: 10;">
                    <h2 class="h5 fw-bold mb-4" style="font-family: var(--font-heading);"><i class="fa-solid fa-sliders me-2 text-primary-teal"></i>Filter Tours</h2>
                    
                    <form action="/globetrek-adventures/packages" method="GET">
                        <div class="mb-3">
                            <label for="search" class="form-label fw-semibold small">Keyword Search</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                <input type="text" class="form-control border-start-0 ps-0 text-dark bg-white" id="search" name="search" value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="Search packages...">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="destination_id" class="form-label fw-semibold small">Destination</label>
                            <select class="form-select" id="destination_id" name="destination_id">
                                <option value="">All Destinations</option>
                                <?php if (!empty($destinations) && is_array($destinations)): ?>
                                    <?php foreach ($destinations as $dest): ?>
                                        <option value="<?= $dest['id'] ?>" <?= (isset($filters['destination_id']) && (int)$filters['destination_id'] === (int)$dest['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($dest['name']) ?>, <?= htmlspecialchars($dest['country']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="category_id" class="form-label fw-semibold small">Package Category</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">All Categories</option>
                                <?php if (!empty($categories) && is_array($categories)): ?>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= (isset($filters['category_id']) && (int)$filters['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Price Range ($)</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="number" class="form-control" name="min_price" value="<?= (isset($filters['min_price']) && $filters['min_price'] !== null) ? $filters['min_price'] : '' ?>" placeholder="Min" min="0">
                                </div>
                                <div class="col-6">
                                    <input type="number" class="form-control" name="max_price" value="<?= (isset($filters['max_price']) && $filters['max_price'] !== null) ? $filters['max_price'] : '' ?>" placeholder="Max" min="0">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn-premium-primary w-100 mb-2 py-2.5">
                            <i class="fa-solid fa-filter me-2"></i>Apply Filters
                        </button>
                        <a href="/globetrek-adventures/packages" class="btn btn-outline-secondary w-100 rounded-pill py-2.5 small fw-semibold">
                            <i class="fa-solid fa-rotate-left me-2"></i>Reset
                        </a>
                    </form>
                </div>
            </aside>

            <section class="col-lg-8 col-xl-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <p class="text-muted mb-0">Found <strong><?= $pagination['total_items'] ?></strong> active packages</p>
                    <div class="small text-muted">Page <?= $pagination['current_page'] ?> of <?= $pagination['total_pages'] ?></div>
                </div>

                <?php if (empty($packages)): ?>
                    <div class="card p-5 text-center shadow-sm border-0 rounded-4 bg-white">
                        <div class="text-muted mb-3"><i class="fa-regular fa-folder-open fa-3x"></i></div>
                        <h3 class="h5 fw-bold text-dark">No Tours Match Your Criteria</h3>
                        <p class="text-muted small">Try adjusting your filters, resetting the sliders, or typing a different keyword search.</p>
                        <a href="/globetrek-adventures/packages" class="btn-premium-primary mx-auto mt-2"><i class="fa-solid fa-rotate-left me-2"></i>View All Packages</a>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($packages as $pkg): 
                            $isWishlisted = false;
                            if ($is_logged_in && $wishlistModel) {
                                $isWishlisted = $wishlistModel->isWishlisted($_SESSION['user_id'], $pkg['id']);
                            }
                            
                            $country  = $pkg['destination_country'] ?? $pkg['country'] ?? 'Global';
                            $catName  = $pkg['category_name']       ?? $pkg['category'] ?? 'Tour';
                            $destName = $pkg['destination_name']    ?? $pkg['destination'] ?? '';
                            $pkgPrice = $pkg['price']               ?? $pkg['price_per_person'] ?? 0.00;
                        ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="card hover-card h-100 d-flex flex-column position-relative border-0 bg-white shadow-sm rounded-4 overflow-hidden">
                                    <button class="wishlist-heart-overlay wishlist-btn border-0 rounded-circle bg-white p-0 shadow-sm d-flex align-items-center justify-content-center <?= $isWishlisted ? 'active' : '' ?>" 
                                            data-package-id="<?= $pkg['id'] ?>" 
                                            style="position: absolute; top: 15px; right: 15px; width: 36px; height: 36px; z-index: 5;" 
                                            title="<?= $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                                        <i class="<?= $isWishlisted ? 'fa-solid fa-heart text-danger' : 'fa-regular fa-heart text-muted' ?>"></i>
                                    </button>
                                    
                                    <div class="position-relative" style="height: 200px; overflow: hidden; background-color: #e9ecef;">
                                        <?php 
                                            $imageFilename = "destination_" . $pkg['destination_id'] . ".jpg";
                                            $localPath = __DIR__ . '/../../public/images/' . $imageFilename;
                                            
                                            if (file_exists($localPath)) {
                                                $srcUrl = "/globetrek-adventures/public/images/" . $imageFilename;
                                            } else {
                                                $srcUrl = "https://images.unsplash.com/photo-1546708973-b339540b5162?auto=format&fit=crop&w=600&q=80";
                                            }
                                        ?>
                                        <img src="<?= $srcUrl ?>" class="w-100 h-100" alt="<?= htmlspecialchars($pkg['title']) ?>" style="object-fit: cover;">
                                    </div>
                                    
                                    <div class="card-body p-4 d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-light text-dark px-2 py-1 rounded-pill small"><?= htmlspecialchars((string)$country) ?></span>
                                            <span class="text-muted small fw-semibold"><?= htmlspecialchars((string)$catName) ?></span>
                                        </div>
                                        
                                        <h3 class="h5 card-title fw-bold mb-3 text-dark" style="font-family: var(--font-heading);"><?= htmlspecialchars($pkg['title']) ?></h3>
                                        <p class="card-text text-muted small mb-4 flex-grow-1">
                                            <?= htmlspecialchars(mb_strimwidth($pkg['description'] ?? '', 0, 120, '...')) ?>
                                        </p>
                                        
                                        <div class="d-flex justify-content-between border-top pt-3 mb-4 text-muted small">
                                            <span><i class="fa-solid fa-clock text-primary-teal me-1"></i><?= $pkg['duration_days'] ?> Days</span>
                                            <span><i class="fa-solid fa-earth-asia text-primary-teal me-1"></i><?= htmlspecialchars((string)$destName) ?></span>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between mt-auto border-top pt-3">
                                            <div>
                                                <span class="text-muted small d-block">From</span>
                                                <span class="fs-4 fw-extrabold text-primary-teal" style="font-family: var(--font-heading); font-weight:800;">$<?= number_format((float)$pkgPrice, 2) ?></span>
                                            </div>
                                            <a href="/globetrek-adventures/package?package_id=<?= (int)$pkg['id'] ?>&slots=1" class="btn-premium-primary px-3 py-2 btn-sm">
                                                Book Now <i class="fa-solid fa-arrow-right ms-1"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($pagination['total_pages'] > 1): ?>
                        <nav class="d-flex justify-content-center mt-5">
                            <ul class="pagination shadow-sm rounded-pill overflow-hidden">
                                <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link px-3 py-2" href="<?= buildPageUrl($filters, $pagination['current_page'] - 1) ?>" aria-label="Previous">
                                        <span aria-hidden="true">&laquo; Previous</span>
                                    </a>
                                </li>

                                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                    <li class="page-item <?= $pagination['current_page'] === $i ? 'active' : '' ?>">
                                        <a class="page-link px-3 py-2" href="<?= buildPageUrl($filters, $i) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                    <a class="page-link px-3 py-2" href="<?= buildPageUrl($filters, $pagination['current_page'] + 1) ?>" aria-label="Next">
                                        <span aria-hidden="true">Next &raquo;</span>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="/globetrek-adventures/public/js/wishlist.js"></script>
</body>
</html>