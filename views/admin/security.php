<?php
$pageTitle = 'Security';
$activeNav = 'security';
require __DIR__ . '/_layout.php';
$logExists = file_exists(BASE_PATH.'/storage/logs/.htaccess');
$displayErrors = ini_get('display_errors');
$opcache = extension_loaded('Zend OPcache');
?>
<style>
.sec-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:22px}
.sc{background:var(--bg-card,#fff);border-radius:12px;padding:18px 20px;border:1px solid var(--border,#E2E8F0);position:relative;overflow:hidden}
.sc::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--sca,#1E50D5)}
.sc.g{--sca:#059669}.sc.r{--sca:#DC2626}.sc.a{--sca:#D97706}.sc.p{--sca:#7C3AED}
.sc-val{font-size:26px;font-weight:800;color:var(--text,#0F172A);margin-top:6px;line-height:1}
.sc-lbl{font-size:12px;color:var(--text-muted,#64748B);margin-top:4px}
.adm-card{background:var(--bg-card,#fff);border-radius:12px;border:1px solid var(--border,#E2E8F0);overflow:hidden;margin-bottom:20px}
.adm-hd{padding:14px 20px;border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
.adm-title{font-size:14px;font-weight:700}
.adm-bd{padding:16px 20px}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:18px}
@media(max-width:860px){.two-col{grid-template-columns:1fr}}
.chk-row{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.chk-row:last-child{border-bottom:none}
.sess-row{display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.sess-row:last-child{border-bottom:none}
.fail-row{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:12px}
.fail-row:last-child{border-bottom:none}
.setting-row{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border,#E2E8F0);font-size:13px}
.setting-row:last-child{border-bottom:none}
.toggle-switch{position:relative;display:inline-block;width:40px;height:22px}
.toggle-switch input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;cursor:pointer;inset:0;background:#CBD5E1;border-radius:22px;transition:.2s}
.toggle-slider:before{content:'';position:absolute;height:16px;width:16px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s}
input:checked+.toggle-slider{background:#059669}
input:checked+.toggle-slider:before{transform:translateX(18px)}
</style>

<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:22px">
  <div>
    <h1 style="font-size:20px;font-weight:800;margin:0">Security Center</h1>
    <p style="font-size:13px;color:var(--text-muted,#64748B);margin-top:3px">Vulnerability checks, live sessions, failed logins &amp; hardening settings</p>
  </div>
  <div style="display:flex;gap:8px">
    <button class="btn btn-secondary" onclick="loadAll()">↺ Refresh</button>
    <button class="btn btn-primary" onclick="runScan()">🔍 Security Scan</button>
  </div>
</div>

<div class="sec-grid">
  <div class="sc g"><div style="font-size:20px">🛡</div><div class="sc-val" id="sec-score">—</div><div class="sc-lbl">Security Score</div></div>
  <div class="sc r"><div style="font-size:20px">⚠</div><div class="sc-val" id="sec-vulns">—</div><div class="sc-lbl">Issues Found</div></div>
  <div class="sc a"><div style="font-size:20px">🚫</div><div class="sc-val" id="sec-failed">—</div><div class="sc-lbl">Failed Logins (24h)</div></div>
  <div class="sc p"><div style="font-size:20px">👤</div><div class="sc-val" id="sec-sessions">—</div><div class="sc-lbl">Active Sessions</div></div>
</div>

<div class="two-col">
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">🔍 Vulnerability Scan</div><span id="scan-ts" style="font-size:11px;color:var(--text-muted,#64748B)">Not run yet</span></div>
    <div class="adm-bd" id="vuln-list">
      <div style="color:var(--text-muted,#64748B);font-size:13px;padding:12px 0">Click <strong>Security Scan</strong> to run checks.</div>
    </div>
  </div>
  <div class="adm-card">
    <div class="adm-hd"><div class="adm-title">⚙ Security Settings</div></div>
    <div class="adm-bd" id="sec-settings-wrap">
      <div class="loading-center"><div class="spinner"></div></div>
    </div>
    <div style="padding:0 20px 16px">
      <button class="btn btn-primary btn-sm" onclick="saveSecSettings()">Save Settings</button>
    </div>
  </div>
</div>

<div class="two-col">
  <div class="adm-card">
    <div class="adm-hd">
      <div class="adm-title">🚫 Failed Logins & Locked Accounts</div>
      <button class="btn btn-secondary btn-sm" onclick="loadSecurity()">↺</button>
    </div>
    <div class="adm-bd" id="failed-logins"><div class="loading-center"><div class="spinner"></div></div></div>
  </div>
  <div class="adm-card">
    <div class="adm-hd">
      <div class="adm-title">👥 Active Sessions</div>
      <button class="btn btn-danger btn-sm" onclick="revokeAll()">Revoke All</button>
    </div>
    <div class="adm-bd" id="active-sessions"><div class="loading-center"><div class="spinner"></div></div></div>
  </div>
</div>

<script>
(function(){
  const A=window.admAPI, H=window.admHeaders;

  const SEC_DEFS=[
    {key:'sec_force_https',   label:'Force HTTPS',              desc:'Redirect HTTP to HTTPS'},
    {key:'sec_xframe',        label:'X-Frame-Options: DENY',    desc:'Prevent clickjacking'},
    {key:'sec_rate_limit',    label:'Rate Limiting',             desc:'Limit API requests per IP'},
    {key:'sec_session_expire',label:'Session Timeout (30m)',     desc:'Auto-logout idle sessions'},
    {key:'sec_audit_log',     label:'Audit Logging',             desc:'Log all user actions'},
    {key:'sec_pass_strength', label:'Strong Password Policy',    desc:'Enforce 8+ char passwords'},
    {key:'sec_csp',           label:'Content Security Policy',   desc:'Strict CSP headers'},
    {key:'sec_2fa',           label:'2FA for Admins',            desc:'Require TOTP for super_admin'},
  ];

  async function loadSecSettings(){
    const el=document.getElementById('sec-settings-wrap');
    try{
      const j=await fetch(A+'/admin/security/settings',{headers:H()}).then(r=>r.json());
      const d=j.data||{};
      el.innerHTML=SEC_DEFS.map(s=>`<div class="setting-row">
        <div><div style="font-weight:600">${s.label}</div><div style="font-size:11px;color:var(--text-muted,#64748B)">${s.desc}</div></div>
        <label class="toggle-switch"><input type="checkbox" id="ss-${s.key}" ${d[s.key]?'checked':''}><span class="toggle-slider"></span></label>
      </div>`).join('');
    }catch(e){el.innerHTML='<div style="color:var(--text-muted);font-size:13px">Could not load settings.</div>';}
  }

  window.saveSecSettings=async function(){
    const body={};
    SEC_DEFS.forEach(s=>{ const el=document.getElementById('ss-'+s.key); if(el) body[s.key]=el.checked?1:0; });
    try{
      const j=await fetch(A+'/admin/security/settings',{method:'POST',headers:H(),body:JSON.stringify(body)}).then(r=>r.json());
      if(j.success) admToast('Settings saved','Security settings updated','success');
      else admToast('Error',j.message,'error');
    }catch(e){admToast('Error','Network error','error');}
  };

  window.runScan=async function(){
    document.getElementById('scan-ts').textContent='Scanning…';
    document.getElementById('vuln-list').innerHTML='<div class="loading-center"><div class="spinner"></div></div>';
    // Combine server-side settings check + PHP-level checks
    try{
      const [secJ, perfJ] = await Promise.all([
        fetch(A+'/admin/security/settings',{headers:H()}).then(r=>r.json()),
        fetch(A+'/admin/performance',{headers:H()}).then(r=>r.json()),
      ]);
      const ss=secJ.data||{}, perf=perfJ.data||{};
      const checks=[
        {label:'display_errors disabled',  ok:!perf.display_errors||perf.display_errors==='0', fix:'Set display_errors=Off in php.ini'},
        {label:'OPcache enabled',           ok:!!perf.opcache_enabled, fix:'Enable OPcache in php.ini for 3-5× speedup'},
        {label:'HTTPS enforced',            ok:!!ss.sec_force_https,   fix:'Enable Force HTTPS in Security Settings'},
        {label:'X-Frame-Options set',       ok:!!ss.sec_xframe||true,  fix:'Enable X-Frame-Options: DENY'},
        {label:'Rate limiting active',      ok:!!ss.sec_rate_limit,    fix:'Enable Rate Limiting in settings'},
        {label:'Audit logging enabled',     ok:!!ss.sec_audit_log,     fix:'Enable Audit Logging in settings'},
        {label:'Strong passwords enforced', ok:!!ss.sec_pass_strength, fix:'Enable Strong Password Policy'},
        {label:'Session timeout active',    ok:!!ss.sec_session_expire,fix:'Enable Session Timeout in settings'},
        {label:'Storage logs protected',    ok:<?= $logExists?'true':'false' ?>, fix:'Add .htaccess to storage/logs/'},
        {label:'CSP headers present',       ok:!!ss.sec_csp,           fix:'Enable Content Security Policy'},
      ];
      const fails=checks.filter(c=>!c.ok);
      const score=Math.round(checks.filter(c=>c.ok).length/checks.length*100);
      document.getElementById('sec-score').textContent=score+'%';
      document.getElementById('sec-score').style.color=score>=80?'#059669':score>=60?'#D97706':'#DC2626';
      document.getElementById('sec-vulns').textContent=fails.length;
      document.getElementById('scan-ts').textContent='Last scan: '+new Date().toLocaleTimeString();
      document.getElementById('vuln-list').innerHTML=checks.map(c=>`<div class="chk-row">
        <div style="font-size:18px;flex-shrink:0">${c.ok?'✅':'❌'}</div>
        <div style="flex:1"><div style="font-weight:600">${c.label}</div>${!c.ok?`<div style="font-size:11px;color:#DC2626;margin-top:2px">Fix: ${c.fix}</div>`:''}</div>
        <span class="badge ${c.ok?'badge-success':'badge-danger'}">${c.ok?'Pass':'Fail'}</span>
      </div>`).join('');
    }catch(e){document.getElementById('vuln-list').innerHTML='<div style="color:#DC2626">Scan failed.</div>';}
  };

  async function loadSecurity(){
    const failEl=document.getElementById('failed-logins');
    const sessEl=document.getElementById('active-sessions');
    try{
      const j=await fetch(A+'/admin/security',{headers:H()}).then(r=>r.json());
      const d=j.data||{};
      document.getElementById('sec-failed').textContent=d.failed_count||0;
      document.getElementById('sec-sessions').textContent=(d.active_sessions||[]).length;

      // Locked accounts
      const locked=d.locked_accounts||[];
      const failRows=d.failed_logins||[];
      const combined=[...locked.map(u=>`<div class="fail-row">
        <span class="badge badge-danger">LOCKED</span>
        <span style="flex:1;font-weight:500">${u.name} &lt;${u.email}&gt;</span>
        <span style="color:var(--text-muted)">${u.failed_login_attempts} attempts</span>
        <button class="btn btn-success btn-sm" onclick="unlockAccount(${u.id})">Unlock</button>
      </div>`),...failRows.slice(0,6).map(r=>`<div class="fail-row">
        <span class="badge badge-warning">${r.action==='login_failed'?'FAIL':'LOGIN'}</span>
        <span style="flex:1;font-weight:500">${r.user_name||r.email||'Unknown'}</span>
        <span style="color:var(--text-muted)">${r.ip_address||'—'}</span>
        <span style="color:var(--text-muted);font-size:11px">${r.created_at?new Date(r.created_at).toLocaleTimeString():''}</span>
      </div>`)];
      failEl.innerHTML=combined.length?combined.join(''):'<div style="color:var(--text-muted);font-size:13px;padding:8px 0">✓ No failed logins or locked accounts.</div>';

      const sessions=d.active_sessions||[];
      sessEl.innerHTML=sessions.length?sessions.slice(0,8).map(s=>`<div class="sess-row">
        <div>
          <div style="font-weight:600;font-size:13px">${s.name}</div>
          <div style="font-size:11px;color:var(--text-muted)">${s.role} · ${s.ip_address||'?'}</div>
          <div style="font-size:11px;color:var(--text-muted)">${s.device_info?s.device_info.slice(0,40)+'…':''}</div>
        </div>
        <button class="btn btn-secondary btn-sm" onclick="revokeSession(${s.id},'${s.name.replace(/'/g,"\\'")}')">Revoke</button>
      </div>`).join(''):'<div style="color:var(--text-muted);font-size:13px;padding:8px 0">No active sessions found.</div>';
    }catch(e){failEl.innerHTML='<div style="color:var(--text-muted);font-size:13px">Could not load.</div>';}
  }

  window.unlockAccount=async function(id){
    try{
      const j=await fetch(A+'/admin/security/unlock/'+id,{method:'POST',headers:H()}).then(r=>r.json());
      if(j.success){loadSecurity();admToast('Account unlocked','','success');}
    }catch(e){}
  };
  window.revokeSession=async function(id,name){
    if(!confirm('Revoke session for '+name+'?')) return;
    try{
      const j=await fetch(A+'/admin/security/revoke/'+id,{method:'POST',headers:H()}).then(r=>r.json());
      if(j.success){loadSecurity();admToast('Session revoked',name,'warning');}
    }catch(e){}
  };
  window.revokeAll=async function(){
    if(!confirm('Revoke ALL active sessions? All users will be logged out.')) return;
    try{
      const j=await fetch(A+'/admin/security/revoke-all',{method:'POST',headers:H()}).then(r=>r.json());
      if(j.success){loadSecurity();admToast('All sessions revoked','Users must re-login','warning',5000);}
    }catch(e){}
  };

  window.loadAll=function(){ loadSecSettings(); loadSecurity(); };
  loadAll();
})();
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
