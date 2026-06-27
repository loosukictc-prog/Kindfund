<?php $pageTitle='Children'; $activeNav='children'; require __DIR__.'/_layout.php'; ?>
<div style="margin-bottom:20px"><div class="page-title">👶 Children</div><div class="page-subtitle">Children in care at your home.</div></div>
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card green"><div class="stat-icon">👶</div><div class="stat-value" id="ch-total">—</div><div class="stat-label">Total</div></div>
  <div class="stat-card info"><div class="stat-icon">👦</div><div class="stat-value" id="ch-boys">—</div><div class="stat-label">Boys</div></div>
  <div class="stat-card purple"><div class="stat-icon">👧</div><div class="stat-value" id="ch-girls">—</div><div class="stat-label">Girls</div></div>
</div>
<div class="card">
  <div class="card-header">
    <div class="card-title">Children in Care</div>
    <input type="search" id="chSearch" placeholder="Search name…" style="padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text);width:180px;font-family:inherit">
  </div>
  <div class="table-wrap"><table id="chTable">
    <thead><tr><th>Child #</th><th>Name</th><th>Gender</th><th>Age</th><th>Admission</th><th>Status</th></tr></thead>
    <tbody><tr><td colspan="6"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>
<script>
function load(){
  var tbody=document.querySelector('#chTable tbody');
  tbody.innerHTML='<tr><td colspan="6"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
  var s=document.getElementById('chSearch').value;
  fetch(window.MG_API + '/children?per_page=30&status=active'+(s?'&search='+encodeURIComponent(s):''), { headers: Object.assign(window.mgH(), {'Cache-Control': 'no-cache'}) }).then(function(r){return r.json();}).then(function(j){
    var rows=j.data||[];var boys=0,girls=0;
    document.getElementById('ch-total').textContent=(j.meta&&j.meta.total)||rows.length;
    if(!rows.length){tbody.innerHTML='<tr><td colspan="6" style="padding:32px;text-align:center;color:var(--muted)">No children found.</td></tr>';return;}
    tbody.innerHTML=rows.map(function(c){
      if(c.gender==='male')boys++;else girls++;
      var age=c.date_of_birth?Math.floor((Date.now()-new Date(c.date_of_birth))/(365.25*864e5)):c.estimated_age;
      return '<tr><td style="font-family:monospace;font-size:12px">'+c.child_number+'</td>'
        +'<td><strong>'+c.first_name+' '+c.last_name+'</strong></td>'
        +'<td>'+c.gender+'</td>'+'<td>'+(age||'—')+'</td>'
        +'<td style="font-size:12px">'+(c.admission_date?new Date(c.admission_date).toLocaleDateString('en-KE'):'—')+'</td>'
        +'<td><span class="badge badge-success">'+c.status+'</span></td></tr>';
    }).join('');
    document.getElementById('ch-boys').textContent=boys;document.getElementById('ch-girls').textContent=girls;
  }).catch(function(){tbody.innerHTML='<tr><td colspan="6" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
}
var deb;document.getElementById('chSearch').addEventListener('input',function(){clearTimeout(deb);deb=setTimeout(load,300);});
load();
</script>
<?php require __DIR__.'/_layout_end.php'; ?>
