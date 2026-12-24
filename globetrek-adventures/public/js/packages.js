// Packages Management Frontend (public/js/packages.js)

document.addEventListener('DOMContentLoaded', () => {
    loadPackages();
    const form = document.getElementById('add-package-form');
    if (form) {
        form.addEventListener('submit', e => {
            e.preventDefault();
            const data = new FormData(form);
            const payload = {
                title: data.get('title'),
                destination: data.get('destination'),
                duration_days: data.get('duration_days'),
                cost: data.get('cost')
            };
            fetch('../../api/packages.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    Swal.fire({icon:'success',title:'Package added',timer:1500,showConfirmButton:false});
                    form.reset();
                    loadPackages();
                } else {
                    Swal.fire({icon:'error',title:'Error',text:res.message});
                }
            })
            .catch(err => console.error(err));
        });
    }
});

function loadPackages(){
    fetch('../../api/packages.php')
        .then(r=>r.json())
        .then(data=>{
            const tbody = document.getElementById('package-table-body');
            if (!tbody) return;
            tbody.innerHTML='';
            if (data.success && data.packages.length>0){
                data.packages.forEach(p=>{
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${p.id}</td>
                        <td>${p.title}</td>
                        <td>${p.destination}</td>
                        <td>${p.duration_days}</td>
                        <td>$${parseFloat(p.cost).toFixed(2)}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-danger" onclick="deletePackage(${p.id})"><i class="fa-solid fa-trash"></i></button>
                        </td>`;
                    tbody.appendChild(tr);
                });
            } else {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4">No packages found.</td></tr>`;
            }
        })
        .catch(err=>console.error(err));
}

function deletePackage(id){
    Swal.fire({
        title: 'Delete Package?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Delete'
    }).then((result)=>{
        if (result.isConfirmed){
            fetch(`../../api/packages.php?id=${id}`,{method:'DELETE'})
                .then(r=>r.json())
                .then(res=>{
                    if (res.success){
                        Swal.fire({icon:'success',title:'Deleted',timer:1200,showConfirmButton:false});
                        loadPackages();
                    } else {
                        Swal.fire({icon:'error',title:'Error',text:res.message});
                    }
                })
                .catch(err=>console.error(err));
        }
    });
}
