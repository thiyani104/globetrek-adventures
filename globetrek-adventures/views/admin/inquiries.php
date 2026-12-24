<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
RoleMiddleware::requireRoles(['admin']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Inquiry Audit Console | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="/globetrek-adventures/public/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-light-canvas: #f4f7f6;
            --bg-white-card: #ffffff;
            --brand-turquoise: #00a896;
            --text-dark-charcoal: #2d3748;
            --text-secondary-muted: #64748b;
            --border-line: #e2e8f0;
        }
        body { 
            background-color: var(--bg-light-canvas) !important; 
            color: var(--text-dark-charcoal) !important; 
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        
        /* 🟢 FIXED: Structural Core Wrapper Layout to eliminate top white space gaps and sidebar collisions */
        .main-wrapper-layout {
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: row;
        }
        .workspace-content-container {
            flex-grow: 1;
            padding: 40px 24px;
            overflow-x: hidden;
        }

        .text-primary-teal { 
            color: var(--brand-turquoise) !important; 
            font-weight: 700;
        }
        .admin-card-light { 
            background: var(--bg-white-card) !important; 
            border: 1px solid rgba(0, 168, 150, 0.1) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }
        .table-admin-light { 
            --bs-table-bg: var(--bg-white-card); 
            color: var(--text-dark-charcoal) !important; 
            --bs-table-border-color: var(--border-line); 
        }
        .table-admin-light thead th {
            color: var(--text-dark-charcoal) !important;
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--brand-turquoise) !important;
            padding-bottom: 12px;
            background-color: #f8fafc;
        }
        .text-light-muted { color: var(--text-secondary-muted) !important; }
        .ticket-id { color: var(--brand-turquoise) !important; font-weight: 600; }
        
        .badge-open {
            background-color: rgba(0, 168, 150, 0.1) !important;
            color: #007a6e !important;
            border: 1px solid rgba(0, 168, 150, 0.3) !important;
            font-weight: 700;
        }
        .badge-progress {
            background-color: rgba(255, 159, 67, 0.12) !important;
            color: #d47a00 !important;
            border: 1px solid rgba(255, 159, 67, 0.3) !important;
            font-weight: 700;
        }
        .badge-closed {
            background-color: #e2e8f0 !important;
            color: #4a5568 !important;
            border: 1px solid #cbd5e1 !important;
            font-weight: 600;
        }
        
        .btn-action-reply {
            border: 1px solid var(--brand-turquoise) !important;
            color: var(--brand-turquoise) !important;
            background: transparent;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .btn-action-reply:hover {
            background-color: var(--brand-turquoise) !important;
            color: #ffffff !important;
        }
        .btn-action-close {
            border: 1px solid #ef4444 !important;
            color: #ef4444 !important;
            background: transparent;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .btn-action-close:hover {
            background-color: #ef4444 !important;
            color: #ffffff !important;
        }
    </style>
</head>
<body>

    <div class="main-wrapper-layout">
        
        <?php if (file_exists(__DIR__ . '/../partials/sidebar.php')) include __DIR__ . '/../partials/sidebar.php'; ?>
        
        <div class="workspace-content-container">
            
            <div class="mb-4 text-start">
                <h2 class="fw-bold text-primary-teal mb-2"><i class="fa-solid fa-shield-halved me-2"></i>Global Inquiry Master Console</h2>
                <p class="text-light-muted small">System auditor overview logs tracking helpdesk performance metrics across both guest users and registered client pipelines.</p>
            </div>

            <div class="card admin-card-light p-4 rounded-4 border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-admin-light m-0">
                        <thead>
                            <tr class="font-monospace small uppercase">
                                <th style="width: 8%;">Ticket</th>
                                <th style="width: 22%;">User Profile</th>
                                <th style="width: 35%;">Subject Heading & Message</th>
                                <th style="width: 12%;">Status</th>
                                <th style="width: 13%;">Submitted At</th>
                                <th style="width: 10%;" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="admin-master-body">
                            <tr>
                                <td colspan="6" class="text-center py-5 text-light-muted">
                                    <i class="fa-solid fa-circle-notch fa-spin me-2 text-primary-teal"></i>Compiling global tracking nodes...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadAdminInquiries();

    function loadAdminInquiries() {
        fetch('/globetrek-adventures/admin/inquiries/data')
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById('admin-master-body');
            if(!data.inquiries || data.inquiries.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-5 text-light-muted">No database inquiry logs compiled yet.</td></tr>`;
                return;
            }

            tbody.innerHTML = data.inquiries.map(i => {
                let statusBadge = '';
                let actionButtons = '';

                if (i.status === 'closed') {
                    statusBadge = `<span class="badge badge-closed text-uppercase font-monospace px-2.5 py-1.5">Closed</span>`;
                    actionButtons = `<span class="text-muted small italic">Resolved</span>`;
                } else {
                    if (i.status === 'in_progress') {
                        statusBadge = `<span class="badge badge-progress text-uppercase font-monospace px-2.5 py-1.5">In Progress</span>`;
                    } else {
                        statusBadge = `<span class="badge badge-open text-uppercase font-monospace px-2.5 py-1.5">Open</span>`;
                    }
                    
                    actionButtons = `
                        <div class="d-flex justify-content-end gap-1">
                            <button class="btn btn-sm btn-action-reply rounded-pill px-2.5" onclick="openAdminReplyModal(${i.id}, \`${escapeJs(i.message)}\`)">
                                <i class="fa-solid fa-reply"></i>
                            </button>
                            <button class="btn btn-sm btn-action-close rounded-pill px-2.5" onclick="closeAdminTicket(${i.id})">
                                <i class="fa-solid fa-check"></i>
                            </button>
                        </div>`;
                }

                return `
                    <tr>
                        <td class="font-monospace ticket-id">#${i.id}</td>
                        <td>
                            <div class="fw-bold text-dark mb-0">${escapeHtml(i.customer_name)}</div>
                            <div class="text-light-muted small font-monospace" style="font-size:0.75rem;">${escapeHtml(i.guest_email || i.registered_email || 'No email profile')}</div>
                        </td>
                        <td>
                            <div class="text-dark fw-bold small mb-1">${escapeHtml(i.subject)}</div>
                            <div class="text-light-muted small" style="font-size:0.8rem;">
                                ${escapeHtml(i.message)}
                            </div>
                            ${i.response ? `
                                <div class="mt-2 p-2 rounded small text-success bg-success bg-opacity-10" style="font-size:0.75rem; border-left: 2px solid #00a896;">
                                    <strong>Latest Reply:</strong> ${escapeHtml(i.response)}
                                </div>
                            ` : ''}
                        </td>
                        <td>${statusBadge}</td>
                        <td class="small text-light-muted font-monospace">${i.created_at}</td>
                        <td class="text-end">${actionButtons}</td>
                    </tr>`;
            }).join('');
        });
    }

    window.openAdminReplyModal = function(id, originalMsg) {
        Swal.fire({
            title: 'Submit Admin Response',
            html: `<div class="text-start p-3 rounded mb-3 bg-light small text-secondary font-monospace" style="font-size:0.8rem; border-left:3px solid #64748b;"><strong>Query Message:</strong> "${originalMsg}"</div>
                   <textarea id="swal-admin-reply-box" class="form-control text-dark border-secondary" placeholder="Write official administrative reply response..." rows="4"></textarea>`,
            showCancelButton: true,
            confirmButtonText: 'Dispatch Response',
            confirmButtonColor: '#00a896',
            cancelButtonColor: '#64748b',
            preConfirm: () => {
                const val = document.getElementById('swal-admin-reply-box').value.trim();
                if (!val) { Swal.showValidationMessage('Response content cannot be blank'); }
                return val;
            }
        }).then((res) => {
            if(res.isConfirmed) {
                fetch('/globetrek-adventures/staff/inquiry/reply', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id, response: res.value })
                })
                .then(r => r.json())
                .then(d => {
                    if(d.success) {
                        Swal.fire('Dispatched!', 'Your reply has been saved and is visible to the customer.', 'success');
                        loadAdminInquiries();
                    }
                });
            }
        });
    };

    window.closeAdminTicket = function(id) {
        Swal.fire({
            title: 'Resolve Ticket?',
            text: "Mark this transaction query track as permanently resolved?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Yes, Close Ticket'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('/globetrek-adventures/staff/inquiry/close', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                })
                .then(r => r.json())
                .then(d => {
                    if(d.success) {
                        Swal.fire('Closed!', 'The ticket has been resolved.', 'success');
                        loadAdminInquiries();
                    }
                });
            }
        });
    };

    function escapeHtml(str) { return str ? str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;") : ''; }
    function escapeJs(str) { return str ? str.replace(/\\/g, '\\\\').replace(/`/g, '\\`').replace(/\$/g, '\\$') : ''; }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>