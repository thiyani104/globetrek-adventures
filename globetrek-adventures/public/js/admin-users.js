// public/js/admin-users.js
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const searchInput = document.getElementById('search-input');
    const searchBtn = document.getElementById('search-btn');
    const usersTableBody = document.querySelector('#users-table tbody');
    const editForm = document.getElementById('edit-user-form');

    // Helper to render rows
    const renderRows = (users) => {
        usersTableBody.innerHTML = '';
        users.forEach(u => {
            const tr = document.createElement('tr');
            tr.dataset.id = u.id;
            tr.innerHTML = `
                <td>${u.id}</td>
                <td class="name">${u.name}</td>
                <td class="email">${u.email}</td>
                <td class="role" data-role-id="${u.role_id}">${u.role_name}</td>
                <td class="status">${u.status}</td>
                <td>
                    <button class="btn btn-sm btn-primary edit-btn" data-bs-toggle="modal" data-bs-target="#editUserModal">Edit</button>
                    ${u.status.toLowerCase() === 'active'
                        ? '<button class="btn btn-sm btn-warning toggle-status-btn" data-status="inactive">Deactivate</button>'
                        : '<button class="btn btn-sm btn-success toggle-status-btn" data-status="active">Activate</button>'}
                </td>`;
            usersTableBody.appendChild(tr);
        });
        attachRowEvents();
    };

    const fetchAll = () => {
        fetch('/globetrek-adventures/admin/users/search', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: 'search='
        })
        .then(r => r.json())
        .then(d => { if (d.success) renderRows(d.users); })
        .catch(console.error);
    };

    const attachRowEvents = () => {
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', e => {
                const tr = e.target.closest('tr');
                document.getElementById('edit-user-id').value = tr.dataset.id;
                document.getElementById('edit-user-name').value = tr.querySelector('.name').textContent.trim();
                document.getElementById('edit-user-email').value = tr.querySelector('.email').textContent.trim();
                document.getElementById('edit-user-role').value = tr.querySelector('.role').dataset.roleId;
                document.getElementById('edit-user-status').value = tr.querySelector('.status').textContent.trim().toLowerCase();
            });
        });
        document.querySelectorAll('.toggle-status-btn').forEach(btn => {
            btn.addEventListener('click', e => {
                const tr = e.target.closest('tr');
                const id = tr.dataset.id;
                const newStatus = btn.dataset.status;
                Swal.fire({
                    title: 'Confirm',
                    text: `Set status to ${newStatus}?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#008B8B',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes'
                }).then(res => {
                    if (res.isConfirmed) {
                        const formData = new URLSearchParams();
                        formData.append('csrf_token', csrfToken);
                        formData.append('id', id);
                        formData.append('status', newStatus);
                        fetch('/globetrek-adventures/admin/users/toggle-status', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
                            body: formData
                        })
                        .then(r => r.json())
                        .then(d => {
                            if (d.success) {
                                Swal.fire({icon: 'success', title: 'Updated', text: d.message, timer: 1500, showConfirmButton: false});
                                fetchAll();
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

    // Search
    searchBtn.addEventListener('click', () => {
        const term = searchInput.value.trim();
        const formData = new URLSearchParams();
        formData.append('search', term);
        formData.append('csrf_token', csrfToken);
        fetch('/globetrek-adventures/admin/users/search', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: formData
        })
        .then(r => r.json())
        .then(d => { if (d.success) renderRows(d.users); else Swal.fire({icon: 'error', title: 'Search error', text: d.message}); })
        .catch(console.error);
    });

    // Edit submit
    editForm.addEventListener('submit', e => {
        e.preventDefault();
        const formData = new URLSearchParams(new FormData(editForm));
        fetch('/globetrek-adventures/admin/users/edit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: formData
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                Swal.fire({icon: 'success', title: 'Saved', text: d.message, timer: 1500, showConfirmButton: false});
                const modal = bootstrap.Modal.getInstance(document.getElementById('editUserModal'));
                if (modal) modal.hide();
                fetchAll();
            } else {
                Swal.fire({icon: 'error', title: 'Error', text: d.message});
            }
        })
        .catch(console.error);
    });

    attachRowEvents();
});
