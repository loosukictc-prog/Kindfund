<?php
$pageTitle = 'Error Logs';
$activeNav = 'errors';
require __DIR__ . '/_layout.php';
// Read real PHP error log server-side for display
$logFile = BASE_PATH . '/storage/logs/php_errors.log';
$rawEntries = [];
if (file_exists($logFile)) {
    $lines = array_values(array_filter(
        array_slice(file($logFile, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES), -400),
        'strlen'
    ));
    foreach (array_reverse($lines) as $line) {
        $type = 'info';
        if (stripos($line,'[ERROR')!==false||stripos($line,'Fatal')!==false||stripos($line,'EXCEPTION')!==false) $type='error';
        elseif (stripos($line,'[WARNING')!==false||stripos($line,'Notice')!==false||stripos($line,'Deprecated')!==false) $type='warning';
        $rawEntries[] = ['msg' => htmlspecialchars(mb_strimwidth(trim($line), 0, 300, '…')), 'type' => $type];
    }
}
$errCount  = count(array_filter($rawEntries, fn($e) => $e['type']==='error'));
$warnCount = count(array_filter($rawEntries, fn($e) => $e['type']==='warning'));
?>
<style>
.err-stats{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:18px}
.e-stat{background:var(--bg-card,#fff);border-radius:10px;padding:13px 16px;border:1px solid var(--border,#E2E8F0);min-width:110px;text-align:center}
.e-stat .val{font-size:22px;font-weight:800}
.e-stat .lbl{font-size:11px;color:var(--text-muted,#64748B);margin-top:2px}
.adm-card{background:var(--bg-card,#fff);border-radius:12px;border:1px solid var(--border,#E2E8F0);overflow:hidden;margin-bottom:20px}
.adm-hd{padding:14px 20px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.adm-title{font-size:14px;font-weight:700}
.f-btn{padding:5px 13px;border-radius:20px;font-size:12px;font-weight:600;border:1.5px solid var(--border,#E2E8F0);background:var(--bg,#F0F4FA);cursor:pointer;transition:all .18s}
.f-btn.active,.f-btn:hover{background:#1E50D5;border-color:#1E50D5;color:#fff}
.f-btn.active.ef{background:#DC2626;border-color:#DC2626}
.f-btn.active.wf{background:#D97706;border-color:#D97706}
.log-entry{display:flex;align-items:flex-start;gap:10px;padding:9px 20px;border-bottom:1px solid var(--border,#E2E8F0);font-size:12px;transition:background .15s}
.log-entry:hover{background:var(--border-light,#F1F5F9)}
.log-badge{flex-shrink:0;padding:2px 7px;border-radius:20px;font-size:10px;font-weight:700;text-transform:uppercase}
.type-error{background:#FEE2E2;color:#DC2626}
.type-warning{background:#FEF3C7;color:#D97706}
.type-info{background:#E0F2FE;color:#0284C7}
.log-msg{flex:1;font-family:monospace;font-size:11.5px;word-break:break-all;line-height:1.6;color:var(--text,#0F172A)}
.search-box{padding:7px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;background:var(--bg,#F0F4FA);color:var(--text,#0F172A);width:200px}
.search-box:focus{outline:none;border-color:#1E50D5}
.tabs{display:flex;gap:2px;border-bottom:2px solid var(--border,#E2E8F0);margin-bottom:18px}
.tab-btn{padding:9px 16px;font-size:13px;font-weight:600;color:var(--text-muted,#64748B);cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .18s;background:none;border-left:none;border-right:none;border-top:none}
.tab-btn:hover{color:var(--text,#0F172A)}
.tab-btn.active{color:#1E50D5;border-bottom-color:#1E50D5}
</style>

<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:20px">
  <div>
    <h1 style="font-size:20px;font-weight:800;margin:0">Error Logs</h1>
    <p style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px">PHP errors from <code style="font-size:11px">storage/logs/php_errors.log</code> · Audit trail from database</p>
  </div>
  <div style="display:flex;gap:8px">
    <button class="btn btn-secondary" onclick="location.reload()">↺ Refresh</button>
    <button class="btn btn-danger btn-sm" onclick="clearLog()">🗑 Clear Error Log</button>
  </div>
</div>

<div class="err-stats">
  <div class="e-stat"><div class="val"><?= count($rawEntries) ?></div><div class="lbl">Total entries</div></div>
  <div class="e-stat" style="border-color:#FCA5A5"><div class="val" style="color:#DC2626"><?= $errCount ?></div><div class="lbl">Errors</div></div>
  <div class="e-stat" style="border-color:#FCD34D"><div class="val" style="color:#D97706"><?= $warnCount ?></div><div class="lbl">Warnings</div></div>
  <div class="e-stat" style="border-color:#93C5FD"><div class="val" style="color:#0284C7" id="audit-count">—</div><div class="lbl">Audit entries</div></div>
</div>

<div class="tabs">
  <button class="tab-btn active" id="tab-php" onclick="showTab('php')">PHP Error Log</button>
  <button class="tab-btn" id="tab-audit" onclick="showTab('audit')">Audit Trail</button>
</div>

<!-- PHP Error Log Tab -->
<div id="panel-php">
  <div class="adm-card">
    <div class="adm-hd">
      <div class="adm-title">📋 PHP Error Log</div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <input class="search-box" id="log-search" placeholder="Search…" oninput="filterLog()">
        <div style="display:flex;gap:6px">
          <button class="f-btn active" onclick="setFilter('all',this)">All</button>
          <button class="f-btn ef" onclick="setFilter('error',this)">Errors</button>
          <button class="f-btn wf" onclick="setFilter('warning',this)">Warnings</button>
          <button class="f-btn" onclick="setFilter('info',this)">Info</button>
        </div>
      </div>
    </div>
    <div id="log-body">
      <?php if(empty($rawEntries)): ?>
      <div style="text-align:center;padding:48px;color:var(--text-muted,#64748B)">
        <div style="font-size:40px;margin-bottom:10px">✅</div>
        <strong>No log entries</strong>
        <p style="font-size:13px;margin-top:6px">Error log is empty — system is clean.</p>
      </div>
      <?php else: ?>
      <?php foreach($rawEntries as $e): ?>
      <div class="log-entry" data-type="<?= $e['type'] ?>">
        <span class="log-badge type-<?= $e['type'] ?>"><?= $e['type'] ?></span>
        <span class="log-msg"><?= $e['msg'] ?></span>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Audit Trail Tab -->
<div id="panel-audit" style="display:none">
  <div class="adm-card">
    <div class="adm-hd">
      <div class="adm-title">📊 Audit Trail</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="search-box" id="audit-search" placeholder="Search action…" oninput="loadAudit()">
        <select id="audit-module" class="search-box" style="width:140px" onchange="loadAudit()">
          <option value="">All Modules</option>
          <option value="auth">Auth</option>
          <option value="users">Users</option>
          <option value="employees">Employees</option>
          <option value="payroll">Payroll</option>
          <option value="leave">Leave</option>
          <option value="admin">Admin</option>
        </select>
        <button class="btn btn-secondary btn-sm" onclick="loadAudit()">↺</button>
      </div>
    </div>
    <div id="audit-body"><div class="loading-center"><div class="spinner"></div></div></div>
    <div id="audit-pagination" style="padding:12px 20px;display:flex;gap:8px;align-items:center"></div>
  </div>
</div>

<script>
(function(){
  const A=window.admAPI, H=window.admHeaders;
  let activeFilter='all';
  let auditPage=1;

  window.showTab=function(tab){
    document.getElementById('panel-php').style.display=tab==='php'?'':'none';
    document.getElementById('panel-audit').style.display=tab==='audit'?'':'none';
    document.getElementById('tab-php').className='tab-btn'+(tab==='php'?' active':'');
    document.getElementById('tab-audit').className='tab-btn'+(tab==='audit'?' active':'');
    if(tab==='audit') loadAudit();
  };

  window.setFilter=function(f,btn){
    activeFilter=f;
    document.querySelectorAll('.f-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    filterLog();
  };
  window.filterLog=function(){
    const q=document.getElementById('log-search').value.toLowerCase();
    document.querySelectorAll('.log-entry').forEach(row=>{
      const typeMatch=activeFilter==='all'||row.dataset.type===activeFilter;
      const textMatch=!q||row.querySelector('.log-msg').textContent.toLowerCase().includes(q);
      row.style.display=(typeMatch&&textMatch)?'':'none';
    });
  };

  window.clearLog=async function(){
    if(!confirm('Clear the PHP error log file? This cannot be undone.')) return;
    try{
      const j=await fetch(A+'/admin/clear-error-log',{method:'POST',headers:H()}).then(r=>r.json());
      if(j.success){admToast('Log cleared','','success');setTimeout(()=>location.reload(),1500);}
      else admToast('Error',j.message,'error');
    }catch(e){admToast('Error','Network error','error');}
  };

  window.loadAudit=async function(page){
    if(page) auditPage=page;
    const el=document.getElementById('audit-body');
    el.innerHTML='<div class="loading-center"><div class="spinner"></div></div>';
    const search=document.getElementById('audit-search')?.value||'';
    const module=document.getElementById('audit-module')?.value||'';
    const qs=new URLSearchParams({page:auditPage,per_page:20,search,module}).toString();
    try{
      const j=await fetch(A+'/admin/audit-log?'+qs,{headers:H()}).then(r=>r.json());
      const rows=j.data||[];
      const meta=j.meta||{};
      document.getElementById('audit-count').textContent=meta.total??rows.length;
      if(!rows.length){el.innerHTML='<div style="text-align:center;padding:32px;color:var(--text-muted,#64748B)">No audit entries found.</div>';return;}
      el.innerHTML=`<div class="table-wrap"><table>
        <thead><tr><th>Action</th><th>Module</th><th>User</th><th>IP</th><th>Description</th><th>Time</th></tr></thead>
        <tbody>${rows.map(r=>`<tr>
          <td><span class="badge badge-info" style="font-size:10px">${r.action}</span></td>
          <td>${r.module||'—'}</td>
          <td style="font-weight:600">${r.user_name||'System'}</td>
          <td style="color:var(--text-muted);font-size:11px">${r.ip_address||'—'}</td>
          <td style="color:var(--text-muted)">${r.description||'—'}</td>
          <td style="color:var(--text-muted);font-size:12px;white-space:nowrap">${new Date(r.created_at).toLocaleString()}</td>
        </tr>`).join('')}</tbody></table></div>`;
      // Pagination
      const total=meta.total||0, pp=meta.per_page||20, last=meta.last_page||1;
      const pag=document.getElementById('audit-pagination');
      pag.innerHTML=`<span style="font-size:13px;color:var(--text-muted)">Showing ${rows.length} of ${total}</span>
        <div style="margin-left:auto;display:flex;gap:4px">
          <button class="page-btn" onclick="loadAudit(${auditPage-1})" ${auditPage<=1?'disabled':''}>‹</button>
          <button class="page-btn active">${auditPage}</button>
          <button class="page-btn" onclick="loadAudit(${auditPage+1})" ${auditPage>=last?'disabled':''}>›</button>
        </div>`;
    }catch(e){el.innerHTML='<div style="color:var(--text-muted)">Could not load audit log.</div>';}
  };

  // Load audit count on init
  fetch(A+'/admin/audit-log?per_page=1',{headers:H()}).then(r=>r.json())
    .then(j=>{document.getElementById('audit-count').textContent=j.meta?.total||'—';}).catch(()=>{});
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
