  </main>
</div>
</div>
<div id="mg-toasts" style="position:fixed;bottom:22px;right:22px;z-index:9999;display:flex;flex-direction:column;gap:9px;max-width:330px"></div>
<script>
(function(){
  var BASE='<?= $appUrl ?>';
  var tk=localStorage.getItem('kf_access_token');
  if(!tk){window.location.href=BASE+'/login';return;}
  var u={};try{u=JSON.parse(localStorage.getItem('kf_user')||'{}');}catch(e){}
  if(u.role&&!['home_manager','super_admin'].includes(u.role)){
    var rm={director:'/director/dashboard',finance_officer:'/finance/dashboard',super_admin:'/admin/dashboard'};
    if(rm[u.role]){window.location.href=BASE+rm[u.role];}
  }
  var name=u.name||'Manager';
  var ini=name.split(' ').map(function(w){return w[0];}).join('').slice(0,2).toUpperCase();
  var av=document.getElementById('mg-av'),tbav=document.getElementById('mg-tb-av'),nm=document.getElementById('mg-name');
  if(av)av.textContent=ini;if(tbav)tbav.textContent=ini;if(nm)nm.textContent=name;
  var sb=document.getElementById('mg-sidebar'),mn=document.getElementById('mg-main'),ov=document.getElementById('mob-overlay');
  var col=window.innerWidth<1060;
  function apply(){if(window.innerWidth<=768){sb.classList.remove('collapsed');mn.classList.remove('expanded');}else{sb.classList.toggle('collapsed',col);mn.classList.toggle('expanded',col);}}
  apply();
  document.getElementById('mg-toggle').addEventListener('click',function(){if(window.innerWidth<=768){sb.classList.toggle('mobile-open');ov.classList.toggle('show');}else{col=!col;apply();}});
  window.mgSidebarClose=function(){sb.classList.remove('mobile-open');ov.classList.remove('show');};
  window.addEventListener('resize',apply);
  var dark=localStorage.getItem('kf_theme')==='dark';
  function applyTheme(){document.documentElement.setAttribute('data-theme',dark?'dark':'light');var s=document.getElementById('mg-sun'),m=document.getElementById('mg-moon');if(s)s.style.display=dark?'none':'';if(m)m.style.display=dark?'':'none';}
  applyTheme();
  var tt=document.getElementById('mg-theme');if(tt)tt.addEventListener('click',function(){dark=!dark;localStorage.setItem('kf_theme',dark?'dark':'light');applyTheme();});
  
  // User menu dropdown and logout
  var avBtn=document.getElementById('mg-tb-av'),menu=document.getElementById('mgUserMenu');
  if(avBtn&&menu){
    avBtn.addEventListener('click',function(e){
      e.stopPropagation();
      menu.style.display=menu.style.display==='none'?'block':'none';
    });
    document.addEventListener('click',function(){
      menu.style.display='none';
    });
  }
  var logoutBtn=document.getElementById('mgLogoutBtn');
  if(logoutBtn){
    logoutBtn.addEventListener('click',async function(e){
      e.preventDefault();
      try{
        var res=await fetch(BASE+'/api/v1/auth/logout',{method:'POST',headers:mgH()});
        var data=await res.json();
      }catch(err){console.error('Logout error:',err);}
      localStorage.removeItem('kf_access_token');
      localStorage.removeItem('kf_refresh_token');
      localStorage.removeItem('kf_user');
      window.location.href=BASE+'/login';
    });
  }
  
  window.mgToast=function(msg,type){
    var c=document.getElementById('mg-toasts'),el=document.createElement('div');
    el.style.cssText='background:var(--card,#fff);border:1px solid var(--border,#E2E8F0);border-radius:10px;padding:13px 16px;box-shadow:0 8px 24px rgba(0,0,0,.1);display:flex;align-items:center;gap:9px;font-size:13px;border-left:4px solid '+(type==='success'?'#059669':type==='error'?'#DC2626':'#0284C7');
    el.innerHTML='<span>'+({'success':'✅','error':'❌','warning':'⚠️'}[type]||'ℹ️')+'</span><span style="flex:1">'+msg+'</span><button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-size:15px;color:var(--muted,#64748B)">×</button>';
    c.appendChild(el);setTimeout(function(){el.remove();},5000);
  };
  window.mgH=function(json){var h={};if(json!==false)h['Content-Type']='application/json';if(tk)h['Authorization']='Bearer '+tk;return h;};
  window.MG_API=BASE+'/api/v1';
  window.MG_BASE=BASE;
})();
</script>
