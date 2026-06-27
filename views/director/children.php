<?php $pageTitle = 'Children'; $activeNav = 'children'; require __DIR__ . '/_layout.php'; ?>

<style>
  .inp{padding:9px 13px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text,#0F172A);transition:border-color .15s,box-shadow .15s}
  .inp:focus{outline:none;border-color:#1E50D5;box-shadow:0 0 0 3px rgba(30,80,213,.12);background:#fff}
  .fg{display:flex;flex-direction:column;gap:5px}
  .fg label{font-size:12px;font-weight:600;color:var(--text,#0F172A)}
  .fg .hint{font-size:11px;color:var(--muted,#64748B)}
  .form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .full{grid-column:1/-1}
  .err-banner{display:none;background:#FEE2E2;color:#DC2626;border:1px solid #FECACA;border-radius:8px;padding:10px 14px;font-size:13px;margin-bottom:14px}
  .section-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted,#64748B);padding:6px 0 2px;border-bottom:1px solid var(--border,#E2E8F0);grid-column:1/-1;margin-top:8px}
  @media(max-width:640px){.form-grid-2{grid-template-columns:1fr}}
</style>

<!-- Page header -->
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px">
  <div>
    <div class="page-title">👶 Children</div>
    <div class="page-subtitle">All children in care across every home.</div>
  </div>
  <div style="display:flex;gap:8px">
    <a href="<?= $appUrl ?>/director/homes" class="btn btn-secondary btn-sm">🏠 Homes</a>
    <button class="btn btn-primary btn-sm" id="admitBtn">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
      </svg>
      Admit Child
    </button>
  </div>
</div>

<!-- KPIs -->
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card">
    <div class="stat-icon">👶</div>
    <div class="stat-value" id="c-total">—</div>
    <div class="stat-label">Total Children</div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon">✅</div>
    <div class="stat-value" id="c-active">—</div>
    <div class="stat-label">Active</div>
  </div>
  <div class="stat-card info">
    <div class="stat-icon">👦</div>
    <div class="stat-value" id="c-boys">—</div>
    <div class="stat-label">Boys</div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon">👧</div>
    <div class="stat-value" id="c-girls">—</div>
    <div class="stat-label">Girls</div>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <div><div class="card-title">Children Register</div></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <input type="search" id="childSearch" placeholder="Search name…" class="inp" style="width:200px">
      <select id="childHome" class="inp" style="width:180px">
        <option value="">All Homes</option>
      </select>
      <select id="childStatus" class="inp" style="width:150px">
        <option value="active" selected>Active</option>
        <option value="discharged">Discharged</option>
        <option value="transferred">Transferred</option>
        <option value="">All statuses</option>
      </select>
      <button class="btn btn-secondary btn-sm" id="refreshBtn">Refresh</button>
    </div>
  </div>
  <div class="table-wrap">
    <table id="childrenTable">
      <thead>
        <tr>
          <th>Child #</th><th>Name</th><th>Gender</th><th>Age</th>
          <th>Home</th><th>School</th><th>Admitted</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
        <tr><td colspan="8"><div class="loading-center"><div class="spinner"></div><span>Loading…</span></div></td></tr>
      </tbody>
    </table>
  </div>
  <div class="card-footer" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px">
    <span id="childPager" style="font-size:13px;color:var(--muted,#64748B)"></span>
    <div style="display:flex;gap:6px">
      <button class="btn btn-secondary btn-sm" id="prevPage" disabled>← Prev</button>
      <button class="btn btn-secondary btn-sm" id="nextPage">Next →</button>
    </div>
  </div>
</div>

<!-- ════ ADMIT CHILD MODAL ════════════════════════════════ -->
<div class="modal-overlay" id="admitModal" style="display:none" role="dialog" aria-modal="true" aria-labelledby="admitTitle">
  <div class="modal modal-lg">

    <div class="modal-header">
      <div class="modal-title" id="admitTitle">Admit Child</div>
      <button class="modal-close" id="admitClose" aria-label="Close">×</button>
    </div>

    <div class="modal-body" style="max-height:74vh;overflow-y:auto">
      <div id="admitErr" class="err-banner"></div>

      <div class="form-grid-2">

        <!-- ── Personal details ── -->
        <div class="section-label">Personal Details</div>

        <div class="fg">
          <label for="a-fname">First Name <span style="color:#DC2626">*</span></label>
          <input class="inp" type="text" id="a-fname" placeholder="Jane" maxlength="80">
        </div>
        <div class="fg">
          <label for="a-mname">Middle Name</label>
          <input class="inp" type="text" id="a-mname" placeholder="Wanjiku" maxlength="80">
        </div>
        <div class="fg">
          <label for="a-lname">Last Name <span style="color:#DC2626">*</span></label>
          <input class="inp" type="text" id="a-lname" placeholder="Kamau" maxlength="80">
        </div>
        <div class="fg">
          <label for="a-gender">Gender <span style="color:#DC2626">*</span></label>
          <select class="inp" id="a-gender">
            <option value="">— Select —</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
          </select>
        </div>
        <div class="fg">
          <label for="a-dob">Date of Birth</label>
          <input class="inp" type="date" id="a-dob" max="<?= date('Y-m-d') ?>">
          <div class="hint">Leave blank if unknown — use Estimated Age instead</div>
        </div>
        <div class="fg">
          <label for="a-est-age">Estimated Age <span style="font-weight:400;color:var(--muted)">(if DOB unknown)</span></label>
          <input class="inp" type="number" id="a-est-age" placeholder="e.g. 7" min="0" max="25">
        </div>
        <div class="fg">
          <label for="a-blood">Blood Group</label>
          <select class="inp" id="a-blood">
            <option value="">Unknown</option>
            <option>A+</option><option>A-</option>
            <option>B+</option><option>B-</option>
            <option>AB+</option><option>AB-</option>
            <option>O+</option><option>O-</option>
          </select>
        </div>
        <div class="fg">
          <label for="a-religion">Religion</label>
          <input class="inp" type="text" id="a-religion" placeholder="e.g. Christian" maxlength="80">
        </div>

        <!-- ── Admission ── -->
        <div class="section-label">Admission</div>

        <div class="fg">
          <label for="a-home">Assign to Home <span style="color:#DC2626">*</span></label>
          <select class="inp" id="a-home">
            <option value="">Loading homes…</option>
          </select>
        </div>
        <div class="fg">
          <label for="a-admit-date">Admission Date <span style="color:#DC2626">*</span></label>
          <input class="inp" type="date" id="a-admit-date" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="fg full">
          <label for="a-admit-reason">Admission Reason</label>
          <input class="inp" type="text" id="a-admit-reason" placeholder="Briefly describe circumstances" maxlength="500">
        </div>

        <!-- ── Birth & County ── -->
        <div class="section-label">Origin</div>

        <div class="fg">
          <label for="a-birth-county">Birth County</label>
          <input class="inp" type="text" id="a-birth-county" placeholder="e.g. Turkana" maxlength="100">
        </div>
        <div class="fg">
          <label for="a-cert">Birth Certificate No.</label>
          <input class="inp" type="text" id="a-cert" placeholder="Optional" maxlength="80">
        </div>

        <!-- ── Disability ── -->
        <div class="section-label">Health & Special Needs</div>

        <div class="fg">
          <label for="a-disability">Has Disability?</label>
          <select class="inp" id="a-disability">
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select>
        </div>
        <div class="fg" id="a-disability-desc-row" style="display:none">
          <label for="a-disability-desc">Disability Description</label>
          <input class="inp" type="text" id="a-disability-desc" placeholder="Brief description" maxlength="255">
        </div>

        <!-- Notes -->
        <div class="section-label">Additional Notes</div>
        <div class="fg full">
          <label for="a-notes">Notes</label>
          <textarea class="inp" id="a-notes" rows="3" placeholder="Any additional information…" style="resize:vertical"></textarea>
        </div>

      </div><!-- /form-grid -->
    </div><!-- /modal-body -->

    <div class="modal-footer">
      <button class="btn btn-secondary" id="admitCancel">Cancel</button>
      <button class="btn btn-primary" id="admitSave">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
          <polyline points="17 21 17 13 7 13 7 21"/>
          <polyline points="7 3 7 8 15 8"/>
        </svg>
        Admit Child
      </button>
    </div>

  </div>
</div>

<script>
(function () {
  'use strict';
  var API  = window.KF_API;
  var BASE = window.KF_BASE;
  var page = 1, lastPage = 1;

  /* ── Helpers ──────────────────────────────────────────── */
  function esc(s){ return String(s||'').replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }
  function val(id){ return document.getElementById(id).value; }
  function setVal(id,v){ document.getElementById(id).value = (v==null?'':v); }
  function show(id){ document.getElementById(id).style.display=''; }
  function hide(id){ document.getElementById(id).style.display='none'; }
  function showErr(msg){ var e=document.getElementById('admitErr'); e.textContent=msg; e.style.display='block'; }
  function hideErr(){ document.getElementById('admitErr').style.display='none'; }
  function fmtDate(d){ return d ? new Date(d).toLocaleDateString('en-KE',{day:'2-digit',month:'short',year:'numeric'}) : '—'; }

  /* ── Load homes into both selectors ──────────────────── */
  function loadHomes(){
    fetch(API+'/homes?per_page=100', {headers:window.kfH()})
      .then(function(r){return r.json();})
      .then(function(j){
        var homes = j.data || [];
        var filterSel  = document.getElementById('childHome');
        var admitSel   = document.getElementById('a-home');
        homes.forEach(function(h){
          var o1 = document.createElement('option'); o1.value=h.id; o1.textContent=h.name+' ('+h.code+')'; filterSel.appendChild(o1);
          var o2 = document.createElement('option'); o2.value=h.id; o2.textContent=h.name+(h.city?' — '+h.city:''); admitSel.appendChild(o2);
        });
        if(!homes.length){ admitSel.innerHTML='<option value="">No homes found — add a home first</option>'; }
        else { admitSel.innerHTML = '<option value="">— Select home —</option>' + admitSel.innerHTML; }
      })
      .catch(function(){
        document.getElementById('a-home').innerHTML='<option value="">Failed to load homes</option>';
      });
  }

  /* ── List ─────────────────────────────────────────────── */
  function loadList(){
    var tbody = document.querySelector('#childrenTable tbody');
    tbody.innerHTML = '<tr><td colspan="8"><div class="loading-center"><div class="spinner"></div><span>Loading…</span></div></td></tr>';
    var search = val('childSearch');
    var status = val('childStatus');
    var homeId = val('childHome');
    var url = API+'/children?page='+page+'&per_page=20'
      +(search?'&search='+encodeURIComponent(search):'')
      +(status?'&status='+status:'')
      +(homeId?'&home_id='+homeId:'');

    fetch(url, {headers:window.kfH()})
      .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
      .then(function(j){
        var rows = j.data || []; var meta = j.meta || {};
        lastPage = meta.last_page || 1;
        document.getElementById('childPager').textContent =
          'Page '+page+' of '+lastPage+' · '+Number(meta.total||rows.length).toLocaleString()+' children';
        document.getElementById('prevPage').disabled = page <= 1;
        document.getElementById('nextPage').disabled = page >= lastPage;

        // Update KPIs on first page load
        if(page === 1){
          document.getElementById('c-total').textContent = meta.total ?? rows.length;
          var boys=0,girls=0,active=0;
          rows.forEach(function(c){
            if(c.gender==='male') boys++; else girls++;
            if(c.status==='active') active++;
          });
          document.getElementById('c-active').textContent = active;
          document.getElementById('c-boys').textContent   = boys;
          document.getElementById('c-girls').textContent  = girls;
        }

        if(!rows.length){
          tbody.innerHTML = '<tr><td colspan="8" style="padding:48px;text-align:center;color:var(--muted)">'
            +'<div style="font-size:36px;margin-bottom:8px">👶</div>'
            +'<strong>No children found</strong><br>'
            +'<span style="font-size:13px">Click <em>Admit Child</em> to register a child.</span></td></tr>';
          return;
        }

        var sMap = {active:'badge-success',discharged:'badge-default',transferred:'badge-info',deceased:'badge-danger',reintegrated:'badge-purple'};
        tbody.innerHTML = rows.map(function(c){
          var age = c.date_of_birth
            ? Math.floor((Date.now()-new Date(c.date_of_birth))/(365.25*864e5))
            : c.estimated_age;
          return '<tr>'
            +'<td style="font-family:monospace;font-size:12px;color:var(--muted)">'+esc(c.child_number)+'</td>'
            +'<td><strong>'+esc(c.first_name+' '+c.last_name)+'</strong>'
            +(c.disability?'<span title="Has disability" style="margin-left:4px">♿</span>':'')+'</td>'
            +'<td style="text-transform:capitalize">'+esc(c.gender)+'</td>'
            +'<td>'+(age||'—')+(age?' yrs':'')+'</td>'
            +'<td style="font-size:12px">'+(c.home_name?'<strong>'+esc(c.home_name)+'</strong>':'<span style="color:var(--muted)">—</span>')+'</td>'
            +'<td style="font-size:12px;color:var(--muted)">'+(c.current_school?esc(c.current_school)+(c.current_class?' ('+esc(c.current_class)+')':''):'—')+'</td>'
            +'<td style="font-size:12px">'+fmtDate(c.admission_date)+'</td>'
            +'<td><span class="badge '+(sMap[c.status]||'badge-default')+'">'+esc(c.status)+'</span></td>'
            +'</tr>';
        }).join('');
      })
      .catch(function(e){
        tbody.innerHTML = '<tr><td colspan="8" style="padding:20px;color:var(--muted)">Failed to load children: '+esc(e.message)+'</td></tr>';
      });
  }

  /* ── Filters & pagination ─────────────────────────────── */
  var debounce;
  document.getElementById('childSearch').addEventListener('input', function(){ clearTimeout(debounce); var v=this.value; debounce=setTimeout(function(){page=1;loadList();},320); });
  document.getElementById('childStatus').addEventListener('change', function(){ page=1; loadList(); });
  document.getElementById('childHome').addEventListener('change',  function(){ page=1; loadList(); });
  document.getElementById('refreshBtn').addEventListener('click',   function(){ loadList(); });
  document.getElementById('prevPage').addEventListener('click', function(){ if(page>1){page--;loadList();} });
  document.getElementById('nextPage').addEventListener('click', function(){ if(page<lastPage){page++;loadList();} });

  /* ── Admit modal ──────────────────────────────────────── */
  var modal = document.getElementById('admitModal');

  function openAdmit(){
    // Reset all fields
    ['a-fname','a-mname','a-lname','a-religion','a-cert','a-birth-county','a-admit-reason','a-notes','a-disability-desc'].forEach(function(id){ setVal(id,''); });
    setVal('a-gender',''); setVal('a-blood',''); setVal('a-disability','0'); setVal('a-home','');
    setVal('a-dob',''); setVal('a-est-age',''); setVal('a-admit-date', new Date().toISOString().slice(0,10));
    hide('a-disability-desc-row');
    hideErr();
    modal.style.display = 'flex';
    setTimeout(function(){ document.getElementById('a-fname').focus(); }, 50);
  }
  function closeAdmit(){ modal.style.display='none'; }

  document.getElementById('admitBtn').addEventListener('click', openAdmit);
  document.getElementById('admitClose').addEventListener('click', closeAdmit);
  document.getElementById('admitCancel').addEventListener('click', closeAdmit);
  modal.addEventListener('click', function(e){ if(e.target===modal) closeAdmit(); });

  // Toggle disability description field
  document.getElementById('a-disability').addEventListener('change', function(){
    document.getElementById('a-disability-desc-row').style.display = this.value==='1' ? '' : 'none';
  });

  // Date of birth → auto-clear estimated age and vice versa
  document.getElementById('a-dob').addEventListener('input',     function(){ if(this.value) setVal('a-est-age',''); });
  document.getElementById('a-est-age').addEventListener('input', function(){ if(this.value) setVal('a-dob',''); });

  /* ── Save admission ───────────────────────────────────── */
  document.getElementById('admitSave').addEventListener('click', async function(){
    hideErr();
    var fname  = val('a-fname').trim();
    var lname  = val('a-lname').trim();
    var gender = val('a-gender');
    var homeId = val('a-home');
    var admit  = val('a-admit-date');

    // Validate required fields
    if(!fname){ showErr('First name is required.'); document.getElementById('a-fname').focus(); return; }
    if(!lname){ showErr('Last name is required.'); document.getElementById('a-lname').focus(); return; }
    if(!gender){ showErr('Please select a gender.'); document.getElementById('a-gender').focus(); return; }
    if(!homeId){ showErr('Please assign the child to a home.'); document.getElementById('a-home').focus(); return; }
    if(!admit){ showErr('Admission date is required.'); document.getElementById('a-admit-date').focus(); return; }

    var btn = this;
    btn.disabled = true;
    btn.innerHTML = '<div class="spinner" style="width:14px;height:14px;border-width:2px;display:inline-block"></div> Admitting…';

    var payload = {
      first_name:      fname,
      last_name:       lname,
      gender:          gender,
      home_id:         parseInt(homeId),
      admission_date:  admit,
    };
    var mname   = val('a-mname').trim();     if(mname)   payload.middle_name      = mname;
    var dob     = val('a-dob');              if(dob)     payload.date_of_birth    = dob;
    var estAge  = val('a-est-age');          if(estAge)  payload.estimated_age    = parseInt(estAge);
    var blood   = val('a-blood');            if(blood)   payload.blood_group      = blood;
    var relig   = val('a-religion').trim();  if(relig)   payload.religion         = relig;
    var cert    = val('a-cert').trim();      if(cert)    payload.birth_certificate_number = cert;
    var bCty    = val('a-birth-county').trim(); if(bCty) payload.birth_county     = bCty;
    var reason  = val('a-admit-reason').trim(); if(reason) payload.admission_reason = reason;
    var notes   = val('a-notes').trim();     if(notes)   payload.notes            = notes;
    payload.disability = parseInt(val('a-disability'));
    if(payload.disability){
      var dd = val('a-disability-desc').trim();
      if(dd) payload.disability_description = dd;
    }

    try {
      var res = await fetch(API+'/children', {
        method:  'POST',
        headers: window.kfH(),
        body:    JSON.stringify(payload),
      });
      var j = await res.json();
      if(!res.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join(', ') : 'HTTP '+res.status));

      window.kfToast('Child admitted  — Number: '+j.data.child_number, 'success');
      closeAdmit();
      page = 1;
      loadList();
    } catch(e){
      showErr(e.message);
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Admit Child';
    }
  });

  /* ── Boot ─────────────────────────────────────────────── */
  loadHomes();
  loadList();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
