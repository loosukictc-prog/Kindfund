<?php
$pageTitle = 'Testing & Bugs';
$activeNav = 'testing';
require __DIR__ . '/_layout.php';
?>
<style>
.t-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:22px}
.t-card{background:var(--bg-card,#fff);border-radius:12px;padding:16px 18px;border:1px solid var(--border,#E2E8F0);position:relative;overflow:hidden}
.t-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--tc,#1E50D5)}
.t-card.g{--tc:#059669}.t-card.r{--tc:#DC2626}.t-card.a{--tc:#D97706}
.t-val{font-size:24px;font-weight:800;color:var(--text,#0F172A);margin-top:6px;line-height:1}
.t-lbl{font-size:12px;color:var(--text-muted,#64748B);margin-top:4px}
.adm-card{background:var(--bg-card,#fff);border-radius:12px;border:1px solid var(--border,#E2E8F0);overflow:hidden;margin-bottom:20px}
.adm-hd{padding:14px 20px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.adm-title{font-size:14px;font-weight:700}
.adm-bd{padding:16px 20px}
.ts-row{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.ts-row:last-child{border-bottom:none}
.test-out{font-family:monospace;font-size:12px;background:var(--bg,#F0F4FA);border-radius:8px;padding:14px;max-height:340px;overflow-y:auto;border:1px solid var(--border,#E2E8F0);white-space:pre-wrap;word-break:break-all;line-height:1.8;color:var(--text,#0F172A)}
.r-ok{color:#059669}.r-fail{color:#DC2626}.r-info{color:#0284C7}.r-warn{color:#D97706}
.bug-row{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.bug-row:last-child{border-bottom:none}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:18px}
@media(max-width:800px){.two-col{grid-template-columns:1fr}}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:12px}
.fg label{font-size:13px;font-weight:600;color:var(--text,#0F172A)}
.fg input,.fg select,.fg textarea{padding:8px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;background:var(--bg,#F0F4FA);color:var(--text,#0F172A)}
.fg input:focus,.fg select:focus,.fg textarea:focus{outline:none;border-color:#1E50D5;box-shadow:0 0 0 3px #EBF0FF}
.autofix-card{background:linear-gradient(135deg,#EBF0FF,#EDE9FE);border:1px solid #C7D2FE;border-radius:12px;padding:18px 20px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
</style>

<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:20px">
  <div>
    <h1 style="font-size:20px;font-weight:800;margin:0">Testing & Bug Tracker</h1>
    <p style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px">Live smoke tests against all API endpoints · DB-backed bug tracker</p>
  </div>
  <button class="btn btn-primary" id="run-all-btn" onclick="runAllTests()">▶ Run All Tests</button>
</div>

<!-- Auto-fix card -->
<div class="autofix-card">
  <div>
    <div style="font-weight:700;font-size:14px">🔧 Auto-Fix Engine</div>
    <div style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px">Automatically resolve common issues: expired locks, stale tokens, oversized logs, ghost backups</div>
  </div>
  <button class="btn btn-primary" id="autofix-btn" onclick="runAutoFix()">🔧 Run Auto-Fix</button>
</div>

<div class="t-grid">
  <div class="t-card g"><div style="font-size:18px">✅</div><div class="t-val" id="t-pass">—</div><div class="t-lbl">Passed</div></div>
  <div class="t-card r"><div style="font-size:18px">❌</div><div class="t-val" id="t-fail">—</div><div class="t-lbl">Failed</div></div>
  <div class="t-card a"><div style="font-size:18px">🐛</div><div class="t-val" id="t-bugs">—</div><div class="t-lbl">Open Bugs</div></div>
  <div class="t-card"><div style="font-size:18px">⏱</div><div class="t-val" id="t-dur">—</div><div class="t-lbl">Duration</div></div>
</div>

<div class="two-col">
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">🧪 Test Suites</div><span id="test-ts" style="font-size:11px;color:var(--text-muted,#64748B)">Not run</span></div>
    <div class="adm-bd" id="suite-list"></div>
  </div>
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">📟 Output</div><button class="btn btn-secondary btn-sm" onclick="document.getElementById('test-out').textContent='Ready.'">Clear</button></div>
    <div style="padding:12px"><div class="test-out" id="test-out">Ready. Click "Run All Tests" or an individual suite.</div></div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-hd">
    <div class="adm-title">🐛 Bug Tracker <span id="bug-count-badge" style="background:#DC2626;color:#fff;border-radius:20px;font-size:10px;padding:2px 7px;margin-left:6px">0</span></div>
    <button class="btn btn-primary btn-sm" onclick="toggleBugForm()">+ Report Bug</button>
  </div>
  <div id="bug-form-wrap" style="display:none;padding:16px 20px;border-bottom:1px solid var(--border,#E2E8F0)">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
      <div class="fg"><label>Title *</label><input id="bf-title" placeholder="Brief description"></div>
      <div class="fg"><label>Severity</label><select id="bf-sev"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
      <div class="fg"><label>Module</label><select id="bf-module"><option>Auth</option><option>Dashboard</option><option>Employees</option><option>Payroll</option><option>Leave</option><option>Attendance</option><option>Children</option><option>Reports</option><option>Security</option><option>Admin</option><option>Other</option></select></div>
      <div class="fg"><label>Steps to Reproduce</label><textarea id="bf-steps" rows="2" placeholder="1. Go to…&#10;2. Click…"></textarea></div>
    </div>
    <div style="margin-top:10px;display:flex;gap:8px">
      <button class="btn btn-primary btn-sm" onclick="saveBug()">Save Bug</button>
      <button class="btn btn-secondary btn-sm" onclick="toggleBugForm()">Cancel</button>
    </div>
  </div>
  <div class="adm-bd" id="bug-list"><div class="loading-center"><div class="spinner"></div></div></div>
</div>

<script>
(function(){
  const A=window.admAPI, H=window.admHeaders;
  let suiteStatuses={};

  const SUITES=[
    {key:'auth',       name:'Auth API',     calls:[['GET','/auth/me']]},
    {key:'employees',  name:'Employees',    calls:[['GET','/employees?per_page=1']]},
    {key:'payroll',    name:'Payroll',      calls:[['GET','/payroll/periods']]},
    {key:'leave',      name:'Leave',        calls:[['GET','/leave/requests?per_page=1']]},
    {key:'attendance', name:'Attendance',   calls:[['GET','/attendance/today']]},
    {key:'children',   name:'Children',     calls:[['GET','/children?per_page=1']]},
    {key:'reports',    name:'Reports',      calls:[['GET','/reports/headcount']]},
    {key:'homes',      name:'Homes',        calls:[['GET','/homes?per_page=1']]},
    {key:'users',      name:'Users API',    calls:[['GET','/users?per_page=1']]},
    {key:'admin',      name:'Admin API',    calls:[['GET','/admin/overview']]},
  ];

  function renderSuites(){
    const el=document.getElementById('suite-list');
    el.innerHTML=SUITES.map(s=>{
      const st=suiteStatuses[s.key]||'pending';
      const icons={pending:'⬜',running:'⏳',pass:'✅',fail:'❌'};
      const cls={pending:'badge-default',running:'badge-info',pass:'badge-success',fail:'badge-danger'};
      return `<div class="ts-row">
        <span style="flex:1;font-weight:600">${icons[st]} ${s.name}</span>
        <span class="badge ${cls[st]}" id="badge-${s.key}">${st}</span>
        <button class="btn btn-secondary btn-sm" onclick="runSuite('${s.key}')">Run</button>
      </div>`;
    }).join('');
  }

  async function runSuite(key){
    suiteStatuses[key]='running'; renderSuites();
    const out=document.getElementById('test-out');
    const suite=SUITES.find(s=>s.key===key);
    let pass=0, fail=0;
    out.textContent+='\n';
    out.innerHTML+=`<span class="r-info">▶ ${suite.name}</span>\n`;
    for(const [method,path] of suite.calls){
      try{
        const t0=performance.now();
        const res=await fetch(A+path,{method,headers:H()});
        const ms=Math.round(performance.now()-t0);
        if(res.ok||res.status===401||res.status===403){
          out.innerHTML+=`  <span class="r-ok">✓ ${method} ${path} → ${res.status} (${ms}ms)</span>\n`;
          pass++;
        } else {
          out.innerHTML+=`  <span class="r-fail">✗ ${method} ${path} → ${res.status} (${ms}ms)</span>\n`;
          fail++;
        }
      }catch(e){
        out.innerHTML+=`  <span class="r-fail">✗ ${method} ${path} → Network error</span>\n`;
        fail++;
      }
    }
    suiteStatuses[key]=fail>0?'fail':'pass'; renderSuites();
    out.scrollTop=out.scrollHeight;
    return {pass,fail};
  }
  window.runSuite=runSuite;

  window.runAllTests=async function(){
    const btn=document.getElementById('run-all-btn');
    btn.disabled=true; btn.textContent='⏳ Running…';
    const out=document.getElementById('test-out');
    out.innerHTML=`<span class="r-info">═══ Test run: ${new Date().toLocaleTimeString()} ═══</span>\n`;
    const t0=performance.now();
    let tp=0,tf=0;
    for(const s of SUITES){ const r=await runSuite(s.key); tp+=r.pass; tf+=r.fail; }
    const dur=((performance.now()-t0)/1000).toFixed(2);
    out.innerHTML+=`\n<span class="r-info">═══ Done in ${dur}s ═══</span>\n`;
    out.innerHTML+=`<span class="r-ok">✓ ${tp} passed</span>  <span class="r-fail">✗ ${tf} failed</span>\n`;
    document.getElementById('t-pass').textContent=tp;
    document.getElementById('t-fail').textContent=tf;
    document.getElementById('t-dur').textContent=dur+'s';
    document.getElementById('test-ts').textContent='Last: '+new Date().toLocaleTimeString();
    btn.disabled=false; btn.textContent='▶ Run All Tests';
    out.scrollTop=out.scrollHeight;
    if(tf===0) admToast('All tests passed','✓ '+tp+' tests OK','success');
    else admToast('Tests done',tf+' failed','warning');
  };

  window.runAutoFix=async function(){
    const btn=document.getElementById('autofix-btn');
    btn.disabled=true; btn.textContent='⏳ Running…';
    try{
      const j=await fetch(A+'/admin/autofix',{method:'POST',headers:H(),body:JSON.stringify({type:'all'})}).then(r=>r.json());
      const fixes=j.data?.fixes||[], errs=j.data?.errors||[];
      const msg=fixes.join(' · ') + (errs.length?' | Errors: '+errs.join(', '):'');
      admToast('Auto-fix complete',fixes.length+' fix(es) applied','success',6000);
      const out=document.getElementById('test-out');
      out.innerHTML+=`\n<span class="r-info">═══ Auto-Fix ═══</span>\n`;
      fixes.forEach(f=>{ out.innerHTML+=`<span class="r-ok">✓ ${f}</span>\n`; });
      errs.forEach(e=>{ out.innerHTML+=`<span class="r-fail">✗ ${e}</span>\n`; });
    }catch(e){admToast('Auto-fix error','Network error','error');}
    btn.disabled=false; btn.textContent='🔧 Run Auto-Fix';
  };

  // ── Bug tracker ──
  window.toggleBugForm=function(){
    const f=document.getElementById('bug-form-wrap');
    f.style.display=f.style.display==='none'?'block':'none';
  };

  window.saveBug=async function(){
    const title=document.getElementById('bf-title').value.trim();
    if(!title){admToast('Title required','','error');return;}
    try{
      const body={title,severity:document.getElementById('bf-sev').value,module:document.getElementById('bf-module').value,steps:document.getElementById('bf-steps').value};
      const j=await fetch(A+'/admin/bugs',{method:'POST',headers:H(),body:JSON.stringify(body)}).then(r=>r.json());
      if(j.success){
        document.getElementById('bf-title').value=''; document.getElementById('bf-steps').value='';
        document.getElementById('bug-form-wrap').style.display='none';
        loadBugs(); admToast('Bug reported','Added to tracker','success');
      } else admToast('Error',j.message,'error');
    }catch(e){admToast('Error','Network error','error');}
  };

  async function loadBugs(){
    const el=document.getElementById('bug-list');
    try{
      const j=await fetch(A+'/admin/bugs?per_page=50',{headers:H()}).then(r=>r.json());
      const rows=j.data||[];
      const open=rows.filter(b=>b.status!=='resolved'&&b.status!=='closed');
      document.getElementById('t-bugs').textContent=open.length;
      document.getElementById('bug-count-badge').textContent=open.length;
      if(!rows.length){el.innerHTML='<div style="text-align:center;padding:32px;color:var(--text-muted,#64748B)">🎉 No bugs reported yet.</div>';return;}
      const sevCls={low:'badge-info',medium:'badge-warning',high:'badge-danger',critical:'badge-danger'};
      const stsCls={open:'badge-danger',in_progress:'badge-warning',resolved:'badge-success',closed:'badge-default'};
      el.innerHTML=rows.map(b=>`<div class="bug-row">
        <div style="flex:1">
          <div style="font-weight:600">${b.title}</div>
          <div style="font-size:11px;color:var(--text-muted,#64748B);margin-top:3px">${b.module||'?'} · by ${b.reported_by_name||'Admin'} · ${new Date(b.created_at).toLocaleDateString()}</div>
          ${b.steps?`<div style="font-size:11px;color:var(--text-muted,#64748B);margin-top:4px;white-space:pre-line">${b.steps.slice(0,120)}</div>`:''}
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:5px;flex-shrink:0;margin-left:10px">
          <span class="badge ${sevCls[b.severity]||'badge-default'}">${b.severity}</span>
          <span class="badge ${stsCls[b.status]||'badge-default'}">${b.status.replace('_',' ')}</span>
          <div style="display:flex;gap:4px;margin-top:4px">
            ${b.status==='open'?`<button class="btn btn-secondary btn-sm" onclick="setBugStatus(${b.id},'in_progress')">Start</button>`:''}
            ${b.status!=='resolved'&&b.status!=='closed'?`<button class="btn btn-success btn-sm" onclick="setBugStatus(${b.id},'resolved')">Resolve</button>`:''}
            <button class="btn btn-danger btn-sm" onclick="deleteBug(${b.id})">×</button>
          </div>
        </div>
      </div>`).join('');
    }catch(e){el.innerHTML='<div style="color:var(--text-muted,#64748B)">Could not load bugs.</div>';}
  }

  window.setBugStatus=async function(id,status){
    try{
      const j=await fetch(A+'/admin/bugs/'+id,{method:'PUT',headers:H(),body:JSON.stringify({status})}).then(r=>r.json());
      if(j.success){loadBugs();admToast('Bug updated','Status: '+status,'success');}
    }catch(e){}
  };
  window.deleteBug=async function(id){
    if(!confirm('Delete bug?')) return;
    try{
      await fetch(A+'/admin/bugs/'+id,{method:'DELETE',headers:H()});
      loadBugs(); admToast('Bug deleted','','warning');
    }catch(e){}
  };

  renderSuites(); loadBugs();
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
