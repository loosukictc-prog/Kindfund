<?php $pageTitle='Leave'; $activeNav='leave'; require __DIR__.'/_layout.php'; ?>
<div style="margin-bottom:20px"><div class="page-title">🌴 Leave</div><div class="page-subtitle">Staff leave requests for your home.</div></div>
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card amber"><div class="stat-icon">⏳</div><div class="stat-value" id="lv-pending">—</div><div class="stat-label">Pending</div></div>
  <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-value" id="lv-approved">—</div><div class="stat-label">Approved</div></div>
</div>
<div class="card">
  <div class="card-header"><div class="card-title">Leave Requests</div><button class="btn btn-secondary btn-sm" onclick="load()">Refresh</button></div>
  <div class="table-wrap"><table id="leaveTable">
    <thead><tr><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th><th style="width:160px; text-align:center;">Actions</th></tr></thead>
    <tbody><tr><td colspan="7"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>
<script>
function load(){
  var tbody=document.querySelector('#leaveTable tbody');
  tbody.innerHTML='<tr><td colspan="7"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
  fetch(window.MG_API + '/leave/requests', { headers: Object.assign(window.mgH(), {'Cache-Control': 'no-cache'}) }).then(function(r){return r.json();}).then(function(j){
    var rows=j.data||j||[];
    document.getElementById('lv-pending').textContent=rows.filter(function(r){return r.status==='pending';}).length;
    document.getElementById('lv-approved').textContent=rows.filter(function(r){return r.status==='approved';}).length;
    if(!rows.length){tbody.innerHTML='<tr><td colspan="7" style="padding:32px;text-align:center;color:var(--muted)">No leave requests.</td></tr>';return;}
    var sMap={pending:'badge-warning',approved:'badge-success',rejected:'badge-danger',cancelled:'badge-default'};
    tbody.innerHTML=rows.slice(0,25).map(function(r){
      var actionHtml = '—';
      if (r.status === 'pending') {
        actionHtml = '<div style="display:flex;gap:6px;justify-content:center;">'
          + '<button class="btn btn-primary btn-sm" onclick="approveLeave('+r.id+')" style="padding:4px 8px;font-size:11px;">Approve</button>'
          + '<button class="btn btn-secondary btn-sm" onclick="rejectLeave('+r.id+')" style="padding:4px 8px;font-size:11px;background:#DC2626;color:#fff;border-color:#DC2626;">Reject</button>'
          + '</div>';
      }
      return '<tr><td><strong>'+(r.employee_name||r.employee_id||'—')+'</strong></td>'
        +'<td>'+(r.leave_type_name||'—')+'</td>'
        +'<td>'+(r.start_date?new Date(r.start_date).toLocaleDateString('en-KE'):'—')+'</td>'
        +'<td>'+(r.end_date?new Date(r.end_date).toLocaleDateString('en-KE'):'—')+'</td>'
        +'<td><span class="badge badge-info">'+r.days_requested+' days</span></td>'
        +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+r.status+'</span></td>'
        +'<td>'+actionHtml+'</td></tr>';
    }).join('');
  }).catch(function(){tbody.innerHTML='<tr><td colspan="7" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
}

window.approveLeave = function(id) {
  if (!confirm('Are you sure you want to approve this leave request?')) return;
  fetch(window.MG_API + '/leave/' + id + '/approve', {
    method: 'POST',
    headers: window.mgH()
  }).then(function(r) { return r.json(); }).then(function(j) {
    if (j.success || j.status === 'success') {
      window.mgToast('Leave request approved successfully', 'success');
      load();
    } else {
      window.mgToast(j.message || 'Failed to approve leave request', 'error');
    }
  }).catch(function(e) {
    window.mgToast('An error occurred: ' + e.message, 'error');
  });
};

window.rejectLeave = function(id) {
  var reason = prompt('Please enter a reason for rejection (optional):');
  if (reason === null) return; // user cancelled
  fetch(window.MG_API + '/leave/' + id + '/reject', {
    method: 'POST',
    headers: window.mgH(),
    body: JSON.stringify({ reason: reason })
  }).then(function(r) { return r.json(); }).then(function(j) {
    if (j.success || j.status === 'success') {
      window.mgToast('Leave request rejected successfully', 'success');
      load();
    } else {
      window.mgToast(j.message || 'Failed to reject leave request', 'error');
    }
  }).catch(function(e) {
    window.mgToast('An error occurred: ' + e.message, 'error');
  });
};

load();
</script>
<?php require __DIR__.'/_layout_end.php'; ?>
