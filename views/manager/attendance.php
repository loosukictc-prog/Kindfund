<?php $pageTitle='Attendance'; $activeNav='attendance'; require __DIR__.'/_layout.php'; ?>
<div style="margin-bottom:20px"><div class="page-title">📅 Attendance</div><div class="page-subtitle">Today's clock-in/out records for your staff.</div></div>
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value" id="a-present">—</div><div class="stat-label">Present</div></div>
  <div class="stat-card red"><div class="stat-icon">❌</div><div class="stat-value" id="a-absent">—</div><div class="stat-label">Absent</div></div>
  <div class="stat-card amber"><div class="stat-icon">⏰</div><div class="stat-value" id="a-late">—</div><div class="stat-label">Late</div></div>
  <div class="stat-card info"><div class="stat-icon">🌴</div><div class="stat-value" id="a-leave">—</div><div class="stat-label">On Leave</div></div>
</div>
<div class="card">
  <div class="card-header"><div class="card-title">Today's Attendance</div><button class="btn btn-secondary btn-sm" onclick="load()">Refresh</button></div>
  <div class="table-wrap"><table id="attTable">
    <thead><tr><th>Employee</th><th>Clock In</th><th>Clock Out</th><th>Hours</th><th>Status</th></tr></thead>
    <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>
<script>
function load(){
  var tbody=document.querySelector('#attTable tbody');
  tbody.innerHTML='<tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
  fetch(window.MG_API + '/attendance/today', { headers: Object.assign(window.mgH(), {'Cache-Control': 'no-cache'}) }).then(function(r){return r.json();}).then(function(j){
    var rows=j.data||j||[];
    var p=0,ab=0,lt=0,lv=0;
    rows.forEach(function(r){if(r.status==='present')p++;else if(r.status==='absent')ab++;else if(r.status==='late')lt++;else if(r.status==='on_leave')lv++;});
    document.getElementById('a-present').textContent=p;document.getElementById('a-absent').textContent=ab;document.getElementById('a-late').textContent=lt;document.getElementById('a-leave').textContent=lv;
    if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">No records for today.</td></tr>';return;}
    var sMap={present:'badge-success',absent:'badge-danger',late:'badge-warning',on_leave:'badge-info',half_day:'badge-warning'};
    tbody.innerHTML=rows.map(function(r){
      return '<tr><td><strong>'+(r.employee_name||r.employee_id)+'</strong></td>'
        +'<td>'+(r.clock_in?new Date(r.clock_in).toLocaleTimeString('en-KE',{hour:'2-digit',minute:'2-digit'}):'—')+'</td>'
        +'<td>'+(r.clock_out?new Date(r.clock_out).toLocaleTimeString('en-KE',{hour:'2-digit',minute:'2-digit'}):'—')+'</td>'
        +'<td>'+(r.hours_worked?Number(r.hours_worked).toFixed(1)+' hrs':'—')+'</td>'
        +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+r.status+'</span></td></tr>';
    }).join('');
  }).catch(function(){tbody.innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
}
load();

<script>
  // Refresh attendance data when managerRefresh event fires
  document.addEventListener('managerRefresh', function(){
    if (typeof load === 'function') load();
  });
</script>

<?php require __DIR__.'/_layout_end.php'; ?>
