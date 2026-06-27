<?php $pageTitle = 'Leave'; $activeNav = 'leave'; require __DIR__ . '/_layout.php'; ?>

<div style="margin-bottom:24px">
  <div class="page-title">🌴 Leave Management</div>
  <div class="page-subtitle">Pending requests, approved leaves, and annual balances.</div>
</div>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
  <button class="btn btn-primary btn-sm active-tab" onclick="switchLeaveTab('pending')" id="tabPending">Pending Requests</button>
  <button class="btn btn-secondary btn-sm" onclick="switchLeaveTab('upcoming')" id="tabUpcoming">Upcoming Leave</button>
  <button class="btn btn-secondary btn-sm" onclick="switchLeaveTab('all')" id="tabAll">All Requests</button>
</div>

<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card amber"><div class="stat-icon">⏳</div><div class="stat-value" id="lv-pending">—</div><div class="stat-label">Pending</div></div>
  <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value" id="lv-approved">—</div><div class="stat-label">Approved</div></div>
  <div class="stat-card red"><div class="stat-icon">❌</div><div class="stat-value" id="lv-rejected">—</div><div class="stat-label">Rejected</div></div>
</div>

<div class="card" id="leavePanel">
  <div class="card-header"><div class="card-title" id="leavePanelTitle">Pending Leave Requests</div></div>
  <div class="table-wrap"><table id="leaveTable">
    <thead><tr><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th><th>Action</th></tr></thead>
    <tbody><tr><td colspan="7"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>

<script>
(function(){
  var currentTab='pending';

  window.switchLeaveTab=function(tab){
    currentTab=tab;
    var titles={pending:'Pending Leave Requests',upcoming:'Upcoming Approved Leave',all:'All Leave Requests'};
    document.getElementById('leavePanelTitle').textContent=titles[tab];
    ['pending','upcoming','all'].forEach(function(t){
      var btn=document.getElementById('tab'+t.charAt(0).toUpperCase()+t.slice(1));
      btn.className=t===tab?'btn btn-primary btn-sm':'btn btn-secondary btn-sm';
    });
    load();
  };

  function load(){
    var tbody=document.querySelector('#leaveTable tbody');
    tbody.innerHTML='<tr><td colspan="7"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    fetch(window.KF_API+'/leave/requests',{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var all=j.data||j||[];
      var pending=all.filter(function(r){return r.status==='pending';});
      var approved=all.filter(function(r){return r.status==='approved';});
      var rejected=all.filter(function(r){return r.status==='rejected';});
      document.getElementById('lv-pending').textContent=pending.length;
      document.getElementById('lv-approved').textContent=approved.length;
      document.getElementById('lv-rejected').textContent=rejected.length;
      var rows=currentTab==='pending'?pending:currentTab==='upcoming'?approved:all;
      if(!rows.length){tbody.innerHTML='<tr><td colspan="7" style="padding:32px;text-align:center;color:var(--muted)">No records found.</td></tr>';return;}
      var sMap={pending:'badge-warning',approved:'badge-success',rejected:'badge-danger',cancelled:'badge-default'};
      tbody.innerHTML=rows.slice(0,30).map(function(r){
        return '<tr>'
          +'<td><strong>'+(r.employee_name||r.employee_id||'—')+'</strong></td>'
          +'<td>'+(r.leave_type_name||r.leave_type_id||'—')+'</td>'
          +'<td>'+(r.start_date?new Date(r.start_date).toLocaleDateString('en-KE'):'—')+'</td>'
          +'<td>'+(r.end_date?new Date(r.end_date).toLocaleDateString('en-KE'):'—')+'</td>'
          +'<td><span class="badge badge-info">'+r.days_requested+' days</span></td>'
          +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+r.status+'</span></td>'
          +'<td style="font-size:12px;color:var(--muted)">'+(r.status==='pending'?'Pending approval':'—')+'</td>'
          +'</tr>';
      }).join('');
    }).catch(function(){tbody.innerHTML='<tr><td colspan="7" style="padding:20px;color:var(--muted)">Failed to load leave data.</td></tr>';});
  }

  load();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
