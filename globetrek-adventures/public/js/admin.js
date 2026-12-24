document.addEventListener('DOMContentLoaded', function() {
    // Nav elements
    const tabs = document.querySelectorAll('#admin-tabs button');
    
    // Initial load sequence trigger
    loadAnalytics();
    loadUsers(3, 'customer-table-body'); // Customers Ledger
    loadUsers(2, 'staff-table-body');    // Staff & Operations Guides
    if (document.getElementById('logs-table-body')) {
        loadLogs();
    }

    // Bind Bootstrap tab change actions
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetId = this.getAttribute('data-bs-target');
            if (targetId === '#tab-overview') loadAnalytics();
            else if (targetId === '#tab-customers') loadUsers(3, 'customer-table-body');
            else if (targetId === '#tab-staff') loadUsers(2, 'staff-table-body');
            else if (targetId === '#tab-logs') loadLogs();
        });
    });

    // Chart instances references to completely prevent duplicate canvas overlays
    let revenueChart = null;
    let packagesChart = null;
    let categoriesChart = null;

    // ============================================================================
    // 1. ANALYTICS & CHART.JS PLOTTING
    // ============================================================================
    function loadAnalytics() {
        // 🟢 FIXED: Pointing directly to the correct AnalyticsController with its exact required action name
        fetch('/globetrek-adventures/controllers/AnalyticsController.php?action=get_analytics_data', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ action: 'get_analytics_data' }) // Appending action inside payload container too [cite: 146]
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.success) {
                // Populate KPI Summary Cards text fields using backend keys [cite: 3, 4]
                if (document.getElementById('kpi-customers')) document.getElementById('kpi-customers').textContent = parseInt(data.kpis.active_customers).toLocaleString();
                if (document.getElementById('kpi-packages')) document.getElementById('kpi-packages').textContent = parseInt(data.charts.packages.length).toLocaleString();
                if (document.getElementById('kpi-bookings')) document.getElementById('kpi-bookings').textContent = parseInt(data.kpis.total_bookings).toLocaleString();
                if (document.getElementById('kpi-revenue')) {
                    document.getElementById('kpi-revenue').textContent = '$' + parseFloat(data.kpis.total_revenue).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                }

                // A. Line Chart: Net Revenue Trend (Premium Teal Smooth Tension Curve) [cite: 5]
                const revData = data.charts.revenue;
                const revLabels = revData.map(r => r.month_label);
                const revAmounts = revData.map(r => parseFloat(r.revenue));
                
                const canvasRev = document.getElementById('chart-revenue');
                if (canvasRev) {
                    const ctxRev = canvasRev.getContext('2d');
                    if (revenueChart) revenueChart.destroy();
                    revenueChart = new Chart(ctxRev, {
                        type: 'line',
                        data: {
                            labels: revLabels.length > 0 ? revLabels : ['No Data'],
                            datasets: [{
                                label: 'Net Sales ($)',
                                data: revAmounts.length > 0 ? revAmounts : [0],
                                borderColor: '#00a896',
                                backgroundColor: 'rgba(0, 168, 150, 0.04)',
                                borderWidth: 3,
                                fill: true,
                                tension: 0.35,
                                pointBackgroundColor: '#00a896',
                                pointHoverRadius: 6
                            }]
                        },
                        options: { 
                            responsive: true, 
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
                        }
                    });
                }

                // B. Bar Chart: Top Tour Packages Bookings Volume (Charcoal High Contrast Bars) [cite: 29]
                const pkgData = data.charts.packages;
                const pkgLabels = pkgData.map(p => p.package_title.length > 18 ? p.package_title.substring(0, 18) + '...' : p.package_title);
                const pkgRevenues = pkgData.map(p => parseFloat(p.total_revenue));

                const canvasPkg = document.getElementById('chart-packages');
                if (canvasPkg) {
                    const ctxPkg = canvasPkg.getContext('2d');
                    if (packagesChart) packagesChart.destroy();
                    packagesChart = new Chart(ctxPkg, {
                        type: 'bar',
                        data: {
                            labels: pkgLabels.length > 0 ? pkgLabels : ['No Data'],
                            datasets: [{
                                label: 'Revenue Generated ($)',
                                data: pkgRevenues.length > 0 ? pkgRevenues : [0],
                                backgroundColor: '#2d3748',
                                borderWidth: 0,
                                borderRadius: 6
                            }]
                        },
                        options: { 
                            responsive: true, 
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
                        }
                    });
                }

                // C. Doughnut Chart: Category Splits Share (Cohesive Brand Distribution Palette) [cite: 47]
                const catData = data.charts.distribution;
                const catLabels = catData.map(c => c.status.toUpperCase());
                const catCounts = catData.map(c => parseInt(c.count));

                const canvasCat = document.getElementById('chart-categories');
                if (canvasCat) {
                    const ctxCat = canvasCat.getContext('2d');
                    if (categoriesChart) categoriesChart.destroy();
                    categoriesChart = new Chart(ctxCat, {
                        type: 'doughnut',
                        data: {
                            labels: catLabels.length > 0 ? catLabels : ['No Data'],
                            datasets: [{
                                data: catCounts.length > 0 ? catCounts : [0],
                                backgroundColor: ['#ffc107', '#00a896', '#ef4444', '#17a2b8'],
                                borderWidth: 2,
                                borderColor: '#ffffff'
                            }]
                        },
                        options: { 
                            responsive: true, 
                            maintainAspectRatio: false,
                            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } } }
                        }
                    });
                }
            }
        })
        .catch(err => console.error("Error loading administration data analytics segments:", err));
    }

    // ============================================================================
    // 2. USER/STAFF CRUD DATA HANDLING
    // ============================================================================
    window.loadUsers = function(roleId, tableBodyId) {
        const tbody = document.getElementById(tableBodyId);
        if (!tbody) return;

        fetch('/globetrek-adventures/controllers/AdminController.php?action=user_list', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ role_id: roleId })
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.success) {
                tbody.innerHTML = '';
                
                if (data.users.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">No registered platform accounts found.</td></tr>`;
                    return;
                }

                data.users.forEach(u => {
                    let badgeClass = 'bg-success';
                    if (u.status === 'inactive') badgeClass = 'bg-secondary';
                    else if (u.status === 'suspended') badgeClass = 'bg-danger';

                    tbody.innerHTML += `
                        <tr>
                            <td class="font-monospace text-muted small">#US-${u.id.toString().padStart(4, '0')}</td>
                            <td><strong class="text-dark">${escapeHtml(u.name)}</strong></td>
                            <td>${escapeHtml(u.email)}</td>
                            <td class="font-monospace">${escapeHtml(u.phone || 'N/A')}</td>
                            <td><span class="badge ${badgeClass} text-uppercase px-2 py-1" style="font-size:0.65rem; font-weight:700;">${u.status}</span></td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <button class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-medium" onclick='triggerEditUser(${JSON.stringify(u)})'>
                                        <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger rounded-circle d-flex align-items-center justify-content-center" style="width:30px; height:30px;" onclick="triggerDeleteUser(${u.id})" title="Deactivate User Account">
                                        <i class="fa-solid fa-trash-can" style="font-size:0.75rem;"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }
        })
        .catch(err => console.error("Error executing user directory query array lookups:", err));
    }

    // Account Modal Form Submission Handler
    const userForm = document.getElementById('user-form');
    if (userForm) {
        userForm.addEventListener('submit', function(e) {
            e.preventDefault();

            if (!userForm.checkValidity()) {
                e.stopPropagation();
                userForm.classList.add('was-validated');
                return;
            }

            const payload = {
                action: 'user_save',
                id: document.getElementById('user-id').value,
                name: document.getElementById('user-name').value.trim(),
                email: document.getElementById('user-email').value.trim(),
                phone: document.getElementById('user-phone').value.trim(),
                role_id: document.getElementById('user-role').value,
                status: document.getElementById('user-status').value,
                password: document.getElementById('user-password').value
            };

            Swal.fire({
                title: 'Saving Profile Coordinates...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            fetch('/globetrek-adventures/controllers/AdminController.php?action=user_save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Profile Synchronized!',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        const modalEl = document.getElementById('userModal');
                        if (modalEl) {
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }
                        userForm.classList.remove('was-validated');
                        loadUsers(3, 'customer-table-body');
                        loadUsers(2, 'staff-table-body');
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Save Aborted',
                        text: data.message || 'System error validating credentials changes.',
                        confirmButtonColor: '#00a896'
                    });
                }
            })
            .catch(err => {
                console.error("Account payload save failure:", err);
                Swal.fire({ icon: 'error', title: 'Pipeline Failure', text: 'Communication error passing values to central Admin controller.' });
            });
        });
    }

    // Modal Operations Trigger for Edit Mode
    window.triggerEditUser = function(user) {
        document.getElementById('userModalLabel').textContent = "Modify Operational Profile";
        document.getElementById('user-id').value = user.id;
        document.getElementById('user-name').value = user.name;
        document.getElementById('user-email').value = user.email;
        document.getElementById('user-phone').value = user.phone || '';
        document.getElementById('user-role').value = user.role_id;
        document.getElementById('user-status').value = user.status;
        document.getElementById('user-password').value = ''; 
        
        const hintEl = document.getElementById('password-hint');
        if (hintEl) hintEl.classList.remove('d-none'); 

        const modalEl = document.getElementById('userModal');
        if (modalEl) {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }
    }

    // Modal Operations Trigger for Creation Mode
    window.triggerAddUser = function(defaultRole) {
        document.getElementById('userModalLabel').textContent = "Provision New System Account";
        document.getElementById('user-id').value = "0";
        document.getElementById('user-name').value = "";
        document.getElementById('user-email').value = "";
        document.getElementById('user-phone').value = "";
        document.getElementById('user-role').value = defaultRole;
        document.getElementById('user-status').value = "active";
        document.getElementById('user-password').value = "";
        
        const hintEl = document.getElementById('password-hint');
        if (hintEl) hintEl.classList.add('d-none'); 

        const modalEl = document.getElementById('userModal');
        if (modalEl) {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }
    }

    // Soft Account Deactivation Pipeline Trigger
    window.triggerDeleteUser = function(userId) {
        Swal.fire({
            title: 'Deactivate Account?',
            text: 'Are you sure you want to disable access permissions for this profile record? Status maps to inactive.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Suspend Account',
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Revoking permissions context...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                fetch('/globetrek-adventures/controllers/AdminController.php?action=user_delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ id: userId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data && data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Terminated',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            loadUsers(3, 'customer-table-body');
                            loadUsers(2, 'staff-table-body');
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Action Revoked',
                            text: data.message || 'System fault handling deactivation call parameters.',
                            confirmButtonColor: '#00a896'
                        });
                    }
                })
                .catch(err => {
                    console.error("Soft delete execution sequence interruption:", err);
                    Swal.fire({ icon: 'error', title: 'System Error', text: 'Error contacting operations controller routing arrays.' });
                });
            }
        });
    }

    // ============================================================================
    // 3. SYSTEM SECURITY AUDIT LOGS DISPLAY
    // ============================================================================
    function loadLogs() {
        const tbody = document.getElementById('logs-table-body');
        if (!tbody) return;

        fetch('/globetrek-adventures/controllers/AdminController.php?action=log_audit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.success) {
                tbody.innerHTML = '';
                
                if (data.logs.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">No critical threat or firewall system security audit logs recorded.</td></tr>`;
                    return;
                }

                data.logs.forEach(l => {
                    tbody.innerHTML += `
                        <tr>
                            <td class="font-monospace small text-muted">${dateToTime(l.created_at)}</td>
                            <td><strong class="text-dark">${escapeHtml(l.action)}</strong></td>
                            <td><span class="fw-semibold text-secondary">${escapeHtml(l.user_name || 'Anonymous Guest')}</span></td>
                            <td><span class="font-monospace small text-danger bg-danger bg-opacity-10 px-2 py-0.5 rounded">${escapeHtml(l.ip_address || 'N/A')}</span></td>
                            <td class="text-muted small">${escapeHtml(l.details || 'No trace payloads description details string appended.')}</td>
                        </tr>
                    `;
                });
            }
        })
        .catch(err => console.error("Error parsing security transaction log blocks data stream rows:", err));
    }

    // Explicit Sanitizer helper utilities function strings
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    function dateToTime(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        return d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) + ' ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }
});