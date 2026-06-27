<?php $pageTitle='Settings'; $activeNav='settings'; require __DIR__.'/_layout.php'; ?>
<div style="margin-bottom:20px"><div class="page-title">⚙️ Settings</div><div class="page-subtitle">Update your password and profile preferences.</div></div>
<div style="max-width:620px">
  
  <!-- Profile details -->
  <div class="card" style="margin-bottom:18px">
    <div class="card-header"><div class="card-title">Profile Info</div></div>
    <div class="card-body" id="profilePanel"><div class="loading-center"><div class="spinner"></div></div></div>
    <div class="card-footer" style="display:flex;justify-content:flex-end"><button class="btn btn-primary btn-sm" id="updateProfileBtn" disabled>Update Profile</button></div>
  </div>

  <!-- Change Password -->
  <div class="card">
    <div class="card-header"><div class="card-title">Change Password</div></div>
    <div class="card-body">
      <div style="display:flex;flex-direction:column;gap:12px">
        <div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:5px">Current Password</label><input type="password" id="s-cur" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
        <div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:5px">New Password</label><input type="password" id="s-new" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
        <div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:5px">Confirm Password</label><input type="password" id="s-conf" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>
      </div>
      <div id="s-msg" style="font-size:13px;margin-top:8px"></div>
    </div>
    <div class="card-footer" style="display:flex;justify-content:flex-end"><button class="btn btn-primary btn-sm" id="changePwd">Update Password</button></div>
  </div>

</div>
<script>
var currentUserData = null;

function loadProfile() {
  fetch(window.MG_API+'/auth/me', { headers: Object.assign(window.mgH(), {'Cache-Control': 'no-cache'}) }).then(function(r){return r.json();}).then(function(j){
    var u=j.data||j;
    currentUserData = u;
    
    document.getElementById('profilePanel').innerHTML='<div style="display:flex;flex-direction:column;gap:12px">'
      +'<div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:5px">Full Name *</label><input type="text" id="p-name" value="'+(u.name||'')+'" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>'
      +'<div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:5px">Email Address *</label><input type="email" id="p-email" value="'+(u.email||'')+'" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>'
      +'<div><label style="font-size:13px;font-weight:600;display:block;margin-bottom:5px">Phone Number</label><input type="text" id="p-phone" value="'+(u.phone||'')+'" style="padding:9px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:8px;font-size:13px;font-family:inherit;width:100%;background:var(--bg,#F0F4FA);color:var(--text)"></div>'
      +'<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:4px">'
        +'<div><div style="font-size:11px;color:var(--muted);margin-bottom:3px">Role</div><span class="badge badge-info">'+u.role+'</span></div>'
        +'<div><div style="font-size:11px;color:var(--muted);margin-bottom:3px">Last Login</div><div style="font-size:12px;font-weight:500;">'+(u.last_login_at?new Date(u.last_login_at).toLocaleString('en-KE'):'—')+'</div></div>'
      +'</div>'
      +'<div id="p-msg" style="font-size:13px;margin-top:8px"></div>'
      +'</div>';
      
    document.getElementById('updateProfileBtn').disabled = false;
  }).catch(function(){
    document.getElementById('profilePanel').innerHTML='<div class="text-muted text-sm">Failed to load profile.</div>';
  });
}

loadProfile();

document.getElementById('updateProfileBtn').addEventListener('click', async function(){
  var name = document.getElementById('p-name').value.trim();
  var email = document.getElementById('p-email').value.trim();
  var phone = document.getElementById('p-phone').value.trim();
  var msg = document.getElementById('p-msg');
  
  if(!name || !email){
    msg.style.color='#DC2626';
    msg.textContent='Name and Email are required.';
    return;
  }
  
  var btn=this;
  btn.disabled=true;
  btn.textContent='Saving…';
  
  try {
    var res=await fetch(window.MG_API+'/auth/profile',{
      method:'PUT',
      headers:window.mgH(),
      body:JSON.stringify({name:name, email:email, phone:phone})
    });
    var j=await res.json();
    if(!res.ok) throw new Error(j.message||'Failed');
    
    msg.style.color='#059669';
    msg.textContent='Profile updated successfully.';
    
    if(currentUserData) {
      currentUserData.name = name;
      currentUserData.email = email;
      currentUserData.phone = phone;
      localStorage.setItem('kf_user', JSON.stringify(currentUserData));
      
      // Update topbar/sidebar initials & name dynamically
      var ini = name.split(' ').map(function(w){return w[0];}).join('').slice(0,2).toUpperCase();
      var av = document.getElementById('mg-av'), tbav = document.getElementById('mg-tb-av'), nm = document.getElementById('mg-name');
      if(av) av.textContent = ini;
      if(tbav) tbav.textContent = ini;
      if(nm) nm.textContent = name;
    }
    
    window.mgToast('Profile updated successfully', 'success');
  } catch(e) {
    msg.style.color='#DC2626';
    msg.textContent=e.message;
  } finally {
    btn.disabled=false;
    btn.textContent='Update Profile';
  }
});

document.getElementById('changePwd').addEventListener('click',async function(){
  var cur=document.getElementById('s-cur').value,np=document.getElementById('s-new').value,cp=document.getElementById('s-conf').value;
  var msg=document.getElementById('s-msg');
  if(!cur||!np||!cp){msg.style.color='#DC2626';msg.textContent='All fields are required.';return;}
  if(np.length<8){msg.style.color='#DC2626';msg.textContent='Password must be at least 8 characters.';return;}
  if(np!==cp){msg.style.color='#DC2626';msg.textContent='Passwords do not match.';return;}
  var btn=this;btn.disabled=true;btn.textContent='Saving…';
  try{
    var res=await fetch(window.MG_API+'/auth/change-password',{method:'POST',headers:window.mgH(),body:JSON.stringify({current_password:cur,new_password:np})});
    var j=await res.json();if(!res.ok)throw new Error(j.message||'Failed');
    msg.style.color='#059669';msg.textContent='Password changed.';
    document.getElementById('s-cur').value='';document.getElementById('s-new').value='';document.getElementById('s-conf').value='';
    window.mgToast('Password updated','success');
  }catch(e){msg.style.color='#DC2626';msg.textContent=e.message;}
  finally{btn.disabled=false;btn.textContent='Update Password';}
});
</script>
<?php require __DIR__.'/_layout_end.php'; ?>
