<?php
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
?><!doctype html><html lang="en" data-theme="light"><head>
<meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Payroll — Finance — Kindfund</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css"/>
</head><body style="background:var(--bg,#F0F4FA);font-family:Inter,sans-serif">
<div style="max-width:1100px;margin:28px auto;padding:18px">
  <div style="margin-bottom:20px">
    <a href="<?= $appUrl ?>/finance/dashboard" style="font-size:13px;color:var(--muted,#64748B);text-decoration:none">← Finance Dashboard</a>
    <div class="page-title" style="font-size:22px;font-weight:800;margin-top:8px">💳 Payroll</div>
    <div style="font-size:13px;color:var(--muted,#64748B)">Payroll periods and payslip overview.</div>
  </div>
  <div class="card">
    <div class="card-header"><div class="card-title">Payroll Periods</div></div>
    <div class="table-wrap"><table id="pTable">
      <thead><tr><th>Period</th><th>Headcount</th><th>Gross</th><th>Net</th><th>Status</th></tr></thead>
      <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
    </table></div>
  </div>
</div>
<script>
(function(){
  var tk=localStorage.getItem('kf_access_token');if(!tk){window.location.href='<?= $appUrl ?>/login';}
  var h={'Content-Type':'application/json','Authorization':'Bearer '+tk};
  function fK(n){return n==null?'—':'KES '+Number(n).toLocaleString(undefined,{maximumFractionDigits:0});}
  var months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  fetch('<?= $appUrl ?>/api/v1/payroll/stats?year='+new Date().getFullYear(),{headers:h}).then(function(r){return r.json();}).then(function(j){
    var rows=j.data||j||[];var tbody=document.querySelector('#pTable tbody');
    if(!rows.length){tbody.innerHTML='<tr><td colspan="5" style="padding:32px;text-align:center;color:var(--muted)">No payroll data.</td></tr>';return;}
    var sMap={draft:'badge-default',approved:'badge-info',paid:'badge-success',locked:'badge-purple'};
    tbody.innerHTML=rows.map(function(r){
      return '<tr><td><strong>'+months[(r.period_month||1)-1]+' '+new Date().getFullYear()+'</strong></td>'
        +'<td>'+Number(r.headcount||0)+'</td><td>'+fK(r.total_gross)+'</td>'
        +'<td style="font-weight:700">'+fK(r.total_net)+'</td>'
        +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+r.status+'</span></td></tr>';
    }).join('');
  }).catch(function(){document.querySelector('#pTable tbody').innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load.</td></tr>';});
})();
</script></body></html>
