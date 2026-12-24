<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include CSRF validation initialization engine components safely
require_once __DIR__ . '/../../helpers/CSRF.php';
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Join GlobeTrek Adventures. Sign up for a free account to generate, save, and modify customized AI itineraries.">
    <title>Register | GlobeTrek Adventures</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">

    <style>
        :root {
            --brand-teal: #00a896;
            --brand-dark: #1a202c;
        }
        body {
            background-color: #f4f7f6;
            font-family: 'Inter', sans-serif;
        }
        .auth-split-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .auth-card {
            border: none;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            max-width: 1050px;
            width: 100%;
            background: #ffffff;
        }
        .auth-visual-side {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            padding: 3rem;
            color: #ffffff;
        }
        .text-accent-turquoise {
            color: var(--brand-teal) !important;
        }
        .form-control:focus {
            border-color: var(--brand-teal);
            box-shadow: 0 0 0 0.25rem rgba(0, 168, 150, 0.15);
        }
        .btn-brand-primary {
            background-color: var(--brand-dark);
            color: #ffffff;
            border: none;
            transition: all 0.2s ease-in-out;
        }
        .btn-brand-primary:hover {
            background-color: var(--brand-teal);
            color: #ffffff;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

    <main class="auth-split-container">
        <div class="card auth-card">
            <div class="row g-0">
                <div class="col-lg-5 auth-visual-side d-none d-lg-block">
                    <div class="d-flex flex-column justify-content-between h-100 py-4">
                        <div>
                            <a href="../../index.php" class="text-white d-flex align-items-center text-decoration-none">
                                <i class="fa-solid fa-earth-americas me-2 text-accent-turquoise fs-3"></i>
                                <span class="fw-bold tracking-tight fs-4" style="font-family: 'Outfit', sans-serif;">GLOBETREK</span>
                            </a>
                        </div>
                        
                        <div class="my-auto">
                            <blockquote class="blockquote text-white mb-4">
                                <p class="fs-3 fw-normal" style="font-family: 'Outfit', sans-serif; line-height: 1.4;">"To travel is to live."</p>
                                <footer class="blockquote-footer text-accent-turquoise mt-1">Hans Christian Andersen</footer>
                            </blockquote>
                            <p class="text-light fs-6 lh-base mb-0" style="opacity: 0.85;">
                                Create your GlobeTrek membership. Get lifetime access to custom schedules, tailored booking options, and a unified travel dashboard.
                            </p>
                        </div>
                        
                        <div class="text-white-50 small pt-3">
                            &copy; 2026 GlobeTrek Adventures Inc.
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-7 auth-form-side p-4 p-md-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h2 fw-bold m-0" style="font-family: 'Outfit', sans-serif;">Create Account</h1>
                        <a href="../../index.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3" aria-label="Go Home">
                            <i class="fa-solid fa-house me-1"></i> Home
                        </a>
                    </div>
                    
                    <p class="text-muted mb-4 small">Sign up today and unlock customized itineraries tailored specifically to your needs.</p>
                    
                    <form id="register-form" action="register_process.php" method="POST" novalidate>
                        <input type="hidden" name="action" value="register">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                        
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control rounded-3" id="register-username" name="username" placeholder="johndoe" required minlength="3">
                            <label for="register-username"><i class="fa-solid fa-user me-2 text-accent-turquoise"></i>Username</label>
                            <div class="invalid-feedback">Please choose a username (at least 3 characters).</div>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="email" class="form-control rounded-3" id="register-email" name="email" placeholder="name@example.com" required>
                            <label for="register-email"><i class="fa-solid fa-envelope me-2 text-accent-turquoise"></i>Email address</label>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control rounded-3" id="register-password" name="password" placeholder="Password" required minlength="6">
                            <label for="register-password"><i class="fa-solid fa-lock me-2 text-accent-turquoise"></i>Password</label>
                            <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                        </div>

                        <div class="form-floating mb-4">
                            <input type="password" class="form-control rounded-3" id="register-confirm-password" name="confirm_password" placeholder="Confirm Password" required>
                            <label for="register-confirm-password"><i class="fa-solid fa-shield me-2 text-accent-turquoise"></i>Confirm Password</label>
                            <div class="invalid-feedback">Please confirm your password.</div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="register-terms" required>
                                <label class="form-check-label text-muted small" for="register-terms">
                                    I agree to the <a href="#" class="text-accent-turquoise text-decoration-none fw-medium">Terms of Service</a> & <a href="#" class="text-accent-turquoise text-decoration-none fw-medium">Privacy Policy</a>
                                </label>
                                <div class="invalid-feedback text-danger" style="font-size: 0.75rem;">You must agree before registering.</div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-brand-primary w-100 py-3 rounded-3 mb-4 fw-semibold shadow-sm" id="btn-register-submit">
                            <i class="fa-solid fa-user-plus me-2"></i>Sign Up
                        </button>
                        
                        <div class="text-center">
                            <p class="text-muted small mb-0">Already have an account? 
                                <a href="login.php" class="text-accent-turquoise fw-bold text-decoration-none">Sign In instead</a>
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