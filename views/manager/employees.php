<?php $pageTitle='Employees'; $activeNav='employees'; require __DIR__.'/_layout.php'; ?>
<div style="margin-bottom:20px"><div class="page-title">👤 Employees</div><div class="page-subtitle">Staff at your home location.</div></div>
<div class="card">
  <div class="card-header">
    <div class="card-title">Staff Members</div>
    <div style="display:flex;gap:8px">
      <input type="search" id="empSearch" placeholder="Search…" style="padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text);width:200px;font-family:inherit">
      <button class="btn btn-secondary btn-sm" onclick="load()">Refresh</button>
    </div>
  </div>
  <div class="table-wrap"><table id="empTable">
    <thead><tr><th>Emp #</th><th>Name</th><th>Department</th><th>Type</th><th>Hire Date</th><th>Status</th></tr></thead>
    <tbody><tr><td colspan="6"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>
<script>
function load(){
  var tbody=document.querySelector('#empTable tbody');
  tbody.innerHTML='<tr><td colspan="6"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
  var s=document.getElementById('empSearch').value;
  fetch(window.MG_API+'/employees?per_page=30&status=active'+(s?'&search='+encodeURIComponent(s):''),{headers:window.mgH()}).then(function(r){return r.json();}).then(function(j){
    var rows=j.data||[];
    if(!rows.length){tbody.innerHTML='<tr><td colspan="6" style="padding:32px;text-align:center;color:var(--muted)">No employees found.</td></tr>';return;}
    tbody.innerHTML=rows.map(function(e){
      return '<tr><td style="font-family:monospace;font-size:12px">'+e.employee_number+'</td>'
        +'<td><strong>'+e.first_name+' '+e.last_name+'</strong></td>'
        +'<td style="font-size:12px;color:var(--muted)">'+(e.department_name||'—')+'</td>'
        +'<td><span class="badge badge-info" style="font-size:10px">'+e.employment_type+'</span></td>'
        +'<td style="font-size:12px">'+(e.hire_date?new Date(e.hire_date).toLocaleDateString('en-KE'):'—')+'</td>'
        +'<td><span class="badge badge-success">active</span></td></tr>';
    }).join('');
  }).catch(function(){tbody.innerHTML='<tr><td colspan="6" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
}
var deb;document.getElementById('empSearch').addEventListener('input',function(){clearTimeout(deb);deb=setTimeout(load,300);});
load();
</script>
<?php require __DIR__.'/_layout_end.php'; ?>
