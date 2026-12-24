<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../middleware/RoleMiddleware.php';
RoleMiddleware::requireRoles(['staff', 'admin']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Helpdesk Queries | Operations Workspace</title>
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
        
        /* Premium Core Wrapper Grid Layout */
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
        .workspace-card-light {
            background: var(--bg-white-card) !important;
            border: 1px solid rgba(0, 168, 150, 0.1) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }
        .table-staff-light {
            --bs-table-bg: var(--bg-white-card);
            color: var(--text-dark-charcoal) !important;
            --bs-table-border-color: var(--border-line);
        }
        .table-staff-light thead th {
            color: var(--text-dark-charcoal) !important;
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--brand-turquoise) !important;
            padding-bottom: 12px;
            background-color: #f8fafc;
        }
        .text-light-muted { color: var(--text-secondary-muted) !important; }

        /* Dynamic High-Contrast Priority Badges on Light Grid Backgrounds */
        .priority-high { background: rgba(239, 68, 68, 0.12); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.3); font-weight: 700; }
        .priority-medium { background: rgba(245, 158, 11, 0.12); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.3); font-weight: 700; }
        .priority-low { background: rgba(0, 168, 150, 0.1); color: #007a6e; border: 1px solid rgba(0, 168, 150, 0.2); font-weight: 700; }
        
        .status-open { background: rgba(0, 168, 150, 0.1); color: #007a6e; font-weight: 700; }
        .status-progress { background: rgba(157, 78, 221, 0.12); color: #7b2cbf; font-weight: 700; }

        /* Premium Workspace Action Buttons Styles */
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
        
        <!-- Left Side Navigation light-themed sidebar mapping components -->
        <?php if (file_exists(__DIR__ . '/../partials/sidebar.php')) include __DIR__ . '/../partials/sidebar.php'; ?>
        
        <!-- Right Side Main Display Hub Workspace area -->
        <div class="workspace-content-container">
            
            <div class="mb-4 text-start">
                <h2 class="fw-bold text-primary-teal mb-1"><i class="fa-solid fa-headset me-2"></i>Helpdesk Query Hub</h2>
                <p class="text-light-muted small mb-0">Manage inbound customer support logs, write inline responses, or close tracking tickets.</p>
            </div>

            <div class="card workspace-card-light p-4 rounded-4 border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-staff-light m-0">
                        <thead>
                            <tr class="font-monospace small uppercase">
                                <th style="width: 8%;">ID</th>
                                <th style="width: 22%;">User Profile</th>
                                <th style="width: 35%;">Subject Heading & Message</th>
                                <th style="width: 12%;">Priority</th>
                                <th style="width: 13%;">State Status</th>
                                <th style="width: 10%;" class="text-end">Management Actions</th>
                            </tr>
                        </thead>
                        <tbody id="inquiries-target-body">
                            <tr>
                                <td colspan="6" class="text-center py-5 text-light-muted">
                                    <i class="fa-solid fa-circle-notch fa-spin me-2 text-primary-teal"></i>Scanning diagnostic operational rows...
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
    loadInquiries();

    function loadInquiries() {
        fetch('/globetrek-adventures/staff/inquiries/list')
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById('inquiries-target-body');
            if(!data.inquiries || data.inquiries.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-5 text-light-muted">All customer tickets currently clear.</td></tr>`;
                return;
            }
            
            tbody.innerHTML = data.inquiries.map(i => {
                const prioClass = i.priority === 'high' ? 'priority-high' : (i.priority === 'low' ? 'priority-low' : 'priority-medium');
                const statusBadge = i.status === 'in_progress' ? '<span class="badge status-progress text-uppercase">In Progress</span>' : '<span class="badge status-open text-uppercase">Open</span>';
                
                return `
                    <tr>
                        <td class="font-monospace text-muted small">#${i.id}</td>
                        <td>
                            <div class="fw-bold text-dark mb-0">${escapeHtml(i.customer_name)}</div>
                            <div class="text-light-muted small font-monospace" style="font-size:0.75rem;">${escapeHtml(i.customer_email || 'No email')}</div>
                        </td>
                        <td>
                            <div class="text-dark fw-bold small mb-1">${escapeHtml(i.subject)}</div>
                            <div class="text-light-muted small" style="font-size:0.8rem;">${escapeHtml(i.message)}</div>
                            ${i.response ? `
                                <div class="mt-2 p-2 rounded small text-success bg-success bg-opacity-10" style="font-size:0.75rem; border-left: 2px solid #00a896;">
                                    <strong>Latest Response:</strong> ${escapeHtml(i.response)}
                                </div>
                            ` : ''}
                        </td>
                        <td><span class="badge ${prioClass} text-uppercase font-monospace" style="font-size:0.65rem;">${i.priority}</span></td>
                        <td>${statusBadge}</td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <button class="btn btn-sm btn-action-reply rounded-pill px-3" onclick="openReplyModal(${i.id}, \`${escapeJs(i.message)}\`)">
                                    <i class="fa-solid fa-reply me-1"></i>Reply
                                </button>
                                <button class="btn btn-sm btn-action-close rounded-pill px-3" onclick="closeTicket(${i.id})">
                                    <i class="fa-solid fa-check me-1"></i>Close
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        });
    }

    window.openReplyModal = function(id, originalMsg) {
        Swal.fire({
            title: 'Write Customer Response',
            html: `<div class="text-start p-3 rounded mb-3 bg-light small text-secondary font-monospace" style="font-size:0.8rem; border-left:3px solid #64748b;"><strong>Query Context:</strong> "${originalMsg}"</div>
                   <textarea id="swal-reply-box" class="form-control text-dark border-secondary" placeholder="Type support message details here..." rows="4"></textarea>`,
            showCancelButton: true,
            confirmButtonText: 'Dispatch Reply',
            confirmButtonColor: '#00a896',
            cancelButtonColor: '#64748b',
            preConfirm: () => {
                const val = document.getElementById('swal-reply-box').value.trim();
                if (!val) { Swal.showValidationMessage('Response body content cannot be empty'); }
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
                        Swal.fire('Dispatched!', 'Your support response has been saved successfully.', 'success');
                        loadInquiries();
                    }
                });
            }
        });
    };

    window.closeTicket = function(id) {
        Swal.fire({
            title: 'Resolve Ticket?',
            text: "Mark this transaction query track as permanently finalized?",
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
                        loadInquiries();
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