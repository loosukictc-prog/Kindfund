<?php $pageTitle = 'Settings'; $activeNav = 'settings'; require __DIR__ . '/_layout.php'; ?>

<div style="margin-bottom:24px">
  <div class="page-title">⚙️ Settings</div>
  <div class="page-subtitle">Account settings and director preferences.</div>
</div>

<div style="max-width:700px">

  <!-- Change password -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><div class="card-title">Change Password</div></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="form-group form-col-full"><label for="curPwd">Current Password</label><input type="password" id="curPwd" autocomplete="current-password" style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
        <div class="form-group"><label for="newPwd">New Password</label><input type="password" id="newPwd" autocomplete="new-password" style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"><div id="pwdStrength" style="height:4px;border-radius:2px;background:var(--border);margin-top:6px;overflow:hidden"><div id="pwdStrengthFill" style="height:100%;width:0;border-radius:2px;transition:width .3s,background .3s"></div></div></div>
        <div class="form-group"><label for="confPwd">Confirm New Password</label><input type="password" id="confPwd" autocomplete="new-password" style="padding:10px 14px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:14px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
      </div>
      <div id="pwdMsg" style="font-size:13px;margin-top:8px"></div>
    </div>
    <div class="card-footer" style="display:flex;justify-content:flex-end">
      <button class="btn btn-primary" id="changePwdBtn">Update Password</button>
    </div>
  </div>

  <!-- Profile info -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><div class="card-title">Profile Information</div></div>
    <div class="card-body" id="profileBody">
      <div class="loading-center"><div class="spinner"></div></div>
    </div>
  </div>

  <!-- Appearance -->
  <div class="card">
    <div class="card-header"><div class="card-title">Appearance</div></div>
    <div class="card-body">
      <div style="display:flex;align-items:center;justify-content:space-between">
        <div><div style="font-weight:600;font-size:14px">Dark Mode</div><div style="font-size:13px;color:var(--muted)">Switch between light and dark themes</div></div>
        <button id="themeSettingBtn" class="btn btn-secondary btn-sm"></button>
      </div>
    </div>
  </div>

</div>

<script>
(function(){
  var API=window.KF_API;

  // Load profile
  fetch(API+'/auth/me',{headers:window.kfH()}).then(function(r){return r.json();}).then(function(j){
    var u=j.data||j;
    document.getElementById('profileBody').innerHTML='<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">'
      +'<div><div style="font-size:12px;color:var(--muted);margin-bottom:4px">Name</div><div style="font-weight:600">'+u.name+'</div></div>'
      +'<div><div style="font-size:12px;color:var(--muted);margin-bottom:4px">Email</div><div style="font-weight:600">'+u.email+'</div></div>'
      +'<div><div style="font-size:12px;color:var(--muted);margin-bottom:4px">Role</div><div><span class="badge badge-info">'+u.role+'</span></div></div>'
      +'<div><div style="font-size:12px;color:var(--muted);margin-bottom:4px">Company</div><div style="font-weight:600">'+(u.company_name||'—')+'</div></div>'
      +'<div><div style="font-size:12px;color:var(--muted);margin-bottom:4px">Last Login</div><div>'+(u.last_login_at?new Date(u.last_login_at).toLocaleString('en-KE'):'—')+'</div></div>'
      +'</div>';
  }).catch(function(){document.getElementById('profileBody').innerHTML='<div class="text-muted text-sm">Failed to load profile.</div>';});

  // Password strength
  document.getElementById('newPwd').addEventListener('input',function(){
    var v=this.value,s=0;
    if(v.length>=8)s++;if(/[A-Z]/.test(v))s++;if(/[0-9]/.test(v))s++;if(/[^A-Za-z0-9]/.test(v))s++;
    var cols=['#DC2626','#D97706','#2563EB','#059669'];
    var fill=document.getElementById('pwdStrengthFill');
    fill.style.width=(s*25)+'%';fill.style.background=cols[s-1]||'#E2E8F0';
  });

  // Change password
  document.getElementById('changePwdBtn').addEventListener('click',async function(){
    var cur=document.getElementById('curPwd').value;
    var np=document.getElementById('newPwd').value;
    var cp=document.getElementById('confPwd').value;
    var msg=document.getElementById('pwdMsg');
    if(!cur||!np||!cp){msg.style.color='#DC2626';msg.textContent='All fields are required.';return;}
    if(np.length<8){msg.style.color='#DC2626';msg.textContent='Password must be at least 8 characters.';return;}
    if(np!==cp){msg.style.color='#DC2626';msg.textContent='Passwords do not match.';return;}
    var btn=this;btn.disabled=true;btn.textContent='Saving…';
    try{
      var res=await fetch(API+'/auth/change-password',{method:'POST',headers:window.kfH(),body:JSON.stringify({current_password:cur,new_password:np})});
      var j=await res.json();
      if(!res.ok)throw new Error(j.message||'Failed');
      msg.style.color='#059669';msg.textContent='Password changed successfully.';
      document.getElementById('curPwd').value='';document.getElementById('newPwd').value='';document.getElementById('confPwd').value='';
      kfToast('Password updated','success');
    }catch(e){msg.style.color='#DC2626';msg.textContent=e.message;}
    finally{btn.disabled=false;btn.textContent='Update Password';}
  });

  // Theme setting button
  var tb=document.getElementById('themeSettingBtn');
  function syncThemeBtn(){var dark=document.documentElement.getAttribute('data-theme')==='dark';tb.textContent=dark?'Switch to Light':'Switch to Dark';}
  syncThemeBtn();
  tb.addEventListener('click',function(){document.getElementById('kf-theme').click();setTimeout(syncThemeBtn,50);});
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
