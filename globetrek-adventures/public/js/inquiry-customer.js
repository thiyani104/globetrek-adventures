// public/js/inquiry-customer.js
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const form = document.getElementById('inquiry-form');
    const trackTableBody = document.querySelector('#track-table tbody');

    // Submit new inquiry
    form.addEventListener('submit', e => {
        e.preventDefault();
        const formData = new URLSearchParams(new FormData(form));
        formData.append('csrf_token', csrfToken);
        fetch('/globetrek-adventures/inquiry/submit-action', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                Swal.fire({icon: 'success', title: 'Sent', text: d.message, timer: 1500, showConfirmButton: false});
                form.reset();
                loadTrackData();
            } else {
                Swal.fire({icon: 'error', title: 'Error', text: d.message});
            }
        })
        .catch(console.error);
    });

    const renderRows = data => {
        trackTableBody.innerHTML = '';
        data.forEach(item => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${item.id}</td>
                <td>${item.subject}</td>
                <td>${item.status}</td>
                <td>${item.created_at}</td>
                <td>${item.reply ? item.reply : ''}</td>
            `;
            trackTableBody.appendChild(tr);
        });
    };

    const loadTrackData = () => {
        fetch('/globetrek-adventures/inquiry/track-data', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: `csrf_token=${encodeURIComponent(csrfToken)}`
        })
        .then(r => r.json())
        .then(d => { if (d.success) renderRows(d.inquiries); })
        .catch(console.error);
    };

    // Initial load of track data
    loadTrackData();
});
