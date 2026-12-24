document.addEventListener('DOMContentLoaded', function() {
    // Select Checkout Form elements
    const checkoutForm = document.getElementById('checkout-form');
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    
    // Form field containers
    const cardDetails = document.getElementById('card-details-container');
    const paypalDetails = document.getElementById('paypal-details-container');
    const bankDetails = document.getElementById('bank-details-container');

    // inputs
    const cardNumberInput = document.getElementById('card-number');
    const expiryInput = document.getElementById('card-expiry');
    const cvvInput = document.getElementById('card-cvv');

    // ============================================================================
    // PAYMENT METHOD DISPLAY TOGGLE
    // ============================================================================
    function togglePaymentFields() {
        let selectedMethod = 'credit_card';
        paymentMethods.forEach(method => {
            if (method.checked) {
                selectedMethod = method.value;
            }
        });

        // Hide all details first
        if (cardDetails) cardDetails.classList.add('d-none');
        if (paypalDetails) paypalDetails.classList.add('d-none');
        if (bankDetails) bankDetails.classList.add('d-none');

        // Remove required attribute from all inputs inside details
        document.querySelectorAll('.payment-method-fields input').forEach(input => {
            input.removeAttribute('required');
        });

        // Show selected and toggle required
        if (selectedMethod === 'credit_card' || selectedMethod === 'stripe') {
            if (cardDetails) {
                cardDetails.classList.remove('d-none');
                cardDetails.querySelectorAll('input').forEach(input => input.setAttribute('required', ''));
            }
        } else if (selectedMethod === 'paypal') {
            if (paypalDetails) {
                paypalDetails.classList.remove('d-none');
                paypalDetails.querySelector('input').setAttribute('required', '');
            }
        } else if (selectedMethod === 'bank_transfer') {
            if (bankDetails) {
                bankDetails.classList.remove('d-none');
                bankDetails.querySelector('input').setAttribute('required', '');
            }
        }
    }

    if (paymentMethods.length > 0) {
        togglePaymentFields();
        paymentMethods.forEach(method => {
            method.addEventListener('change', togglePaymentFields);
        });
    }

    // ============================================================================
    // FORMATTING / CARD NUMBER MASKING
    // ============================================================================
    if (cardNumberInput) {
        cardNumberInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            // Limit to 16 digits
            value = value.substring(0, 16);
            let formatted = value.match(/.{1,4}/g)?.join(' ') || value;
            e.target.value = formatted;
        });
    }

    if (expiryInput) {
        expiryInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.substring(0, 4);
            if (value.length > 2) {
                e.target.value = value.substring(0, 2) + '/' + value.substring(2);
            } else {
                e.target.value = value;
            }
        });
    }

    if (cvvInput) {
        cvvInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            e.target.value = value.substring(0, 4); // CVV is 3 or 4 digits
        });
    }

    // ============================================================================
    // CHECKOUT FORM AJAX SUBMISSION
    // ============================================================================
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            e.preventDefault();

            if (!checkoutForm.checkValidity()) {
                e.stopPropagation();
                checkoutForm.classList.add('was-validated');
                return;
            }

            const bookingId = document.getElementById('booking-id').value;
            const amount = parseFloat(document.getElementById('total-amount').value);
            
            let method = 'credit_card';
            paymentMethods.forEach(m => {
                if (m.checked) method = m.value;
            });

            // Gather values
            const payload = {
                action: 'process',
                booking_id: bookingId,
                amount: amount,
                payment_method: method
            };

            if (method === 'credit_card' || method === 'stripe') {
                payload.card_name = document.getElementById('card-name').value;
                payload.card_number = cardNumberInput.value;
                payload.card_expiry = expiryInput.value;
                payload.card_cvv = cvvInput.value;
            } else if (method === 'paypal') {
                payload.paypal_email = document.getElementById('paypal-email').value;
            } else if (method === 'bank_transfer') {
                payload.bank_account = document.getElementById('bank-account').value;
            }

            // Spinner alert
            Swal.fire({
                title: 'Contacting Payment Gateway...',
                text: 'Simulating transaction with credit processor.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('../../controllers/PaymentController.php?action=process', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Payment Confirmed!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = data.redirect;
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Transaction Failed',
                        text: data.message || 'The gateway declined the transaction.',
                        confirmButtonColor: '#008B8B'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'Gateway Connection Failed',
                    text: 'Unable to communicate with the payment server.',
                    confirmButtonColor: '#008B8B'
                });
            });
        });
    }

    // ============================================================================
    // ADMIN REPORTS LOADER
    // ============================================================================
    const reportsForm = document.getElementById('payment-reports-form');
    if (reportsForm) {
        reportsForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const startDate = document.getElementById('start-date').value;
            const endDate = document.getElementById('end-date').value;

            if (!startDate || !endDate) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Filter Boundaries Empty',
                    text: 'Please choose both start and end date boundaries.',
                    confirmButtonColor: '#008B8B'
                });
                return;
            }

            Swal.fire({
                title: 'Compiling Report...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('../../controllers/PaymentController.php?action=generate_report', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    start_date: startDate,
                    end_date: endDate
                })
            })
            .then(res => res.json())
            .then(data => {
                Swal.close();
                if (data && data.success) {
                    // Update summaries in UI
                    document.getElementById('report-summary-container').classList.remove('d-none');
                    document.getElementById('summary-gross').textContent = '$' + data.summary.gross_revenue.toFixed(2);
                    document.getElementById('summary-refunds').textContent = '$' + data.summary.refunded_amount.toFixed(2);
                    document.getElementById('summary-net').textContent = '$' + data.summary.net_revenue.toFixed(2);
                    document.getElementById('summary-transactions').textContent = data.summary.total_transactions;

                    // Rebuild transactions breakdown table
                    const methodsBody = document.getElementById('methods-breakdown-body');
                    methodsBody.innerHTML = '';
                    if (data.methods.length === 0) {
                        methodsBody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">No method logs.</td></tr>';
                    } else {
                        data.methods.forEach(m => {
                            let methodText = m.payment_method.replace('_', ' ').toUpperCase();
                            methodsBody.innerHTML += `
                                <tr>
                                    <td><strong class="text-dark">${methodText}</strong></td>
                                    <td>${m.transaction_count}</td>
                                    <td class="fw-bold text-success">$${parseFloat(m.method_revenue).toFixed(2)}</td>
                                </tr>
                            `;
                        });
                    }

                    // Rebuild detailed daily list
                    const ledgerContainer = document.getElementById('daily-ledger-container');
                    if (data.report.length === 0) {
                        ledgerContainer.innerHTML = '<div class="p-4 text-center text-muted">No daily transaction metrics.</div>';
                    } else {
                        let html = `
                            <table class="table table-hover align-middle small">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Date</th>
                                        <th>Transactions</th>
                                        <th>Gross Amount</th>
                                        <th>Refunded</th>
                                        <th>Net Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                        `;
                        data.report.forEach(row => {
                            html += `
                                <tr>
                                    <td class="fw-bold">${row.payment_day}</td>
                                    <td>${row.transaction_count}</td>
                                    <td>$${parseFloat(row.gross_amount).toFixed(2)}</td>
                                    <td class="text-danger">$${parseFloat(row.refunded_amount).toFixed(2)}</td>
                                    <td class="fw-bold text-primary-teal">$${parseFloat(row.net_revenue).toFixed(2)}</td>
                                </tr>
                            `;
                        });
                        html += '</tbody></table>';
                        ledgerContainer.innerHTML = html;
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Reporting Failed',
                        text: data.message || 'Error compiling database stats.',
                        confirmButtonColor: '#008B8B'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.close();
            });
        });
    }
});

// ============================================================================
// STAFF/ADMIN TRIGGER REFUNDS
// ============================================================================
function triggerRefund(paymentId, amountText) {
    Swal.fire({
        title: 'Confirm Payment Refund?',
        text: `Are you sure you want to refund transaction ID ${paymentId} (${amountText})? This will cancel the booking and mark the invoice as cancelled.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, Process Refund',
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#adb5bd'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Processing Reversal...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('../../controllers/PaymentController.php?action=refund', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    payment_id: paymentId
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Refunded!',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Refund Failed',
                        text: data.message || 'System error processing refund.',
                        confirmButtonColor: '#008B8B'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'System Error',
                    text: 'Unable to communicate with payment processor.',
                    confirmButtonColor: '#008B8B'
                });
            });
        }
    });
}
