document.addEventListener('DOMContentLoaded', function() {
    // Select selectors
    const bookingForm = document.getElementById('booking-form');
    const travelerCountSelect = document.getElementById('traveler-count');
    const travelerContainer = document.getElementById('traveler-forms-container');
    const paymentGatewaySection = document.getElementById('assignment-payment-gateway-section');
    
    // Select summary elements
    const summaryCount = document.getElementById('summary-count');
    const summarySubtotal = document.getElementById('summary-subtotal');
    const summaryTax = document.getElementById('summary-tax');
    const summaryTotal = document.getElementById('summary-total');
    const pricePerPersonInput = document.getElementById('price-per-person');

    // Internal state tracking variable flag for assignment staging workflow
    let isPaymentScreenRevealed = false;

    // ============================================================================
    // DYNAMIC TRAVELER FORMS BUILDER
    // ============================================================================
    function renderTravelerForms() {
        if (!travelerContainer) return;
        
        const count = parseInt(travelerCountSelect.value, 10);
        const pricePerPerson = parseFloat(pricePerPersonInput.value);
        
        // Clear previous rows
        travelerContainer.innerHTML = '';

        for (let i = 1; i <= count; i++) {
            const travelerCard = document.createElement('div');
            travelerCard.className = 'card p-3 mb-3 border-light-subtle bg-light-subtle traveler-row';
            travelerCard.innerHTML = `
                <div class="row g-3">
                    <div class="col-12 border-bottom pb-2 mb-2 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small text-primary-teal text-uppercase"><i class="fa-solid fa-user me-1"></i> Traveler #${i}</span>
                        \${i === 1 ? '<span class="badge bg-secondary-subtle text-secondary font-body" style="font-size:0.65rem;">Primary Contact</span>' : ''}
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label small fw-semibold text-muted">First Name</label>
                        <input type="text" class="form-control form-control-sm traveler-fname" required>
                        <div class="invalid-feedback">First name is required.</div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label small fw-semibold text-muted">Last Name</label>
                        <input type="text" class="form-control form-control-sm traveler-lname" required>
                        <div class="invalid-feedback">Last name is required.</div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label small fw-semibold text-muted">Passport Number</label>
                        <input type="text" class="form-control form-control-sm traveler-passport" placeholder="e.g. N1234567" required>
                        <div class="invalid-feedback">Passport is required.</div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label small fw-semibold text-muted">Email (Optional)</label>
                        <input type="email" class="form-control form-control-sm traveler-email">
                    </div>
                </div>
            `;
            travelerContainer.appendChild(travelerCard);
        }

        // Update billing summaries
        const subtotal = pricePerPerson * count;
        const tax = subtotal * 0.10;
        const total = subtotal + tax;

        if (summaryCount) summaryCount.textContent = count.toString();
        if (summarySubtotal) summarySubtotal.textContent = '$' + subtotal.toFixed(2);
        if (summaryTax) summaryTax.textContent = '$' + tax.toFixed(2);
        if (summaryTotal) summaryTotal.textContent = '$' + total.toFixed(2);
    }

    if (travelerCountSelect) {
        renderTravelerForms();
        travelerCountSelect.addEventListener('change', renderTravelerForms);
    }

    // ============================================================================
    // CUSTOMER BOOKING FORM WORKFLOW Funnel
    // ============================================================================
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();

            // Validate basic inputs first
            if (!bookingForm.checkValidity()) {
                e.stopPropagation();
                bookingForm.classList.add('was-validated');
                return;
            }

            // 🌟 STEP 1: If sandbox card inputs are hidden, pop them open on screen first
            if (!isPaymentScreenRevealed) {
                if (paymentGatewaySection) {
                    paymentGatewaySection.classList.remove('d-none');
                    paymentGatewaySection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    
                    // Style button text to guide the assignment process
                    const submitBtn = bookingForm.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<i class="fa-solid fa-credit-card me-2"></i>Authorize Fake Gateway Payment & Process Invoice';
                        submitBtn.className = "btn btn-success w-100 py-3 rounded-pill fw-bold border-0 text-center shadow-sm";
                    }
                    isPaymentScreenRevealed = true;
                }
                return; // Break execution out here so user can interact with card fields
            }

            // 🌟 STEP 2: Validate Sandbox Fields are populated before processing database insert
            const cardName = document.getElementById('pay-card-name').value.trim();
            const cardNumber = document.getElementById('pay-card-number').value.trim();
            const cardExpiry = document.getElementById('pay-card-expiry').value.trim();
            const cardCvc = document.getElementById('pay-card-cvc').value.trim();

            if (!cardName || !cardNumber || !cardExpiry || !cardCvc) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Gateway Credentials Missing',
                    text: 'For testing purposes, please fill in all card parameter inputs to mock checkout authorization logic loops.',
                    confirmButtonColor: '#ffc107'
                });
                return;
            }

            // Compile data payload variables
            const packageId = document.getElementById('package-id').value;
            const travelDate = document.getElementById('travel-date').value;
            const pricePerPerson = parseFloat(pricePerPersonInput.value);

            const travelerRows = document.querySelectorAll('.traveler-row');
            const travelers = [];
            travelerRows.forEach(row => {
                travelers.push({
                    first_name: row.querySelector('.traveler-fname').value,
                    last_name: row.querySelector('.traveler-lname').value,
                    passport_number: row.querySelector('.traveler-passport').value,
                    email: row.querySelector('.traveler-email').value || null
                });
            });

            // Trigger visual processing feedback loops
            Swal.fire({
                title: 'Authorizing Transaction Platform...',
                text: 'Contacting fake payment processing network gateway logs.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            // Send actual database insert network call
            fetch('/globetrek-adventures/package/book', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    package_id: parseInt(packageId, 10),
                    slots: travelers.length,
                    travel_date: travelDate,
                    travelers: travelers,
                    total_price: (pricePerPerson * travelers.length) * 1.10
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Payment Successful!',
                        text: 'Simulated sandbox capture complete. Preparing your PDF invoice statement...',
                        timer: 2500,
                        showConfirmButton: false
                    }).then(() => {
                        // 🟢 FIXED: Extracted cleanly without code repetition
                        const bookingId = data.booking_id || data.id;
                        
                        if (bookingId) {
                            // 🟢 FIXED: Backticks correctly evaluate dynamic parameters into the URL string path mapping rules
                            window.open(`/globetrek-adventures/invoice/print?booking_id=${bookingId}`, '_blank');
                        }

                        // Route primary page frame directly back onto user profile dashboard tracking interface
                        window.location.href = data.redirect || '/globetrek-adventures/dashboard';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gateway Settlement Failed',
                        text: data.message || 'System error placing reservation.',
                        confirmButtonColor: '#008B8B'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'System Error',
                    text: 'Unable to communicate with the checkout system controller logs.',
                    confirmButtonColor: '#008B8B'
                });
            });
        });
    }

    // ============================================================================
    // ADMIN SALES REPORT GENERATOR
    // ============================================================================
    const reportForm = document.getElementById('report-form');
    if (reportForm) {
        reportForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const startDate = document.getElementById('start-date').value;
            const endDate = document.getElementById('end-date').value;

            if (!startDate || !endDate) {
                Swal.fire({ icon: 'warning', title: 'Date Filter Empty', text: 'Please choose both start and end date boundaries.', confirmButtonColor: '#008B8B' });
                return;
            }

            Swal.fire({ title: 'Compiling Report...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            fetch('/globetrek-adventures/bookings?action=generate_report', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ start_date: startDate, end_date: endDate })
            })
            .then(res => res.json())
            .then(data => {
                Swal.close();
                if (data && data.success) {
                    document.getElementById('report-summary-card').classList.remove('d-none');
                    document.getElementById('rep-summary-bookings').textContent = data.summary.total_bookings;
                    document.getElementById('rep-summary-travelers').textContent = data.summary.total_travelers;
                    document.getElementById('rep-summary-revenue').textContent = '$' + data.summary.total_revenue.toFixed(2);
                    document.getElementById('table-title').innerHTML = `<i class="fa-solid fa-calendar text-primary-teal me-2"></i>Report: \${startDate} to \${endDate}`;

                    const container = document.getElementById('table-container');
                    if (data.report.length === 0) {
                        container.innerHTML = `<div class="p-4 text-center text-muted">No sales records registered in this date range.</div>`;
                    } else {
                        let tableHtml = `<table class="table table-hover align-middle small"><thead class="table-dark"><tr><th>Date</th><th>Bookings Count</th><th>Travelers Count</th><th>Daily Revenue</th></tr></thead><tbody>`;
                        data.report.forEach(row => {
                            tableHtml += `<tr><td class="fw-bold">\${row.booking_day}</td><td>\${row.total_bookings}</td><td>\${row.total_travelers}</td><td class="fw-bold text-primary-teal">$\${parseFloat(row.total_revenue).toFixed(2)}</td></tr>`;
                        });
                        tableHtml += `</tbody></table>`;
                        container.innerHTML = tableHtml;
                    }
                }
            })
            .catch(err => { console.error(err); Swal.close(); });
        });
    }
});

function changeBookingStatus(bookingId, status) {
    let actionVerb = 'approve'; let confirmBtnColor = '#28a745';
    if (status === 'cancelled') { actionVerb = 'reject'; confirmBtnColor = '#dc3545'; }
    else if (status === 'completed') { actionVerb = 'complete'; confirmBtnColor = '#17a2b8'; }

    Swal.fire({
        title: `Confirm status shift?`,
        text: `Are you sure you want to \${actionVerb} booking #GT-\${bookingId.toString().padStart(6, '0')}?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: `Yes, \${actionVerb}!`,
        confirmButtonColor: confirmBtnColor,
        cancelButtonColor: '#adb5bd'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({ title: 'Processing status shift...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
            fetch('/globetrek-adventures/bookings?action=update_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ booking_id: bookingId, status: status })
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    Swal.fire({ icon: 'success', title: 'Updated!', text: data.message, timer: 1500, showConfirmButton: false }).then(() => { window.location.reload(); });
                }
            })
            .catch(err => { console.error(err); });
        }
    });
}