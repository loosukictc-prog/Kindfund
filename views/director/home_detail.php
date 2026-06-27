<?php $pageTitle = 'Home Detail'; $activeNav = 'homes'; require __DIR__ . '/_layout.php'; ?>

<div style="margin-bottom:20px">
  <a href="<?= $appUrl ?>/director/homes" style="font-size:13px;color:var(--muted,#64748B);text-decoration:none">← All Homes</a>
</div>

<!-- Header -->
<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px" id="homeHeader">
  <div>
    <div class="page-title" id="homeName" style="display:flex;align-items:center;gap:10px">🏠 <span id="hd-name">—</span></div>
    <div class="page-subtitle" id="hd-meta">Loading…</div>
  </div>
  <div style="display:flex;gap:8px">
    <button class="btn btn-secondary btn-sm" id="refreshDetail">Refresh</button>
  </div>
</div>

<!-- KPIs -->
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card green"><div class="stat-icon">👶</div><div class="stat-value" id="hd-children">—</div><div class="stat-label">Active Children</div></div>
  <div class="stat-card amber"><div class="stat-icon">👥</div><div class="stat-value" id="hd-staff">—</div><div class="stat-label">Active Staff</div></div>
  <div class="stat-card purple"><div class="stat-icon">🪑</div><div class="stat-value" id="hd-capacity">—</div><div class="stat-label">Capacity</div></div>
  <div class="stat-card info"><div class="stat-icon">💰</div><div class="stat-value" id="hd-budget">—</div><div class="stat-label">Monthly Budget (KES)</div></div>
</div>

<!-- Tabs -->
<div class="tabs" style="margin-bottom:20px">
  <div class="tab active" data-tab="info">Info</div>
  <div class="tab" data-tab="financials">Financials</div>
  <div class="tab" data-tab="assets">Assets</div>
  <div class="tab" data-tab="vehicles">Vehicles</div>
  <div class="tab" data-tab="food">Food Programs</div>
</div>

<!-- Info tab -->
<div id="tab-info">
  <div class="card">
    <div class="card-header"><div class="card-title">Home Details</div></div>
    <div class="card-body" id="hd-info-body">
      <div class="loading-center"><div class="spinner"></div></div>
    </div>
  </div>
</div>

<!-- Financials tab -->
<div id="tab-financials" style="display:none">
  <div class="card">
    <div class="card-header">
      <div class="card-title">Financial Records</div>
      <button class="btn btn-primary btn-sm" id="addFinancialBtn">+ Add Entry</button>
    </div>
    <div class="table-wrap"><table id="financialsTable">
      <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Currency</th><th>Notes</th></tr></thead>
      <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
    </table></div>
  </div>
</div>

<!-- Assets tab -->
<div id="tab-assets" style="display:none">
  <div class="card">
    <div class="card-header"><div class="card-title">Assets</div><button class="btn btn-primary btn-sm" id="addAssetBtn">+ Add Asset</button></div>
    <div class="table-wrap"><table id="assetsTable">
      <thead><tr><th>Name</th><th>Value (KES)</th><th>Purchased</th><th>Notes</th></tr></thead>
      <tbody><tr><td colspan="4"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
    </table></div>
  </div>
</div>

<!-- Vehicles tab -->
<div id="tab-vehicles" style="display:none">
  <div class="card">
    <div class="card-header"><div class="card-title">Vehicles</div><button class="btn btn-primary btn-sm" id="addVehicleBtn">+ Add Vehicle</button></div>
    <div class="table-wrap"><table id="vehiclesTable">
      <thead><tr><th>Registration</th><th>Make / Model</th><th>Value (KES)</th><th>Purchased</th><th>Notes</th></tr></thead>
      <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
    </table></div>
  </div>
</div>

<!-- Food programs tab -->
<div id="tab-food" style="display:none">
  <div class="card">
    <div class="card-header"><div class="card-title">Food Programs</div><button class="btn btn-primary btn-sm" id="addFoodBtn">+ Add Program</button></div>
    <div class="table-wrap"><table id="foodTable">
      <thead><tr><th>Name</th><th>Status</th><th>Start</th><th>End</th><th>Description</th></tr></thead>
      <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
    </table></div>
  </div>
</div>

