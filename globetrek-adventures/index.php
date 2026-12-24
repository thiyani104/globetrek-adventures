<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Initialize session variables if not set
$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : '';

// 🟢 FIXED: Safe conversion handling to check for active Admin role parameters securely
$user_role_id = isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : 0;
$is_admin = ($is_logged_in && $user_role_id === 1); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Embark on personalized journeys with GlobeTrek Adventures. Design your dream getaway with our AI-powered trip planner that optimizes budget, duration, and destinations.">
    <title>GlobeTrek Adventures | AI-Powered Personalized Trip Planner</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="public/css/main.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg fixed-top glass-nav" id="main-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/globetrek-adventures/">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" href="/globetrek-adventures/">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/globetrek-adventures/packages">Explore</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/globetrek-adventures/hotels">Hotels</a>
                    </li>
                    <?php if ($is_admin): ?>
                        <li class="nav-item">
                            <a class="nav-link text-warning fw-semibold" href="/globetrek-adventures/staff/manage"><i class="fa-solid fa-user-shield me-1"></i>Staff Desk</a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="#planner-section">AI Planner</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About Us</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($is_logged_in): ?>
                        <span class="me-2 text-muted">Welcome, <strong class="text-dark"><?= htmlspecialchars($username) ?></strong></span>
                        <a href="/globetrek-adventures/wishlist" class="btn btn-sm btn-outline-info rounded-pill px-3 me-1" style="color: var(--primary-teal); border-color: var(--primary-teal);">
                            <i class="fa-solid fa-heart text-danger me-1"></i>Wishlist 
                            <span class="badge bg-danger rounded-pill d-none" id="wishlist-badge">0</span>
                        </a>
                        <a href="/globetrek-adventures/dashboard" class="btn-premium-primary">Dashboard</a>
                        <a href="/globetrek-adventures/login" class="btn-premium-outline">Logout</a>
                    <?php else: ?>
                        <a href="/globetrek-adventures/login" class="btn-premium-outline">Login</a>
                        <a href="/globetrek-adventures/register" class="btn-premium-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <header class="hero-mesh" id="home">
        <div class="container">
            <div class="row align-items-center gy-5">
                <div class="col-lg-6">
                    <span class="badge badge-custom px-3 py-2 rounded-pill mb-3">AI-POWERED TRAVEL PLATFORM</span>
                    <h1 class="display-4 fw-extrabold mb-4" style="line-height: 1.15; font-family: var(--font-heading);">
                        Your Next Adventure,<br>
                        <span class="text-gradient-teal-turquoise"></span>
                    </h1>
                    <p class="lead mb-4 text-light" style="opacity: 0.9;">
                        Say goodbye to generic itineraries. Customize your path with our smart AI generator which orchestrates dates, budget constraints, and preferences to build your ultimate journey plan.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="#planner-section" class="btn-premium-primary btn-lg"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Try Planner Now</a>
                        <a href="/globetrek-adventures/packages" class="btn btn-outline-light rounded-pill px-4 py-2" style="font-family: var(--font-heading); font-weight:600;">Explore Hotspots</a>
                    </div>
                </div>
                <div class="col-lg-6 col-xl-5 offset-xl-1" id="planner-section">
                    <div class="glass-card p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="d-inline-flex align-items-circle justify-content-center bg-gradient-teal-turquoise text-white rounded-circle p-3 mb-3" style="width: 60px; height: 60px;">
                                <i class="fa-solid fa-compass fa-2x"></i>
                            </div>
                            <h3 class="fw-bold h4">Insta-Itinerary Planner</h3>
                            <p class="text-muted small">Enter your parameters to get custom AI schedules in seconds.</p>
                        </div>
                        <form id="ai-planner-form">
                            <div class="mb-3">
                                <label for="input-destination" class="form-label fw-semibold text-dark">Where do you want to go?</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-location-dot text-primary-teal"></i></span>
                                    <input type="text" class="form-control bg-light border-start-0 ps-0" id="input-destination" name="destination" placeholder="e.g. Kyoto, Ella, Galle Fort" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="select-duration" class="form-label fw-semibold text-dark">Trip Duration</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-calendar-day text-primary-teal"></i></span>
                                    <select class="form-select bg-light border-start-0 ps-0" id="select-duration" name="duration" required>
                                        <option value="" disabled selected>Select days...</option>
                                        <option value="3">3 Days (Weekend Getaway)</option>
                                        <option value="5">5 Days (Mid-week Escapade)</option>
                                        <option value="7">7 Days (Weeklong Classic)</option>
                                        <option value="10">10 Days (Extended Explorer)</option>
                                        <option value="14">14 Days (Grand Journey)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="select-budget" class="form-label fw-semibold text-dark">Budget Tier</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-wallet text-primary-teal"></i></span>
                                    <select class="form-select bg-light border-start-0 ps-0" id="select-budget" name="budget" required>
                                        <option value="" disabled selected>Select budget...</option>
                                        <option value="economy">Economy (Backpacker / Cozy)</option>
                                        <option value="mid-range">Mid-Range (Comfortable / Standard)</option>
                                        <option value="luxury">Luxury (First-Class / Premium)</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn-premium-primary w-100 py-3" id="btn-generate">
                                <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Generate Itinerary
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <section class="py-5" id="about">
        <div class="container py-4">
            <div class="text-center max-width-600 mx-auto mb-5">
                <span class="text-primary-teal fw-bold text-uppercase tracking-wider">Features</span>
                <h2 class="display-6 fw-bold mt-2">Revolutionizing Travel Planning</h2>
                <p class="text-muted">Explore how our platform integrates modern intelligence with user convenience to redefine holiday designs.</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 hover-card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                        <div style="height: 180px; overflow: hidden;">
                            <img src="public/images/feature_optimization.jpg" class="w-100 h-100" alt="Smart Optimizations" style="object-fit: cover;">
                        </div>
                        <div class="card-body p-4">
                            <h3 class="h5 fw-bold mb-2">Smart Optimizations</h3>
                            <p class="text-muted small mb-0">We analyze transportation, local operational hours, and geo-locations to create optimized pathways with minimal downtime.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 hover-card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                        <div style="height: 180px; overflow: hidden;">
                            <img src="public/images/feature_recommendation.jpg" class="w-100 h-100" alt="Tailored Recommendations" style="object-fit: cover;">
                        </div>
                        <div class="card-body p-4">
                            <h3 class="h5 fw-bold mb-2">Tailored Recommendations</h3>
                            <p class="text-muted small mb-0">Your preference matters. Whether you love museum tours, food clicks, or deep hiking, our AI matches activities to your taste buds.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 hover-card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                        <div style="height: 180px; overflow: hidden;">
                            <img src="public/images/feature_booking.jpg" class="w-100 h-100" alt="Seamless Bookings" style="object-fit: cover;">
                        </div>
                        <div class="card-body p-4">
                            <h3 class="h5 fw-bold mb-2">Seamless Bookings</h3>
                            <p class="text-muted small mb-0">Once you lock in your customized travel schedule, confirm all local accommodations and activities with one-click packages.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 bg-light" id="destinations">
        <div class="container py-4">
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-5">
                <div>
                    <span class="text-primary-teal fw-bold text-uppercase tracking-wider">Inspirations</span>
                    <h2 class="display-6 fw-bold mt-2">Trending Journeys</h2>
                </div>
                <a href="/globetrek-adventures/packages" class="btn-premium-outline">View All Destinations</a>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="card hover-card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                        <div style="height: 220px; overflow: hidden;">
                            <img src="public/images/destination_11.jpg" class="w-100 h-100" alt="Galle Fort" style="object-fit: cover;">
                        </div>
                        <div class="card-body p-4">
                            <span class="badge badge-custom mb-2">Sri Lanka</span>
                            <h3 class="h5 card-title fw-bold">Galle Fort Heritage</h3>
                            <p class="card-text text-muted small">Wander through the iconic living UNESCO World Heritage site, walking colonial ramparts, and beautiful seaside pathways.</p>
                            <a href="/globetrek-adventures/package?package_id=11&slots=1" class="btn btn-link text-primary-teal fw-bold p-0 text-decoration-none small">
                                Plan this Trip <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card hover-card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                        <div style="height: 220px; overflow: hidden;">
                            <img src="public/images/destination_20.jpg" class="w-100 h-100" alt="Nine Arch Ella" style="object-fit: cover;">
                        </div>
                        <div class="card-body p-4">
                            <span class="badge badge-custom mb-2">Sri Lanka</span>
                            <h3 class="h5 card-title fw-bold">Scenic Nine Arch & Ella</h3>
                            <p class="card-text text-muted small">Wander through misty tea gardens, climb lush mountain gaps, and watch iconic trains pass over the historic bridge arches.</p>
                            <a href="/globetrek-adventures/package?package_id=20&slots=1" class="btn btn-link text-primary-teal fw-bold p-0 text-decoration-none small">
                                Plan this Trip <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="card hover-card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                        <div style="height: 220px; overflow: hidden;">
                            <img src="public/images/destination_23.jpg" class="w-100 h-100" alt="Yala National Park" style="object-fit: cover;">
                        </div>
                        <div class="card-body p-4">
                            <span class="badge badge-custom mb-2">Sri Lanka</span>
                            <h3 class="h5 card-title fw-bold">Yala Wildlife Safari</h3>
                            <p class="card-text text-muted small">Embark on a thrilling 4x4 deep-jungle track safari to spot rare endemic Sri Lankan leopards, elephants, and avian wildlife.</p>
                            <a href="/globetrek-adventures/package?package_id=23&slots=1" class="btn btn-link text-primary-teal fw-bold p-0 text-decoration-none small">
                                Plan this Trip <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer-dark">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-4">
                    <a class="navbar-brand d-flex align-items-center mb-3 text-white" href="/globetrek-adventures/">
                        <i class="fa-solid fa-earth-americas me-2 text-accent-turquoise fs-4"></i>
                        <span class="fw-bold tracking-tight" style="font-family: var(--font-heading);">GLOBETREK</span>
                    </a>
                    <p class="small text-muted mb-4">GlobeTrek Adventures designs customized, modern, intelligent travel systems that eliminate planning fatigue and emphasize exploration comfort.</p>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-white btn btn-sm btn-outline-secondary rounded-circle" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="text-white btn btn-sm btn-outline-secondary rounded-circle" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
                        <a href="#" class="text-white btn btn-sm btn-outline-secondary rounded-circle" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                    </div>
                </div>
                <div class="col-6 col-lg-2 offset-lg-2">
                    <h4 class="h6 fw-bold text-white mb-3 text-uppercase" style="font-family: var(--font-heading);">Platform</h4>
                    <ul class="list-unstyled d-flex flex-column gap-2 small">
                        <li><a href="#home" class="footer-link">Home</a></li>
                        <li><a href="/globetrek-adventures/packages" class="footer-link">Explore</a></li>
                        <li><a href="/globetrek-adventures/hotels" class="footer-link">Hotels</a></li>
                        <li><a href="#planner-section" class="footer-link">AI Planner</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h4 class="h6 fw-bold text-white mb-3 text-uppercase" style="font-family: var(--font-heading);">Legal</h4>
                    <ul class="list-unstyled d-flex flex-column gap-2 small">
                        <li><a href="#" class="footer-link">Terms of Service</a></li>
                        <li><a href="#" class="footer-link">Privacy Policy</a></li>
                        <li><a href="#" class="footer-link">Cookie Preferences</a></li>
                    </ul>
                </div>
                <div class="col-lg-2">
                    <h4 class="h6 fw-bold text-white mb-3 text-uppercase" style="font-family: var(--font-heading);">Contact</h4>
                    <p class="small text-muted mb-0">GlobeTrek HQ</p>
                    <p class="small text-muted mb-0">info@globetrek-adventures.com</p>
                    <p class="small text-muted">+1 (800) 555-TREK</p>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <div class="text-center small text-muted">
                <p class="mb-0">&copy; <?= date('Y') ?> GlobeTrek Adventures Inc. All rights reserved. Created with Bootstrap 5 and modern UI aesthetics.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('main-navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        function prefillPlanner(dest, duration, budget) {
            document.getElementById('input-destination').value = dest;
            document.getElementById('select-duration').value = duration;
            document.getElementById('select-budget').value = budget;
            document.getElementById('planner-section').scrollIntoView({ behavior: 'smooth' });
            
            const plannerCard = document.querySelector('#planner-section .glass-card');
            plannerCard.style.boxShadow = '0 0 25px rgba(64, 224, 208, 0.6)';
            setTimeout(() => {
                plannerCard.style.boxShadow = '';
            }, 1500);
        }

        document.getElementById('ai-planner-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const dest = document.getElementById('input-destination').value;
            const duration = document.getElementById('select-duration').value;
            const budget = document.getElementById('select-budget').value;
            
            Swal.fire({
                title: 'Drafting your itinerary...',
                html: `Consulting GlobeTrek AI for a <strong>${duration}-day</strong>, <strong>${budget}</strong> budget getaway to <strong>${dest}</strong>.`,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Itinerary Ready!',
                    text: `Your premium AI itinerary for ${dest} has been computed successfully. Please confirm your traveler details and security checkout layers.`,
                    showCancelButton: true,
                    confirmButtonText: 'Book Dynamic Package Now',
                    cancelButtonText: 'Plan Another',
                    confirmButtonColor: '#008B8B',
                    cancelButtonColor: '#adb5bd'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '/globetrek-adventures/package?package_id=20&slots=1';
                    }
                });
            }, 2000);
        });
    </script>
    <script src="public/js/wishlist.js"></script>
</body>
</html>