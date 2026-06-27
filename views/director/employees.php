<?php $pageTitle = 'Employees'; $activeNav = 'employees'; require __DIR__ . '/_layout.php'; ?>

<style>
  .inp{padding:9px 13px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text,#0F172A);transition:border-color .15s,box-shadow .15s}
  .inp:focus{outline:none;border-color:#1E50D5;box-shadow:0 0 0 3px rgba(30,80,213,.12);background:#fff}
  .fg{display:flex;flex-direction:column;gap:5px}
  .fg label{font-size:12px;font-weight:600;color:var(--text,#0F172A)}
  .fg .hint{font-size:11px;color:var(--muted,#64748B)}
  .form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .full{grid-column:1/-1}
  .sec-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted,#64748B);padding:8px 0 2px;border-bottom:1px solid var(--border,#E2E8F0);grid-column:1/-1;margin-top:6px}
  .err-banner{display:none;background:#FEE2E2;color:#DC2626;border:1px solid #FECACA;border-radius:8px;padding:10px 14px;font-size:13px;margin-bottom:14px}
  .inline-add{display:flex;gap:6px;align-items:center}
  .inline-add input{flex:1}
  .inline-add button{flex-shrink:0;white-space:nowrap}
  @media(max-width:640px){.form-grid-2{grid-template-columns:1fr}}
</style>

<!-- Page header -->
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px">
  <div>
    <div class="page-title">👤 Employees</div>
    <div class="page-subtitle">All staff members — add, search, filter and assign to homes.</div>
  </div>
  <div style="display:flex;gap:8px">
    <a href="<?= $appUrl ?>/director/recruitment" class="btn btn-secondary btn-sm">📢 Recruitment</a>
    <button class="btn btn-primary btn-sm" id="addEmpBtn">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Add Employee
    </button>
  </div>
</div>

<!-- KPIs -->
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon">👤</div><div class="stat-value" id="e-total">—</div><div class="stat-label">Total Staff</div></div>
  <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value" id="e-active">—</div><div class="stat-label">Active</div></div>
  <div class="stat-card amber"><div class="stat-icon">🆕</div><div class="stat-value" id="e-new">—</div><div class="stat-label">Joined This Month</div></div>
  <div class="stat-card red"><div class="stat-icon">🚪</div><div class="stat-value" id="e-terminated">—</div><div class="stat-label">Terminated</div></div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <div><div class="card-title">Employee Register</div></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <input type="search" id="empSearch" placeholder="Search name or email…" class="inp" style="width:200px">
      <select id="empDept" class="inp" style="width:160px"><option value="">All Departments</option></select>
      <select id="empHome" class="inp" style="width:160px"><option value="">All Homes/Branches</option></select>
      <select id="empStatus" class="inp" style="width:130px">
        <option value="active" selected>Active</option>
        <option value="terminated">Terminated</option>
        <option value="">All</option>
      </select>
      <button class="btn btn-secondary btn-sm" id="empRefresh">Refresh</button>
    </div>
  </div>
  <div class="table-wrap">
    <table id="empTable">
      <thead>
        <tr>
          <th>Emp #</th><th>Name</th><th>Designation</th><th>Department</th>
          <th>Home / Branch</th><th>Type</th><th>Hire Date</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
        <tr><td colspan="9"><div class="loading-center"><div class="spinner"></div><span>Loading…</span></div></td></tr>
      </tbody>
    </table>
  </div>
  <div class="card-footer" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px">
    <span id="empMeta" style="font-size:13px;color:var(--muted)"></span>
    <div style="display:flex;gap:6px">
      <button class="btn btn-secondary btn-sm" id="empPrev" disabled>← Prev</button>
      <button class="btn btn-secondary btn-sm" id="empNext">Next →</button>
    </div>
  </div>
</div>

<!-- ════ ADD EMPLOYEE MODAL ═══════════════════════════════ -->
<div class="modal-overlay" id="empModal" style="display:none" role="dialog" aria-modal="true" aria-labelledby="empModalTitle">
  <div class="modal modal-lg">

    <div class="modal-header">
      <div class="modal-title" id="empModalTitle">Add Employee</div>
      <button class="modal-close" id="empModalClose" aria-label="Close">×</button>
    </div>

    <div class="modal-body" style="max-height:74vh;overflow-y:auto">
      <div id="empErr" class="err-banner"></div>

      <div class="form-grid-2">

        <!-- ── Personal ── -->
        <div class="sec-label">Personal Information</div>

        <div class="fg">
          <label for="ef-fname">First Name <span style="color:#DC2626">*</span></label>
          <input class="inp" type="text" id="ef-fname" placeholder="John" maxlength="80">
        </div>
        <div class="fg">
          <label for="ef-mname">Middle Name</label>
          <input class="inp" type="text" id="ef-mname" placeholder="Kamau" maxlength="80">
        </div>
        <div class="fg">
          <label for="ef-lname">Last Name <span style="color:#DC2626">*</span></label>
          <input class="inp" type="text" id="ef-lname" placeholder="Mwangi" maxlength="80">
        </div>
        <div class="fg">
          <label for="ef-gender">Gender <span style="color:#DC2626">*</span></label>
          <select class="inp" id="ef-gender">
            <option value="">— Select —</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="fg">
          <label for="ef-dob">Date of Birth</label>
          <input class="inp" type="date" id="ef-dob" max="<?= date('Y-m-d') ?>">
        </div>
        <div class="fg">
          <label for="ef-marital">Marital Status</label>
          <select class="inp" id="ef-marital">
            <option value="single">Single</option>
            <option value="married">Married</option>
            <option value="divorced">Divorced</option>
            <option value="widowed">Widowed</option>
          </select>
        </div>
        <div class="fg">
          <label for="ef-nationality">Nationality</label>
          <input class="inp" type="text" id="ef-nationality" value="Kenyan" maxlength="80">
        </div>
        <div class="fg">
          <label for="ef-religion">Religion</label>
          <input class="inp" type="text" id="ef-religion" placeholder="Optional" maxlength="80">
        </div>

        <!-- ── Contact ── -->
        <div class="sec-label">Contact</div>

        <div class="fg">
          <label for="ef-email">Email <span style="color:#DC2626">*</span></label>
          <input class="inp" type="email" id="ef-email" placeholder="john@kindfund.com" maxlength="150">
        </div>
        <div class="fg">
          <label for="ef-phone">Phone</label>
          <input class="inp" type="tel" id="ef-phone" placeholder="+254700000000" maxlength="30">
        </div>

        <!-- ── Job ── -->
        <div class="sec-label">Employment Details</div>

        <div class="fg">
          <label for="ef-type">Employment Type <span style="color:#DC2626">*</span></label>
          <select class="inp" id="ef-type">
            <option value="full_time">Full Time</option>
            <option value="part_time">Part Time</option>
            <option value="contract">Contract</option>
            <option value="intern">Intern</option>
            <option value="volunteer">Volunteer</option>
          </select>
        </div>
        <div class="fg">
          <label for="ef-hire">Hire Date <span style="color:#DC2626">*</span></label>
          <input class="inp" type="date" id="ef-hire" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="fg">
          <label for="ef-location">Work Location</label>
          <select class="inp" id="ef-location">
            <option value="office">Office</option>
            <option value="field">Field</option>
            <option value="remote">Remote</option>
            <option value="hybrid">Hybrid</option>
          </select>
        </div>
        <div class="fg">
          <label for="ef-national-id">National ID</label>
          <input class="inp" type="text" id="ef-national-id" placeholder="Optional" maxlength="20">
        </div>

        <!-- ── Category / Designation ── -->
        <div class="sec-label">Role Category (Designation)</div>

        <div class="fg full">
          <label for="ef-desig">Job Designation / Category</label>
          <select class="inp" id="ef-desig">
            <option value="">— Select designation —</option>
          </select>
          <div class="hint">Can't find it? Add a new one below.</div>
        </div>

        <!-- Inline add designation -->
        <div class="fg full" style="background:var(--border-l,#F8FAFC);border:1px solid var(--border,#E2E8F0);border-radius:8px;padding:12px">
          <label style="margin-bottom:6px">➕ Add New Designation / Category</label>
          <div class="inline-add">
            <input class="inp" type="text" id="new-desig-title" placeholder="e.g. Social Worker, Cook, Driver…" maxlength="150">
            <select class="inp" id="new-desig-dept" style="max-width:180px">
              <option value="">Department (optional)</option>
            </select>
            <button class="btn btn-secondary btn-sm" id="saveDesigBtn" type="button">Add</button>
          </div>
          <div id="desig-success" style="font-size:12px;color:var(--success,#059669);margin-top:4px;display:none"></div>
        </div>

        <!-- ── Home / Branch assignment ── -->
        <div class="sec-label">Home / Branch Assignment</div>

        <div class="fg">
          <label for="ef-home">Assign to Home</label>
          <select class="inp" id="ef-home">
            <option value="">— No specific home —</option>
          </select>
          <div class="hint">Assigns the employee's branch to the selected home's branch</div>
        </div>
        <div class="fg">
          <label for="ef-dept">Department</label>
          <select class="inp" id="ef-dept">
            <option value="">— Select department —</option>
          </select>
        </div>

        <!-- ── IDs & Statutory ── -->
        <div class="sec-label">Statutory Details <span style="font-weight:400;font-size:10px">(optional)</span></div>

        <div class="fg">
          <label for="ef-kra">KRA PIN</label>
          <input class="inp" type="text" id="ef-kra" placeholder="A000000000B" maxlength="20">
        </div>
        <div class="fg">
          <label for="ef-nssf">NSSF Number</label>
          <input class="inp" type="text" id="ef-nssf" placeholder="Optional" maxlength="20">
        </div>
        <div class="fg">
          <label for="ef-sha">SHA Number</label>
          <input class="inp" type="text" id="ef-sha" placeholder="Optional" maxlength="20">
        </div>

        <!-- ── Login account ── -->
        <div class="sec-label">Portal Access <span style="font-weight:400;font-size:10px">(optional — leave blank to skip)</span></div>

        <div class="fg">
          <label for="ef-password">Initial Password</label>
          <input class="inp" type="password" id="ef-password" placeholder="Min 8 characters — leave blank to skip">
          <div class="hint">Creates a portal login account for this employee</div>
        </div>
        <div class="fg">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
            <input type="checkbox" id="ef-must-change" checked style="width:16px;height:16px;accent-color:#1E50D5">
            <span>Must change password on first login</span>
          </label>
        </div>

        <!-- Notes -->
        <div class="sec-label">Notes</div>
        <div class="fg full">
          <label for="ef-notes">Additional Notes</label>
          <textarea class="inp" id="ef-notes" rows="2" placeholder="Any additional information…" style="resize:vertical"></textarea>
        </div>

      </div><!-- /form-grid -->
    </div><!-- /modal-body -->

    <div class="modal-footer">
      <button class="btn btn-secondary" id="empModalCancel">Cancel</button>
      <button class="btn btn-primary" id="empModalSave">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
        Save Employee
      </button>
    </div>

  </div>
</div>

<script>
(function () {
  'use strict';
  var API  = window.KF_API;
  var page = 1, lastPage = 1;

  /* ── Helpers ──────────────────────────────────────────── */
  function esc(s){ return String(s||'').replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }
  function val(id){ return document.getElementById(id).value; }
  function setVal(id,v){ document.getElementById(id).value=(v==null?'':v); }
  function showErr(msg){ var e=document.getElementById('empErr'); e.textContent=msg; e.style.display='block'; }
  function hideErr(){ document.getElementById('empErr').style.display='none'; }

  /* ── Modal open / close ─────────────────────────────────*/
  var modal = document.getElementById('empModal');
  function openModal(){ hideErr(); modal.style.display='flex'; setTimeout(function(){ document.getElementById('ef-fname').focus(); },50); }
  function closeModal(){ modal.style.display='none'; }
  document.getElementById('empModalClose').addEventListener('click', closeModal);
  document.getElementById('empModalCancel').addEventListener('click', closeModal);
  modal.addEventListener('click', function(e){ if(e.target===modal) closeModal(); });

  /* ── Populate dropdowns ─────────────────────────────────*/
  var homesData = [], deptsData = [], desigData = [];

  function populateSelect(id, items, valKey, labelKey, placeholder) {
    var sel = document.getElementById(id);
    var cur = sel.value;
    sel.innerHTML = '<option value="">' + placeholder + '</option>';
    items.forEach(function(item) {
      var o = document.createElement('option');
      o.value   = item[valKey];
      o.textContent = item[labelKey];
      sel.appendChild(o);
    });
    if (cur) sel.value = cur;
  }

  function loadHomes() {
    fetch(API + '/homes?per_page=100', { headers: window.kfH() })
      .then(function(r){ return r.json(); })
      .then(function(j){
        homesData = j.data || [];
        // Filter selector on main page
        var filt = document.getElementById('empHome');
        filt.innerHTML = '<option value="">All Homes/Branches</option>';
        homesData.forEach(function(h){
          var o = document.createElement('option'); o.value=h.branch_id||h.id;
          o.textContent = h.name + (h.city ? ' — '+h.city : '');
          filt.appendChild(o);
        });
        // Modal selector
        var msel = document.getElementById('ef-home');
        msel.innerHTML = '<option value="">— No specific home —</option>';
        homesData.forEach(function(h){
          var o = document.createElement('option'); o.value=h.id;
          o.textContent = h.name + (h.code ? ' ('+h.code+')' : '') + (h.city ? ' — '+h.city : '');
          msel.appendChild(o);
        });
      }).catch(function(){});
  }

  function loadDepts() {
    fetch(API + '/departments', { headers: window.kfH() })
      .then(function(r){ return r.json(); })
      .then(function(j){
        deptsData = j.data || [];
        populateSelect('empDept', deptsData, 'id', 'name', 'All Departments');
        populateSelect('ef-dept', deptsData, 'id', 'name', '— Select department —');
        populateSelect('new-desig-dept', deptsData, 'id', 'name', 'Department (optional)');
      }).catch(function(){});
  }

  function loadDesignations() {
    fetch(API + '/designations', { headers: window.kfH() })
      .then(function(r){ return r.json(); })
      .then(function(j){
        desigData = j.data || [];
        populateSelect('ef-desig', desigData, 'id', 'title', '— Select designation —');
      }).catch(function(){});
  }

  /* ── Add designation inline ─────────────────────────────*/
  document.getElementById('saveDesigBtn').addEventListener('click', async function() {
    var title  = document.getElementById('new-desig-title').value.trim();
    var deptId = document.getElementById('new-desig-dept').value;
    var succ   = document.getElementById('desig-success');
    succ.style.display = 'none';
    if (!title) { succ.style.color='#DC2626'; succ.textContent='Enter a designation title.'; succ.style.display='block'; return; }
    var btn = this; btn.disabled = true; btn.textContent = 'Adding…';
    try {
      var res = await fetch(API + '/designations', {
        method: 'POST', headers: window.kfH(),
        body: JSON.stringify({ title: title, department_id: deptId || null })
      });
      var j = await res.json();
      if (!res.ok) throw new Error(j.message || 'Failed');
      succ.style.color = '#059669';
      succ.textContent = '✓ "' + title + '" added successfully!';
      succ.style.display = 'block';
      document.getElementById('new-desig-title').value = '';
      document.getElementById('new-desig-dept').value  = '';
      await loadDesignations();
      // Auto-select the newly created designation
      setVal('ef-desig', j.data.id);
    } catch(e) {
      succ.style.color = '#DC2626';
      succ.textContent = e.message;
      succ.style.display = 'block';
    } finally {
      btn.disabled = false; btn.textContent = 'Add';
    }
  });

  /* ── Load list ──────────────────────────────────────────*/
  function loadList() {
    var tbody = document.querySelector('#empTable tbody');
    tbody.innerHTML = '<tr><td colspan="9"><div class="loading-center"><div class="spinner"></div><span>Loading…</span></div></td></tr>';
    var search  = val('empSearch');
    var status  = val('empStatus');
    var deptId  = val('empDept');
    var branchId= val('empHome');
    var url = API+'/employees?page='+page+'&per_page=20'
      +(search   ? '&search='+encodeURIComponent(search) : '')
      +(status   ? '&status='+status : '')
      +(deptId   ? '&department_id='+deptId : '')
      +(branchId ? '&branch_id='+branchId : '');

    fetch(url, { headers: window.kfH() })
      .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
      .then(function(j){
        var rows = j.data || []; var meta = j.meta || {};
        lastPage = meta.last_page || 1;
        document.getElementById('e-total').textContent = meta.total ?? rows.length;
        document.getElementById('empMeta').textContent = 'Page '+page+' of '+lastPage+' · '+Number(meta.total||rows.length).toLocaleString()+' employees';
        document.getElementById('empPrev').disabled = page <= 1;
        document.getElementById('empNext').disabled = page >= lastPage;

        if (page === 1) {
          var newM = 0, term = 0, active = 0;
          rows.forEach(function(e) {
            if (e.hire_date && (Date.now()-new Date(e.hire_date)) < 30*864e5) newM++;
            if (e.employment_status === 'terminated') term++;
            else if (e.employment_status === 'active') active++;
          });
          document.getElementById('e-active').textContent     = active;
          document.getElementById('e-new').textContent        = newM;
          document.getElementById('e-terminated').textContent = term;
        }

        if (!rows.length) {
          tbody.innerHTML = '<tr><td colspan="9" style="padding:48px;text-align:center;color:var(--muted)">'
            +'<div style="font-size:36px;margin-bottom:8px">👤</div>'
            +'<strong>No employees found</strong><br>'
            +'<span style="font-size:13px">Click <em>Add Employee</em> to register a staff member.</span>'
            +'</td></tr>';
          return;
        }

        var sCol = {active:'badge-success',terminated:'badge-danger',inactive:'badge-warning',suspended:'badge-warning'};
        tbody.innerHTML = rows.map(function(e) {
          return '<tr>'
            +'<td style="font-family:monospace;font-size:12px;color:var(--muted)">'+esc(e.employee_number)+'</td>'
            +'<td>'
            +  '<div style="font-weight:600">'+esc(e.first_name+' '+e.last_name)+'</div>'
            +  '<div style="font-size:11px;color:var(--muted)">'+esc(e.email||'')+'</div>'
            +'</td>'
            +'<td style="font-size:12px;color:var(--muted)">'+esc(e.designation||'—')+'</td>'
            +'<td style="font-size:12px;color:var(--muted)">'+esc(e.department_name||'—')+'</td>'
            +'<td style="font-size:12px">'+esc(e.branch_name||'—')+'</td>'
            +'<td><span class="badge badge-info" style="font-size:10px">'+esc(e.employment_type)+'</span></td>'
            +'<td style="font-size:12px">'+(e.hire_date?new Date(e.hire_date).toLocaleDateString('en-KE'):'—')+'</td>'
            +'<td><span class="badge '+(sCol[e.employment_status]||'badge-default')+'">'+esc(e.employment_status)+'</span></td>'
            +'<td>'
            +  '<button class="btn btn-secondary btn-sm" data-id="'+e.id+'" data-action="view" title="View details">View</button>'
            +'</td>'
            +'</tr>';
        }).join('');
      })
      .catch(function(e){
        tbody.innerHTML = '<tr><td colspan="9" style="padding:20px;color:var(--muted)">Failed to load: '+esc(e.message)+'</td></tr>';
      });
  }

  /* ── Filters & pagination ───────────────────────────────*/
  var debounce;
  document.getElementById('empSearch').addEventListener('input', function(){ clearTimeout(debounce); var v=this.value; debounce=setTimeout(function(){page=1;loadList();},320); });
  ['empStatus','empDept','empHome'].forEach(function(id){ document.getElementById(id).addEventListener('change',function(){page=1;loadList();}); });
  document.getElementById('empRefresh').addEventListener('click', function(){ loadList(); });
  document.getElementById('empPrev').addEventListener('click', function(){ if(page>1){page--;loadList();} });
  document.getElementById('empNext').addEventListener('click', function(){ if(page<lastPage){page++;loadList();} });

  /* ── Add Employee button ───────────────────────────────*/
  document.getElementById('addEmpBtn').addEventListener('click', function() {
    // Reset all fields
    ['ef-fname','ef-mname','ef-lname','ef-email','ef-phone','ef-dob','ef-kra','ef-nssf','ef-sha','ef-notes','ef-religion','ef-password'].forEach(function(id){ setVal(id,''); });
    setVal('ef-gender',''); setVal('ef-type','full_time'); setVal('ef-location','office');
    setVal('ef-marital','single'); setVal('ef-nationality','Kenyan');
    setVal('ef-hire', new Date().toISOString().slice(0,10));
    setVal('ef-desig',''); setVal('ef-dept',''); setVal('ef-home','');
    document.getElementById('ef-must-change').checked = true;
    document.getElementById('new-desig-title').value = '';
    document.getElementById('desig-success').style.display = 'none';
    openModal();
  });

  /* ── Save Employee ──────────────────────────────────────*/
  document.getElementById('empModalSave').addEventListener('click', async function() {
    hideErr();
    var fname   = val('ef-fname').trim();
    var lname   = val('ef-lname').trim();
    var gender  = val('ef-gender');
    var email   = val('ef-email').trim();
    var type    = val('ef-type');
    var hire    = val('ef-hire');

    if (!fname) { showErr('First name is required.'); document.getElementById('ef-fname').focus(); return; }
    if (!lname) { showErr('Last name is required.'); document.getElementById('ef-lname').focus(); return; }
    if (!gender){ showErr('Please select a gender.'); document.getElementById('ef-gender').focus(); return; }
    if (!email) { showErr('Email address is required.'); document.getElementById('ef-email').focus(); return; }
    if (!type)  { showErr('Employment type is required.'); return; }
    if (!hire)  { showErr('Hire date is required.'); return; }

    var btn = this;
    btn.disabled = true;
    btn.innerHTML = '<div class="spinner" style="width:14px;height:14px;border-width:2px;display:inline-block"></div> Saving…';

    var payload = {
      first_name:      fname,
      last_name:       lname,
      gender:          gender,
      email:           email,
      employment_type: type,
      hire_date:       hire,
    };

    // Optional fields
    var mname  = val('ef-mname').trim();       if(mname)   payload.middle_name    = mname;
    var dob    = val('ef-dob');                if(dob)     payload.date_of_birth  = dob;
    var ph     = val('ef-phone').trim();       if(ph)      payload.phone          = ph;
    var loc    = val('ef-location');           if(loc)     payload.work_location  = loc;
    var mstat  = val('ef-marital');            if(mstat)   payload.marital_status = mstat;
    var nat    = val('ef-nationality').trim(); if(nat)     payload.nationality    = nat;
    var relig  = val('ef-religion').trim();    if(relig)   payload.religion       = relig;
    var nid    = val('ef-national-id').trim(); if(nid)     payload.national_id    = nid;
    var kra    = val('ef-kra').trim();         if(kra)     payload.kra_pin        = kra;
    var nssf   = val('ef-nssf').trim();        if(nssf)    payload.nssf_number    = nssf;
    var sha    = val('ef-sha').trim();         if(sha)     payload.sha_number     = sha;
    var notes  = val('ef-notes').trim();       if(notes)   payload.notes          = notes;
    var desig  = val('ef-desig');              if(desig)   payload.designation_id = parseInt(desig);
    var dept   = val('ef-dept');               if(dept)    payload.department_id  = parseInt(dept);

    // Home → resolve to branch_id
    var homeId = val('ef-home');
    if (homeId) {
      var selectedHome = homesData.find(function(h){ return String(h.id) === String(homeId); });
      if (selectedHome && selectedHome.branch_id) payload.branch_id = selectedHome.branch_id;
    }

    // Portal password
    var pwd = val('ef-password');
    if (pwd) {
      if (pwd.length < 8) { showErr('Password must be at least 8 characters.'); btn.disabled=false; btn.innerHTML='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Save Employee'; return; }
      payload.password = pwd;
      payload.must_change_password = document.getElementById('ef-must-change').checked ? 1 : 0;
    }

    try {
      var res = await fetch(API + '/employees', {
        method: 'POST', headers: window.kfH(), body: JSON.stringify(payload)
      });
      var j = await res.json();
      if (!res.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join(', ') : 'HTTP '+res.status));
      window.kfToast('Employee added — Number: ' + j.data.employee_number, 'success');
      if (j.data.user_id)          window.kfToast('Portal account created (ID: ' + j.data.user_id + ')', 'info');
      if (j.data.user_create_error) window.kfToast('Note: ' + j.data.user_create_error, 'warning');
      closeModal();
      page = 1;
      loadList();
    } catch(e) {
      showErr(e.message);
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Save Employee';
    }
  });

  /* ── Boot ───────────────────────────────────────────────*/
  loadHomes();
  loadDepts();
  loadDesignations();
  loadList();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
