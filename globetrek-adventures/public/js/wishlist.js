document.addEventListener('DOMContentLoaded', function() {
    // 1. Update Badge on Page Load
    updateWishlistBadge();

    // 2. Bind click events to floating heart buttons
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.wishlist-btn');
        if (!btn) return;

        e.preventDefault();
        const packageId = btn.getAttribute('data-package-id');
        const icon = btn.querySelector('i');
        const isAdding = icon.classList.contains('fa-regular');

        // 🟢 FIXED: Routes exclusively to our central router endpoint path
        const controllerPath = '/globetrek-adventures/wishlist/action';
        const action = isAdding ? 'add' : 'remove';

        fetch(controllerPath, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ 
                action: action,
                package_id: packageId 
            })
        })
        .then(res => {
            if (res.status === 401) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Login Required',
                    text: 'You must be logged in to save tour packages to your wishlist.',
                    showCancelButton: true,
                    confirmButtonText: 'Log In Now',
                    confirmButtonColor: '#008B8B',
                    cancelButtonColor: '#adb5bd'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = getLoginRedirectPath();
                    }
                });
                throw new Error("Unauthorized");
            }
            return res.json();
        })
        .then(data => {
            if (data && data.success) {
                if (isAdding) {
                    icon.classList.remove('fa-regular', 'fa-heart');
                    icon.classList.add('fa-solid', 'fa-heart', 'text-danger');
                    btn.classList.add('active');
                } else {
                    icon.classList.remove('fa-solid', 'fa-heart', 'text-danger');
                    icon.classList.add('fa-regular', 'fa-heart');
                    btn.classList.remove('active');
                }

                // Show dynamic SweetAlert toast
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
                Toast.fire({
                    icon: 'success',
                    title: data.message
                });

                // Update navbar wishlist badge
                updateWishlistBadge();
                
                // If we are on the wishlist page itself, remove the card dynamically
                if (window.location.pathname.includes('/wishlist')) {
                    const cardCol = btn.closest('.wishlist-card-col');
                    if (cardCol) {
                        cardCol.style.transition = 'all 0.4s ease';
                        cardCol.style.opacity = '0';
                        cardCol.style.transform = 'scale(0.8)';
                        setTimeout(() => {
                            cardCol.remove();
                            const remaining = document.querySelectorAll('.wishlist-card-col');
                            if (remaining.length === 0) {
                                window.location.reload();
                            }
                        }, 400);
                    }
                }
            }
        })
        .catch(err => {
            if (err.message !== "Unauthorized") {
                console.error("Wishlist operation error:", err);
            }
        });
    });

    function getLoginRedirectPath() {
        return '/globetrek-adventures/login';
    }

    function updateWishlistBadge() {
        const badge = document.getElementById('wishlist-badge');
        if (!badge) return;

        // 🟢 FIXED: Points count requests directly to the main router file path interceptor
        const controllerPath = '/globetrek-adventures/wishlist/action';
        fetch(controllerPath, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ action: 'count' })
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.success) {
                badge.textContent = data.count;
                if (data.count > 0) {
                    badge.classList.remove('d-none');
                } else {
                    badge.classList.add('d-none');
                }
            }
        })
        .catch(err => console.error("Error loading wishlist badge count:", err));
    }
});