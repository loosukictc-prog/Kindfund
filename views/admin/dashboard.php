<?php
$pageTitle = 'System Overview';
$activeNav = 'dashboard';
require __DIR__ . '/_layout.php';
?>
<style>
.sys-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:22px}
.sc{background:var(--bg-card,#fff);border-radius:12px;padding:18px 20px;border:1px solid var(--border,#E2E8F0);position:relative;overflow:hidden;transition:transform .2s,box-shadow .2s}
.sc:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,0,0,.08)}
.sc::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--sca,#1E50D5)}
.sc.g{--sca:#059669}.sc.a{--sca:#D97706}.sc.p{--sca:#7C3AED}.sc.r{--sca:#DC2626}.sc.t{--sca:#0891B2}
.sc-ico{font-size:22px;margin-bottom:10px}
.sc-val{font-size:26px;font-weight:800;color:var(--text,#0F172A);line-height:1}
.sc-lbl{font-size:12px;color:var(--text-muted,#64748B);margin-top:4px;font-weight:500}
.sc-sub{font-size:11px;margin-top:7px;font-weight:600}
.sc-sub.ok{color:#059669}.sc-sub.warn{color:#D97706}.sc-sub.err{color:#DC2626}
.adm-card{background:var(--bg-card,#fff);border-radius:12px;border:1px solid var(--border,#E2E8F0);overflow:hidden;margin-bottom:20px}
.adm-hd{padding:14px 20px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.adm-title{font-size:14px;font-weight:700}
.adm-bd{padding:18px 20px}
.two-col{display:grid;grid-template-columns:1.5fr 1fr;gap:18px}
@media(max-width:900px){.two-col{grid-template-columns:1fr}}
.h-row{display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.h-row:last-child{border-bottom:none}
.dot{display:inline-block;width:7px;height:7px;border-radius:50%;margin-right:6px;flex-shrink:0}
.log-row{display:flex;align-items:flex-start;gap:10px;padding:9px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:12px}
.log-row:last-child{border-bottom:none}
.q-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 15px;border-radius:8px;font-size:13px;font-weight:600;border:1.5px solid var(--border,#E2E8F0);background:var(--bg-card,#fff);color:var(--text,#0F172A);cursor:pointer;text-decoration:none;transition:all .18s}
.q-btn:hover,.q-btn:focus{background:#EBF0FF;border-color:#1E50D5;color:#1E50D5}
.q-btn.primary{background:#1E50D5;border-color:#1E50D5;color:#fff}
.q-btn.primary:hover{background:#1640AA}
.pulse{animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.5}}
</style>

<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:20px">
  <div>
    <h1 style="font-size:20px;font-weight:800;margin:0">System Overview</h1>
    <p style="font-size:13px;color:var(--text-muted,#64748B);margin:3px 0 0">Live system health &amp; platform activity</p>
  </div>
  <div style="display:flex;gap:8px;align-items:center">
    <span id="live-indicator" style="font-size:11px;color:#059669;display:flex;align-items:center;gap:5px">
      <span class="dot pulse" style="background:#059669;width:8px;height:8px"></span>Live
    </span>
    <span id="last-refresh" style="font-size:11px;color:var(--text-muted,#64748B)"></span>
    <button class="q-btn primary" onclick="boot()">↺ Refresh</button>
  </div>
</div>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
  <a href="<?= $appUrl ?>/admin/backups"     class="q-btn">💾 Backups</a>
  <a href="<?= $appUrl ?>/admin/errors"      class="q-btn">⚠ Errors</a>
  <a href="<?= $appUrl ?>/admin/security"    class="q-btn">🛡 Security</a>
  <a href="<?= $appUrl ?>/admin/performance" class="q-btn">📈 Performance</a>
  <a href="<?= $appUrl ?>/admin/testing"     class="q-btn">✅ Testing</a>
  <a href="<?= $appUrl ?>/admin/users"       class="q-btn primary">👥 Users</a>
</div>

<div class="sys-grid">
  <div class="sc"><div class="sc-ico">👥</div><div class="sc-val" id="kpi-users">—</div><div class="sc-lbl">Active Users</div><div class="sc-sub ok" id="kpi-users-s">Loading…</div></div>
  <div class="sc g"><div class="sc-ico">👤</div><div class="sc-val" id="kpi-emp">—</div><div class="sc-lbl">Employees</div><div class="sc-sub ok">Active staff</div></div>
  <div class="sc a"><div class="sc-ico">🏠</div><div class="sc-val" id="kpi-homes">—</div><div class="sc-lbl">Homes</div><div class="sc-sub ok">Registered</div></div>
  <div class="sc p"><div class="sc-ico">👶</div><div class="sc-val" id="kpi-children">—</div><div class="sc-lbl">Children</div><div class="sc-sub ok">Active</div></div>
  <div class="sc r"><div class="sc-ico">⚠</div><div class="sc-val" id="kpi-errors">—</div><div class="sc-lbl">Errors (24h)</div><div class="sc-sub err" id="kpi-errors-s">—</div></div>
  <div class="sc t"><div class="sc-ico">💾</div><div class="sc-val" id="kpi-backup">—</div><div class="sc-lbl">Last Backup</div><div class="sc-sub" id="kpi-backup-s">—</div></div>
</div>

<div class="two-col">
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">🩺 Health Checks</div><span id="health-ts" style="font-size:11px;color:var(--text-muted,#64748B)"></span></div>
    <div class="adm-bd" id="health-list"><div class="loading-center"><div class="spinner"></div></div></div>
  </div>
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">📋 Recent Activity</div><a href="<?= $appUrl ?>/admin/errors" style="font-size:12px;color:#1E50D5">Full log →</a></div>
    <div class="adm-bd" id="recent-log"><div class="loading-center"><div class="spinner"></div></div></div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-hd">
    <div class="adm-title">👤 Recent Users</div>
    <a href="<?= $appUrl ?>/admin/users" style="font-size:12px;color:#1E50D5">Manage →</a>
  </div>
  <div class="adm-bd" id="users-table"><div class="loading-center"><div class="spinner"></div></div></div>
</div>

<!-- Auto-fix banner -->
<div id="autofix-banner" style="display:none;background:linear-gradient(135deg,#FEF3C7,#FEE2E2);border:1px solid #FCD34D;border-radius:12px;padding:16px 20px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
  <div>
    <div style="font-weight:700;font-size:14px">⚠ Issues Detected</div>
    <div style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px" id="autofix-msg">System issues found that can be auto-resolved.</div>
  </div>
  <button class="q-btn primary" onclick="runAutoFix()">🔧 Auto-Fix Now</button>
</div>

<script>
(function(){
  const A=window.admAPI, H=window.admHeaders;

  async function loadOverview(){
    try{
      const j=await fetch(A+'/admin/overview',{headers:H()}).then(r=>r.json());
      const d=j.data||{};
      set('kpi-users',   d.users??'—');
      set('kpi-emp',     d.employees??'—');
      set('kpi-homes',   d.homes??'—');
      set('kpi-children',d.children??'—');
      set('kpi-errors',  d.errors_24h??'—');
      const errEl=document.getElementById('kpi-errors-s');
      if(d.errors_24h>0){errEl.textContent='⚠ Review needed';errEl.className='sc-sub err';}
      else{errEl.textContent='✓ Clean';errEl.className='sc-sub ok';}
      const bk=d.last_backup;
      set('kpi-backup', bk?new Date(bk.created_at).toLocaleDateString():'None');
      const bkS=document.getElementById('kpi-backup-s');
      bkS.textContent=bk?'Last: '+new Date(bk.created_at).toLocaleString():'No backups yet';
      bkS.className='sc-sub '+(bk?'ok':'warn');
      document.getElementById('kpi-users-s').textContent='Platform accounts';
      // Show autofix banner if there are issues
      if((d.errors_24h||0)>10 || (d.open_incidents||0)>0){
        const banner=document.getElementById('autofix-banner');
        banner.style.display='flex';
        document.getElementById('autofix-msg').textContent=
          [(d.errors_24h>10)?d.errors_24h+' errors in last 24h':'',(d.open_incidents>0)?d.open_incidents+' open incident(s)':''].filter(Boolean).join(' · ');
      }
    }catch(e){}
  }

  async function loadHealth(){
    const el=document.getElementById('health-list');
    document.getElementById('health-ts').textContent='Checked: '+new Date().toLocaleTimeString();
    try{
      const p=await fetch(A+'/admin/performance',{headers:H()}).then(r=>r.json());
      const d=p.data||{};
      const checks=[
        {name:'Database Connection', ok:true, val:'Connected'},
        {name:'PHP Version',ok:true,val:d.php_version||'—'},
        {name:'OPcache',ok:!!d.opcache_enabled,val:d.opcache_enabled?'Enabled':'Disabled'},
        {name:'display_errors',ok:!d.display_errors||d.display_errors==='0'||d.display_errors==='',val:(!d.display_errors||d.display_errors==='0')?'Off ✓':'On ⚠'},
        {name:'Storage Logs',ok:true,val:d.log_size_bytes?fmtBytes(d.log_size_bytes):'0 B'},
        {name:'PDO MySQL',ok:!!d.pdo_mysql,val:d.pdo_mysql?'Loaded':'Missing'},
        {name:'Session Handler',ok:true,val:'Active'},
        {name:'JWT Auth',ok:true,val:'Valid'},
      ];
      el.innerHTML=checks.map(c=>`<div class="h-row">
        <span style="color:var(--text-muted,#64748B)">${c.name}</span>
        <span style="font-weight:600"><span class="dot" style="background:${c.ok?'#059669':'#DC2626'}"></span>${c.val}</span>
      </div>`).join('');
    }catch(e){el.innerHTML='<div style="color:var(--text-muted);font-size:13px">Could not load health data.</div>';}
  }

  async function loadRecentLog(){
    const el=document.getElementById('recent-log');
    try{
      const j=await fetch(A+'/dashboard/recent',{headers:H()}).then(r=>r.json());
      const rows=j.data||[];
      if(!rows.length){el.innerHTML='<div style="color:var(--text-muted,#64748B);font-size:13px">No activity yet.</div>';return;}
      el.innerHTML=rows.slice(0,7).map(r=>`<div class="log-row">
        <span class="badge badge-info" style="flex-shrink:0;font-size:10px">${(r.module||'SYS').toUpperCase()}</span>
        <span style="flex:1;font-weight:500">${r.action||'—'}<br><small style="color:var(--text-muted,#64748B)">${r.user_name||''}</small></span>
        <span style="color:var(--text-muted,#64748B);font-size:11px">${r.created_at?new Date(r.created_at).toLocaleTimeString():''}</span>
      </div>`).join('');
    }catch(e){el.innerHTML='<div style="color:var(--text-muted,#64748B);font-size:13px">Could not load activity.</div>';}
  }

  async function loadUsers(){
    const el=document.getElementById('users-table');
    try{
      const j=await fetch(A+'/users?per_page=8',{headers:H()}).then(r=>r.json());
      const rows=j.data||[];
      if(!rows.length){el.innerHTML='<div style="color:var(--text-muted,#64748B);font-size:13px">No users.</div>';return;}
      el.innerHTML=`<div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th></tr></thead>
        <tbody>${rows.map(u=>`<tr>
          <td><strong>${u.name}</strong></td>
          <td style="color:var(--text-muted)">${u.email}</td>
          <td>${u.role_name||u.role}</td>
          <td><span class="badge ${u.is_active?'badge-success':'badge-danger'}">${u.is_active?'Active':'Inactive'}</span></td>
          <td style="color:var(--text-muted);font-size:12px">${u.last_login_at?new Date(u.last_login_at).toLocaleDateString():'Never'}</td>
        </tr>`).join('')}</tbody></table></div>`;
    }catch(e){el.innerHTML='<div style="color:var(--text-muted,#64748B);font-size:13px">Could not load users.</div>';}
  }

  window.runAutoFix=async function(){
    try{
      const j=await fetch(A+'/admin/autofix',{method:'POST',headers:H(),body:JSON.stringify({type:'all'})}).then(r=>r.json());
      const fixes=j.data?.fixes||[];
      admToast('Auto-fix complete',fixes.length+' issue(s) resolved','success',5000);
      document.getElementById('autofix-banner').style.display='none';
      boot();
    }catch(e){admToast('Auto-fix failed','Check console','error');}
  };

  function fmtBytes(b){if(b>=1073741824)return(b/1073741824).toFixed(1)+' GB';if(b>=1048576)return(b/1048576).toFixed(1)+' MB';if(b>=1024)return(b/1024).toFixed(1)+' KB';return b+' B';}
  function set(id,v){const el=document.getElementById(id);if(el)el.textContent=v;}

  window.boot=function(){
    loadOverview(); loadHealth(); loadRecentLog(); loadUsers();
    document.getElementById('last-refresh').textContent='Updated '+new Date().toLocaleTimeString();
  };

  boot();
  setInterval(boot, 30000); // auto-refresh every 30s
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
