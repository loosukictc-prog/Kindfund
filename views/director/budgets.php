<?php $pageTitle = 'Budgets'; $activeNav = 'budgets'; require __DIR__ . '/_layout.php'; ?>

<div style="margin-bottom:24px">
  <div class="page-title">💰 Budgets</div>
  <div class="page-subtitle">Payroll costs, school fees, and financial summary by period.</div>
</div>

<!-- Year selector -->
<div style="display:flex;align-items:center;gap:12px;margin-bottom:20px">
  <label style="font-size:13px;font-weight:600">Year:</label>
  <select id="budgetYear" style="padding:8px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text);font-family:inherit">
    <?php for($y=date('Y');$y>=date('Y')-3;$y--): ?>
      <option value="<?=$y?>" <?=$y==date('Y')?'selected':''?>><?=$y?></option>
    <?php endfor; ?>
  </select>
  <button class="btn btn-primary btn-sm" id="loadBudget">Load</button>
</div>

<!-- Summary KPIs -->
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card"><div class="stat-icon">💵</div><div class="stat-value" id="b-gross">—</div><div class="stat-label">Total Gross Pay</div></div>
  <div class="stat-card green"><div class="stat-icon">💳</div><div class="stat-value" id="b-net">—</div><div class="stat-label">Total Net Pay</div></div>
  <div class="stat-card amber"><div class="stat-icon">🏛️</div><div class="stat-value" id="b-paye">—</div><div class="stat-label">Total PAYE</div></div>
  <div class="stat-card purple"><div class="stat-icon">🏫</div><div class="stat-value" id="b-fees">—</div><div class="stat-label">School Fees Paid</div></div>
</div>

<!-- Payroll monthly table -->
<div class="card" style="margin-bottom:20px">
  <div class="card-header"><div class="card-title">Monthly Payroll Summary</div></div>
  <div class="table-wrap"><table id="payrollTable">
    <thead><tr><th>Month</th><th>Headcount</th><th>Gross Pay</th><th>PAYE</th><th>NSSF</th><th>Net Pay</th><th>Status</th></tr></thead>
    <tbody><tr><td colspan="7"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>

<!-- School fees table -->
<div class="card">
  <div class="card-header"><div class="card-title">School Fees Summary</div></div>
  <div class="table-wrap"><table id="feesTable">
    <thead><tr><th>School</th><th>Month</th><th>Payments</th><th>Total Paid</th><th>Balance</th></tr></thead>
    <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
  </table></div>
</div>

<script>
(function(){
  var API=window.KF_API;
  var months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

  function fmtK(n){return n==null?'—':'KES '+Number(n).toLocaleString(undefined,{maximumFractionDigits:0});}

  async function load(){
    var yr=document.getElementById('budgetYear').value;

    // Payroll
    var ptbody=document.querySelector('#payrollTable tbody');
    ptbody.innerHTML='<tr><td colspan="7"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    try{
      var res=await fetch(API+'/payroll/stats?year='+yr,{headers:window.kfH()});
      var j=await res.json();var rows=j.data||j||[];
      var tGross=0,tNet=0,tPaye=0;
      if(!rows.length){ptbody.innerHTML='<tr><td colspan="7" style="padding:24px;text-align:center;color:var(--muted)">No payroll data for '+yr+'</td></tr>';}
      else{
        rows.forEach(function(r){tGross+=parseFloat(r.total_gross||0);tNet+=parseFloat(r.total_net||0);tPaye+=parseFloat(r.total_paye||0);});
        document.getElementById('b-gross').textContent=fmtK(tGross);
        document.getElementById('b-net').textContent=fmtK(tNet);
        document.getElementById('b-paye').textContent=fmtK(tPaye);
        ptbody.innerHTML=rows.map(function(r){
          return '<tr>'
            +'<td><strong>'+months[(r.period_month||1)-1]+' '+yr+'</strong></td>'
            +'<td>'+Number(r.headcount||0).toLocaleString()+'</td>'
            +'<td>'+fmtK(r.total_gross)+'</td>'
            +'<td>'+fmtK(r.total_paye)+'</td>'
            +'<td>'+fmtK(r.total_nssf)+'</td>'
            +'<td style="font-weight:700">'+fmtK(r.total_net)+'</td>'
            +'<td><span class="badge '+(r.status==='paid'?'badge-success':r.status==='approved'?'badge-info':'badge-default')+'">'+r.status+'</span></td>'
            +'</tr>';
        }).join('');
      }
    }catch(e){ptbody.innerHTML='<tr><td colspan="7" style="padding:20px;color:var(--muted)">Failed to load payroll data.</td></tr>';}

    // School fees
    var ftbody=document.querySelector('#feesTable tbody');
    ftbody.innerHTML='<tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr>';
    try{
      var r2=await fetch(API+'/reports/school-fees?year='+yr,{headers:window.kfH()});
      var j2=await r2.json();var frows=j2.data||j2||[];
      var tFees=0;frows.forEach(function(r){tFees+=parseFloat(r.total_paid||0);});
      document.getElementById('b-fees').textContent=fmtK(tFees);
      if(!frows.length){ftbody.innerHTML='<tr><td colspan="5" style="padding:24px;text-align:center;color:var(--muted)">No school fee records for '+yr+'</td></tr>';}
      else{
        ftbody.innerHTML=frows.map(function(r){
          return '<tr>'
            +'<td><strong>'+r.school+'</strong></td>'
            +'<td>'+months[(r.month||1)-1]+'</td>'
            +'<td>'+Number(r.payments_count||0)+'</td>'
            +'<td style="font-weight:700;color:#059669">'+fmtK(r.total_paid)+'</td>'
            +'<td style="color:#DC2626">'+fmtK(r.total_balance)+'</td>'
            +'</tr>';
        }).join('');
      }
    }catch(e){ftbody.innerHTML='<tr><td colspan="5" style="padding:20px;color:var(--muted)">Failed to load fees data.</td></tr>';}
  }

  document.getElementById('loadBudget').addEventListener('click',load);
  load();
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
