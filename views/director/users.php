<?php
$pageTitle = 'Manage Users';
$activeNav = 'users';
require __DIR__ . '/_layout.php';
?>

<!-- Page header -->
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px">
  <div>
    <div class="page-title">👥 Manage Users</div>
    <div class="page-subtitle">Create accounts, reset passwords, and manage role assignments.</div>
  </div>
  <button class="btn btn-primary btn-sm" id="addUserBtn">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
      <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
    Add User
  </button>
</div>

<!-- Stats row -->
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card">
    <div class="stat-icon">👥</div>
    <div class="stat-value" id="stat-total">—</div>
    <div class="stat-label">Total Users</div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon">✅</div>
    <div class="stat-value" id="stat-active">—</div>
    <div class="stat-label">Active Users</div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon">🏠</div>
    <div class="stat-value" id="stat-managers">—</div>
    <div class="stat-label">Home Managers</div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon">🎯</div>
    <div class="stat-value" id="stat-directors">—</div>
    <div class="stat-label">Directors</div>
  </div>
</div>

<!-- Users table card -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title">All Users</div>
      <div class="card-subtitle">Click a row action to manage passwords or status</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <input type="search" id="userSearch" placeholder="Search name or email…"
        style="padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text,#0F172A);width:220px;font-family:inherit">
      <select id="roleFilter"
        style="padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text,#0F172A);font-family:inherit">
        <option value="">All roles</option>
        <option value="director">Director</option>
        <option value="home_manager">Home Manager</option>
        <option value="finance_officer">Finance Officer</option>
        <option value="super_admin">Super Admin</option>
      </select>
      <button class="btn btn-secondary btn-sm" id="refreshUsers">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <path d="M23 4v6h-6M1 20v-6h6"/>
          <path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/>
        </svg>
        Refresh
      </button>
    </div>
  </div>

  <div class="table-wrap">
    <table id="usersTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Home</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr><td colspan="7">
          <div class="loading-center"><div class="spinner"></div><span>Loading users…</span></div>
        </td></tr>
      </tbody>
    </table>
  </div>

  <div class="card-footer" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px">
    <span id="usersMeta" style="font-size:13px;color:var(--muted,#64748B)"></span>
    <div style="display:flex;gap:6px">
      <button class="btn btn-secondary btn-sm" id="prevPage" disabled>← Prev</button>
      <button class="btn btn-secondary btn-sm" id="nextPage">Next →</button>
    </div>
  </div>
</div>

<!-- ── Add User Modal ─────────────────────────────────────── -->
<div class="modal-overlay" id="addUserModal" style="display:none" role="dialog" aria-modal="true" aria-labelledby="addUserTitle">
  <div class="modal modal-md">
    <div class="modal-header">
      <div class="modal-title" id="addUserTitle">Add User</div>
      <button class="modal-close" id="closeAddUser" aria-label="Close">×</button>
    </div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="form-group form-col-full">
          <label for="au-name">Full Name *</label>
          <input type="text" id="au-name" placeholder="e.g. Jane Wanjiku"
            style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)">
        </div>
        <div class="form-group">
          <label for="au-email">Email Address *</label>
          <input type="email" id="au-email" placeholder="jane@kindfund.com"
            style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)">
        </div>
        <div class="form-group">
          <label for="au-role">Role *</label>
          <select id="au-role"
            style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)">
            <option value="">Select role…</option>
            <option value="home_manager">Home Manager</option>
            <option value="director">Director</option>
            <option value="finance_officer">Finance Officer</option>
          </select>
        </div>
        <div class="form-group" id="au-home-row">
          <label for="au-home">Assign to Home</label>
          <select id="au-home"
            style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)">
            <option value="">None</option>
          </select>
        </div>
        <div class="form-group">
          <label for="au-password">Initial Password *</label>
          <input type="password" id="au-password" placeholder="Min. 8 characters"
            style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)">
          <div style="height:4px;border-radius:2px;background:var(--border,#E2E8F0);margin-top:6px;overflow:hidden">
            <div id="au-strength" style="height:100%;width:0;border-radius:2px;transition:width .3s,background .3s"></div>
          </div>
        </div>
        <div class="form-group">
          <label for="au-branch">Branch ID (optional)</label>
          <input type="number" id="au-branch" placeholder="Leave blank for default"
            style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)">
        </div>
      </div>
      <div id="au-msg" style="font-size:13px;margin-top:8px"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" id="cancelAddUser">Cancel</button>
      <button class="btn btn-primary" id="saveAddUser">Create User</button>
    </div>
  </div>
