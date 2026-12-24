// public/js/hotel-management.js
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const tableBody = document.querySelector('#hotel-table tbody');
    const addForm = document.getElementById('add-hotel-form');
    const editForm = document.getElementById('edit-hotel-form');

    // Render rows
    const renderRows = (hotels) => {
        tableBody.innerHTML = '';
        hotels.forEach(h => {
            const tr = document.createElement('tr');
            tr.dataset.id = h.id;
            tr.innerHTML = `
                <td>${h.id}</td>
                <td class="name">${h.name}</td>
                <td class="address">${h.address}</td>
                <td class="city">${h.city}</td>
                <td class="state">${h.state}</td>
                <td class="zip">${h.zip}</td>
                <td class="rating">${h.rating}</td>
                <td class="description">${h.description}</td>
                <td>
                    <button class="btn btn-sm btn-primary edit-btn" data-bs-toggle="modal" data-bs-target="#editHotelModal">Edit</button>
                    <button class="btn btn-sm btn-danger delete-btn" data-id="${h.id}">Delete</button>
                </td>`;
            tableBody.appendChild(tr);
        });
        attachRowEvents();
    };

    const loadHotels = () => {
        fetch('/globetrek-adventures/hotels/data', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: `csrf_token=${encodeURIComponent(csrfToken)}`
        })
        .then(r => r.json())
        .then(d => { if (d.success) renderRows(d.hotels); })
        .catch(console.error);
    };

    const attachRowEvents = () => {
        // Edit button
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', e => {
                const tr = e.target.closest('tr');
                document.getElementById('edit-id').value = tr.dataset.id;
                document.getElementById('edit-name').value = tr.querySelector('.name').textContent.trim();
                document.getElementById('edit-address').value = tr.querySelector('.address').textContent.trim();
                document.getElementById('edit-city').value = tr.querySelector('.city').textContent.trim();
                document.getElementById('edit-state').value = tr.querySelector('.state').textContent.trim();
                document.getElementById('edit-zip').value = tr.querySelector('.zip').textContent.trim();
                document.getElementById('edit-rating').value = tr.querySelector('.rating').textContent.trim();
                document.getElementById('edit-description').value = tr.querySelector('.description').textContent.trim();
            });
        });
        // Delete button
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', e => {
                const id = btn.dataset.id;
                Swal.fire({
                    title: 'Confirm Delete',
                    text: 'Are you sure you want to delete this hotel?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Delete'
                }).then(res => {
                    if (res.isConfirmed) {
                        const formData = new URLSearchParams();
                        formData.append('csrf_token', csrfToken);
                        formData.append('id', id);
                        fetch('/globetrek-adventures/hotels/delete', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
                            body: formData
                        })
                        .then(r => r.json())
                        .then(d => {
                            if (d.success) {
                                Swal.fire({icon: 'success', title: 'Deleted', text: d.message, timer: 1500, showConfirmButton: false});
                                loadHotels();
                            } else {
                                Swal.fire({icon: 'error', title: 'Error', text: d.message});
                            }
                        })
                        .catch(console.error);
                    }
                });
            });
        });
    };

    // Add hotel submit
    addForm.addEventListener('submit', e => {
        e.preventDefault();
        const formData = new URLSearchParams(new FormData(addForm));
        formData.append('csrf_token', csrfToken);
        fetch('/globetrek-adventures/hotels/create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: formData
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                Swal.fire({icon: 'success', title: 'Added', text: d.message, timer: 1500, showConfirmButton: false});
                const modalEl = document.getElementById('addHotelModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
                addForm.reset();
                loadHotels();
            } else {
                Swal.fire({icon: 'error', title: 'Error', text: d.message});
            }
        })
        .catch(console.error);
    });

    // Edit hotel submit
    editForm.addEventListener('submit', e => {
        e.preventDefault();
        const formData = new URLSearchParams(new FormData(editForm));
        formData.append('csrf_token', csrfToken);
        fetch('/globetrek-adventures/hotels/edit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: formData
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                Swal.fire({icon: 'success', title: 'Updated', text: d.message, timer: 1500, showConfirmButton: false});
                const modal = bootstrap.Modal.getInstance(document.getElementById('editHotelModal'));
                if (modal) modal.hide();
                loadHotels();
            } else {
                Swal.fire({icon: 'error', title: 'Error', text: d.message});
            }
        })
        .catch(console.error);
    });

    // Initial load
    loadHotels();
});
