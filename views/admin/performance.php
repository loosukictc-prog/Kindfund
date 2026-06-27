<?php
$pageTitle = 'Performance';
$activeNav = 'performance';
require __DIR__ . '/_layout.php';
?>
<style>
.p-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:22px}
.p-card{background:var(--bg-card,#fff);border-radius:12px;padding:18px 20px;border:1px solid var(--border,#E2E8F0);position:relative;overflow:hidden}
.p-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--pc,#1E50D5)}
.p-card.g{--pc:#059669}.p-card.a{--pc:#D97706}.p-card.p{--pc:#7C3AED}.p-card.t{--pc:#0891B2}
.p-val{font-size:24px;font-weight:800;color:var(--text,#0F172A);margin-top:6px;line-height:1}
.p-lbl{font-size:12px;color:var(--text-muted,#64748B);margin-top:4px}
.prog-bar{height:5px;background:var(--border,#E2E8F0);border-radius:3px;overflow:hidden;margin-top:8px}
.prog-fill{height:100%;border-radius:3px;background:var(--pc,#1E50D5);transition:width .5s}
.adm-card{background:var(--bg-card,#fff);border-radius:12px;border:1px solid var(--border,#E2E8F0);overflow:hidden;margin-bottom:20px}
.adm-hd{padding:14px 20px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.adm-title{font-size:14px;font-weight:700}
.adm-bd{padding:16px 20px}
.info-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.info-row:last-child{border-bottom:none}
.info-key{color:var(--text-muted,#64748B);font-weight:500}
.info-val{font-weight:600}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:18px}
@media(max-width:800px){.two-col{grid-template-columns:1fr}}
.inc-row{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.inc-row:last-child{border-bottom:none}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:12px}
.fg label{font-size:13px;font-weight:600}
.fg input,.fg select,.fg textarea{padding:8px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;background:var(--bg,#F0F4FA);color:var(--text,#0F172A)}
.fg input:focus,.fg select:focus{outline:none;border-color:#1E50D5;box-shadow:0 0 0 3px #EBF0FF}
</style>

<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:22px">
  <div>
    <h1 style="font-size:20px;font-weight:800;margin:0">Performance & Optimization</h1>
    <p style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px">Live PHP metrics, server environment, and incident log</p>
  </div>
  <button class="btn btn-secondary" onclick="boot()">↺ Refresh</button>
</div>

<div class="p-grid">
  <div class="p-card g"><div class="p-lbl">🧠 Memory Usage</div><div class="p-val" id="p-mem">—</div><div class="p-lbl" id="p-mem-sub">—</div><div class="prog-bar"><div class="prog-fill" id="p-mem-bar" style="width:0%"></div></div></div>
  <div class="p-card a"><div class="p-lbl">📁 Log Storage</div><div class="p-val" id="p-log">—</div><div class="p-lbl">storage/logs/</div></div>
  <div class="p-card p"><div class="p-lbl">⏱ Max Exec Time</div><div class="p-val" id="p-exec">—</div><div class="p-lbl">php.ini limit</div></div>
  <div class="p-card t"><div class="p-lbl">📈 Requests Today</div><div class="p-val" id="p-req">—</div><div class="p-lbl">Audit log entries</div></div>
  <div class="p-card"><div class="p-lbl">⚡ Avg Response</div><div class="p-val" id="p-resp">—</div><div class="p-lbl">Measured live</div></div>
</div>

<div class="two-col">
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">🐘 PHP Environment</div></div>
    <div class="adm-bd" id="php-info"><div class="loading-center"><div class="spinner"></div></div></div>
  </div>
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">💡 Optimization Tips</div></div>
    <div class="adm-bd" id="opt-tips"><div class="loading-center"><div class="spinner"></div></div></div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-hd">
    <div class="adm-title">🔴 Incident Log</div>
    <button class="btn btn-primary btn-sm" onclick="toggleIncForm()">+ Log Incident</button>
  </div>
  <div id="inc-form" style="display:none;padding:16px 20px;border-bottom:1px solid var(--border,#E2E8F0)">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
      <div class="fg"><label>Title *</label><input id="if-title" placeholder="Brief incident description"></div>
      <div class="fg"><label>Severity</label><select id="if-sev"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
      <div class="fg" style="grid-column:1/-1"><label>Description</label><textarea id="if-desc" rows="2" placeholder="What happened?"></textarea></div>
    </div>
    <div style="margin-top:10px;display:flex;gap:8px">
      <button class="btn btn-primary btn-sm" onclick="saveIncident()">Log Incident</button>
      <button class="btn btn-secondary btn-sm" onclick="toggleIncForm()">Cancel</button>
    </div>
  </div>
  <div class="adm-bd" id="inc-list"><div class="loading-center"><div class="spinner"></div></div></div>
</div>

<script>
(function(){
  const A=window.admAPI, H=window.admHeaders;

  function fmtBytes(b){if(!b)return'0 B';if(b>=1073741824)return(b/1073741824).toFixed(1)+' GB';if(b>=1048576)return(b/1048576).toFixed(1)+' MB';if(b>=1024)return(b/1024).toFixed(1)+' KB';return b+' B';}

  async function loadPerf(){
    try{
      const t0=performance.now();
      const j=await fetch(A+'/admin/performance',{headers:H()}).then(r=>r.json());
      const ms=Math.round(performance.now()-t0);
      const d=j.data||{};
      document.getElementById('p-resp').textContent=ms+' ms';

      // Memory
      const memUsed=d.php_memory_usage||0;
      const memPeak=d.php_memory_peak||0;
      const memLimit=parseInt(d.php_memory_limit)||134217728;
      const pct=Math.min(100,Math.round(memUsed/memLimit*100));
      document.getElementById('p-mem').textContent=fmtBytes(memUsed);
      document.getElementById('p-mem-sub').textContent='Peak: '+fmtBytes(memPeak)+' / '+d.php_memory_limit;
      document.getElementById('p-mem-bar').style.width=pct+'%';
      document.getElementById('p-log').textContent=fmtBytes(d.log_size_bytes||0);
      document.getElementById('p-exec').textContent=(d.php_max_exec||0)+'s';
      document.getElementById('p-req').textContent=d.requests_today??'—';

      // PHP info table
      document.getElementById('php-info').innerHTML=[
        ['PHP Version',        d.php_version],
        ['Server',             d.server_software],
        ['OS',                 d.php_os],
        ['Memory Limit',       d.php_memory_limit],
        ['Max Execution Time', (d.php_max_exec||0)+'s'],
        ['Upload Max Size',    '<?= ini_get('upload_max_filesize') ?>'],
        ['Post Max Size',      '<?= ini_get('post_max_size') ?>'],
        ['Display Errors',     d.display_errors?'⚠ On':'✓ Off'],
        ['OPcache',            d.opcache_enabled?'✓ Enabled':'✗ Disabled'],
        ['PDO MySQL',          d.pdo_mysql?'✓ Loaded':'✗ Missing'],
        ['SAPI',               '<?= php_sapi_name() ?>'],
      ].map(([k,v])=>`<div class="info-row"><span class="info-key">${k}</span><span class="info-val">${v??'—'}</span></div>`).join('');

      // Tips
      const tips=[];
      if(!d.opcache_enabled) tips.push({t:'warn',m:'Enable OPcache for 3-5× PHP performance.'});
      if(d.display_errors&&d.display_errors!=='0') tips.push({t:'err',m:'display_errors is ON — disable in production.'});
      if((d.php_max_exec||0)==0) tips.push({t:'warn',m:'max_execution_time is unlimited — set a safe limit.'});
      if((d.log_size_bytes||0)>52428800) tips.push({t:'warn',m:'Log files exceed 50 MB — rotate or archive them.'});
      if(!tips.length) tips.push({t:'ok',m:'✓ No critical issues detected.'});
      const cls={ok:'badge-success',warn:'badge-warning',err:'badge-danger'};
      document.getElementById('opt-tips').innerHTML=tips.map(t=>`<div style="display:flex;align-items:flex-start;gap:10px;padding:9px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px"><span class="badge ${cls[t.t]}">${t.t.toUpperCase()}</span><span>${t.m}</span></div>`).join('');
    }catch(e){}
  }

  async function loadIncidents(){
    const el=document.getElementById('inc-list');
    try{
      const j=await fetch(A+'/admin/incidents?per_page=20',{headers:H()}).then(r=>r.json());
      const rows=j.data||[];
      if(!rows.length){el.innerHTML='<div style="color:var(--text-muted,#64748B);font-size:13px;text-align:center;padding:24px">✓ No incidents recorded — system has been stable.</div>';return;}
      const sevCls={low:'badge-info',medium:'badge-warning',high:'badge-danger',critical:'badge-danger'};
      const stsCls={open:'badge-danger',in_progress:'badge-warning',resolved:'badge-success'};
      el.innerHTML=rows.map(i=>`<div class="inc-row">
        <div style="flex-shrink:0;width:8px;height:8px;border-radius:50%;margin-top:4px;background:${i.status==='resolved'?'#059669':i.severity==='critical'?'#DC2626':'#D97706'}"></div>
        <div style="flex:1">
          <div style="font-weight:600">${i.title}</div>
          <div style="font-size:11px;color:var(--text-muted,#64748B);margin-top:2px">${new Date(i.created_at).toLocaleString()}${i.resolved_at?' · Resolved: '+new Date(i.resolved_at).toLocaleString():''}</div>
          ${i.description?`<div style="font-size:12px;color:var(--text-muted,#64748B);margin-top:4px">${i.description}</div>`:''}
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:5px;flex-shrink:0">
          <span class="badge ${sevCls[i.severity]||'badge-default'}">${i.severity}</span>
          <span class="badge ${stsCls[i.status]||'badge-default'}">${i.status.replace('_',' ')}</span>
          ${i.status!=='resolved'?`<button class="btn btn-success btn-sm" onclick="resolveIncident(${i.id})">Resolve</button>`:''}
        </div>
      </div>`).join('');
    }catch(e){el.innerHTML='<div style="color:var(--text-muted,#64748B)">Could not load incidents.</div>';}
  }

  window.toggleIncForm=function(){const f=document.getElementById('inc-form');f.style.display=f.style.display==='none'?'block':'none';};
  window.saveIncident=async function(){
    const title=document.getElementById('if-title').value.trim();
    if(!title){admToast('Title required','','error');return;}
    try{
      const j=await fetch(A+'/admin/incidents',{method:'POST',headers:H(),body:JSON.stringify({title,severity:document.getElementById('if-sev').value,description:document.getElementById('if-desc').value})}).then(r=>r.json());
      if(j.success){document.getElementById('if-title').value='';document.getElementById('if-desc').value='';document.getElementById('inc-form').style.display='none';loadIncidents();admToast('Incident logged','','success');}
      else admToast('Error',j.message,'error');
    }catch(e){admToast('Error','Network error','error');}
  };
  window.resolveIncident=async function(id){
    try{
      const j=await fetch(A+'/admin/incidents/'+id+'/resolve',{method:'POST',headers:H()}).then(r=>r.json());
      if(j.success){loadIncidents();admToast('Incident resolved','','success');}
    }catch(e){}
  };

  window.boot=function(){ loadPerf(); loadIncidents(); };
  boot();
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
