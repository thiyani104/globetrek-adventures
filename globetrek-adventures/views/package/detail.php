<?php
declare(strict_types=1);

// STEP 2 FIXED: Prevent duplicate session initialization from bleeding into the DOM container layout flow
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Package detail page.
 * Expects $package array with fields including id, title, destination, duration_days,
 * price_per_person, slots_available, description, image_url (optional).
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($package['title']); ?> – Package Details</title>
    <meta name="description" content="<?php echo htmlspecialchars($package['description'] ?? 'Package details'); ?>">
    
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body class="bg-light">

    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    
    <main class="container mt-5 pt-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <div class="row g-4">
                
                <div class="col-md-6">
                    <?php if (!empty($package['image_url'])): ?>
                        <img src="<?php echo htmlspecialchars($package['image_url']); ?>" class="img-fluid rounded-4 shadow-sm w-100" alt="<?php echo htmlspecialchars($package['title']); ?>">
                    <?php else: ?>
                        <div class="card-img-placeholder placeholder-img-lg rounded-4 w-100" style="min-height: 350px; background-color: #f8f9fa; border: 2px dashed #dee2e6;"></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6 d-flex flex-column justify-content-between text-start">
                    <div>
                        <span class="badge badge-custom bg-info-subtle text-info px-3 py-2 rounded-pill mb-2 text-uppercase font-heading fw-bold" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                            <i class="fa-solid fa-layer-group me-1"></i><?php echo htmlspecialchars($package['budget_tier'] ?? 'Standard'); ?> Tier
                        </span>
                        <h1 class="fw-extrabold mb-2 display-6 text-dark" style="font-family: var(--font-heading);"><?php echo htmlspecialchars($package['title']); ?></h1>
                        <p class="text-muted mb-4 fs-6"><i class="fa-solid fa-location-dot text-primary-teal me-1.5"></i><?php echo htmlspecialchars($package['destination']); ?></p>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <div class="p-3 border rounded-3 bg-light-subtle">
                                    <span class="text-muted small d-block mb-1"><i class="fa-solid fa-clock text-secondary me-1"></i>Duration</span>
                                    <span class="fw-bold text-dark fs-5"><?php echo (int)$package['duration_days']; ?> Days</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 border rounded-3 bg-light-subtle">
                                    <span class="text-muted small d-block mb-1"><i class="fa-solid fa-user-group text-secondary me-1"></i>Available Slots</span>
                                    <span class="fw-bold text-dark fs-5"><?php echo (int)$package['slots_available']; ?> Left</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h5 class="fw-bold text-dark mb-2" style="font-family: var(--font-heading);">Journey Overview</h5>
                            <p class="text-secondary font-body" style="line-height: 1.6; font-size: 0.95rem;"><?php echo nl2br(htmlspecialchars($package['description'] ?? '')); ?></p>
                        </div>
                    </div>
                    
                    <div class="border-top pt-4 mt-auto">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted fw-semibold">Price per person:</span>
                            <span class="fs-3 fw-black text-primary-teal" style="font-family: var(--font-heading); font-weight: 800;">$<?php echo number_format((float)$package['price_per_person'], 2); ?></span>
                        </div>
                        
                        <form id="bookingForm" class="row g-3 align-items-end">
                            <input type="hidden" name="package_id" value="<?php echo (int)$package['id']; ?>">
                            <div class="col-sm-4">
                                <label for="slots" class="form-label small fw-bold text-muted">Reserve Tickets</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa-solid fa-ticket text-secondary"></i></span>
                                    <input type="number" class="form-control bg-light" id="slots" name="slots" min="1" max="<?php echo (int)$package['slots_available']; ?>" value="1" required>
                                </div>
                            </div>
                            <div class="col-sm-8">
                                <button type="submit" class="btn btn-premium-primary w-100 py-2.5 fw-bold rounded-pill shadow-sm">
                                    <i class="fa-solid fa-circle-check me-2"></i>Confirm Booking Order
                                </button>
                            </div>
                        </form>
                        <div id="bookingResult" class="mt-3"></div>
                    </div>
                    
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        document.getElementById('bookingForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const form = e.target;
            const data = {
                package_id: parseInt(form.package_id.value, 10),
                slots: parseInt(form.slots.value, 10)
            };
            
            // Trigger visual processing feedback via SweetAlert2 loader module
            Swal.fire({
                title: 'Securing seats...',
                text: 'Communicating with reservation backend system logs.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                const resp = await fetch('/globetrek-adventures/package/book', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                const result = await resp.json();
                const el = document.getElementById('bookingResult');
                
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Booking Placed!',
                        text: 'Your itinerary slot is secure. Redirecting to invoice overview...',
                        confirmButtonColor: '#008B8B'
                    }).then(() => {
                        window.location.href = result.redirect || '/globetrek-adventures/bookings';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Booking Failed',
                        text: result.message || 'System was unable to register your slots.',
                        confirmButtonColor: '#dc3545'
                    });
                    el.innerHTML = `<div class="alert alert-danger rounded-3 small py-2"><i class="fa-solid fa-triangle-exclamation me-1.5"></i>${result.message}</div>`;
                }
            } catch (err) {
                console.error("Asynchronous booking error context exception:", err);
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: 'Unable to establish standard client pipeline synchronization hook.',
                    confirmButtonColor: '#dc3545'
                });
            }
        });
    </script>
</body>
</html>