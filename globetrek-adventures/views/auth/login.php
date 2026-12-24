<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include CSRF validation initialization engine components
require_once __DIR__ . '/../../helpers/CSRF.php';
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Log in to your GlobeTrek account to access your customized AI travel itineraries and bookings.">
    <title>Login | GlobeTrek Adventures</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
</head>
<body class="bg-light">

    <main class="auth-split-container">
        <div class="card auth-card border-0 shadow-lg overflow-hidden rounded-4">
            <div class="row g-0">
                <div class="col-lg-5 auth-visual-side d-none d-lg-flex flex-column justify-content-between p-5 text-start">
                    <div class="mb-5">
                        <a href="/globetrek-adventures/" class="text-white d-flex align-items-center text-decoration-none">
                            <i class="fa-solid fa-earth-americas me-2 text-accent-turquoise fs-3"></i>
                            <span class="fw-bold tracking-tight fs-4" style="font-family: var(--font-heading);">GLOBETREK</span>
                        </a>
                    </div>
                    <div class="my-auto">
                        <blockquote class="blockquote text-white mb-4">
                            <p class="fs-4 fw-light" style="line-height: 1.4;">"Travel is the only thing you buy that makes you richer."</p>
                            <footer class="blockquote-footer text-accent-turquoise mt-1" style="color: var(--accent-turquoise) !important;">Anonymous</footer>
                        </blockquote>
                        <p class="text-white-50 small" style="opacity: 0.8; font-size: 0.875rem; line-height: 1.6;">Log back in to view saved itineraries, manage flights and hotels, and continue exploring new horizons curated just for you.</p>
                    </div>
                    <div class="mt-5 text-white-50 small">
                        &copy; <?= date('Y') ?> GlobeTrek Adventures
                    </div>
                </div>
                
                <div class="col-lg-7 auth-form-side p-4 p-sm-5 bg-white text-start">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h2 fw-bold m-0 text-dark" style="font-family: var(--font-heading); font-weight: 800;">Sign In</h1>
                        <a href="/globetrek-adventures/" class="btn btn-sm btn-outline-secondary rounded-pill px-3" aria-label="Go Home">
                            <i class="fa-solid fa-house me-1"></i> Home
                        </a>
                    </div>
                    
                    <p class="text-muted mb-4 fs-6">Welcome back! Please sign in using your registered credentials.</p>
                    
                    <form id="login-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">

                        <div class="form-floating mb-3">
                            <input type="email" class="form-control bg-light text-dark" id="login-email" name="email" placeholder="name@example.com" required>
                            <label for="login-email" class="text-secondary"><i class="fa-solid fa-envelope me-2 text-primary-teal"></i>Email address</label>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        
                        <div class="form-floating mb-4">
                            <input type="password" class="form-control bg-light text-dark" id="login-password" name="password" placeholder="Password" required>
                            <label for="login-password" class="text-secondary"><i class="fa-solid fa-lock me-2 text-primary-teal"></i>Password</label>
                            <div class="invalid-feedback">Please enter your password.</div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="login-remember">
                                <label class="form-check-label text-muted small" for="login-remember">
                                    Remember me
                                </label>
                            </div>
                            <a href="#" class="text-primary-teal small text-decoration-none fw-semibold">Forgot Password?</a>
                        </div>
                        
                        <button type="submit" class="btn-premium-primary w-100 py-3 mb-4 rounded-pill font-heading fw-bold shadow-sm border-0">
                            <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In
                        </button>
                        
                        <div class="text-center">
                            <p class="text-muted small mb-0">Don't have an account yet? 
                                <a href="/globetrek-adventures/register" class="text-primary-teal fw-bold text-decoration-none ms-1">Create Account</a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script src="/globetrek-adventures/public/js/auth.js"></script>
</body>
</html>