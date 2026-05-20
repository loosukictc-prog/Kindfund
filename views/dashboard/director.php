<?php
// Director dashboard — high level overview for Director role
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Director Dashboard — Kindfund</title>
  <link rel="stylesheet" href="/assets/css/app.css" />
  <style>
    body{font-family:Inter,system-ui,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f3f4f6;color:#0f172a}
    .wrap{max-width:1200px;margin:28px auto;padding:18px}
    .row{display:flex;gap:16px;flex-wrap:wrap}
    .card{background:#fff;border-radius:8px;padding:16px;box-shadow:0 6px 18px rgba(2,6,23,0.06);flex:1 1 240px}
    .kpi{display:flex;align-items:center;justify-content:space-between}
    .kpi .value{font-size:22px;font-weight:700}
    .kpi .label{color:#64748b;font-size:13px}
    .chart-placeholder{height:160px;background:linear-gradient(90deg,#eef2ff,#fff);border-radius:6px;display:flex;align-items:center;justify-content:center;color:#64748b}
    .table{width:100%;border-collapse:collapse}
    .table th,.table td{padding:8px 10px;border-bottom:1px solid #eef2f6;text-align:left}
    .muted{color:#64748b}
    .alerts .alert{padding:10px;border-radius:6px;margin-bottom:8px}
    .alert.critical{background:#fff1f2;color:#991b1b}
    .alert.warn{background:#fff7ed;color:#92400e}
    .small{font-size:13px}
    .btn{padding:8px 12px;border-radius:6px;border:1px solid transparent;background:#0ea5a4;color:#fff;cursor:pointer}
    .ai-box{background:linear-gradient(180deg,#f8fafc,#fff);padding:12px;border-radius:8px}
  </style>
</head>
<body>
<div class="wrap">
  <header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
    <div>
      <h1 style="margin:0 0 6px">Director Dashboard</h1>
      <div class="muted small">National oversight — real-time operational & financial summary</div>
    </div>
    <div>
      <a href="/admin/users" class="btn">Manage Users</a>
    </div>
  </header>

  <!-- KPIs -->
  <section class="row" style="margin-bottom:14px">
    <div class="card">
      <div class="kpi">
        <div>
          <div class="value" id="kpi-homes">—</div>
          <div class="label">Homes Online</div>
        </div>
        <div class="muted small">Updated <span id="kpi-updated">—</span></div>
      </div>
    </div>

    <div class="card">
      <div class="kpi">
        <div>
          <div class="value" id="kpi-children">—</div>
          <div class="label">Children Monitored</div>
        </div>
        <div class="muted small">Welfare index <strong id="welfare-index">—</strong></div>
      </div>
    </div>

    <div class="card">
      <div class="kpi">
        <div>
          <div class="value" id="kpi-budget">—</div>
          <div class="label">Budget Utilization</div>
        </div>
        <div class="muted small">Spent vs Allocated</div>
      </div>
    </div>

    <div class="card">
      <div class="kpi">
        <div>
          <div class="value" id="kpi-donors">—</div>
          <div class="label">Active Donors</div>
        </div>
        <div class="muted small">Top donor: <span id="top-donor">—</span></div>
      </div>
    </div>
  </section>

  <!-- Charts + approvals -->
  <section class="row" style="margin-bottom:14px">
    <div class="card" style="flex:2 1 520px">
      <h3 style="margin-top:0">Financial Performance</h3>
      <div class="chart-placeholder" id="chart-finance">Loading chart…</div>
      <div style="margin-top:10px" class="muted small">Key: income, expenses, budget trends</div>
    </div>

    <div class="card" style="flex:1 1 320px">
      <h3 style="margin-top:0">Pending Approvals</h3>
      <table class="table" id="pendingTable">
        <thead><tr><th>Type</th><th>Home</th><th>Amount</th><th></th></tr></thead>
        <tbody><tr><td colspan="4" class="muted">Loading…</td></tr></tbody>
      </table>
      <div style="margin-top:8px;text-align:right"><a href="/reports" class="muted small">View all approvals</a></div>
    </div>
  </section>

  <!-- Child welfare + donor insights -->
  <section class="row" style="margin-bottom:14px">
    <div class="card" style="flex:1 1 520px">
      <h3 style="margin-top:0">Child Welfare Statistics</h3>
      <div class="chart-placeholder" id="chart-welfare">Loading…</div>
      <div class="muted small" style="margin-top:8px">Health checks, incidents, case notes trends</div>
    </div>

    <div class="card" style="flex:1 1 320px">
      <h3 style="margin-top:0">Donor Funding Insights</h3>
      <div id="donorBox">
        <div class="muted small">Top allocations:</div>
        <ul id="donorList" style="margin:8px 0;padding-left:18px" class="small"><li>Loading…</li></ul>
      </div>
    </div>
  </section>

  <!-- Alerts + AI -->
  <section class="row">
    <div class="card" style="flex:1 1 520px">
      <h3 style="margin-top:0">Emergency Alerts</h3>
      <div class="alerts" id="alertsBox"><div class="muted">No alerts</div></div>
    </div>

    <div class="card" style="flex:1 1 320px">
      <h3 style="margin-top:0">AI Recommendations</h3>
      <div class="ai-box">
        <div id="aiRec">No recommendations yet. Click to generate.</div>
        <div style="margin-top:10px;text-align:right"><button id="runAI" class="btn">Generate</button></div>
      </div>
    </div>
  </section>

  <!-- Home performance comparison -->
  <section style="margin-top:14px">
    <div class="card">
      <h3 style="margin-top:0">Home Performance Comparison</h3>
      <table class="table" id="homesTable">
        <thead><tr><th>Home</th><th>Welfare Index</th><th>Budget Util%</th><th>Open Cases</th></tr></thead>
        <tbody><tr><td colspan="4" class="muted">Loading…</td></tr></tbody>
      </table>
    </div>
  </section>

</div>

<script>
(function(){
  const headers = {'Content-Type':'application/json'};
  try{ const t = localStorage.getItem('token')||localStorage.getItem('accessToken'); if(t) headers['Authorization']='Bearer '+t; }catch(e){}

  function setText(id,val){ const el=document.getElementById(id); if(el) el.textContent = val; }

  async function loadStats(){
    setText('kpi-homes','…');
    try{
      const res = await fetch('/api/v1/dashboard/stats',{headers});
      if(!res.ok) throw new Error('no');
      const j = await res.json();
      // Expecting keys: homes_count, children_count, welfare_index, budget_util, active_donors, top_donor
      setText('kpi-homes', j.homes_count ?? j.homes ?? '—');
      setText('kpi-children', j.children_count ?? j.children ?? '—');
      setText('welfare-index', (j.welfare_index ?? '—'));
      setText('kpi-budget', (j.budget_util ? (j.budget_util + '%') : (j.budget_util_percent ? j.budget_util_percent+'%' : '—')));
      setText('kpi-donors', j.active_donors ?? '—');
      setText('top-donor', j.top_donor ?? '—');
      setText('kpi-updated', new Date().toLocaleString());
    }catch(e){ console.warn('dashboard stats load failed',e); }
  }

  async function loadPendingApprovals(){
    const tbody = document.querySelector('#pendingTable tbody');
    tbody.innerHTML = '<tr><td colspan="4" class="muted">Loading…</td></tr>';
    try{
      const res = await fetch('/api/v1/reports/finance-pending',{headers});
      if(!res.ok){ tbody.innerHTML = '<tr><td colspan="4" class="muted">No pending approvals endpoint</td></tr>'; return; }
      const j = await res.json(); const list = j.data || j;
      if(!Array.isArray(list) || list.length===0){ tbody.innerHTML = '<tr><td colspan="4" class="muted">None</td></tr>'; return; }
      tbody.innerHTML = '';
      list.slice(0,8).forEach(it=>{
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${it.type||'Payment'}</td><td>${it.home_name||it.home||'—'}</td><td>${it.amount?('$'+it.amount):'—'}</td><td><a href="/reports" class="muted small">Review</a></td>`;
        tbody.appendChild(tr);
      });
    }catch(e){ tbody.innerHTML = '<tr><td colspan="4" class="muted">Failed to load</td></tr>'; }
  }

  async function loadHomes(){
    const tbody = document.querySelector('#homesTable tbody');
    tbody.innerHTML = '<tr><td colspan="4" class="muted">Loading…</td></tr>';
    try{
      const res = await fetch('/api/v1/children/home-performance',{headers});
      if(!res.ok){ tbody.innerHTML = '<tr><td colspan="4" class="muted">No data</td></tr>'; return; }
      const j = await res.json(); const list = j.data || j;
      if(!Array.isArray(list) || list.length===0){ tbody.innerHTML = '<tr><td colspan="4" class="muted">No homes</td></tr>'; return; }
      tbody.innerHTML = '';
      list.slice(0,20).forEach(h=>{
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${h.name||h.home}</td><td>${h.welfare_index||'—'}</td><td>${h.budget_util? (h.budget_util+'%') : '—'}</td><td>${h.open_cases||0}</td>`;
        tbody.appendChild(tr);
      });
    }catch(e){ tbody.innerHTML = '<tr><td colspan="4" class="muted">Failed</td></tr>'; }
  }

  async function loadDonors(){
    const box = document.getElementById('donorList'); box.innerHTML = '<li>Loading…</li>';
    try{
      const res = await fetch('/api/v1/reports/donor-insights',{headers});
      if(!res.ok){ box.innerHTML = '<li class="muted">No donor endpoint</li>'; return; }
      const j = await res.json(); const list = j.data || j;
      box.innerHTML = '';
      (list.slice?list.slice(0,5):[]).forEach(d=>{ const li=document.createElement('li'); li.textContent = `${d.name||d.donor}: ${d.amount?('$'+d.amount):d.percent?d.percent+'%':''}`; box.appendChild(li); });
    }catch(e){ box.innerHTML = '<li class="muted">Failed</li>'; }
  }

  async function loadAlerts(){
    const box = document.getElementById('alertsBox'); box.innerHTML = '<div class="muted">Loading…</div>';
    try{
      const res = await fetch('/api/v1/alerts', {headers});
      if(!res.ok){ box.innerHTML = '<div class="muted">No alerts endpoint</div>'; return; }
      const j = await res.json(); const list = j.data || j;
      if(!Array.isArray(list) || list.length===0){ box.innerHTML = '<div class="muted">No alerts</div>'; return; }
      box.innerHTML = '';
      list.slice(0,6).forEach(a=>{
        const div = document.createElement('div'); div.className = 'alert '+(a.level==='critical'?'critical':'warn'); div.textContent = (a.message || a.title || 'Alert'); box.appendChild(div);
      });
    }catch(e){ box.innerHTML = '<div class="muted">Failed to load alerts</div>'; }
  }

  // AI placeholder — simple summary based on stats
  document.getElementById('runAI').addEventListener('click', async ()=>{
    const aiBox = document.getElementById('aiRec'); aiBox.textContent = 'Generating recommendations…';
    try{
      const res = await fetch('/api/v1/dashboard/ai-recommendations',{method:'POST',headers});
      if(!res.ok) throw new Error('no');
      const j = await res.json(); aiBox.innerHTML = j.recommendations ? ('<ul>'+ j.recommendations.map(r=>`<li>${r}</li>`).join('') +'</ul>') : (j.message || 'No recommendations');
    }catch(e){ aiBox.textContent = 'AI service not available — showing basic recommendation: review homes with welfare < 70% and prioritize repairs.'; }
  });

  // initial
  loadStats(); loadPendingApprovals(); loadHomes(); loadDonors(); loadAlerts();
})();
</script>
</body>
</html>
