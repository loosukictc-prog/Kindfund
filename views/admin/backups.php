<?php
$pageTitle = 'Backups';
$activeNav = 'backups';
require __DIR__ . '/_layout.php';
?>
<style>
.bk-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:22px}
.bk-card{background:var(--bg-card,#fff);border-radius:12px;padding:18px 20px;border:1px solid var(--border,#E2E8F0)}
.bk-card-title{font-size:12px;font-weight:700;color:var(--text-muted,#64748B);text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px}
.bk-val{font-size:24px;font-weight:800;color:var(--text,#0F172A)}
.bk-sub{font-size:12px;color:var(--text-muted,#64748B);margin-top:4px}
.adm-card{background:var(--bg-card,#fff);border-radius:12px;border:1px solid var(--border,#E2E8F0);overflow:hidden;margin-bottom:20px}
.adm-hd{padding:14px 20px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.adm-title{font-size:14px;font-weight:700}
.adm-bd{padding:18px 20px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:600px){.form-grid{grid-template-columns:1fr}}
.fg{display:flex;flex-direction:column;gap:6px}
.fg label{font-size:13px;font-weight:600;color:var(--text,#0F172A)}
.fg input,.fg select{padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;background:var(--bg,#F0F4FA);color:var(--text,#0F172A);transition:border-color .18s}
.fg input:focus,.fg select:focus{outline:none;border-color:#1E50D5;box-shadow:0 0 0 3px #EBF0FF}
.fg .hint{font-size:11px;color:var(--text-muted,#64748B)}
.toggle-row{display:flex;align-items:center;justify-content:space-between;padding:10px 0}
.toggle-switch{position:relative;display:inline-block;width:44px;height:24px}
.toggle-switch input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;cursor:pointer;inset:0;background:#CBD5E1;border-radius:24px;transition:.2s}
.toggle-slider:before{content:'';position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s}
input:checked+.toggle-slider{background:#1E50D5}
input:checked+.toggle-slider:before{transform:translateX(20px)}
.progress-wrap{background:var(--border,#E2E8F0);border-radius:4px;height:6px;overflow:hidden;margin-top:8px}
.progress-fill{height:100%;background:#1E50D5;border-radius:4px;transition:width .4s}
</style>

<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:22px">
  <div>
    <h1 style="font-size:20px;font-weight:800;margin:0">Backups</h1>
    <p style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px">Schedule automatic backups and manage snapshots — stored in <code style="font-size:11px">storage/backups/</code></p>
  </div>
  <button class="btn btn-primary" id="run-btn" onclick="runBackup()">💾 Run Backup Now</button>
</div>

<!-- Progress bar (shown during backup) -->
<div id="backup-progress" style="display:none;margin-bottom:18px">
  <div style="font-size:13px;font-weight:600;margin-bottom:6px" id="backup-progress-label">Running backup…</div>
  <div class="progress-wrap"><div class="progress-fill" id="backup-progress-bar" style="width:0%"></div></div>
</div>

<div class="bk-grid">
  <div class="bk-card"><div class="bk-card-title">💾 Last Backup</div><div class="bk-val" id="bk-last">—</div><div class="bk-sub" id="bk-last-sub">—</div></div>
  <div class="bk-card"><div class="bk-card-title">📦 Total Backups</div><div class="bk-val" id="bk-count">—</div><div class="bk-sub">Stored snapshots</div></div>
  <div class="bk-card"><div class="bk-card-title">🔄 Next Auto Backup</div><div class="bk-val" id="bk-next">—</div><div class="bk-sub" id="bk-next-sub">—</div></div>
  <div class="bk-card"><div class="bk-card-title">💿 Total Size</div><div class="bk-val" id="bk-size">—</div><div class="bk-sub">Backup files</div></div>
</div>

<div class="adm-card">
  <div class="adm-hd">
    <div class="adm-title">🔄 Auto-Backup Schedule</div>
    <div style="display:flex;align-items:center;gap:10px">
      <label class="toggle-switch"><input type="checkbox" id="auto-enabled"><span class="toggle-slider"></span></label>
      <span id="auto-label" style="font-size:13px;font-weight:600">Disabled</span>
    </div>
  </div>
  <div class="adm-bd">
    <div class="form-grid">
      <div class="fg">
        <label>Interval (days): <strong id="interval-display">7</strong></label>
        <input type="range" id="bk-interval" min="1" max="30" value="7" style="cursor:pointer"
          oninput="document.getElementById('interval-display').textContent=this.value">
        <span class="hint">Auto backup runs every N days</span>
      </div>
      <div class="fg">
        <label>Preferred Time</label>
        <input type="time" id="bk-time" value="02:00">
        <span class="hint">Recommend off-peak hours</span>
      </div>
      <div class="fg">
        <label>Retention</label>
        <select id="bk-retain">
          <option value="3">Keep last 3</option>
          <option value="5" selected>Keep last 5</option>
          <option value="10">Keep last 10</option>
          <option value="0">Keep all</option>
        </select>
        <span class="hint">Older backups auto-deleted</span>
      </div>
      <div class="fg">
        <label>Include</label>
        <select id="bk-include">
          <option value="db">Database only</option>
          <option value="files">Files only</option>
          <option value="all" selected>Database + Files</option>
        </select>
      </div>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px">
      <button class="btn btn-primary" onclick="saveSchedule()">Save Schedule</button>
      <button class="btn btn-secondary" onclick="loadSchedule()">↺ Reset</button>
    </div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-hd">
    <div class="adm-title">📋 Backup History</div>
    <button class="btn btn-secondary btn-sm" onclick="loadBackups()">↺ Refresh</button>
  </div>
  <div class="adm-bd" id="backup-list"><div class="loading-center"><div class="spinner"></div></div></div>
</div>

<script>
(function(){
  const A=window.admAPI, H=window.admHeaders;
  function fmtBytes(b){if(!b)return'0 B';if(b>=1073741824)return(b/1073741824).toFixed(1)+' GB';if(b>=1048576)return(b/1048576).toFixed(1)+' MB';if(b>=1024)return(b/1024).toFixed(1)+' KB';return b+' B';}

  async function loadSchedule(){
    try{
      const j=await fetch(A+'/admin/backup-schedule',{headers:H()}).then(r=>r.json());
      const d=j.data||{};
      document.getElementById('auto-enabled').checked=!!d.enabled;
      document.getElementById('bk-interval').value=d.interval||7;
      document.getElementById('interval-display').textContent=d.interval||7;
      document.getElementById('bk-time').value=d.time||'02:00';
      const retain=document.getElementById('bk-retain');
      for(let o of retain.options)if(o.value==d.retain){o.selected=true;break;}
      const inc=document.getElementById('bk-include');
      for(let o of inc.options)if(o.value==d.include){o.selected=true;break;}
      updateAutoLabel(!!d.enabled);
    }catch(e){}
  }

  function updateAutoLabel(on){
    const l=document.getElementById('auto-label');
    l.textContent=on?'Enabled':'Disabled';
    l.style.color=on?'#059669':'#DC2626';
  }
  document.getElementById('auto-enabled').addEventListener('change',function(){ updateAutoLabel(this.checked); });

  async function saveSchedule(){
    const body={
      enabled: document.getElementById('auto-enabled').checked?'1':'0',
      interval: document.getElementById('bk-interval').value,
      time: document.getElementById('bk-time').value,
      retain: document.getElementById('bk-retain').value,
      include: document.getElementById('bk-include').value,
    };
    try{
      const j=await fetch(A+'/admin/backup-schedule',{method:'POST',headers:H(),body:JSON.stringify(body)}).then(r=>r.json());
      if(j.success){admToast('Schedule saved','Auto-backup settings updated','success'); loadStatus();}
      else admToast('Error',j.message||'Could not save','error');
    }catch(e){admToast('Error','Network error','error');}
  }
  window.saveSchedule=saveSchedule;

  async function loadStatus(){
    try{
      const j=await fetch(A+'/admin/backup-status',{headers:H()}).then(r=>r.json());
      const d=j.data||{};
      document.getElementById('bk-last').textContent=d.last_backup_label||'None';
      document.getElementById('bk-last-sub').textContent=d.last_backup?new Date(d.last_backup.created_at).toLocaleString():'No backups yet';
      document.getElementById('bk-next').textContent=d.auto_enabled?(d.interval_days+' days'):'Off';
      document.getElementById('bk-next-sub').textContent=d.next_backup||'Auto-backup disabled';
    }catch(e){}
  }

  async function loadBackups(){
    const el=document.getElementById('backup-list');
    el.innerHTML='<div class="loading-center"><div class="spinner"></div></div>';
    try{
      const j=await fetch(A+'/admin/backups?per_page=20',{headers:H()}).then(r=>r.json());
      const rows=j.data||[];
      document.getElementById('bk-count').textContent=j.meta?.total||rows.length;
      let totalBytes=0; rows.forEach(r=>totalBytes+=parseInt(r.size_bytes||0));
      document.getElementById('bk-size').textContent=fmtBytes(totalBytes);
      if(!rows.length){el.innerHTML='<div style="text-align:center;padding:32px;color:var(--text-muted,#64748B)"><div style="font-size:40px;margin-bottom:10px">📦</div><strong>No backups yet</strong><p style="font-size:13px;margin-top:6px">Run your first backup to get started.</p></div>';return;}
      el.innerHTML=`<div class="table-wrap"><table>
        <thead><tr><th>Label</th><th>Type</th><th>Include</th><th>Size</th><th>By</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>${rows.map(b=>`<tr>
          <td style="font-weight:600;font-family:monospace;font-size:12px">${b.label}</td>
          <td><span class="badge badge-info">${b.type}</span></td>
          <td>${b.include}</td>
          <td>${fmtBytes(b.size_bytes)}</td>
          <td style="color:var(--text-muted)">${b.triggered_by_name||'System'}</td>
          <td style="color:var(--text-muted);font-size:12px">${new Date(b.created_at).toLocaleString()}</td>
          <td><span class="badge ${b.status==='completed'?'badge-success':b.status==='failed'?'badge-danger':'badge-warning'}">${b.status}</span></td>
          <td><button class="btn btn-danger btn-sm" onclick="deleteBackup(${b.id},'${b.label}')">Delete</button></td>
        </tr>`).join('')}</tbody></table></div>`;
    }catch(e){el.innerHTML='<div style="color:var(--text-muted,#64748B)">Could not load backups.</div>';}
  }

  window.runBackup=async function(){
    const btn=document.getElementById('run-btn');
    const prog=document.getElementById('backup-progress');
    const bar=document.getElementById('backup-progress-bar');
    const lbl=document.getElementById('backup-progress-label');
    btn.disabled=true; btn.textContent='⏳ Running…';
    prog.style.display='block'; bar.style.width='10%'; lbl.textContent='Connecting to database…';
    // Animate progress
    let pct=10;
    const iv=setInterval(()=>{ pct=Math.min(pct+8,85); bar.style.width=pct+'%'; if(pct>=40)lbl.textContent='Dumping database…'; if(pct>=70)lbl.textContent='Finalising…'; },400);
    try{
      const include=document.getElementById('bk-include')?.value||'all';
      const j=await fetch(A+'/admin/backups/run',{method:'POST',headers:H(),body:JSON.stringify({include})}).then(r=>r.json());
      clearInterval(iv); bar.style.width='100%';
      if(j.success){
        lbl.textContent='✓ Backup completed: '+j.data?.label;
        admToast('Backup complete',j.data?.label+' saved','success');
        loadBackups(); loadStatus();
      } else {
        lbl.textContent='✗ Failed: '+j.message;
        admToast('Backup failed',j.message,'error');
      }
    }catch(e){clearInterval(iv);lbl.textContent='✗ Network error';admToast('Error','Network error','error');}
    setTimeout(()=>{prog.style.display='none';bar.style.width='0%';},3000);
    btn.disabled=false; btn.textContent='💾 Run Backup Now';
  };

  window.deleteBackup=async function(id,label){
    if(!confirm('Delete backup "'+label+'"? This is permanent.')) return;
    try{
      const j=await fetch(A+'/admin/backups/'+id,{method:'DELETE',headers:H()}).then(r=>r.json());
      if(j.success){loadBackups();loadStatus();admToast('Deleted',label+' removed','warning');}
      else admToast('Error',j.message,'error');
    }catch(e){admToast('Error','Network error','error');}
  };

  loadSchedule(); loadStatus(); loadBackups();
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
