document.addEventListener('DOMContentLoaded', function() {
    // Select the form element
    const form = document.getElementById('add-hotel-form');
    
    // Bind submission events if the admin card exists on screen
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // Prevents browser from reloading with URL query parameters
            
            const data = new FormData(form);
            const payload = {
                name: data.get('name'),
                location: data.get('location'),
                star_rating: parseInt(data.get('star_rating'), 10) || 5,
                price_per_night: parseFloat(data.get('price_per_night')) || 0.00,
                contact_phone: data.get('contact_phone') || '',
                email: data.get('email') || ''
            };
            
            // Trigger visual processing feedback loading wheel
            Swal.fire({
                title: 'Saving Record...',
                text: 'Writing hotel parameters into database entries.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            
            fetch('/globetrek-adventures/api/hotels.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(res => {
                Swal.close();
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'Hotel Added!', text: 'Database updated successfully.', timer: 1500, showConfirmButton: false });
                    form.reset();
                    loadHotels();
                } else {
                    Swal.fire({ icon: 'error', title: 'Operation Failed', text: res.message });
                }
            })
            .catch(err => {
                console.error('Error posting hotel details:', err);
                Swal.close();
            });
        });
    }

    // Always attempt initial data load sequence
    loadHotels();
});

function loadHotels() {
    const roleFlagElement = document.getElementById('user-role-flag');
    if (!roleFlagElement) return;
    
    const roleFlag = roleFlagElement.value;

    fetch('/globetrek-adventures/api/hotels.php')
        .then(r => r.json())
        .then(data => {
            if (roleFlag === 'admin' || roleFlag === 'staff') {
                // 🛠️ ADMIN TABLE RENDER
                const tbody = document.getElementById('hotel-table-body');
                if (!tbody) return;
                tbody.innerHTML = '';
                
                if (data.success && data.hotels.length > 0) {
                    data.hotels.forEach(h => {
                        let stars = '⭐'.repeat(parseInt(h.star_rating, 10) || 5);
                        const tr = document.createElement('tr');
                        tr.className = "align-middle text-start";
                        // 🟢 FIXED: Wrapped explicitly in backticks (``) to ensure dynamic variable evaluation
                        tr.innerHTML = `
                            <td><strong>#H-${h.id}</strong></td>
                            <td><span class="fw-bold text-dark">${h.name}</span></td>
                            <td>${h.location}</td>
                            <td><span class="text-warning small">${stars}</span></td>
                            <td><strong>$${parseFloat(h.price_per_night).toFixed(2)}</strong></td>
                            <td>${h.contact_phone || 'N/A'}</td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-danger rounded-circle" onclick="deleteHotel(${h.id})" style="width:36px; height:36px; display:inline-flex; align-items:center; justify-content:center;"><i class="fa-solid fa-trash"></i></button>
                            </td>`;
                        tbody.appendChild(tr);
                    });
                } else {
                    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">No hotels registered.</td></tr>`;
                }
            } else {
                // 👤 CUSTOMER GRID SHOWROOM RENDER
                const gridContainer = document.getElementById('hotel-customer-grid');
                if (!gridContainer) return;
                gridContainer.innerHTML = '';
                
                if (data.success && data.hotels.length > 0) {
                    data.hotels.forEach(h => {
                        let stars = '⭐'.repeat(parseInt(h.star_rating, 10) || 5);
                        const cardWrapper = document.createElement('div');
                        cardWrapper.className = 'col-md-6 col-lg-4';
                        // 🟢 FIXED: Kept wrapped safely in backticks (``)
                        cardWrapper.innerHTML = `
                            <div class="card h-100 hotel-card-custom border-0 shadow-sm bg-white overflow-hidden">
                                <div style="height:160px; background: linear-gradient(45deg, #f3fbf9, #e6f7f4);" class="d-flex align-items-center justify-content-center text-muted">
                                    <i class="fa-solid fa-hotel fa-3x" style="color:var(--primary-teal); opacity:0.25;"></i>
                                </div>
                                <div class="card-body p-4 d-flex flex-column text-start">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-warning small">${stars}</span>
                                        <span class="badge bg-light text-success fw-bold">Verified Stay</span>
                                    </div>
                                    <h4 class="h5 fw-bold text-dark mb-1">${h.name}</h4>
                                    <p class="text-muted small mb-3"><i class="fa-solid fa-location-dot me-1"></i> ${h.location}</p>
                                    
                                    <div class="d-flex align-items-center justify-content-between mt-auto pt-3 border-top">
                                        <div>
                                            <span class="text-muted small d-block">Price / Night</span>
                                            <span class="fs-5 fw-extrabold text-primary-teal">$${parseFloat(h.price_per_night).toFixed(2)}</span>
                                        </div>
                                        <button class="btn btn-premium-primary btn-sm px-3 py-2 rounded-pill fw-bold" onclick="bookHotelClient('${h.name}', '${h.price_per_night}')">
                                            Book Stay <i class="fa-solid fa-chevron-right small ms-1"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>`;
                        gridContainer.appendChild(cardWrapper);
                    });
                } else {
                    gridContainer.innerHTML = `<div class="col-12 text-center py-5 text-muted">No premium stay options listed currently. Check back later!</div>`;
                }
            }
        })
        .catch(err => console.error('Error fetching data assets:', err));
}

function bookHotelClient(hotelName, ratePrice) {
    Swal.fire({
        title: 'Reserve Accommodations',
        html: `Would you like to register a premium stay check-in at <strong>${hotelName}</strong> valued at <strong>$${parseFloat(ratePrice).toFixed(2)}</strong> per night?`,
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: 'Confirm Stay & Generate Invoice',
        confirmButtonColor: '#008B8B',
        cancelButtonColor: '#adb5bd'
    }).then((result) => {
        if (result.isConfirmed) {
            
            // Dispatch background payload request directly to our new endpoint
            fetch('/globetrek-adventures/api/book_hotel.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    hotel_name: hotelName,
                    price_per_night: parseFloat(ratePrice)
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Stay Locked In!',
                        text: 'Preparing your billing confirmation details...',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        // 🟢 Open up a custom browser layout window displaying our print parameters
                        if (data.booking_id) {
                            window.open(`/globetrek-adventures/invoice/hotel?booking_id=${data.booking_id}`, '_blank');
                        }
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Booking Failed', text: data.message });
                }
            })
            .catch(err => console.error('Error reserving accommodations:', err));
        }
    });
}


function deleteHotel(id) {
    Swal.fire({
        title: 'Remove This Hotel?',
        text: 'This action changes status context flags to inactive.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#adb5bd',
        confirmButtonText: 'Yes, remove it!'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/globetrek-adventures/api/hotels.php?id=${id}`, { method: 'DELETE' })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Removed!', text: 'Hotel successfully marked inactive.', timer: 1200, showConfirmButton: false });
                        loadHotels();
                    }
                });
        }
    });
}