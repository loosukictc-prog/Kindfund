<?php $pageTitle = 'Payroll'; $activeNav = 'payroll'; require __DIR__ . '/_layout.php'; ?>

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px">
  <div><div class="page-title">💳 Payroll</div><div class="page-subtitle">Payroll periods, payslips, and statutory deductions.</div></div>
  <div style="display:flex;gap:8px">
    <select id="payYear" style="padding:8px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text);font-family:inherit">
      <?php for($y=date('Y');$y>=date('Y')-3;$y--): ?><option value="<?=$y?>" <?=$y==date('Y')?'selected':''?>><?=$y?></option><?php endfor; ?>
    </select>
    <button class="btn btn-primary btn-sm" id="loadPayroll">Load</button>
  </div>
</div>

<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon">💵</div><div class="stat-value" id="py-gross">—</div><div class="stat-label">YTD Gross Pay</div></div>
  <div class="stat-card green"><div class="stat-icon">💳</div><div class="stat-value" id="py-net">—</div><div class="stat-label">YTD Net Pay</div></div>
  <div class="stat-card amber"><div class="stat-icon">🏛️</div><div class="stat-value" id="py-paye">—</div><div class="stat-label">YTD PAYE</div></div>
  <div class="stat-card purple"><div class="stat-icon">👥</div><div class="stat-value" id="py-head">—</div><div class="stat-label">Avg Headcount</div></div>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Payroll Periods</div></div>
  <div class="table-wrap"><table id="payTable">
    <thead><tr><th>Period</th><th>Headcount</th><th>Gross Pay</th><th>PAYE</th><th>NSSF</th><th>SHA</th><th>Net Pay</th><th>Status</th></tr></thead>
    <tbody><tr><td colspan="8"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>

<script>
(function(){
  var months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  function fmtK(n){return n==null?'—':'KES '+Number(n).toLocaleString(undefined,{maximumFractionDigits:0});}

  function load(){
    var yr=document.getElementById('payYear').value;
    var tbody=document.querySelector('#payTable tbody');
    tbody.innerHTML='<tr><td colspan="8"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    fetch(window.KF_API+'/payroll/stats?year='+yr,{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
      var rows=j.data||j||[];
      var tGross=0,tNet=0,tPaye=0,tHead=0;
      rows.forEach(function(r){tGross+=parseFloat(r.total_gross||0);tNet+=parseFloat(r.total_net||0);tPaye+=parseFloat(r.total_paye||0);tHead+=parseInt(r.headcount||0);});
      document.getElementById('py-gross').textContent=fmtK(tGross);
      document.getElementById('py-net').textContent=fmtK(tNet);
      document.getElementById('py-paye').textContent=fmtK(tPaye);
      document.getElementById('py-head').textContent=rows.length?Math.round(tHead/rows.length):0;
      if(!rows.length){tbody.innerHTML='<tr><td colspan="8" style="padding:32px;text-align:center;color:var(--muted)">No payroll data for '+yr+'.</td></tr>';return;}
      var sMap={draft:'badge-default',processing:'badge-warning',approved:'badge-info',paid:'badge-success',locked:'badge-purple'};
      tbody.innerHTML=rows.map(function(r){
        return '<tr>'
          +'<td><strong>'+months[(r.period_month||1)-1]+' '+yr+'</strong></td>'
          +'<td>'+Number(r.headcount||0)+'</td>'
          +'<td>'+fmtK(r.total_gross)+'</td>'
          +'<td>'+fmtK(r.total_paye)+'</td>'
          +'<td>'+fmtK(r.total_nssf)+'</td>'
          +'<td>'+fmtK(r.total_sha)+'</td>'
          +'<td style="font-weight:700">'+fmtK(r.total_net)+'</td>'
          +'<td><span class="badge '+(sMap[r.status]||'badge-default')+'">'+r.status+'</span></td>'
          +'</tr>';
      }).join('');
    }).catch(function(){tbody.innerHTML='<tr><td colspan="8" style="padding:20px;color:var(--muted)">Failed to load payroll data.</td></tr>';});
  }

  document.getElementById('loadPayroll').addEventListener('click',load);
  load();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
