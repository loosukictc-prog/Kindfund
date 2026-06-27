  </main><!-- /.adm-page -->
</div><!-- /.adm-main -->
</div><!-- /.adm-app -->

<div class="toast-container" id="adm-toasts"></div>

<script>
(function(){
  /* ── Auth guard ── */
  const API = '<?= $appUrl ?>/api/v1';
  const token = localStorage.getItem('kf_access_token');
  if (!token) { window.location.href = '<?= $appUrl ?>/login'; }
  try {
    const u = JSON.parse(localStorage.getItem('kf_user') || '{}');
    if (u.role && u.role !== 'super_admin') {
      const m = {director:'<?= $appUrl ?>/director/dashboard',home_manager:'<?= $appUrl ?>/manager/dashboard',finance_officer:'<?= $appUrl ?>/finance/dashboard'};
      if (m[u.role]) { window.location.href = m[u.role]; }
    }
    if (u.name) {
      const i = (u.name||'SA').split(' ').slice(0,2).map(w=>w[0]).join('').toUpperCase();
      document.getElementById('adm-av').textContent = i;
      document.getElementById('adm-uname').textContent = u.name;
    }
  } catch(e) {}

  /* ── Sidebar toggle ── */
  const sb = document.getElementById('adm-sb');
  const mn = document.getElementById('adm-main');
  document.getElementById('adm-toggle').addEventListener('click', function(){
    const isMob = window.innerWidth <= 768;
    if (isMob) { sb.classList.toggle('mob-open'); return; }
    sb.classList.toggle('collapsed');
    mn.classList.toggle('expanded');
  });

  /* ── Theme toggle ── */
  const themeBtn = document.getElementById('adm-theme');
  function applyTheme(t) {
    document.documentElement.setAttribute('data-theme', t);
    themeBtn.textContent = t === 'dark' ? '☀️' : '🌙';
    localStorage.setItem('adm_theme', t);
  }
  applyTheme(localStorage.getItem('adm_theme') || 'light');
  themeBtn.addEventListener('click', function(){
    applyTheme(document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
  });

  /* ── Logout ── */
  document.getElementById('adm-logout').addEventListener('click', function(){
    localStorage.clear();
    window.location.href = '<?= $appUrl ?>/login';
  });

  /* ── Toast helper (global) ── */
  window.admToast = function(title, msg, type, dur) {
    type = type||'info'; dur = dur||4000;
    const icons = {success:'✓',error:'✕',warning:'⚠',info:'ℹ'};
    const c = document.getElementById('adm-toasts');
    const t = document.createElement('div');
    t.className = 'toast '+type;
    t.innerHTML = `<div style="font-size:18px;line-height:1">${icons[type]||'ℹ'}</div><div class="toast-content"><div class="toast-title">${title}</div>${msg?`<div class="toast-msg">${msg}</div>`:''}</div><button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
    c.appendChild(t);
    setTimeout(()=>t.remove(), dur);
  };

  /* ── Auth headers helper (global) ── */
  window.admHeaders = function() {
    const h = {'Content-Type':'application/json'};
    const t = localStorage.getItem('kf_access_token');
    if (t) h['Authorization'] = 'Bearer '+t;
    return h;
  };
  window.admAPI = API;
})();
</script>
</body>
</html>
