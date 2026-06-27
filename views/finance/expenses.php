<?php
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
?><!doctype html><html lang="en" data-theme="light"><head>
<meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Expenses — Finance — Kindfund</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css"/>
</head><body style="background:var(--bg,#F0F4FA);font-family:Inter,sans-serif">
<div style="max-width:1100px;margin:28px auto;padding:18px">
  <div style="margin-bottom:20px">
    <a href="<?= $appUrl ?>/finance/dashboard" style="font-size:13px;color:var(--muted,#64748B);text-decoration:none">← Finance Dashboard</a>
    <div class="page-title" style="font-size:22px;font-weight:800;margin-top:8px">📋 Expenses</div>
    <div style="font-size:13px;color:var(--muted,#64748B)">Validate and approve expense requests.</div>
  </div>
  <div class="card">
    <div class="card-header"><div class="card-title">Pending Expense Approvals</div></div>
    <div class="table-wrap"><table id="eTable">
      <thead><tr><th>Title</th><th>Amount (KES)</th><th>Requested By</th><th>Date</th><th>Status</th></tr></thead>
      <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
    </table></div>
  </div>
</div>
<script>
(function(){
  var tk=localStorage.getItem('kf_access_token');if(!tk){window.location.href='<?= $appUrl ?>/login';}
  var h={'Content-Type':'application/json','Authorization':'Bearer '+tk};
  fetch('<?= $appUrl ?>/api/v1/reports/finance-pending',{headers:h}).then(function(r){return r.json();}).then(function(j){
    var rows=j.data||[];var tbody=document.querySelector('#eTable tbody');
    if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">✅ No pending expenses.</td></tr>';return;}
    var sMap={submitted:'badge-warning',approved:'badge-success',rejected:'badge-danger',paid:'badge-purple'};
    tbody.innerHTML=rows.map(function(r){
      return '<tr><td><strong>'+r.title+'</strong></td>'
        +'<td style="font-weight:700;color:#D97706">KES '+Number(r.amount||0).toLocaleString()+'</td>'
        +'<td>'+(r.requested_by||'—')+'</td>'
        +'<td style="font-size:12px">'+(r.created_at?new Date(r.created_at).toLocaleDateString('en-KE'):'—')+'</td>'
        +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+(r.status||'submitted')+'</span></td></tr>';
    }).join('');
  }).catch(function(){document.querySelector('#eTable tbody').innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
})();
</script></body></html>