<script>
(function(){
  var API  = window.KF_API;
  var BASE = window.KF_BASE;

  // Extract home ID from URL: /director/homes/123
  var parts = window.location.pathname.split('/');
  var homeId = parseInt(parts[parts.length - 1]) || 0;
  if (!homeId) { document.getElementById('hd-name').textContent = 'Home not found'; return; }

  function fmtDate(d){ return d ? new Date(d).toLocaleDateString('en-KE') : '—'; }
  function fmtKES(n){ return n==null?'—':'KES '+Number(n).toLocaleString(undefined,{maximumFractionDigits:0}); }
  function esc(s){ return String(s||'').replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }

  /* ── Load home details ──────────────────────────────── */
  function loadHome(){
    fetch(API+'/homes/'+homeId, {headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var h = j.data || j;
      document.getElementById('hd-name').textContent  = h.name || 'Home';
      document.getElementById('hd-meta').innerHTML    =
        '<strong>Code:</strong> '+(h.code||'—')+'  ·  <strong>City:</strong> '+(h.city||'—')+'  ·  <strong>County:</strong> '+(h.county||'—')
        +'  ·  <strong>Manager:</strong> '+(h.manager_name||'Unassigned');
      document.getElementById('hd-children').textContent = h.children_count ?? '—';
      document.getElementById('hd-staff').textContent    = h.staff_count    ?? '—';
      document.getElementById('hd-capacity').textContent = h.capacity       ?? '—';
      document.getElementById('hd-budget').textContent   = h.monthly_budget ? Number(h.monthly_budget).toLocaleString() : '—';
      // Info body
      document.getElementById('hd-info-body').innerHTML =
        '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">'+
        [['Name',h.name],['Code',h.code],['City',h.city],['County',h.county],
         ['Address',h.address],['Phone',h.phone],['Email',h.email],
         ['Capacity',h.capacity],['Monthly Budget',h.monthly_budget?fmtKES(h.monthly_budget):null],
         ['Status',h.is_active?'Active':'Inactive'],['Manager',h.manager_name],
         ['Manager Email',h.manager_email],['Created',fmtDate(h.created_at)]
        ].map(function(r){
          return r[1]==null?'':'<div><div style="font-size:11px;color:var(--muted);font-weight:600;margin-bottom:3px">'+esc(r[0])+'</div>'
            +'<div style="font-size:14px;font-weight:500">'+esc(r[1])+'</div></div>';
        }).join('')+'</div>';
    }).catch(function(){ document.getElementById('hd-name').textContent='Failed to load home'; });
  }

  /* ── Tab switching ──────────────────────────────────── */
  var loaders = {
    financials: loadFinancials,
    assets:     loadAssets,
    vehicles:   loadVehicles,
    food:       loadFood,
  };
  document.querySelectorAll('.tab').forEach(function(t){
    t.addEventListener('click', function(){
      document.querySelectorAll('.tab').forEach(function(x){ x.classList.remove('active'); });
      document.querySelectorAll('[id^="tab-"]').forEach(function(x){ x.style.display='none'; });
      t.classList.add('active');
      var name = t.dataset.tab;
      document.getElementById('tab-'+name).style.display = '';
      if(loaders[name]) loaders[name]();
    });
  });

  /* ── Financials ─────────────────────────────────────── */
  function loadFinancials(){
    var tbody=document.querySelector('#financialsTable tbody');
    tbody.innerHTML='<tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    fetch(API+'/homes/'+homeId+'/financials',{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var rows=j.data||j||[];
      if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">No financial records.</td></tr>';return;}
      var tMap={income:'badge-success',expenditure:'badge-danger',adjustment:'badge-info'};
      tbody.innerHTML=rows.map(function(r){return '<tr>'
        +'<td>'+fmtDate(r.entry_date)+'</td>'
        +'<td><span class="badge '+(tMap[r.type]||'badge-default')+'">'+esc(r.type||'—')+'</span></td>'
        +'<td style="font-weight:700">'+fmtKES(r.amount)+'</td>'
        +'<td>'+esc(r.currency||'KES')+'</td>'
        +'<td style="font-size:12px;color:var(--muted)">'+esc(r.notes||'—')+'</td>'
        +'</tr>';}).join('');
    }).catch(function(){tbody.innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
  }

  /* ── Assets ─────────────────────────────────────────── */
  function loadAssets(){
    var tbody=document.querySelector('#assetsTable tbody');
    tbody.innerHTML='<tr><td colspan="4"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    fetch(API+'/homes/'+homeId+'/assets',{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var rows=j.data||j||[];
      if(!rows.length){tbody.innerHTML='<tr><td colspan="4" style="padding:32px;text-align:center;color:var(--muted)">No assets recorded.</td></tr>';return;}
      tbody.innerHTML=rows.map(function(r){return '<tr>'
        +'<td><strong>'+esc(r.name)+'</strong></td>'
        +'<td>'+fmtKES(r.value)+'</td>'
        +'<td>'+fmtDate(r.purchased_at)+'</td>'
        +'<td style="font-size:12px;color:var(--muted)">'+esc(r.notes||'—')+'</td>'
        +'</tr>';}).join('');
    }).catch(function(){tbody.innerHTML='<tr><td colspan="4" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
  }

  /* ── Vehicles ───────────────────────────────────────── */
  function loadVehicles(){
    var tbody=document.querySelector('#vehiclesTable tbody');
    tbody.innerHTML='<tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    fetch(API+'/homes/'+homeId+'/vehicles',{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var rows=j.data||j||[];
      if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">No vehicles recorded.</td></tr>';return;}
      tbody.innerHTML=rows.map(function(r){return '<tr>'
        +'<td><strong>'+esc(r.registration||'—')+'</strong></td>'
        +'<td>'+esc([r.make,r.model].filter(Boolean).join(' ')||'—')+'</td>'
        +'<td>'+fmtKES(r.value)+'</td>'
        +'<td>'+fmtDate(r.purchased_at)+'</td>'
        +'<td style="font-size:12px;color:var(--muted)">'+esc(r.notes||'—')+'</td>'
        +'</tr>';}).join('');
    }).catch(function(){tbody.innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
  }

  /* ── Food programs ──────────────────────────────────── */
  function loadFood(){
    var tbody=document.querySelector('#foodTable tbody');
    tbody.innerHTML='<tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    fetch(API+'/homes/'+homeId+'/food-program',{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var rows=j.data||j||[];
      if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">No food programs recorded.</td></tr>';return;}
      var sMap={active:'badge-success',inactive:'badge-default',completed:'badge-info'};
      tbody.innerHTML=rows.map(function(r){return '<tr>'
        +'<td><strong>'+esc(r.name)+'</strong></td>'
        +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+esc(r.status||'active')+'</span></td>'
        +'<td>'+fmtDate(r.start_date)+'</td>'
        +'<td>'+fmtDate(r.end_date)+'</td>'
        +'<td style="font-size:12px;color:var(--muted)">'+esc(r.description||'—')+'</td>'
        +'</tr>';}).join('');
    }).catch(function(){tbody.innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
  }

  document.getElementById('refreshDetail').addEventListener('click', function(){ loadHome(); });

  // Boot
  loadHome();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
