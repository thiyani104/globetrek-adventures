document.addEventListener('DOMContentLoaded', () => {
    loadTransports();
    
    const form = document.getElementById('addForm');
    if (form) {
        form.addEventListener('submit', e => {
            e.preventDefault();
            const data = new FormData(form);
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            
            const payload = {
                provider_name: data.get('provider_name'),
                type: data.get('type'),
                category: data.get('category'),
                vehicle_number: data.get('vehicle_number'),
                capacity: data.get('capacity'),
                price: data.get('price'),
                departure_location: data.get('departure_location'),
                arrival_location: data.get('arrival_location'),
                status: data.get('status') || 'active',
                csrf_token: csrfToken
            };
            
            Swal.fire({
                title: 'Deploying Fleet Service...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            
            fetch('/globetrek-adventures/transport/create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(res => {
                Swal.close();
                if (res.success) {
                    Swal.fire({icon:'success',title:'Fleet Resource Registered!',timer:1500,showConfirmButton:false});
                    form.reset();
                    const modalEl = document.getElementById('addModal');
                    if (modalEl) {
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        if (modalInstance) modalInstance.hide();
                    }
                    loadTransports();
                } else {
                    Swal.fire({icon:'error',title:'Registration Failed',text:res.message});
                }
            })
            .catch(err => {
                console.error(err);
                Swal.close();
            });
        });
    }
});

function loadTransports(){
    const container = document.getElementById('transportCardsGrid');
    const table = document.getElementById('servicesTable');
    if (!container && !table) return;
    
    const userRole = (container || table).getAttribute('data-role') || 'customer';
    const isAdminOrStaff = (userRole === 'admin' || userRole === 'staff');

    fetch('/globetrek-adventures/transport/data')
        .then(r => r.json())
        .then(data => {
            const servicesList = data.services || data.data || [];
            
            // Render for Administration Table Control Grid
            if (table) {
                const tbody = table.querySelector('tbody');
                if (!tbody) return;
                tbody.innerHTML = '';
                
                if (servicesList.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No transport deployment logs found.</td></tr>`;
                    return;
                }

                servicesList.forEach(s => {
                    const tr = document.createElement('tr');
                    tr.className = "align-middle text-start";
                    tr.innerHTML = `
                        <td><strong>#TR-${s.id.toString().padStart(4, '0')}</strong></td>
                        <td><div class="fw-bold text-dark">${escapeHtml(s.provider_name)}</div><small class="text-muted font-monospace">${escapeHtml(s.vehicle_number || 'N/A')}</small></td>
                        <td><span class="badge bg-dark text-capitalize text-white border">${escapeHtml(s.type)}</span></td>
                        <td><span class="badge bg-light text-dark border">${escapeHtml(s.category || 'Standard')}</span></td>
                        <td><small class="fw-semibold text-muted text-uppercase">${escapeHtml(s.departure_location || 'Flexible')} ➔ ${escapeHtml(s.arrival_location || 'Flexible')}</small></td>
                        <td><i class="fa-solid fa-users me-1 text-muted"></i>${s.capacity} Seats</td>
                        <td class="fw-bold text-success">$${parseFloat(s.price).toFixed(2)}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-danger px-2.5 rounded-pill" onclick="deleteTransport(${s.id})"><i class="fa-solid fa-trash-can"></i></button>
                        </td>`;
                    tbody.appendChild(tr);
                });
                return;
            }

            // Render for Customer Interactive Marketplace Layout Board
            if (container) {
                container.innerHTML = '';
                if (servicesList.length === 0) {
                    container.innerHTML = `<div class="col-12 text-center py-5 text-muted"><i class="fa-solid fa-car-rear fa-3x mb-3 text-muted" style="opacity:0.4;"></i><p>No transits match your customized itinerary metrics.</p></div>`;
                    return;
                }

                servicesList.forEach(s => {
                    if (s.status.toLowerCase() !== 'active') return;
                    
                    let typeIcon = 'fa-car';
                    if (s.type === 'flight') typeIcon = 'fa-plane-departure';
                    if (s.type === 'train') typeIcon = 'fa-train-subway';
                    if (s.type === 'car_rental') typeIcon = 'fa-truck-pickup';

                    const card = document.createElement('div');
                    card.className = "col-md-6 col-lg-4";
                    card.innerHTML = `
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                            <div class="p-4 bg-dark text-white position-relative" style="background-image: linear-gradient(135deg, #212529 0%, #343a40 100%);">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge rounded-pill px-3 py-1.5 text-uppercase small tracking-wider" style="font-size:0.65rem; background-color: #008B8B;">${escapeHtml(s.category || 'Standard')}</span>
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width:40px; height:40px; background:rgba(255,255,255,0.12); backdrop-filter:blur(8px);"><i class="fa-solid ${typeIcon} fs-5"></i></div>
                                </div>
                                <h3 class="h5 fw-bold mb-1 font-heading text-truncate text-white" title="${escapeHtml(s.provider_name)}">${escapeHtml(s.provider_name)}</h3>
                                <p class="small text-white-50 font-monospace mb-0" style="font-size:0.75rem;"><i class="fa-solid fa-fingerprint me-1"></i>Fleet ID: ${escapeHtml(s.vehicle_number || 'N/A')}</p>
                            </div>
                            <div class="card-body p-4 text-start d-flex flex-column justify-content-between">
                                <div class="mb-4">
                                    <div class="d-flex align-items-center mb-3 bg-light p-2.5 rounded-3 border">
                                        <div class="me-2 text-info" style="color: #008B8B !important;"><i class="fa-solid fa-route fa-lg"></i></div>
                                        <div class="small text-truncate text-dark">
                                            <span class="fw-bold d-block text-dark">${escapeHtml(s.departure_location || 'Flexible Route Origin')}</span>
                                            <span class="text-muted d-block font-heading" style="font-size:0.7rem; line-height:1; margin: 2px 0;">TRANSIT BOUNDARY</span>
                                            <span class="fw-bold d-block text-dark">${escapeHtml(s.arrival_location || 'Flexible Route Terminus')}</span>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-3 text-muted small">
                                        <span><i class="fa-solid fa-user-group me-1.5 text-secondary"></i>Capacity: <strong>${s.capacity} Seats</strong></span>
                                        <span><i class="fa-solid fa-shield-halved me-1.5 text-success"></i>Insured Fleet</span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-auto">
                                    <div>
                                        <span class="text-muted small d-block font-heading" style="font-size:0.65rem; text-uppercase; tracking-wider; margin-bottom:-2px;">Flat Package Rate</span>
                                        <span class="fs-4 fw-extrabold text-dark fw-bold">$${parseFloat(s.price).toFixed(2)}</span>
                                    </div>
                                    <button class="btn btn-sm btn-dark rounded-pill px-4 fw-bold shadow-sm py-2" onclick="bookVehicle(${s.id})" style="background-color: #008B8B; border-color: #008B8B;">
                                        <i class="fa-solid fa-circle-check me-1"></i>Select Ride
                                    </button>
                                </div>
                            </div>
                        </div>`;
                    container.appendChild(card);
                });
            }
        })
        .catch(err => console.error(err));
}

function bookVehicle(id) {
    Swal.fire({
        title: 'Reserve Transport?',
        text: 'Confirm your transit choice to integrate this vehicle package parameter into your AI dynamic tour schedule itinerary layers.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#008B8B',
        cancelButtonColor: '#adb5bd',
        confirmButtonText: 'Yes, Lock Reservation'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.showLoading();
            fetch('/globetrek-adventures/transport/book', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ vehicle_id: id })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    Swal.fire('Ride Secured!', res.message || 'Transit metrics verified and pinned to route history layer.', 'success');
                } else {
                    Swal.fire('Booking Dropped', res.message || 'Transaction could not be packaged.', 'error');
                }
            })
            .catch(() => Swal.fire('Error Connection Failed', 'Unable to resolve server routing protocols.', 'error'));
        }
    });
}

function deleteTransport(id){
    Swal.fire({
        title: 'Purge Fleet Registry?',
        text: 'This will permanently remove this operational transit resource matrix line out of database logs.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#adb5bd',
        confirmButtonText: 'Confirm Delete'
    }).then((result)=>{
        if (result.isConfirmed){
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch(`/globetrek-adventures/transport/delete`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id, csrf_token: csrfToken })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success){
                    Swal.fire({icon:'success',title:'Purged out of logs.',timer:1200,showConfirmButton:false});
                    loadTransports();
                } else {
                    Swal.fire({icon:'error',title:'Action Denied',text:res.message});
                }
            })
            .catch(err => console.error(err));
        }
    });
}

function escapeHtml(str) {
    if (!str) return '';
    return str.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}