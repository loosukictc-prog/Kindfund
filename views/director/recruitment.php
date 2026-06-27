<?php $pageTitle = 'Recruitment'; $activeNav = 'recruitment'; require __DIR__ . '/_layout.php'; ?>

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px">
  <div><div class="page-title">📢 Recruitment</div><div class="page-subtitle">Open job postings and applications overview.</div></div>
  <button class="btn btn-secondary btn-sm" id="refreshJobs">Refresh</button>
</div>

<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon">📢</div><div class="stat-value" id="rj-total">—</div><div class="stat-label">Total Postings</div></div>
  <div class="stat-card green"><div class="stat-icon">🟢</div><div class="stat-value" id="rj-open">—</div><div class="stat-label">Published</div></div>
  <div class="stat-card amber"><div class="stat-icon">📋</div><div class="stat-value" id="rj-apps">—</div><div class="stat-label">Total Applications</div></div>
  <div class="stat-card purple"><div class="stat-icon">✅</div><div class="stat-value" id="rj-filled">—</div><div class="stat-label">Positions Filled</div></div>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Job Postings</div></div>
  <div class="table-wrap"><table id="jobsTable">
    <thead><tr><th>Title</th><th>Department</th><th>Type</th><th>Vacancies</th><th>Applications</th><th>Deadline</th><th>Status</th></tr></thead>
    <tbody><tr><td colspan="7"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>

<script>
(function(){
  function load(){
    var tbody=document.querySelector('#jobsTable tbody');
    tbody.innerHTML='<tr><td colspan="7"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    fetch(window.KF_API+'/recruitment/jobs?per_page=50',{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var rows=j.data||[];var meta=j.meta||{};
      var open=rows.filter(function(r){return r.status==='published';});
      var filled=rows.filter(function(r){return r.status==='filled';});
      var totalApps=rows.reduce(function(a,r){return a+(parseInt(r.applications_count)||0);},0);
      document.getElementById('rj-total').textContent=meta.total??rows.length;
      document.getElementById('rj-open').textContent=open.length;
      document.getElementById('rj-apps').textContent=totalApps;
      document.getElementById('rj-filled').textContent=filled.length;
      if(!rows.length){tbody.innerHTML='<tr><td colspan="7" style="padding:32px;text-align:center;color:var(--muted)">No job postings found.</td></tr>';return;}
      var sMap={draft:'badge-default',published:'badge-success',closed:'badge-warning',filled:'badge-purple'};
      tbody.innerHTML=rows.map(function(r){
        return '<tr>'
          +'<td><strong>'+r.title+'</strong></td>'
          +'<td style="font-size:12px;color:var(--muted)">'+(r.department_name||'—')+'</td>'
          +'<td><span class="badge badge-info" style="font-size:10px">'+r.employment_type+'</span></td>'
          +'<td>'+r.vacancies+'</td>'
          +'<td><span class="badge badge-warning">'+Number(r.applications_count||0)+' applied</span></td>'
          +'<td style="font-size:12px">'+(r.deadline?new Date(r.deadline).toLocaleDateString('en-KE'):'—')+'</td>'
          +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+r.status+'</span></td>'
          +'</tr>';
      }).join('');
    }).catch(function(){tbody.innerHTML='<tr><td colspan="7" style="padding:20px;color:var(--muted)">Failed to load jobs.</td></tr>';});
  }

  document.getElementById('refreshJobs').addEventListener('click',load);
  load();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
