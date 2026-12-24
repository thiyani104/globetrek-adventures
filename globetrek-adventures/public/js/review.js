document.addEventListener('DOMContentLoaded', function() {
    // Select star rating elements
    const starSelector = document.getElementById('star-selector');
    const selectedRatingInput = document.getElementById('selected-rating');
    const reviewForm = document.getElementById('review-form');

    // ============================================================================
    // 1. INTERACTIVE STAR RATING SELECTION
    // ============================================================================
    if (starSelector && selectedRatingInput) {
        const stars = starSelector.querySelectorAll('i');

        function highlightStars(count) {
            stars.forEach((star, index) => {
                if (index < count) {
                    star.classList.remove('fa-regular', 'text-muted');
                    star.classList.add('fa-solid', 'text-warning');
                } else {
                    star.classList.remove('fa-solid', 'text-warning');
                    star.classList.add('fa-regular', 'text-muted');
                }
            });
        }

        stars.forEach(star => {
            // Mouse hover highlighting
            star.addEventListener('mouseover', function() {
                const val = parseInt(this.getAttribute('data-value'), 10);
                highlightStars(val);
            });

            // Click confirmation
            star.addEventListener('click', function() {
                const val = parseInt(this.getAttribute('data-value'), 10);
                selectedRatingInput.value = val;
                highlightStars(val);
            });
        });

        // Mouse leave resets to confirmed selection value
        starSelector.addEventListener('mouseleave', function() {
            const confirmedVal = parseInt(selectedRatingInput.value, 10) || 0;
            highlightStars(confirmedVal);
        });
    }

    // ============================================================================
    // 2. CLIENT SUBMISSIONS (CREATE & UPDATE)
    // ============================================================================
    if (reviewForm) {
        reviewForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const rating = parseInt(selectedRatingInput.value, 10) || 0;
            const comment = document.getElementById('review-comment').value.trim();
            const packageId = document.getElementById('review-package-id').value;
            const reviewId = document.getElementById('review-id').value;
            const action = reviewId > 0 ? 'update' : 'create';

            if (rating < 1 || rating > 5) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Rating Required',
                    text: 'Please select a star rating between 1 and 5 stars.',
                    confirmButtonColor: '#008B8B'
                });
                return;
            }

            if (comment.length < 10) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Review Too Short',
                    text: 'Please write a review comment of at least 10 characters.',
                    confirmButtonColor: '#008B8B'
                });
                return;
            }

            Swal.fire({
                title: 'Submitting Review...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            const controllerPath = getControllerPath();
            fetch(controllerPath + '?action=' + action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    package_id: packageId,
                    review_id: reviewId,
                    rating: rating,
                    comment: comment
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Submitted!',
                        text: data.message,
                        timer: 2500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Submission Failed',
                        text: data.message || 'Error processing your review.',
                        confirmButtonColor: '#008B8B'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'System Error', text: 'Error contacting review controller.' });
            });
        });
    }

    // ============================================================================
    // 3. EDIT REVIEW INLINE TRIGGER
    // ============================================================================
    window.triggerEditReview = function(reviewId, currentRating, currentComment) {
        document.getElementById('review-id').value = reviewId;
        selectedRatingInput.value = currentRating;
        document.getElementById('review-comment').value = currentComment;
        document.getElementById('form-action-title').textContent = "Edit Your Review";
        document.getElementById('btn-submit-review').innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Update Review';
        
        // Highlight stars
        if (starSelector) {
            const stars = starSelector.querySelectorAll('i');
            stars.forEach((star, index) => {
                if (index < currentRating) {
                    star.classList.remove('fa-regular', 'text-muted');
                    star.classList.add('fa-solid', 'text-warning');
                } else {
                    star.classList.remove('fa-solid', 'text-warning');
                    star.classList.add('fa-regular', 'text-muted');
                }
            });
        }

        // Scroll to form smoothly
        document.getElementById('review-form-card').scrollIntoView({ behavior: 'smooth' });
    };

    // ============================================================================
    // 4. DELETE REVIEW TRIGGER
    // ============================================================================
    window.triggerDeleteReview = function(reviewId) {
        Swal.fire({
            title: 'Delete Your Review?',
            text: 'Are you sure you want to remove your review and rating for this package? This cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#adb5bd'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Removing...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                const controllerPath = getControllerPath();
                fetch(controllerPath + '?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ review_id: reviewId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data && data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Failed',
                            text: data.message || 'Error deleting review.',
                            confirmButtonColor: '#008B8B'
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire({ icon: 'error', title: 'System Error', text: 'Error contacting review controller.' });
                });
            }
        });
    };

    // ============================================================================
    // 5. ADMIN MODERATION CONTROL DECK
    // ============================================================================
    window.adminModerateReview = function(reviewId, status) {
        let actionVerb = status === 'approved' ? 'approve' : 'flag';
        let confirmBtnColor = status === 'approved' ? '#28a745' : '#dc3545';

        Swal.fire({
            title: `Confirm status change?`,
            text: `Are you sure you want to ${actionVerb} review ID ${reviewId}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: `Yes, ${actionVerb}!`,
            confirmButtonColor: confirmBtnColor,
            cancelButtonColor: '#adb5bd'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Processing...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                const controllerPath = getControllerPath();
                fetch(controllerPath + '?action=moderate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ review_id: reviewId, status: status })
                })
                .then(res => res.json())
                .then(data => {
                    if (data && data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Completed!',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Failed',
                            text: data.message || 'Error updating review state.',
                            confirmButtonColor: '#008B8B'
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire({ icon: 'error', title: 'System Error', text: 'Error contacting operations controller.' });
                });
            }
        });
    };

    window.adminDeleteReview = function(reviewId) {
        Swal.fire({
            title: 'Delete Review Permanently?',
            text: 'Are you sure you want to permanently delete review ID ' + reviewId + '? This database action is irreversible.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete Permanently',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#adb5bd'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                const controllerPath = getControllerPath();
                fetch(controllerPath + '?action=admin_delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ review_id: reviewId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data && data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Failed',
                            text: data.message || 'Error removing review.',
                            confirmButtonColor: '#008B8B'
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire({ icon: 'error', title: 'System Error', text: 'Error contacting operations controller.' });
                });
            }
        });
    };

    // Helper paths resolution
    function getControllerPath() {
        const path = window.location.pathname;
        if (path.includes('/views/')) {
            if (path.includes('/views/payments/') || path.includes('/views/bookings/') || path.includes('/views/packages/') || path.includes('/views/wishlist/') || path.includes('/views/admin/') || path.includes('/views/auth/')) {
                return '../../controllers/ReviewController.php';
            }
            return '../controllers/ReviewController.php';
        }
        return 'controllers/ReviewController.php';
    }
});
