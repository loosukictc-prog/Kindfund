<?php
$pageTitle = 'User Management';
$activeNav = 'users';
require __DIR__ . '/_layout.php';
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
?>
<style>
  .adm-card{background:var(--bg-card,#fff);border-radius:12px;border:1px solid var(--border,#E2E8F0);overflow:hidden;margin-bottom:20px}
  .adm-card-hd{padding:16px 20px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
  .adm-card-title{font-size:14px;font-weight:700;display:flex;align-items:center;gap:8px}
  .adm-card-bd{padding:18px 20px}
  .user-stats{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:20px}
  .u-stat{background:var(--bg-card,#fff);border-radius:10px;padding:14px 18px;border:1px solid var(--border,#E2E8F0);min-width:120px;text-align:center}
  .u-stat .val{font-size:22px;font-weight:800}
  .u-stat .lbl{font-size:12px;color:var(--text-muted,#64748B)}
  .filters{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:14px}
  .search-box{padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text,#0F172A);width:200px}
  .search-box:focus{outline:none;border-color:#1E50D5}
  .role-filter{padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text,#0F172A)}
  .role-filter:focus{outline:none;border-color:#1E50D5}
  .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(3px);z-index:200;display:flex;align-items:center;justify-content:center;padding:20px}
  .modal{background:var(--bg-card,#fff);border-radius:14px;width:100%;max-width:500px;box-shadow:0 20px 48px rgba(0,0,0,.15);animation:modalIn .2s ease}
  @keyframes modalIn{from{transform:translateY(16px);opacity:0}to{transform:none;opacity:1}}
  .modal-hd{padding:20px 24px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between}
  .modal-title{font-size:16px;font-weight:700}
  .modal-close{background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-muted,#64748B);width:30px;height:30px;border-radius:6px;display:flex;align-items:center;justify-content:center}
  .modal-close:hover{background:#FEE2E2;color:#DC2626}
  .modal-bd{padding:22px 24px}
  .modal-ft{padding:16px 24px;border-top:1px solid var(--border,#E2E8F0);display:flex;justify-content:flex-end;gap:8px}
  .form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:14px}
  .form-group label{font-size:13px;font-weight:600;color:var(--text,#0F172A)}
  .form-group input,.form-group select{padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;background:var(--bg,#F0F4FA);color:var(--text,#0F172A)}
  .form-group input:focus,.form-group select:focus{outline:none;border-color:#1E50D5;box-shadow:0 0 0 3px #EBF0FF}
  .action-btns{display:flex;gap:5px}
</style>

<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:22px">
  <div>
    <h1 style="font-size:20px;font-weight:800;margin:0">User Management</h1>
    <p style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px">Create, edit, and manage all system accounts</p>
  </div>
  <button class="btn btn-primary" onclick="openCreateUser()">+ Add User</button>
</div>

<div class="user-stats">
  <div class="u-stat"><div class="val" id="stat-total">—</div><div class="lbl">Total Users</div></div>
  <div class="u-stat"><div class="val" id="stat-active" style="color:#059669">—</div><div class="lbl">Active</div></div>
  <div class="u-stat"><div class="val" id="stat-inactive" style="color:#DC2626">—</div><div class="lbl">Inactive</div></div>
  <div class="u-stat"><div class="val" id="stat-admins" style="color:#7C3AED">—</div><div class="lbl">Admins</div></div>
</div>

<div class="adm-card">
  <div class="adm-card-hd">
    <div class="adm-card-title">👤 All Users</div>
    <div class="filters">
      <input class="search-box" id="user-search" placeholder="Search name or email…" oninput="filterUsers()">
      <select class="role-filter" id="role-filter" onchange="filterUsers()">
        <option value="">All Roles</option>
        <option value="super_admin">Super Admin</option>
        <option value="director">Director</option>
        <option value="home_manager">Home Manager</option>
        <option value="finance_officer">Finance Officer</option>
        <option value="hr_admin">HR Admin</option>
      </select>
      <button class="btn btn-secondary btn-sm" onclick="loadUsers()">↺</button>
    </div>
  </div>
  <div class="adm-card-bd" id="users-table">
    <div style="text-align:center;padding:32px"><div class="spinner"></div></div>
  </div>
</div>

<!-- Create / Edit Modal -->
<div id="user-modal" class="modal-overlay" style="display:none">
  <div class="modal">
    <div class="modal-hd">
      <span class="modal-title" id="modal-title">Add User</span>
      <button class="modal-close" onclick="closeModal()">×</button>
    </div>
    <div class="modal-bd">
      <input type="hidden" id="edit-id">
      <div class="form-group">
        <label>Full Name *</label>
        <input id="f-name" placeholder="e.g. Jane Doe">
      </div>
      <div class="form-group">
        <label>Email *</label>
        <input id="f-email" type="email" placeholder="jane@kindfund.org">
      </div>
      <div class="form-group">
        <label>Role *</label>
        <select id="f-role">
          <option value="super_admin">Super Admin</option>
          <option value="director">Director</option>
          <option value="home_manager">Home Manager</option>
          <option value="finance_officer">Finance Officer</option>
          <option value="hr_admin">HR Admin</option>
          <option value="hr_manager">HR Manager</option>
          <option value="payroll_officer">Payroll Officer</option>
        </select>
      </div>
      <div class="form-group" id="pass-group">
        <label>Password *</label>
        <input id="f-pass" type="password" placeholder="Minimum 8 characters">
      </div>
    </div>
    <div class="modal-ft">
      <button class="btn btn-secondary" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="modal-save-btn" onclick="saveUser()">Create User</button>
    </div>
  </div>
</div>

<!-- Change Password Modal -->
<div id="pwd-modal" class="modal-overlay" style="display:none">
  <div class="modal" style="max-width:400px">
    <div class="modal-hd">
      <span class="modal-title">Change Password</span>
      <button class="modal-close" onclick="document.getElementById('pwd-modal').style.display='none'">×</button>
    </div>
    <div class="modal-bd">
      <input type="hidden" id="pwd-uid">
      <div class="form-group">
        <label>New Password *</label>
        <input id="pwd-new" type="password" placeholder="Minimum 8 characters">
      </div>
      <div class="form-group">
        <label>Confirm Password *</label>
        <input id="pwd-confirm" type="password" placeholder="Repeat new password">
      </div>
    </div>
    <div class="modal-ft">
      <button class="btn btn-secondary" onclick="document.getElementById('pwd-modal').style.display='none'">Cancel</button>
      <button class="btn btn-primary" onclick="doChangePassword()">Update Password</button>
    </div>
  </div>
</div>

<script>
(function(){
  const API=window.admAPI, H=window.admHeaders;
  let allUsers=[];

  async function loadUsers(){
    const el=document.getElementById('users-table');
    el.innerHTML='<div style="text-align:center;padding:32px"><div class="spinner"></div></div>';
    try{
      const r=await fetch(API+'/users?per_page=100',{headers:H()});
      if(!r.ok) throw new Error();
      const j=await r.json(); allUsers=j.data||[];
      // Stats
      document.getElementById('stat-total').textContent=allUsers.length;
      document.getElementById('stat-active').textContent=allUsers.filter(u=>u.is_active).length;
      document.getElementById('stat-inactive').textContent=allUsers.filter(u=>!u.is_active).length;
      document.getElementById('stat-admins').textContent=allUsers.filter(u=>u.role==='super_admin').length;
      renderTable(allUsers);
    }catch(e){el.innerHTML='<div style="color:var(--text-muted,#64748B);text-align:center;padding:24px">Could not load users.</div>';}
  }

  function renderTable(users){
    const el=document.getElementById('users-table');
    if(!users.length){el.innerHTML='<div style="text-align:center;padding:32px;color:var(--text-muted,#64748B)">No users found.</div>';return;}
    el.innerHTML=`<div class="table-wrap"><table>
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>${users.map(u=>`<tr>
        <td><strong>${u.name}</strong></td>
        <td style="color:var(--text-muted,#64748B)">${u.email}</td>
        <td><span class="badge badge-info">${u.role_name||u.role}</span></td>
        <td><span class="badge ${u.is_active?'badge-success':'badge-danger'}">${u.is_active?'Active':'Inactive'}</span></td>
        <td><div class="action-btns">
          <button class="btn btn-secondary btn-sm" onclick="openChangePwd(${u.id})">🔑 Password</button>
          <button class="btn btn-danger btn-sm" onclick="deleteUser(${u.id},'${u.name.replace(/'/g,"\\'")}')">Delete</button>
        </div></td>
      </tr>`).join('')}</tbody></table></div>`;
  }

  window.filterUsers=function(){
    const q=document.getElementById('user-search').value.toLowerCase();
    const role=document.getElementById('role-filter').value;
    renderTable(allUsers.filter(u=>{
      const nameMatch=!q||(u.name||'').toLowerCase().includes(q)||(u.email||'').toLowerCase().includes(q);
      const roleMatch=!role||u.role===role;
      return nameMatch&&roleMatch;
    }));
  };

  window.openCreateUser=function(){
    document.getElementById('edit-id').value='';
    document.getElementById('f-name').value='';
    document.getElementById('f-email').value='';
    document.getElementById('f-pass').value='';
    document.getElementById('pass-group').style.display='';
    document.getElementById('modal-title').textContent='Add User';
    document.getElementById('modal-save-btn').textContent='Create User';
    document.getElementById('user-modal').style.display='flex';
  };

  window.closeModal=function(){ document.getElementById('user-modal').style.display='none'; };

  window.saveUser=async function(){
    const name=document.getElementById('f-name').value.trim();
    const email=document.getElementById('f-email').value.trim();
    const role=document.getElementById('f-role').value;
    const pass=document.getElementById('f-pass').value;
    if(!name||!email||!pass){admToast('Required fields missing','','error');return;}
    const btn=document.getElementById('modal-save-btn');
    btn.disabled=true; btn.textContent='Saving…';
    try{
      const r=await fetch(API+'/users',{method:'POST',headers:H(),body:JSON.stringify({name,email,role,password:pass})});
      const j=await r.json();
      if(j.success){closeModal();loadUsers();admToast('User created',name+' added successfully','success');}
      else admToast('Error',j.message||'Could not create user','error');
    }catch(e){admToast('Error','Network error','error');}
    btn.disabled=false; btn.textContent='Create User';
  };

  window.deleteUser=async function(id,name){
    if(!confirm('Delete user "'+name+'"? This cannot be undone.')) return;
    try{
      const r=await fetch(API+'/users/'+id,{method:'DELETE',headers:H()});
      const j=await r.json();
      if(j.success){loadUsers();admToast('User deleted',name+' removed','warning');}
      else admToast('Error',j.message||'Could not delete','error');
    }catch(e){admToast('Error','Network error','error');}
  };

  window.openChangePwd=function(id){
    document.getElementById('pwd-uid').value=id;
    document.getElementById('pwd-new').value='';
    document.getElementById('pwd-confirm').value='';
    document.getElementById('pwd-modal').style.display='flex';
  };

  window.doChangePassword=async function(){
    const id=document.getElementById('pwd-uid').value;
    const np=document.getElementById('pwd-new').value;
    const cp=document.getElementById('pwd-confirm').value;
    if(!np||np.length<8){admToast('Password too short','Minimum 8 characters','error');return;}
    if(np!==cp){admToast('Passwords do not match','','error');return;}
    try{
      const r=await fetch(API+'/users/'+id+'/password',{method:'POST',headers:H(),body:JSON.stringify({password:np})});
      const j=await r.json();
      if(j.success){document.getElementById('pwd-modal').style.display='none';admToast('Password updated','','success');}
      else admToast('Error',j.message||'Could not update','error');
    }catch(e){admToast('Error','Network error','error');}
  };

  loadUsers();
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
