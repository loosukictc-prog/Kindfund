<?php
// Simple server-rendered admin users management page
// This page fetches `/api/v1/users` and calls admin API endpoints.
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Admin — Manage Users</title>
    <link rel="stylesheet" href="/assets/css/app.css" />
    <style>
        .admin-container{max-width:1100px;margin:32px auto;padding:20px;background:#fff;border-radius:8px;box-shadow:0 6px 20px rgba(12,15,20,0.06)}
        table.users{width:100%;border-collapse:collapse}
        table.users th, table.users td{padding:12px 10px;border-bottom:1px solid #eee;text-align:left}
        table.users th{background:#fafafa;font-weight:600;color:#334155}
        .btn{display:inline-block;padding:8px 12px;border-radius:6px;border:1px solid #d1d5db;background:#fff;color:#111;cursor:pointer}
        .btn.primary{background:#0ea5a4;color:#fff;border-color:transparent}
        .btn.warn{background:#f97316;color:#fff;border-color:transparent}
        .muted{color:#6b7280}
        /* modal */
        .modal-backdrop{position:fixed;inset:0;background:rgba(2,6,23,0.5);display:none;align-items:center;justify-content:center}
        .modal{background:#fff;padding:18px;border-radius:8px;max-width:480px;width:100%}
        .modal h3{margin:0 0 12px}
        .form-row{margin-bottom:10px}
        .form-row label{display:block;font-size:13px;color:#374151;margin-bottom:6px}
        .form-row input{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:6px}
    </style>
</head>
<body>
<div class="admin-container">
    <h1>Manage Users</h1>
    <p class="muted">Use this page to change a user's password or require them to change password on next login.</p>

    <table class="users" id="usersTable">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="5" class="muted">Loading…</td></tr>
        </tbody>
    </table>
</div>

<!-- Modal -->
<div class="modal-backdrop" id="modalBackdrop">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <h3 id="modalTitle">Change Password</h3>
        <div class="form-row">
            <label for="modalUser">User</label>
            <input id="modalUser" disabled />
        </div>
        <div class="form-row">
            <label for="newPassword">New password</label>
            <input id="newPassword" type="password" placeholder="Minimum 8 characters" />
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px">
            <button class="btn" id="cancelBtn">Cancel</button>
            <button class="btn primary" id="saveBtn">Save</button>
        </div>
        <p id="modalMsg" class="muted" style="margin-top:8px"></p>
    </div>
</div>

<script>
(function(){
    const usersTable = document.getElementById('usersTable').querySelector('tbody');
    const modal = document.getElementById('modalBackdrop');
    const modalUser = document.getElementById('modalUser');
    const newPassword = document.getElementById('newPassword');
    const saveBtn = document.getElementById('saveBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const modalMsg = document.getElementById('modalMsg');
    let currentUserId = null;

    function authHeaders(){
        const headers = {'Content-Type':'application/json'};
        try{
            const t = localStorage.getItem('token') || localStorage.getItem('accessToken');
            if(t) headers['Authorization'] = 'Bearer ' + t;
        }catch(e){}
        return headers;
    }

    async function fetchUsers(){
        usersTable.innerHTML = '<tr><td colspan="5" class="muted">Loading…</td></tr>';
        const res = await fetch('/api/v1/users', {headers: authHeaders()});
        if(!res.ok){ usersTable.innerHTML = '<tr><td colspan="5" class="muted">Failed to load users</td></tr>'; return; }
        const data = await res.json();
        renderUsers(data.data || data);
    }

    function renderUsers(list){
        if(!Array.isArray(list) || list.length===0) { usersTable.innerHTML = '<tr><td colspan="5" class="muted">No users found</td></tr>'; return; }
        usersTable.innerHTML = '';
        list.forEach((u, i)=>{
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${i+1}</td>
                <td>${escapeHtml(u.name||u.username||'—')}</td>
                <td>${escapeHtml(u.email||'—')}</td>
                <td>${escapeHtml(u.role||'—')}</td>
                <td>
                    <button class="btn" data-id="${u.id}" data-name="${escapeAttr(u.name||u.username||'User')}">Change Password</button>
                    <button class="btn warn" data-toggle-id="${u.id}" data-required="${u.must_change_password?1:0}">${u.must_change_password? 'Unset Require' : 'Require Change'}</button>
                </td>
            `;
            usersTable.appendChild(tr);
        });
    }

    function escapeHtml(s){ return String(s).replace(/[&<>\"]/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])); }
    function escapeAttr(s){ return String(s).replace(/"/g,'&quot;'); }

    // Delegate click
    usersTable.addEventListener('click', (e)=>{
        const btn = e.target.closest('button'); if(!btn) return;
        const id = btn.dataset.id;
        const toggleId = btn.dataset.toggleId;
        if(id){
            // Open modal to change password
            currentUserId = id;
            modalUser.value = btn.dataset.name || '';
            newPassword.value = '';
            modalMsg.textContent = '';
            modal.style.display = 'flex';
        } else if(toggleId){
            const require = !(btn.dataset.required=='1');
            btn.disabled = true;
            fetch(`/api/v1/users/${toggleId}/require-password-change`, {
                method:'POST',
                headers: authHeaders(),
                body: JSON.stringify({require: require})
            }).then(r=>r.json()).then(j=>{
                btn.disabled = false;
                if(j && (j.success || j.updated)){
                    fetchUsers();
                } else {
                    alert(j.message || 'Failed');
                }
            }).catch(err=>{btn.disabled=false; alert('Error');});
        }
    });

    cancelBtn.addEventListener('click', ()=>{ modal.style.display='none'; });

    saveBtn.addEventListener('click', async ()=>{
        const pwd = newPassword.value.trim();
        if(pwd.length < 8){ modalMsg.textContent = 'Password must be at least 8 characters.'; return; }
        saveBtn.disabled = true; modalMsg.textContent = 'Saving…';
        try{
            const res = await fetch(`/api/v1/users/${currentUserId}/password`, {
                method:'POST', headers: authHeaders(), body: JSON.stringify({password: pwd})
            });
            const j = await res.json();
            saveBtn.disabled = false;
            if(res.ok && (j.success||j.updated)){
                modalMsg.textContent = 'Password updated.'; setTimeout(()=>{ modal.style.display='none'; },900);
                fetchUsers();
            } else {
                modalMsg.textContent = j.message || 'Failed to update password';
            }
        }catch(e){ saveBtn.disabled=false; modalMsg.textContent='Network error'; }
    });

    // click outside to close
    modal.addEventListener('click', (e)=>{ if(e.target===modal) modal.style.display='none'; });

    // initial load
    fetchUsers();
})();
</script>
</body>
</html>
