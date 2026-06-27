<?php $pageTitle = 'Approvals'; $activeNav = 'approvals'; require __DIR__ . '/_layout.php'; ?>

<div style="margin-bottom:24px">
  <div class="page-title">✅ Approvals</div>
  <div class="page-subtitle">Expense requests and monthly reports awaiting director approval.</div>
</div>

<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card amber"><div class="stat-icon">💰</div><div class="stat-value" id="ap-expenses">—</div><div class="stat-label">Pending Expenses</div></div>
  <div class="stat-card purple"><div class="stat-icon">📋</div><div class="stat-value" id="ap-reports">—</div><div class="stat-label">Reports for Review</div></div>
</div>

<!-- Expense approvals -->
<div class="card" style="margin-bottom:20px">
  <div class="card-header">
    <div><div class="card-title">Pending Expense Requests</div><div class="card-subtitle">Finance requests requiring director approval</div></div>
    <button class="btn btn-secondary btn-sm" id="refreshAp">Refresh</button>
  </div>
  <div class="table-wrap"><table id="expTable">
    <thead><tr><th>Title</th><th>Amount (KES)</th><th>Requested By</th><th>Date</th><th>Action</th></tr></thead>
    <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>

<!-- Reports for approval -->
<div class="card">
  <div class="card-header">
    <div><div class="card-title">Monthly Reports Awaiting Review</div><div class="card-subtitle">Submitted by home managers</div></div>
    <a href="<?= $appUrl ?>/director/reports" class="btn btn-primary btn-sm">Go to Reports</a>
  </div>
  <div class="table-wrap"><table id="repTable">
    <thead><tr><th>Report ID</th><th>Period</th><th>Submitted By</th><th>Submitted</th><th>Action</th></tr></thead>
    <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>

<script>
(function(){
  var API=window.KF_API;

  async function loadExpenses(){
    var tbody=document.querySelector('#expTable tbody');
    try{
      var res=await fetch(API+'/reports/finance-pending',{headers:window.kfH()});
      var j=await res.json();var rows=j.data||[];
      document.getElementById('ap-expenses').textContent=rows.length;
      if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">✅ No pending expense requests</td></tr>';return;}
      tbody.innerHTML=rows.map(function(r){
        return '<tr>'
          +'<td><strong>'+r.title+'</strong></td>'
          +'<td style="font-weight:700;color:#D97706">KES '+Number(r.amount||0).toLocaleString()+'</td>'
          +'<td>'+(r.requested_by||'—')+'</td>'
          +'<td>'+(r.created_at?new Date(r.created_at).toLocaleDateString('en-KE'):'—')+'</td>'
          +'<td><a href="'+window.KF_BASE+'/expenses" class="btn btn-primary btn-sm">Review</a></td>'
          +'</tr>';
      }).join('');
    }catch(e){tbody.innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';}
  }

  async function loadReports(){
    var tbody=document.querySelector('#repTable tbody');
    try{
      var res=await fetch(API+'/reports/monthly',{headers:window.kfH()});
      var j=await res.json();
      var rows=(j.data||j||[]).filter(function(r){return r.status==='submitted_to_director';});
      document.getElementById('ap-reports').textContent=rows.length;
      if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">✅ No reports pending review</td></tr>';return;}
      tbody.innerHTML=rows.map(function(r){
        return '<tr>'
          +'<td style="font-family:monospace;font-size:12px">'+r.id.slice(-12)+'</td>'
          +'<td><strong>'+r.period+'</strong></td>'
          +'<td>'+(r.submitted_by||'—')+'</td>'
          +'<td>'+(r.submitted_at?new Date(r.submitted_at).toLocaleDateString('en-KE'):'—')+'</td>'
          +'<td><a href="'+window.KF_BASE+'/director/reports" class="btn btn-primary btn-sm">Review</a></td>'
          +'</tr>';
      }).join('');
    }catch(e){tbody.innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';}
  }

  document.getElementById('refreshAp').addEventListener('click',function(){loadExpenses();loadReports();});
  loadExpenses();loadReports();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
