<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
AuthMiddleware::requireLogin();

$userId = (int)($_SESSION['user_id'] ?? 0);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Support Tickets | GlobeTrek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-light-canvas: #f4f7f6; /* Soft premium light gray background */
            --bg-white-card: #ffffff;
            --brand-turquoise: #00a896; /* Matching the homepage primary teal tone */
            --brand-dark-teal: #02c39a;
            --text-dark-charcoal: #2d3748; /* High-contrast clean dark text font color */
            --text-secondary-muted: #718096;
            --border-line: #e2e8f0;
        }
        body { 
            background-color: var(--bg-light-canvas) !important; 
            color: var(--text-dark-charcoal) !important; 
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        .text-primary-teal { 
            color: var(--brand-turquoise) !important; 
            font-weight: 700;
        }
        
        /* 🟢 FIXED: Premium Split Layout Wrapper grid variables constraints matching reference layouts */
        .main-wrapper-layout {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: row;
        }
        .dashboard-content-area {
            padding-top: 76px; /* Offsets top sticky header navigation cleanly */
            flex-grow: 1;
            width: calc(100% - 240px);
            display: flex;
            flex-direction: column;
        }
        .workspace-content-container {
            padding: 40px 24px;
            flex-grow: 1;
        }

        .bg-card-light { 
            background-color: var(--bg-white-card) !important; 
            border: 1px solid rgba(0, 168, 150, 0.12) !important; 
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .bg-card-light:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0, 168, 150, 0.08);
        }
        
        /* Status badge stylings optimized for maximum visibility on light layouts */
        .status-open { 
            background-color: rgba(0, 168, 150, 0.1) !important; 
            color: #008080 !important;
            border: 1px solid rgba(0, 168, 150, 0.3);
        }
        .status-progress { 
            background-color: rgba(255, 159, 67, 0.12) !important; 
            color: #ff9f43 !important;
            border: 1px solid rgba(255, 159, 67, 0.3);
        }
        .status-closed { 
            background-color: #e2e8f0 !important; 
            color: #4a5568 !important;
            border: 1px solid #cbd5e1;
        }
        
        /* Message & reply bubble wrappers */
        .customer-msg-bubble {
            background-color: #f8fafc;
            border-left: 4px solid #94a3b8;
            color: var(--text-dark-charcoal);
        }
        .reply-box-light { 
            background: rgba(0, 168, 150, 0.04); 
            border-left: 4px solid var(--brand-turquoise); 
        }

        /* High Contrast Light Modal Overrides */
        .modal-content-custom {
            background-color: var(--bg-white-card) !important;
            border: none !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        .modal-header-custom {
            background-color: #f8fafc !important;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .form-control-custom {
            background-color: #ffffff !important;
            color: var(--text-dark-charcoal) !important;
            border: 1px solid #cbd5e1 !important;
        }
        .form-control-custom:focus {
            border-color: var(--brand-turquoise) !important;
            box-shadow: 0 0 0 3px rgba(0, 168, 150, 0.15) !important;
        }
        .btn-brand-teal {
            background-color: var(--brand-turquoise) !important;
            color: #ffffff !important;
            border: none;
            font-weight: 600;
        }
        .btn-brand-teal:hover {
            background-color: var(--brand-dark-teal) !important;
            color: #ffffff !important;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg fixed-top glass-nav scrolled" id="main-navbar" style="background: rgba(20, 26, 31, 0.95) !important; backdrop-filter: blur(10px); z-index: 1050;">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/globetrek-adventures/">
                <i class="fa-solid fa-earth-americas me-2 text-gradient-teal-turquoise fs-4"></i>
                <span class="fw-bold tracking-tight text-gradient-teal-turquoise" style="font-family: var(--font-heading);">GLOBETREK</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/">Home</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/packages">Explore</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="/globetrek-adventures/dashboard">Dashboard</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="main-wrapper-layout">
        
        <?php if (file_exists(__DIR__ . '/../partials/sidebar.php')) include __DIR__ . '/../partials/sidebar.php'; ?>
        
        <div class="dashboard-content-area text-start">
            <div class="workspace-content-container">

                <main class="container-fluid p-0">
                    <div class="d-flex justify-content-between align-items-center mb-5 flex-wrap gap-3">
                        <div>
                            <h2 class="fw-bold text-primary-teal m-0"><i class="fa-solid fa-comments me-2"></i>My Helpdesk Inquiries</h2>
                            <p class="text-muted small m-0 mt-1">Track responses or submit a new inquiry directly to our active support operators.</p>
                        </div>
                        <button class="btn btn-brand-teal rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#askInquiryModal">
                            <i class="fa-solid fa-pen-to-square me-1.5"></i>Ask an Inquiry
                        </button>
                    </div>

                    <div class="row g-4" id="customer-inquiries-container">
                        <div class="col-12 text-center py-5 text-muted">
                            <i class="fa-solid fa-circle-notch fa-spin fa-2x mb-2 text-primary-teal"></i>
                            <div>Loading your helpdesk ticket records...</div>
                        </div>
                    </div>
                </main>

            </div>
        </div>
    </div>

    <div class="modal fade" id="askInquiryModal" tabindex="-1" aria-hidden="true" style="z-index: 1100;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-custom rounded-4 overflow-hidden">
                <div class="modal-header modal-header-custom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="modal-title fw-bold text-primary-teal m-0"><i class="fa-solid fa-circle-question me-2"></i>New Helpdesk Ticket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="customerInquiryForm">
                    <input type="hidden" id="inq-csrf-token" value="<?= htmlspecialchars((string)$csrfToken) ?>">
                    
                    <div class="modal-body p-4 text-start">
                        <div class="mb-3">
                            <label class="form-label small text-secondary-muted fw-bold">Subject / Topic Heading</label>
                            <input type="text" id="ins-subject" class="form-control form-control-custom" placeholder="e.g. Flight Schedule Changes" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary-muted fw-bold">Priority Urgency</label>
                            <select id="ins-priority" class="form-select form-control-custom">
                                <option value="low">Low - General Question</option>
                                <option value="medium" selected>Medium - Trip Adjustment</option>
                                <option value="high">High - Urgent Assistance</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary-muted fw-bold">Message Details</label>
                            <textarea id="ins-message" class="form-control form-control-custom" rows="4" placeholder="Describe your issue or question explicitly..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer modal-header-custom border-0 py-3 px-4">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-brand-teal rounded-pill px-4 fw-bold btn-sm">Transmit Ticket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadCustomerInquiries();

    function loadCustomerInquiries() {
        fetch('/globetrek-adventures/inquiry/track-data')
        .then(res => res.json())
        .then(data => {
            const container = document.getElementById('customer-inquiries-container');
            if (!data.inquiries || data.inquiries.length === 0) {
                container.innerHTML = `
                    <div class="col-12 text-center py-5 text-muted">
                        <i class="fa-regular fa-folder-open fa-3x mb-3 opacity-25 text-success"></i>
                        <h4 class="fw-bold text-dark">No Inquiries Found</h4>
                        <p class="small">You haven't submitted any support tickets yet.</p>
                    </div>`;
                return;
            }

            container.innerHTML = data.inquiries.map(i => {
                const badge = i.status === 'closed' ? 'status-closed' : (i.status === 'in_progress' ? 'status-progress' : 'status-open');
                const label = i.status === 'closed' ? 'Resolved / Closed' : (i.status === 'in_progress' ? 'Staff Responded' : 'Open / Awaiting Review');
                
                return `
                    <div class="col-12">
                        <div class="card bg-card-light p-4 rounded-4 text-start">
                            <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                                <div>
                                    <span class="badge ${badge} text-uppercase font-monospace mb-2" style="font-size:0.7rem; font-weight:700;">${label}</span>
                                    <h4 class="fw-bold m-0 h5 font-heading text-dark">${escapeHtml(i.subject)}</h4>
                                    <small class="text-secondary-muted font-monospace d-block mt-1">Submitted on: ${i.created_at}</small>
                                </div>
                                <div class="text-secondary-muted small font-monospace fw-bold">Ticket ID: #${i.id}</div>
                            </div>
                            <p class="customer-msg-bubble p-3 rounded-3 mb-3 small fw-medium">${escapeHtml(i.message)}</p>
                            
                            ${i.response ? `
                                <div class="reply-box-light p-3 rounded-3 mt-2">
                                    <div class="small text-primary-teal fw-bold mb-1"><i class="fa-solid fa-reply-all me-1.5"></i>Official Staff Response:</div>
                                    <p class="m-0 text-dark small" style="line-height:1.5; font-weight:500;">${escapeHtml(i.response)}</p>
                                    <small class="text-secondary-muted d-block mt-2 font-monospace" style="font-size:0.7rem;">Updated on: ${i.updated_at || i.created_at}</small>
                                </div>
                            ` : `
                                <div class="text-secondary-muted small p-2"><i class="fa-regular fa-clock fa-spin me-1.5 text-warning"></i>Our team is reviewing your ticket. A response will appear right here shortly.</div>
                            `}
                        </div>
                    </div>`;
            }).join('');
        })
        .catch(err => {
            console.error("Error loading helpdesk data streams:", err);
        });
    }

    document.getElementById('customerInquiryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const tokenVal = document.getElementById('inq-csrf-token').value;

        const payload = {
            csrf_token: tokenVal,
            subject: document.getElementById('ins-subject').value.trim(),
            priority: document.getElementById('ins-priority').value,
            message: document.getElementById('ins-message').value.trim()
        };

        fetch('/globetrek-adventures/inquiry/submit-action', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Ticket Transmitted!',
                    text: data.message,
                    confirmButtonColor: '#00a896'
                });
                
                const modalEl = document.getElementById('askInquiryModal');
                const modalInst = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modalInst.hide();
                
                document.getElementById('customerInquiryForm').reset();
                loadCustomerInquiries();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Submission Dropped',
                    text: data.message,
                    confirmButtonColor: '#ff4c4c'
                });
            }
        })
        .catch(err => {
            console.error("Submission failed:", err);
            Swal.fire('Error', 'Communication failure with secure endpoint.', 'error');
        });
    });

    function escapeHtml(str) { return str ? str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;") : ''; }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>