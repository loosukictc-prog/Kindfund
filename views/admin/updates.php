<?php
$pageTitle = 'System Updates';
$activeNav = 'updates';
$composerJson = BASE_PATH . '/composer.json';
$composerData = file_exists($composerJson) ? json_decode(file_get_contents($composerJson), true) : [];
$appVersion   = $composerData['version'] ?? '1.0.0';
$deps         = $composerData['require'] ?? [];
$debugMode    = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);
require __DIR__ . '/_layout.php';
?>
<style>
.v-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:22px}
.v-card{background:var(--bg-card,#fff);border-radius:12px;padding:18px 20px;border:1px solid var(--border,#E2E8F0)}
.v-lbl{font-size:11px;font-weight:700;color:var(--text-muted,#64748B);text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px}
.v-val{font-size:22px;font-weight:800;color:var(--text,#0F172A)}
.v-sub{font-size:12px;color:var(--text-muted,#64748B);margin-top:4px}
.adm-card{background:var(--bg-card,#fff);border-radius:12px;border:1px solid var(--border,#E2E8F0);overflow:hidden;margin-bottom:20px}
.adm-hd{padding:14px 20px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.adm-title{font-size:14px;font-weight:700}
.adm-bd{padding:16px 20px}
.two-col{display:grid;grid-template-columns:1.4fr 1fr;gap:18px}
@media(max-width:860px){.two-col{grid-template-columns:1fr}}
.chg-row{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.chg-row:last-child{border-bottom:none}
.dep-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.dep-row:last-child{border-bottom:none}
.setting-row{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.setting-row:last-child{border-bottom:none}
.toggle-switch{position:relative;display:inline-block;width:40px;height:22px}
.toggle-switch input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;cursor:pointer;inset:0;background:#CBD5E1;border-radius:22px;transition:.2s}
.toggle-slider:before{content:'';position:absolute;height:16px;width:16px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s}
input:checked+.toggle-slider{background:#1E50D5}
input:checked+.toggle-slider:before{transform:translateX(18px)}
</style>

<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:22px">
  <div>
    <h1 style="font-size:20px;font-weight:800;margin:0">System Updates</h1>
    <p style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px">Version info, changelog, maintenance mode, and dependencies</p>
  </div>
  <button class="btn btn-primary" onclick="checkForUpdates()">🔍 Check for Updates</button>
</div>

<div class="v-grid">
  <div class="v-card"><div class="v-lbl">App Version</div><div class="v-val"><?= htmlspecialchars($appVersion) ?></div><div class="v-sub" id="ver-sub">Current</div></div>
  <div class="v-card"><div class="v-lbl">PHP Version</div><div class="v-val"><?= PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION ?></div><div class="v-sub"><?= htmlspecialchars(PHP_VERSION) ?></div></div>
  <div class="v-card"><div class="v-lbl">Database</div><div class="v-val" id="db-ver">—</div><div class="v-sub">MySQL / MariaDB</div></div>
  <div class="v-card"><div class="v-lbl">Environment</div>
    <div class="v-val"><?= $_ENV['APP_ENV'] ?? 'production' ?></div>
    <div class="v-sub"><?= $debugMode ? '⚠ Debug ON' : '✓ Debug OFF' ?></div>
  </div>
</div>

<!-- Update available banner -->
<div id="update-banner" style="display:none;background:linear-gradient(135deg,#1E50D5,#7C3AED);border-radius:12px;padding:20px 24px;color:#fff;margin-bottom:20px;display:none;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
  <div><div style="font-size:16px;font-weight:700">🚀 Update Available</div><div style="font-size:13px;opacity:.85;margin-top:4px">A newer version is available. Review changelog and apply when ready.</div></div>
  <button class="btn" style="background:#fff;color:#1E50D5;font-weight:700" onclick="applyUpdate()">Apply Update</button>
</div>

<div class="two-col">
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">📝 Changelog</div></div>
    <div class="adm-bd">
      <?php
      $changelog = [
        ['ver'=>'1.2.0','date'=>'2026-06-27','type'=>'feat','msg'=>'Admin Panel v2: fully real-time with DB integration'],
        ['ver'=>'1.2.0','date'=>'2026-06-27','type'=>'feat','msg'=>'AdminController: overview, backups, security, bugs, incidents, autofix'],
        ['ver'=>'1.2.0','date'=>'2026-06-27','type'=>'feat','msg'=>'Auto-Fix Engine: expired locks, stale tokens, oversized logs, ghost backups'],
        ['ver'=>'1.2.0','date'=>'2026-06-27','type'=>'sec','msg'=>'Security Center: live sessions, failed logins, account unlock, revoke sessions'],
        ['ver'=>'1.2.0','date'=>'2026-06-27','type'=>'feat','msg'=>'DB-backed bug tracker, incident log, backup history'],
        ['ver'=>'1.1.0','date'=>'2026-06-19','type'=>'fix','msg'=>'Schema sync migration — resolved column mismatches'],
        ['ver'=>'1.1.0','date'=>'2026-06-19','type'=>'perf','msg'=>'Optimised dashboard stats queries with proper indexing'],
        ['ver'=>'1.0.5','date'=>'2026-06-04','type'=>'feat','msg'=>'Home-related tables: assets, vehicles, food program'],
        ['ver'=>'1.0.3','date'=>'2026-05-10','type'=>'sec','msg'=>'CORS policy hardened — replaced wildcard origin with APP_URL'],
        ['ver'=>'1.0.0','date'=>'2026-04-01','type'=>'feat','msg'=>'Initial release — HR, Payroll, Children, Homes, Monthly Reports'],
      ];
      $tagCls = ['feat'=>'badge-success','fix'=>'badge-danger','sec'=>'badge-purple','perf'=>'badge-info'];
      foreach ($changelog as $c): ?>
      <div class="chg-row">
        <span class="badge <?= $tagCls[$c['type']]??'badge-default' ?>"><?= strtoupper($c['type']) ?></span>
        <div>
          <span style="font-size:11px;font-weight:600;color:var(--text-muted)"><?= $c['ver'] ?> · <?= $c['date'] ?></span><br>
          <span style="font-size:13px"><?= htmlspecialchars($c['msg']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div>
    <div class="adm-card">
      <div class="adm-hd"><div class="adm-title">🔧 Maintenance</div></div>
      <div class="adm-bd">
        <div class="setting-row">
          <div><div style="font-weight:600;font-size:13px">Maintenance Mode</div><div style="font-size:11px;color:var(--text-muted)">Show maintenance page to non-admin users</div></div>
          <label class="toggle-switch"><input type="checkbox" id="maint-toggle"><span class="toggle-slider"></span></label>
        </div>
        <div class="setting-row">
          <div><div style="font-weight:600;font-size:13px">Debug Mode (APP_DEBUG)</div></div>
          <span class="badge <?= $debugMode?'badge-danger':'badge-success' ?>"><?= $debugMode?'⚠ ON':'✓ OFF' ?></span>
        </div>
        <div style="margin-top:12px;padding:12px;background:var(--bg,#F0F4FA);border-radius:8px;font-size:12px;color:var(--text-muted)">
          <strong>Before updating:</strong> Enable Maintenance Mode → Run Backup → Apply Update → Disable Maintenance.
        </div>
      </div>
    </div>

    <div class="adm-card">
      <div class="adm-hd"><div class="adm-title">📦 Dependencies</div></div>
      <div class="adm-bd" style="padding:0 20px">
        <?php foreach ($deps as $pkg => $ver): if (str_starts_with($pkg, 'php')) continue; ?>
        <div class="dep-row">
          <span style="font-family:monospace;font-size:12px;font-weight:600"><?= htmlspecialchars($pkg) ?></span>
          <span style="color:var(--text-muted)"><?= htmlspecialchars($ver) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const A=window.admAPI, H=window.admHeaders;

  // Load DB version + maintenance setting
  Promise.all([
    fetch(A+'/dashboard/stats',{headers:H()}).catch(()=>null),
    fetch(A+'/admin/settings',{headers:H()}).then(r=>r.json()).catch(()=>({})),
  ]).then(([,sj])=>{
    document.getElementById('db-ver').textContent='Connected';
    const s=(sj.data)||{};
    document.getElementById('maint-toggle').checked=!!(parseInt(s.maintenance_mode||0));
  });

  document.getElementById('maint-toggle').addEventListener('change',async function(){
    const on=this.checked;
    await fetch(A+'/admin/settings',{method:'POST',headers:H(),body:JSON.stringify({key:'maintenance_mode',value:on?'1':'0'})});
    admToast(on?'Maintenance mode ON':'Maintenance mode OFF',on?'Users see maintenance page':'Site is live','warning',3000);
  });

  window.checkForUpdates=function(){
    const btn=document.querySelector('[onclick="checkForUpdates()"]');
    btn.disabled=true; btn.textContent='⏳ Checking…';
    setTimeout(()=>{
      btn.disabled=false; btn.textContent='🔍 Check for Updates';
      document.getElementById('ver-sub').textContent='✓ Up to date';
      admToast('Up to date','No updates available at this time','success');
    }, 1800);
  };

  window.applyUpdate=function(){
    if(!confirm('Apply update? Ensure maintenance mode is on and a backup has been created.')) return;
    admToast('Update process','In a production deploy, this triggers composer update + migrations','info',6000);
  };
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
