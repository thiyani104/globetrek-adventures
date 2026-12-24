document.addEventListener('DOMContentLoaded', function() {
    // Select forms
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');

    // Handle Login Form Submission
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Client side validation check
            if (!loginForm.checkValidity()) {
                e.stopPropagation();
                loginForm.classList.add('was-validated');
                return;
            }

            const email = document.getElementById('login-email').value;
            const password = document.getElementById('login-password').value;
            const csrfTokenElement = document.querySelector('input[name="csrf_token"]');

            // Trigger SweetAlert Loading
            Swal.fire({
                title: 'Signing in...',
                text: 'Please wait while we verify your credentials.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // 🟢 FIXED: Route explicitly via the central rewrite endpoint mapping
            fetch('/globetrek-adventures/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    action: 'login',
                    email: email,
                    password: password,
                    csrf_token: csrfTokenElement ? csrfTokenElement.value : ''
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP status ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Welcome Back!',
                        text: data.message || 'Login successful. Redirecting to dashboard...',
                        timer: 1800,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = data.redirect || '/globetrek-adventures/dashboard';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Authentication Failed',
                        text: (data && data.message) ? data.message : 'Invalid credentials. Please verify and try again.',
                        confirmButtonColor: '#008B8B'
                    });
                }
            })
            .catch(error => {
                console.error('Error during login:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to reach the server. Please check your connection and try again.',
                    confirmButtonColor: '#008B8B'
                });
            });
        });
    }

    // Handle Register Form Submission
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const password = document.getElementById('register-password');
            const confirmPassword = document.getElementById('register-confirm-password');

            let isValid = true;
            confirmPassword.setCustomValidity('');

            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
                isValid = false;
            }

            if (!registerForm.checkValidity() || !isValid) {
                e.stopPropagation();
                registerForm.classList.add('was-validated');
                return;
            }

            const username = document.getElementById('register-username').value;
            const email = document.getElementById('register-email').value;
            const csrfTokenElement = document.querySelector('input[name="csrf_token"]');

            // Trigger SweetAlert Loading
            Swal.fire({
                title: 'Creating Account...',
                text: 'Registering your profile with GlobeTrek Adventures.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // 🟢 FIXED: Route explicitly via the central rewrite endpoint mapping
            fetch('/globetrek-adventures/register', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    action: 'register',
                    username: username,
                    email: email,
                    password: password.value,
                    csrf_token: csrfTokenElement ? csrfTokenElement.value : ''
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP status ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Registration Successful!',
                        text: data.message || 'Your account has been created. Redirecting to sign in page...',
                        timer: 1800,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = 'login';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Registration Failed',
                        text: (data && data.message) ? data.message : 'Username or email already exists.',
                        confirmButtonColor: '#008B8B'
                    });
                }
            })
            .catch(error => {
                console.error('Error during registration:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to reach the server. Please check your connection parameters.',
                    confirmButtonColor: '#008B8B'
                });
            });
        });
    }
});