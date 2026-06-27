<?php $pageTitle = 'Attendance'; $activeNav = 'attendance'; require __DIR__ . '/_layout.php'; ?>

<div style="margin-bottom:24px">
  <div class="page-title">📅 Attendance</div>
  <div class="page-subtitle">Organisation-wide attendance summary and monthly records.</div>
</div>

<div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap">
  <label style="font-size:13px;font-weight:600">Period:</label>
  <input type="month" id="attPeriod" value="<?= date('Y-m') ?>" style="padding:8px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text);font-family:inherit">
  <button class="btn btn-primary btn-sm" id="loadAtt">Load</button>
  <button class="btn btn-secondary btn-sm" id="todayAtt">Today's Clock-ins</button>
</div>

<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value" id="att-present">—</div><div class="stat-label">Present Today</div></div>
  <div class="stat-card red"><div class="stat-icon">❌</div><div class="stat-value" id="att-absent">—</div><div class="stat-label">Absent Today</div></div>
  <div class="stat-card amber"><div class="stat-icon">⏰</div><div class="stat-value" id="att-late">—</div><div class="stat-label">Late Today</div></div>
  <div class="stat-card info"><div class="stat-icon">🌴</div><div class="stat-value" id="att-leave">—</div><div class="stat-label">On Leave Today</div></div>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Today's Attendance Records</div></div>
  <div class="table-wrap"><table id="attTable">
    <thead><tr><th>Employee</th><th>Clock In</th><th>Clock Out</th><th>Hours</th><th>Status</th></tr></thead>
    <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>

<script>
(function(){
  function load(){
    var tbody=document.querySelector('#attTable tbody');
    tbody.innerHTML='<tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    fetch(window.KF_API+'/attendance/today',{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var rows=j.data||j||[];
      var present=0,absent=0,late=0,onLeave=0;
      rows.forEach(function(r){
        if(r.status==='present')present++;
        else if(r.status==='absent')absent++;
        else if(r.status==='late')late++;
        else if(r.status==='on_leave')onLeave++;
      });
      document.getElementById('att-present').textContent=present;
      document.getElementById('att-absent').textContent=absent;
      document.getElementById('att-late').textContent=late;
      document.getElementById('att-leave').textContent=onLeave;
      if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">No attendance records for today.</td></tr>';return;}
      var sMap={present:'badge-success',absent:'badge-danger',late:'badge-warning',on_leave:'badge-info',half_day:'badge-warning'};
      tbody.innerHTML=rows.map(function(r){
        return '<tr>'
          +'<td><strong>'+(r.employee_name||r.employee_id||'—')+'</strong></td>'
          +'<td>'+(r.clock_in?new Date(r.clock_in).toLocaleTimeString('en-KE',{hour:'2-digit',minute:'2-digit'}):'—')+'</td>'
          +'<td>'+(r.clock_out?new Date(r.clock_out).toLocaleTimeString('en-KE',{hour:'2-digit',minute:'2-digit'}):'—')+'</td>'
          +'<td>'+(r.hours_worked?Number(r.hours_worked).toFixed(1)+' hrs':'—')+'</td>'
          +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+r.status+'</span></td>'
          +'</tr>';
      }).join('');
    }).catch(function(){tbody.innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load attendance.</td></tr>';});
  }

  document.getElementById('loadAtt').addEventListener('click',load);
  document.getElementById('todayAtt').addEventListener('click',load);
  load();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
