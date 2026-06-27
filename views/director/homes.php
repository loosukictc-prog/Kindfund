<?php $pageTitle = 'Homes'; $activeNav = 'homes'; require __DIR__ . '/_layout.php'; ?>

<style>
  .inp{padding:9px 13px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text,#0F172A);transition:border-color .15s,box-shadow .15s}
  .inp:focus{outline:none;border-color:#1E50D5;box-shadow:0 0 0 3px rgba(30,80,213,.12);background:#fff}
  .form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .fg{display:flex;flex-direction:column;gap:5px}
  .fg label{font-size:12px;font-weight:600;color:var(--text,#0F172A)}
  .fg .hint{font-size:11px;color:var(--muted,#64748B)}
  .full{grid-column:1/-1}
  .err-banner{display:none;background:#FEE2E2;color:#DC2626;border:1px solid #FECACA;border-radius:8px;padding:10px 14px;font-size:13px;margin-bottom:14px}
  @media(max-width:640px){.form-grid-2{grid-template-columns:1fr}}
</style>

<!-- Page header -->
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px">
  <div>
    <div class="page-title">🏠 Homes</div>
    <div class="page-subtitle">All children's homes — view, add, edit and assign managers.</div>
  </div>
  <button class="btn btn-primary btn-sm" id="addHomeBtn">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Add Home
  </button>
</div>

<!-- KPI strip -->
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card">
    <div class="stat-icon">🏠</div>
    <div class="stat-value" id="st-total">—</div>
    <div class="stat-label">Total Homes</div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon">👶</div>
    <div class="stat-value" id="st-children">—</div>
    <div class="stat-label">Children in Care</div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon">👤</div>
    <div class="stat-value" id="st-managed">—</div>
    <div class="stat-label">Homes with Manager</div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon">🪑</div>
    <div class="stat-value" id="st-capacity">—</div>
    <div class="stat-label">Total Capacity</div>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <div><div class="card-title">All Homes</div></div>
    <div style="display:flex;gap:8px">
      <input type="search" id="homeSearch" placeholder="Search name or city…" class="inp" style="width:200px">
      <button class="btn btn-secondary btn-sm" id="refreshBtn">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/></svg>
        Refresh
      </button>
    </div>
  </div>
  <div class="table-wrap">
    <table id="homesTable">
      <thead>
        <tr>
          <th>Name</th><th>Location</th><th>Manager</th>
          <th>Children</th><th>Capacity</th><th>Utilization</th>
          <th>Budget (KES)</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
        <tr><td colspan="9"><div class="loading-center"><div class="spinner"></div><span>Loading…</span></div></td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- ════ ADD / EDIT MODAL ════════════════════════════════ -->
<div class="modal-overlay" id="homeModal" style="display:none" role="dialog" aria-modal="true" aria-labelledby="hmTitle">
  <div class="modal modal-lg">

    <div class="modal-header">
      <div class="modal-title" id="hmTitle">Add Home</div>
      <button class="modal-close" id="hmClose" aria-label="Close">×</button>
    </div>

    <div class="modal-body" style="max-height:72vh;overflow-y:auto">
      <div id="hmErr" class="err-banner"></div>

      <div class="form-grid-2">

        <!-- Name -->
        <div class="fg full">
          <label for="hm-name">Home Name <span style="color:#DC2626">*</span></label>
          <input class="inp" type="text" id="hm-name" placeholder="e.g. Sunrise Children's Home" maxlength="150">
        </div>

        <!-- Code -->
        <div class="fg">
          <label for="hm-code">Home Code <span style="font-weight:400;color:var(--muted)">(auto if blank)</span></label>
          <input class="inp" type="text" id="hm-code" placeholder="e.g. HOME-SBR" maxlength="20">
          <div class="hint">Unique short identifier used in reports</div>
        </div>

        <!-- Branch -->
        <div class="fg">
          <label for="hm-branch">Branch</label>
          <select class="inp" id="hm-branch">
            <option value="">— Select branch —</option>
          </select>
        </div>

        <!-- City -->
        <div class="fg">
          <label for="hm-city">City</label>
          <input class="inp" type="text" id="hm-city" placeholder="Nairobi" maxlength="100">
        </div>

        <!-- County -->
        <div class="fg">
          <label for="hm-county">County</label>
          <input class="inp" type="text" id="hm-county" placeholder="Nairobi" maxlength="100">
        </div>

        <!-- Address -->
        <div class="fg full">
          <label for="hm-address">Physical Address</label>
          <input class="inp" type="text" id="hm-address" placeholder="Street / P.O. Box / Area" maxlength="500">
        </div>

        <!-- Phone -->
        <div class="fg">
          <label for="hm-phone">Phone</label>
          <input class="inp" type="tel" id="hm-phone" placeholder="+254 700 000 000" maxlength="30">
        </div>

        <!-- Email -->
        <div class="fg">
          <label for="hm-email">Email</label>
          <input class="inp" type="email" id="hm-email" placeholder="home@kindfund.com" maxlength="150">
        </div>

        <!-- Capacity -->
        <div class="fg">
          <label for="hm-capacity">Capacity <span style="font-weight:400;color:var(--muted)">(max children)</span></label>
          <input class="inp" type="number" id="hm-capacity" placeholder="50" min="1" max="9999">
        </div>

        <!-- Monthly budget -->
        <div class="fg">
          <label for="hm-budget">Monthly Budget <span style="font-weight:400;color:var(--muted)">(KES)</span></label>
          <input class="inp" type="number" id="hm-budget" placeholder="0.00" min="0" step="0.01">
        </div>

        <!-- Status -->
        <div class="fg">
          <label for="hm-active">Status</label>
          <select class="inp" id="hm-active">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>

      </div><!-- /form-grid -->
    </div><!-- /modal-body -->

    <div class="modal-footer">
      <button class="btn btn-secondary" id="hmCancel">Cancel</button>
      <button class="btn btn-primary" id="hmSave">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
        Save Home
      </button>
    </div>

  </div>
</div>

<!-- ════ ASSIGN MANAGER MODAL ════════════════════════════ -->
<div class="modal-overlay" id="assignModal" style="display:none" role="dialog" aria-modal="true">
  <div class="modal modal-sm">
    <div class="modal-header">
      <div class="modal-title">Assign Home Manager</div>
      <button class="modal-close" id="assignClose" aria-label="Close">×</button>
    </div>
    <div class="modal-body">
      <div id="assignErr" class="err-banner"></div>
      <div class="fg" style="margin-bottom:14px">
        <label>Home</label>
        <input class="inp" id="assign-home-name" disabled>
      </div>
      <div class="fg">
        <label for="assign-manager">Home Manager <span style="color:#DC2626">*</span></label>
        <select class="inp" id="assign-manager">
          <option value="">Loading managers…</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" id="assignCancel">Cancel</button>
      <button class="btn btn-primary" id="assignSave">Assign</button>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';
  var API  = window.KF_API;   // set in _layout.php <head>
  var BASE = window.KF_BASE;

  /* ── Helpers ──────────────────────────────────────────── */
  function esc(s) {
    return String(s || '').replace(/[&<>"]/g, function(c) {
      return { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;' }[c];
    });
  }
  function fmt(n) { return (n == null || n === '') ? '—' : Number(n).toLocaleString(); }
  function fmtKES(n) { return (n == null || n === '') ? '—' : 'KES ' + Number(n).toLocaleString(undefined, {maximumFractionDigits:0}); }
  function val(id)  { return document.getElementById(id).value; }
  function setVal(id, v) { document.getElementById(id).value = (v == null ? '' : v); }
  function showErr(id, msg) {
    var el = document.getElementById(id);
    el.textContent = msg;
    el.style.display = 'block';
  }
  function hideErr(id) { document.getElementById(id).style.display = 'none'; }

  /* ── Modal helpers ────────────────────────────────────── */
  var homeModal   = document.getElementById('homeModal');
  var assignModal = document.getElementById('assignModal');

  function openHome()  { homeModal.style.display   = 'flex'; }
  function closeHome() { homeModal.style.display   = 'none'; hideErr('hmErr'); }
  function openAssign()  { assignModal.style.display = 'flex'; }
  function closeAssign() { assignModal.style.display = 'none'; hideErr('assignErr'); }

  document.getElementById('hmClose').onclick    = closeHome;
  document.getElementById('hmCancel').onclick   = closeHome;
  document.getElementById('assignClose').onclick  = closeAssign;
  document.getElementById('assignCancel').onclick = closeAssign;
  homeModal.addEventListener('click',   function(e){ if(e.target===homeModal)   closeHome(); });
  assignModal.addEventListener('click', function(e){ if(e.target===assignModal) closeAssign(); });

  /* ── Load branches into <select> once ────────────────── */
  fetch(API + '/homes?per_page=1', { headers: window.kfH() }); // warm-up
  // Load branches for the branch selector
  (function loadBranches() {
    // We don't have a /branches endpoint yet, so populate from homes list fallback
    // Branches come from a direct query — for now leave the select with a text input fallback
  })();

  /* ── Load managers for assign modal ──────────────────── */
  function loadManagers() {
    return fetch(API + '/users?role=home_manager&per_page=100', { headers: window.kfH() })
      .then(function(r){ return r.json(); })
      .then(function(j){
        var sel = document.getElementById('assign-manager');
        sel.innerHTML = '<option value="">— Select manager —</option>';
        (j.data || []).forEach(function(u) {
          var o = document.createElement('option');
          o.value = u.id;
          o.textContent = u.name + ' (' + (u.email || '') + ')' + (u.home_name ? ' — ' + u.home_name : '');
          sel.appendChild(o);
        });
      })
      .catch(function(){ document.getElementById('assign-manager').innerHTML = '<option value="">Failed to load managers</option>'; });
  }

  /* ── List ─────────────────────────────────────────────── */
  function loadList(search) {
    var tbody = document.querySelector('#homesTable tbody');
    tbody.innerHTML = '<tr><td colspan="9"><div class="loading-center"><div class="spinner"></div><span>Loading…</span></div></td></tr>';
    var url = API + '/homes?per_page=50' + (search ? '&search=' + encodeURIComponent(search) : '');
    fetch(url, { headers: window.kfH() })
      .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function(j) {
        var rows = j.data || [];
        document.getElementById('st-total').textContent    = j.meta ? j.meta.total : rows.length;
        var totalC = 0, totalCap = 0, withMgr = 0;
        rows.forEach(function(h) {
          totalC   += parseInt(h.children_count) || 0;
          totalCap += parseInt(h.capacity)       || 0;
          if (h.manager_id) withMgr++;
        });
        document.getElementById('st-children').textContent = fmt(totalC);
        document.getElementById('st-managed').textContent  = withMgr;
        document.getElementById('st-capacity').textContent = fmt(totalCap);

        if (!rows.length) {
          tbody.innerHTML = '<tr><td colspan="9" style="padding:48px;text-align:center;color:var(--muted,#64748B)">'
            + '<div style="font-size:32px;margin-bottom:8px">🏠</div>'
            + '<strong>No homes yet</strong><br>'
            + '<span style="font-size:13px">Click <em>Add Home</em> to register your first home.</span></td></tr>';
          return;
        }

        tbody.innerHTML = rows.map(function(h) {
          var pct = h.capacity ? Math.round(((parseInt(h.children_count) || 0) / parseInt(h.capacity)) * 100) : 0;
          var barCol = pct >= 90 ? '#DC2626' : pct >= 70 ? '#D97706' : '#059669';
          return '<tr>'
            + '<td>'
            +   '<div style="font-weight:600">' + esc(h.name) + '</div>'
            +   '<div style="font-size:11px;color:var(--muted,#64748B);font-family:monospace">' + esc(h.code || '') + '</div>'
            + '</td>'
            + '<td style="font-size:13px">' + esc([h.city, h.county].filter(Boolean).join(', ') || '—') + '</td>'
            + '<td>'
            +   (h.manager_name
                  ? '<div style="font-weight:600;font-size:13px">' + esc(h.manager_name) + '</div>'
                  +   '<div style="font-size:11px;color:var(--muted)">' + esc(h.manager_email || '') + '</div>'
                  : '<span class="badge badge-warning">Unassigned</span>')
            + '</td>'
            + '<td style="font-size:13px;font-weight:600">' + fmt(h.children_count) + '</td>'
            + '<td style="font-size:13px">' + (h.capacity || '—') + '</td>'
            + '<td>'
            +   '<div style="display:flex;align-items:center;gap:6px">'
            +     '<div style="flex:1;height:7px;background:var(--border,#E2E8F0);border-radius:4px;overflow:hidden">'
            +       '<div style="height:100%;width:' + Math.min(pct,100) + '%;background:' + barCol + ';border-radius:4px;transition:width .4s"></div>'
            +     '</div>'
            +     '<span style="font-size:11px;font-weight:700;color:' + barCol + ';min-width:28px">' + pct + '%</span>'
            +   '</div>'
            + '</td>'
            + '<td style="font-size:13px">' + (h.monthly_budget ? fmtKES(h.monthly_budget) : '—') + '</td>'
            + '<td><span class="badge ' + (h.is_active ? 'badge-success' : 'badge-danger') + '">' + (h.is_active ? 'Active' : 'Inactive') + '</span></td>'
            + '<td style="white-space:nowrap">'
            +   '<button class="btn btn-secondary btn-sm" style="margin-right:4px" '
            +     'data-action="assign" data-id="' + h.id + '" data-name="' + esc(h.name) + '" title="Assign Manager">👤 Assign</button>'
            +   '<a href="' + BASE + '/director/homes/' + h.id + '" class="btn btn-secondary btn-sm">View →</a>'
            + '</td>'
            + '</tr>';
        }).join('');
      })
      .catch(function(e) {
        tbody.innerHTML = '<tr><td colspan="9" style="padding:20px;color:var(--muted)">Failed to load homes: ' + esc(e.message) + '</td></tr>';
      });
  }

  /* ── Search + Refresh ─────────────────────────────────── */
  document.getElementById('refreshBtn').addEventListener('click', function() { loadList(); });
  var debounce;
  document.getElementById('homeSearch').addEventListener('input', function() {
    clearTimeout(debounce);
    var v = this.value;
    debounce = setTimeout(function() { loadList(v); }, 320);
  });

  /* ── Table action delegation ──────────────────────────── */
  document.querySelector('#homesTable tbody').addEventListener('click', function(e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    if (btn.dataset.action === 'assign') {
      document.getElementById('assign-home-name').value = btn.dataset.name;
      assignModal.dataset.homeId = btn.dataset.id;
      hideErr('assignErr');
      document.getElementById('assign-manager').innerHTML = '<option value="">Loading…</option>';
      openAssign();
      loadManagers();
    }
  });

  /* ── Save Home ────────────────────────────────────────── */
  document.getElementById('addHomeBtn').addEventListener('click', function() {
    document.getElementById('hmTitle').textContent = 'Add Home';
    ['hm-name','hm-code','hm-city','hm-county','hm-address','hm-phone','hm-email'].forEach(function(id){ setVal(id,''); });
    setVal('hm-capacity',''); setVal('hm-budget',''); setVal('hm-active','1'); setVal('hm-branch','');
    hideErr('hmErr');
    openHome();
  });

  document.getElementById('hmSave').addEventListener('click', async function() {
    hideErr('hmErr');
    var name = val('hm-name').trim();
    if (!name) { showErr('hmErr', 'Home name is required.'); document.getElementById('hm-name').focus(); return; }

    var btn = this;
    btn.disabled = true;
    btn.innerHTML = '<div class="spinner" style="width:14px;height:14px;border-width:2px;display:inline-block"></div> Saving…';

    // Build payload matching homes table columns exactly
    var payload = { name: name, is_active: parseInt(val('hm-active')) };
    var code = val('hm-code').trim();  if (code)  payload.code    = code;
    var city = val('hm-city').trim();  if (city)  payload.city    = city;
    var cty  = val('hm-county').trim();if (cty)   payload.county  = cty;
    var addr = val('hm-address').trim();if (addr) payload.address = addr;
    var ph   = val('hm-phone').trim(); if (ph)    payload.phone   = ph;
    var em   = val('hm-email').trim(); if (em)    payload.email   = em;
    var cap  = val('hm-capacity');     if (cap !== '') payload.capacity = parseInt(cap, 10);
    var bud  = val('hm-budget');       if (bud !== '') payload.monthly_budget = parseFloat(bud);
    var br   = val('hm-branch');       if (br  !== '') payload.branch_id = parseInt(br, 10);

    try {
      var res = await fetch(API + '/homes', {
        method: 'POST', headers: window.kfH(), body: JSON.stringify(payload)
      });
      var j = await res.json();
      if (!res.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join(', ') : 'HTTP ' + res.status));
      window.kfToast('Home "' + name + '" created  (code: ' + j.data.code + ')', 'success');
      closeHome();
      loadList();
    } catch (e) {
      showErr('hmErr', e.message);
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Save Home';
    }
  });

  /* ── Assign Manager ───────────────────────────────────── */
  document.getElementById('assignSave').addEventListener('click', async function() {
    hideErr('assignErr');
    var homeId    = assignModal.dataset.homeId;
    var managerId = val('assign-manager');
    if (!managerId) { showErr('assignErr', 'Please select a manager.'); return; }

    var btn = this; btn.disabled = true; btn.textContent = 'Assigning…';
    try {
      var res = await fetch(API + '/homes/' + homeId + '/manager', {
        method: 'PUT', headers: window.kfH(), body: JSON.stringify({ manager_id: parseInt(managerId) })
      });
      var j = await res.json();
      if (!res.ok) throw new Error(j.message || 'Failed');
      window.kfToast('Manager assigned successfully', 'success');
      closeAssign();
      loadList();
    } catch(e) {
      showErr('assignErr', e.message);
    } finally {
      btn.disabled = false; btn.textContent = 'Assign';
    }
  });

  /* ── Boot ─────────────────────────────────────────────── */
  loadList();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
