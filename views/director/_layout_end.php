  </main>
</div><!-- /main -->
</div><!-- /app -->
<div class="toast-container" id="kf-toasts" style="position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:10px;max-width:340px"></div>
<script>
(function(){
  // User info (KF_USER set in _layout.php <head> bootstrap)
  var u = window.KF_USER || {};
  var name = u.name || 'Director';
  var ini  = name.split(' ').map(function(w){return w[0];}).join('').slice(0,2).toUpperCase();
  var av=document.getElementById('kf-av'), tbav=document.getElementById('kf-tb-av'), nm=document.getElementById('kf-name');
  if(av)  av.textContent  = ini;
  if(tbav)tbav.textContent = ini;
  if(nm)  nm.textContent  = name;

  // Sidebar toggle
  var sb=document.getElementById('kf-sidebar'), mn=document.getElementById('kf-main'), ov=document.getElementById('mob-overlay');
  var col = window.innerWidth < 1100;
  function apply(){
    if(window.innerWidth<=768){ sb.classList.remove('collapsed'); mn.classList.remove('expanded'); }
    else{ sb.classList.toggle('collapsed',col); mn.classList.toggle('expanded',col); }
  }
  apply();
  document.getElementById('kf-toggle').addEventListener('click',function(){
    if(window.innerWidth<=768){ sb.classList.toggle('mobile-open'); ov.classList.toggle('show'); }
    else{ col=!col; apply(); }
  });
  window.kfSidebarClose = function(){ sb.classList.remove('mobile-open'); ov.classList.remove('show'); };
  window.addEventListener('resize', apply);

  // User menu dropdown
  var userBtn = document.getElementById('kf-tb-av');
  var userMenu = document.getElementById('kf-user-menu');
  if (userBtn && userMenu) {
    userBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      userMenu.style.display = userMenu.style.display === 'none' ? 'block' : 'none';
    });
    document.addEventListener('click', function() {
      userMenu.style.display = 'none';
    });
  }

  // Logout handler
  var logoutBtn = document.getElementById('kf-logout-btn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function(e) {
      e.preventDefault();
      fetch(window.KF_API + '/auth/logout', {
        method: 'POST',
        headers: window.kfH()
      }).then(function(res) {
        return res.json();
      }).then(function(data) {
        localStorage.removeItem('kf_access_token');
        localStorage.removeItem('kf_refresh_token');
        localStorage.removeItem('kf_user');
        window.location.href = window.KF_BASE + '/login';
      }).catch(function(err) {
        console.error('Logout error:', err);
        localStorage.removeItem('kf_access_token');
        localStorage.removeItem('kf_refresh_token');
        localStorage.removeItem('kf_user');
        window.location.href = window.KF_BASE + '/login';
      });
    });
  }

</script>