</div>

<!-- ── Change Password Modal ──────────────────────────────── -->
<div class="modal-overlay" id="pwdModal" style="display:none" role="dialog" aria-modal="true" aria-labelledby="pwdModalTitle">
  <div class="modal modal-sm">
    <div class="modal-header">
      <div class="modal-title" id="pwdModalTitle">Change Password</div>
      <button class="modal-close" id="closePwdModal" aria-label="Close">×</button>
    </div>
    <div class="modal-body">
      <div class="form-group" style="margin-bottom:14px">
        <label>User</label>
        <input type="text" id="pwd-user-name" disabled
          style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--border-l,#F8FAFC);color:var(--muted)">
      </div>
      <div class="form-group">
        <label for="pwd-new">New Password *</label>
        <input type="password" id="pwd-new" placeholder="Minimum 8 characters"
          style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)">
      </div>
      <div id="pwd-msg" style="font-size:13px;margin-top:8px"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" id="cancelPwdModal">Cancel</button>
      <button class="btn btn-primary" id="savePwdBtn">Update Password</button>
    </div>
  </div>
</div>

<script>
(function () {
  var API  = window.KF_API;
  var page = 1, lastPage = 1;
  var currentPwdUserId = null;

  /* ── Helpers ──────────────────────────────────────────── */
  function H()  { return window.kfH(); }
  function esc(s) { return String(s||'').replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }

  var roleColors = {
    director:       { bg:'#EBF0FF', text:'#1E50D5' },
    home_manager:   { bg:'#D1FAE5', text:'#059669' },
    finance_officer:{ bg:'#EDE9FE', text:'#7C3AED' },
    super_admin:    { bg:'#FEE2E2', text:'#DC2626' },
  };
  function roleBadge(role) {
    var c = roleColors[role] || { bg:'#F1F5F9', text:'#64748B' };
    var label = (role||'').replace(/_/g,' ').replace(/\b\w/g,function(l){return l.toUpperCase();});
    return '<span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:'+c.bg+';color:'+c.text+'">'+label+'</span>';
  }

  /* ── Fetch & render users ─────────────────────────────── */
  async function fetchUsers() {
    var tbody = document.querySelector('#usersTable tbody');
    tbody.innerHTML = '<tr><td colspan="7"><div class="loading-center"><div class="spinner"></div><span>Loading…</span></div></td></tr>';

    var search = document.getElementById('userSearch').value;
    var role   = document.getElementById('roleFilter').value;
    var url    = API + '/users?page=' + page + '&per_page=15'
      + (search ? '&search=' + encodeURIComponent(search) : '')
      + (role   ? '&role='   + encodeURIComponent(role)   : '');

    try {
      var res = await fetch(url, { headers: H() });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      var j = await res.json();
      var rows = j.data || [];
      var meta = j.meta || {};
      lastPage = meta.last_page || 1;

      // Update stats
      document.getElementById('stat-total').textContent    = meta.total ?? rows.length;
      document.getElementById('stat-active').textContent   = rows.filter(function(u){return u.is_active;}).length + (meta.total > rows.length ? '+' : '');
      document.getElementById('stat-managers').textContent = rows.filter(function(u){return u.role==='home_manager';}).length + (meta.total > rows.length ? '+' : '');
      document.getElementById('stat-directors').textContent= rows.filter(function(u){return u.role==='director';}).length + (meta.total > rows.length ? '+' : '');

      document.getElementById('usersMeta').textContent =
        'Page ' + page + ' of ' + lastPage + ' · ' + Number(meta.total||rows.length).toLocaleString() + ' users';
      document.getElementById('prevPage').disabled = page <= 1;
      document.getElementById('nextPage').disabled = page >= lastPage;

      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="padding:40px;text-align:center;color:var(--muted)">No users found.</td></tr>';
        return;
      }

      var html = '';
      rows.forEach(function(u, i) {
        var statusBadge = u.is_active
          ? '<span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:#D1FAE5;color:#059669"><span style="width:6px;height:6px;border-radius:50%;background:#059669;display:inline-block"></span>Active</span>'
          : '<span style="display:inline-flex;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:#FEE2E2;color:#DC2626">Inactive</span>';

        var mustChangeBadge = u.must_change_password
          ? '<span style="display:inline-block;padding:2px 8px;border-radius:20px;font-size:10px;font-weight:600;background:#FEF3C7;color:#D97706;margin-left:4px">Must change</span>'
          : '';

        html += '<tr>'
          + '<td style="color:var(--muted);font-size:12px">' + ((page-1)*15 + i + 1) + '</td>'
          + '<td>'
          +   '<div style="font-weight:600;font-size:13px">' + esc(u.name) + mustChangeBadge + '</div>'
          +   (u.home_name ? '<div style="font-size:11px;color:var(--muted)">🏠 ' + esc(u.home_name) + '</div>' : '')
          + '</td>'
          + '<td style="font-size:13px;color:var(--muted)">' + esc(u.email) + '</td>'
          + '<td>' + roleBadge(u.role) + '</td>'
          + '<td style="font-size:12px;color:var(--muted)">' + esc(u.home_name||'—') + '</td>'
          + '<td>' + statusBadge + '</td>'
          + '<td>'
          +   '<button class="btn btn-secondary btn-sm" style="margin-right:4px" '
          +     'data-action="pwd" data-id="' + u.id + '" data-name="' + esc(u.name) + '">🔑 Password</button>'
          +   '<button class="btn btn-sm" style="background:'+(u.must_change_password?'#EDE9FE':'#FEF3C7')+';color:'+(u.must_change_password?'#7C3AED':'#D97706')+';border:none" '
          +     'data-action="toggle-require" data-id="' + u.id + '" data-required="' + (u.must_change_password?1:0) + '">'
          +     (u.must_change_password ? 'Unset Require' : 'Require Change') + '</button>'
          + '</td>'
          + '</tr>';
      });
      tbody.innerHTML = html;
    } catch(e) {
      tbody.innerHTML = '<tr><td colspan="7" style="padding:24px;color:var(--muted)">Failed to load users: ' + esc(e.message) + '</td></tr>';
    }
  }

  /* ── Table action delegation ──────────────────────────── */
  document.querySelector('#usersTable tbody').addEventListener('click', async function(e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    var action = btn.dataset.action;
    var id     = btn.dataset.id;

    if (action === 'pwd') {
      currentPwdUserId = id;
      document.getElementById('pwd-user-name').value = btn.dataset.name || '';
      document.getElementById('pwd-new').value = '';
      document.getElementById('pwd-msg').textContent = '';
      document.getElementById('pwdModal').style.display = 'flex';
    }

    if (action === 'toggle-require') {
      var require = !(btn.dataset.required === '1');
      btn.disabled = true;
      try {
        var res = await fetch(API + '/users/' + id + '/require-password-change', {
          method: 'POST', headers: H(),
          body: JSON.stringify({ require: require })
        });
        var j = await res.json();
        if (!res.ok) throw new Error(j.message || 'Failed');
        kfToast(require ? 'User must change password on next login.' : 'Password change requirement removed.', 'success');
        fetchUsers();
      } catch(e) {
        kfToast(e.message, 'error');
        btn.disabled = false;
      }
    }
  });

  /* ── Filters & pagination ─────────────────────────────── */
  var debounce;
  document.getElementById('userSearch').addEventListener('input', function() {
    clearTimeout(debounce);
    debounce = setTimeout(function(){ page = 1; fetchUsers(); }, 300);
  });
  document.getElementById('roleFilter').addEventListener('change', function() { page = 1; fetchUsers(); });
  document.getElementById('refreshUsers').addEventListener('click', fetchUsers);
  document.getElementById('prevPage').addEventListener('click', function() { if(page>1){ page--; fetchUsers(); } });
  document.getElementById('nextPage').addEventListener('click', function() { if(page<lastPage){ page++; fetchUsers(); } });

  /* ── Change Password modal ────────────────────────────── */
  document.getElementById('closePwdModal').addEventListener('click', function() {
    document.getElementById('pwdModal').style.display = 'none';
  });
  document.getElementById('cancelPwdModal').addEventListener('click', function() {
    document.getElementById('pwdModal').style.display = 'none';
  });
  document.getElementById('pwdModal').addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
  });

  document.getElementById('savePwdBtn').addEventListener('click', async function() {
    var pwd = document.getElementById('pwd-new').value.trim();
    var msg = document.getElementById('pwd-msg');
    if (pwd.length < 8) { msg.style.color='#DC2626'; msg.textContent='Password must be at least 8 characters.'; return; }
    var btn = this; btn.disabled = true; btn.textContent = 'Saving…';
    try {
      var res = await fetch(API + '/users/' + currentPwdUserId + '/password', {
        method: 'POST', headers: H(), body: JSON.stringify({ password: pwd })
      });
      var j = await res.json();
      if (!res.ok) throw new Error(j.message || 'Failed');
      msg.style.color = '#059669'; msg.textContent = 'Password updated successfully.';
      kfToast('Password updated for user.', 'success');
      setTimeout(function() { document.getElementById('pwdModal').style.display = 'none'; fetchUsers(); }, 900);
    } catch(e) {
      msg.style.color = '#DC2626'; msg.textContent = e.message;
    } finally {
      btn.disabled = false; btn.textContent = 'Update Password';
    }
  });

  /* ── Add User modal ───────────────────────────────────── */
  // Load homes for the home selector
  fetch(API + '/homes?per_page=100', { headers: H() }).then(function(r){return r.json();}).then(function(j){
    var sel = document.getElementById('au-home');
    (j.data||[]).forEach(function(h) {
      var o = document.createElement('option'); o.value = h.id; o.textContent = h.name; sel.appendChild(o);
    });
  }).catch(function(){});

  // Show/hide home selector based on role
  document.getElementById('au-role').addEventListener('change', function() {
    document.getElementById('au-home-row').style.display = this.value === 'home_manager' ? '' : 'none';
  });
  document.getElementById('au-home-row').style.display = 'none'; // hidden by default

  // Password strength indicator
  document.getElementById('au-password').addEventListener('input', function() {
    var v = this.value, s = 0;
    if (v.length >= 8)  s++;
    if (/[A-Z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    var fill = document.getElementById('au-strength');
    fill.style.width  = (s * 25) + '%';
    fill.style.background = ['#DC2626','#D97706','#2563EB','#059669'][s-1] || '#E2E8F0';
  });

  document.getElementById('addUserBtn').addEventListener('click', function() {
    ['au-name','au-email','au-password','au-branch'].forEach(function(id){ document.getElementById(id).value=''; });
    document.getElementById('au-role').value = '';
    document.getElementById('au-home').value = '';
    document.getElementById('au-home-row').style.display = 'none';
    document.getElementById('au-strength').style.width = '0';
    document.getElementById('au-msg').textContent = '';
    document.getElementById('addUserModal').style.display = 'flex';
  });
  document.getElementById('closeAddUser').addEventListener('click', function() { document.getElementById('addUserModal').style.display='none'; });
  document.getElementById('cancelAddUser').addEventListener('click', function() { document.getElementById('addUserModal').style.display='none'; });
  document.getElementById('addUserModal').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });

  document.getElementById('saveAddUser').addEventListener('click', async function() {
    var name   = document.getElementById('au-name').value.trim();
    var email  = document.getElementById('au-email').value.trim();
    var role   = document.getElementById('au-role').value;
    var pwd    = document.getElementById('au-password').value;
    var homeId = document.getElementById('au-home').value;
    var branch = document.getElementById('au-branch').value;
    var msg    = document.getElementById('au-msg');

    if (!name)  { msg.style.color='#DC2626'; msg.textContent='Name is required.'; return; }
    if (!email) { msg.style.color='#DC2626'; msg.textContent='Email is required.'; return; }
    if (!role)  { msg.style.color='#DC2626'; msg.textContent='Please select a role.'; return; }
    if (pwd.length < 8) { msg.style.color='#DC2626'; msg.textContent='Password must be at least 8 characters.'; return; }

    var btn = this; btn.disabled = true; btn.textContent = 'Creating…';
    try {
      var payload = { name:name, email:email, role:role, password:pwd };
      if (homeId)  payload.home_id   = parseInt(homeId);
      if (branch)  payload.branch_id = parseInt(branch);

      var res = await fetch(API + '/users', { method:'POST', headers: H(), body: JSON.stringify(payload) });
      var j   = await res.json();
      if (!res.ok) throw new Error(j.message || 'Failed to create user');

      msg.style.color = '#059669'; msg.textContent = 'User created successfully.';
      kfToast('User ' + name + ' created.', 'success');
      setTimeout(function() { document.getElementById('addUserModal').style.display='none'; fetchUsers(); }, 900);
    } catch(e) {
      msg.style.color = '#DC2626'; msg.textContent = e.message;
    } finally {
      btn.disabled = false; btn.textContent = 'Create User';
    }
  });

  /* ── Boot ─────────────────────────────────────────────── */
  fetchUsers();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
