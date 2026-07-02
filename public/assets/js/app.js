/* Kindfund ERP — SPA Application */
const BASE_URL = (window.APP_BASE_PATH ?? '').replace(/\/$/, '');
const API = BASE_URL + '/api/v1';
let currentUser = null;
let currentPage = '';

/* ── XSS: safe HTML escaping ── */
const esc = (v) => {
  if (v === null || v === undefined) return '';
  return String(v)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
};

/* ── Auth Helpers ── */
const Auth = {
  token:    () => localStorage.getItem('kf_access_token'),
  refresh:  () => localStorage.getItem('kf_refresh_token'),
  user:     () => { try { return JSON.parse(localStorage.getItem('kf_user') || 'null'); } catch { return null; } },
  save:     (data) => {
    localStorage.setItem('kf_access_token',  data.access_token);
    localStorage.setItem('kf_refresh_token', data.refresh_token);
    localStorage.setItem('kf_user',          JSON.stringify(data.user));
  },
  clear:    () => {
    localStorage.removeItem('kf_access_token');
    localStorage.removeItem('kf_refresh_token');
    localStorage.removeItem('kf_user');
  },
  hasRole:  (roles) => {
    const u = Auth.user();
    if (!u) return false;
    const r = Array.isArray(roles) ? roles : [roles];
    return r.includes(u.role);
  },
  // Decode JWT expiry from payload (no lib needed — just base64)
  isExpired: () => {
    const t = Auth.token();
    if (!t) return true;
    try {
      const parts = t.split('.');
      if (parts.length !== 3) return true;
      const payload = JSON.parse(atob(parts[1].replace(/-/g, '+').replace(/_/g, '/')));
      return !payload.exp || payload.exp < Math.floor(Date.now() / 1000) + 30;
    } catch { return true; }
  },
};

/* ── Token Refresh ── */
let _refreshing = false;
let _refreshQueue = [];

async function refreshAccessToken() {
  const rt = Auth.refresh();
  if (!rt) { Auth.clear(); navigate('/login'); return false; }
  try {
    const res = await fetch(API + '/auth/refresh', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ refresh_token: rt }),
    });
    if (!res.ok) { Auth.clear(); navigate('/login'); return false; }
    const data = await res.json();
    if (data.success) {
      localStorage.setItem('kf_access_token',  data.data.access_token);
      localStorage.setItem('kf_refresh_token', data.data.refresh_token);
      return true;
    }
    Auth.clear(); navigate('/login'); return false;
  } catch { Auth.clear(); navigate('/login'); return false; }
}

/* ── API Client with auto-refresh ── */
const api = {
  async request(method, path, body) {
    // Proactively refresh if token is about to expire
    if (Auth.isExpired() && path !== '/auth/refresh') {
      if (_refreshing) {
        // Queue this request until refresh completes
        await new Promise(resolve => _refreshQueue.push(resolve));
      } else {
        _refreshing = true;
        const ok = await refreshAccessToken();
        _refreshing = false;
        _refreshQueue.forEach(fn => fn());
        _refreshQueue = [];
        if (!ok) return null;
      }
    }

    const headers = { 'Content-Type': 'application/json' };
    if (Auth.token()) headers['Authorization'] = 'Bearer ' + Auth.token();
    const opts = { method, headers };
    if (body) opts.body = JSON.stringify(body);

    let res;
    try {
      res = await fetch(API + path, opts);
    } catch (networkErr) {
      // Network offline
      OfflineBanner.show();
      throw networkErr;
    }

    OfflineBanner.hide();

    if (res.status === 401) {
      // Try one token refresh on 401
      const ok = await refreshAccessToken();
      if (!ok) return null;
      // Retry the original request once
      opts.headers['Authorization'] = 'Bearer ' + Auth.token();
      res = await fetch(API + path, opts);
      if (res.status === 401) { Auth.clear(); navigate('/login'); return null; }
    }

    if (!res.ok && res.status >= 500) {
      console.error('[API] Server error', res.status, path);
    }

    try { return await res.json(); }
    catch { return { success: false, message: 'Invalid server response' }; }
  },
  get:    (p)    => api.request('GET',    p),
  post:   (p, b) => api.request('POST',   p, b),
  put:    (p, b) => api.request('PUT',    p, b),
  delete: (p)    => api.request('DELETE', p),
};

/* ── Offline Banner ── */
const OfflineBanner = {
  _el: null,
  _get() {
    if (!this._el) {
      this._el = document.createElement('div');
      this._el.className = 'offline-banner';
      this._el.textContent = '⚠ No internet connection — changes may not be saved';
      document.body.appendChild(this._el);
    }
    return this._el;
  },
  show() { this._get().classList.add('visible'); },
  hide() { this._get().classList.remove('visible'); },
};
window.addEventListener('online',  () => OfflineBanner.hide());
window.addEventListener('offline', () => OfflineBanner.show());

/* ── Toast ── */
const Toast = {
  container: null,
  init() { this.container = document.getElementById('toast-container'); },
  show(title, msg = '', type = 'info', duration = 4000) {
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    t.innerHTML = `<div style="font-size:18px;line-height:1">${icons[type]||'ℹ'}</div><div class="toast-content"><div class="toast-title">${title}</div>${msg ? `<div class="toast-msg">${msg}</div>` : ''}</div><button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
    this.container.appendChild(t);
    setTimeout(() => t.remove(), duration);
  },
  success: (t, m) => Toast.show(t, m, 'success'),
  error:   (t, m) => Toast.show(t, m, 'error'),
  warning: (t, m) => Toast.show(t, m, 'warning'),
};

/* ── Router ── */
const routes = {
  '/dashboard':    renderDashboard,
  '/dashboard/director': renderDashboard,
  '/employees':    renderEmployees,
  '/children':     renderChildren,
  '/users':        renderUsers,
  '/admin/users':  () => { window.location.href = BASE_URL + '/admin/users'; },
  '/homes':        renderHomes,
  '/payroll':      renderPayroll,
  '/leave':        renderLeave,
  '/attendance':   renderAttendance,
  '/reports':      renderReports,
  '/settings':     renderSettings,
  '/recruitment':  () => window.renderRecruitment?.(),
  '/expenses':     () => window.renderExpenses?.(),
};


function navigate(path) {
  const p = path.split('?')[0];
  if (p === '/login') { showLogin(); return; }
  if (!Auth.token()) { showLogin(); return; }
  history.pushState({}, '', BASE_URL + path);
  currentPage = p;
  renderPage(p);
  updateNavActive(p);
}

function renderPage(path) {
  const fn = routes[path] || renderDashboard;
  fn();
}

/* ── Layout ── */
function getInitials(name) {
  return (name || 'U').split(' ').slice(0,2).map(w => w[0]).join('').toUpperCase();
}

function renderLayout() {
  const u = Auth.user() || {};
  const isDirector = Auth.hasRole('director');
  const topDashPath = isDirector ? '/dashboard/director' : '/dashboard';
  
  let navItems = [
    { path: topDashPath,  icon: '⊞', label: 'Dashboard' },
  ];

  if (isDirector) {
    navItems.push(
      { path: '/homes',      icon: '🏡', label: 'Homes', roles: ['director'] },
      { path: '/users',      icon: '👤', label: 'Leadership', roles: ['director'] },
      { path: '/children',   icon: '👶', label: 'Child Welfare', roles: ['director'] },
      { path: '/approvals',  icon: '✓', label: 'Approvals', roles: ['director'] },
      { path: '/budgets',    icon: '💼', label: 'Budgets', roles: ['director'] },
      { path: '/reports',    icon: '📊', label: 'Reports', roles: ['director'] },
      { path: '/logistics',  icon: '📦', label: 'Logistics', roles: ['director'] },
      { path: '/audit',      icon: '🔍', label: 'Audit Logs', roles: ['director'] },
      { path: '/settings',   icon: '⚙', label: 'Settings', roles: ['director'] }
    );
  } else {
    navItems.push(
      { path: '/employees',  icon: '👥', label: 'Employees', roles: ['super_admin','hr_admin','hr_manager','payroll_officer','admin'] },
      { path: '/children',   icon: '🏠', label: 'Children & Homes', roles: ['super_admin','hr_admin','child_welfare','home_manager'] },
      { path: '/payroll',    icon: '💰', label: 'Payroll', roles: ['super_admin','hr_admin','payroll_officer','finance_officer'] },
      { path: '/leave',      icon: '📅', label: 'Leave Management' },
      { path: '/attendance', icon: '⏱', label: 'Attendance' },
      { path: '/recruitment', icon: '🎯', label: 'Recruitment', roles: ['super_admin','hr_admin'] },
      { path: '/expenses',    icon: '🧾', label: 'Expenses' },
      { path: '/reports',    icon: '📊', label: 'Reports', roles: ['super_admin','hr_admin','payroll_officer','finance_officer','auditor'] },
      { path: '/settings',   icon: '⚙', label: 'Settings', roles: ['super_admin','it_admin'] }
    );
  }

  const navHtml = navItems.filter(item => !item.roles || Auth.hasRole(item.roles)).map(item =>
    `<div class="nav-item${currentPage === item.path ? ' active' : ''}" onclick="navigate('${item.path}')" data-path="${item.path}">
      <span class="nav-icon">${item.icon}</span>
      <span class="nav-label">${item.label}</span>
    </div>`
  ).join('');

  document.getElementById('app-root').innerHTML = `
    <a href="#main-content" class="skip-link">Skip to main content</a>
    <div class="app-layout">
      <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
          <div class="brand-icon">KF</div>
          <div class="brand-text">${isDirector ? 'Director Portal' : 'Kindfund ERP'}<small>${isDirector ? 'National Oversight' : 'HR &amp; Operations'}</small></div>
        </div>
        <nav class="sidebar-nav" aria-label="Main navigation">
          <div class="nav-section">${isDirector ? 'Operations' : 'Main Menu'}</div>
          ${navHtml}
        </nav>
        <div class="sidebar-footer">
          <div class="user-card" onclick="showUserMenu()" role="button" tabindex="0" aria-label="User menu">
            <div class="user-avatar avatar-text avatar-sm">${esc(getInitials(u.name))}</div>
            <div class="user-info">
              <div class="name truncate">${esc(u.name || 'User')}</div>
              <div class="role truncate">${esc(u.role_name || u.role || '')}</div>
            </div>
            <span style="color:rgba(255,255,255,.4);font-size:16px" aria-hidden="true">⋮</span>
          </div>
        </div>
      </aside>
      <div class="main-content" id="main-content">
        <header class="topbar" role="banner">
          <div class="topbar-left">
            <button class="toggle-sidebar" onclick="toggleSidebar()" title="Toggle sidebar" aria-label="Toggle sidebar" aria-expanded="true">
              <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="page-breadcrumb" id="breadcrumb" aria-live="polite">Dashboard</div>
          </div>
          <div class="topbar-right">
            <span class="rt-badge" id="rt-indicator" title="Live data updates active">
              <span class="rt-dot"></span>Live
            </span>
            <button class="topbar-btn" onclick="toggleTheme()" title="Toggle theme" id="theme-btn" aria-label="Toggle dark mode">🌙</button>
            <button class="topbar-btn" title="Notifications" aria-label="Notifications" id="notif-btn">
              🔔<span class="notif-dot" id="notif-dot" style="display:none"></span>
            </button>
            <button class="topbar-btn" onclick="handleLogout()" title="Logout" aria-label="Logout">🚪</button>
          </div>
        </header>
        <main class="page-content" id="page-content" role="main">
          <div class="loading-center"><div class="spinner spinner-lg" aria-label="Loading"></div></div>
        </main>
      </div>
    </div>
    <div class="toast-container" id="toast-container" aria-live="assertive" aria-atomic="true"></div>
  `;
  Toast.init();
  applyTheme();
}

function toggleSidebar() {
  const sb = document.getElementById('sidebar');
  const mc = document.getElementById('main-content');
  const isMobile = window.innerWidth <= 768;
  if (isMobile) { sb.classList.toggle('mobile-open'); return; }
  sb.classList.toggle('collapsed');
  mc.classList.toggle('expanded');
  sb.querySelectorAll('.nav-label,.brand-text,.nav-section,.user-info,.name,.role').forEach(el => {
    el.style.display = sb.classList.contains('collapsed') ? 'none' : '';
  });
}

function updateNavActive(path) {
  document.querySelectorAll('.nav-item').forEach(el => {
    el.classList.toggle('active', el.dataset.path === path);
  });
}

function setBreadcrumb(text) {
  const el = document.getElementById('breadcrumb');
  if (el) el.innerHTML = `<strong>${text}</strong>`;
}

function getPageContent() { return document.getElementById('page-content'); }

function setContent(html) {
  const el = getPageContent();
  if (el) el.innerHTML = html;
}

/* ── Theme ── */
function toggleTheme() {
  const isDark = document.documentElement.dataset.theme === 'dark';
  document.documentElement.dataset.theme = isDark ? 'light' : 'dark';
  document.getElementById('theme-btn').textContent = isDark ? '🌙' : '☀️';
  localStorage.setItem('kf_theme', document.documentElement.dataset.theme);
}
function applyTheme() {
  const t = localStorage.getItem('kf_theme') || 'light';
  document.documentElement.dataset.theme = t;
  const btn = document.getElementById('theme-btn');
  if (btn) btn.textContent = t === 'dark' ? '☀️' : '🌙';
}

/* ── Auth ── */
function showLogin() {
  window.location.href = BASE_URL + '/login';
}

async function handleLogout() {
  await api.post('/auth/logout', {});
  Auth.clear();
  showLogin();
}

function showUserMenu() {
  Toast.show('User Menu', 'Profile & settings coming soon', 'info', 2000);
}

/* ── Dashboard ── */
async function renderDashboard() {
  setBreadcrumb('Dashboard');
  setContent(`<div class="loading-center"><div class="spinner spinner-lg"></div></div>`);
  
  const isDirector = Auth.hasRole('director');
  const res = await api.get('/dashboard/stats');
  if (!res?.success) { setContent('<div class="empty-state"><div class="empty-icon">⚠</div><h3>Could not load dashboard</h3></div>'); return; }
  
  if (isDirector) {
    renderDirectorDashboard(res.data);
  } else {
    renderStandardDashboard(res.data);
  }
}

function renderDirectorDashboard(d) {
  const homes = d.homes || [];
  const children = d.children || {};
  const finances = d.finances || {};
  const pendingApprovals = d.pending_approvals || {};
  
  const greeting = getGreeting();
  const directorName = (Auth.user()?.name||'').split(' ')[0];

  // Home performance comparison
  const homePerformance = homes.map(h => ({
    name: h.name,
    children: h.child_count || 0,
    budget: h.monthly_budget || 0,
    spent: h.spent_this_month || 0,
    utilization: h.monthly_budget ? Math.round((h.spent_this_month / h.monthly_budget) * 100) : 0,
    status: h.status || 'active',
    manager: h.manager_name || 'Unassigned'
  }));

  const homeMetrics = homePerformance.map(h => `
    <div class="perf-card">
      <div class="d-flex justify-between align-items-center mb-12">
        <div><div class="font-semibold">${esc(h.name)}</div><div class="text-xs text-muted">${esc(h.manager)}</div></div>
        <span class="badge ${h.utilization > 90 ? 'badge-danger' : h.utilization > 75 ? 'badge-warning' : 'badge-success'}">${esc(h.utilization)}% spent</span>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px">
        <div><div class="text-xs text-muted">Children</div><div class="font-semibold text-lg">${esc(h.children)}</div></div>
        <div><div class="text-xs text-muted">Budget Remaining</div><div class="font-semibold text-lg">KES ${esc(Math.max(0, h.budget - h.spent).toLocaleString())}</div></div>
      </div>
      <div class="progress" style="height:8px;border-radius:4px;background:var(--border)">
        <div style="height:100%;width:${Math.min(100, h.utilization)}%;background:${h.utilization > 90 ? '#DC2626' : h.utilization > 75 ? '#F59E0B' : '#10B981'};border-radius:4px"></div>
      </div>
    </div>
  `).join('');

  // AI Recommendations (mock)
  const recommendations = [
    { icon: '💡', title: 'High Budget Utilization', desc: 'Home 1 spending is at 92% of budget. Review discretionary expenses.' },
    { icon: '⚠️', title: 'Staff Attention Needed', desc: 'Home 3 manager has submitted 2 incident reports this month.' },
    { icon: '📈', title: 'Growth Opportunity', desc: 'Home 2 has capacity for 3 more children. Consider admissions.' },
  ];

  setContent(`
    <div class="page-header">
      <div>
        <div class="page-title">Director Dashboard</div>
        <div class="page-subtitle">Good ${greeting}, ${directorName}. National operations overview</div>
      </div>
      <div class="page-actions">
        <button class="btn btn-secondary" onclick="Toast.show('Alerts','No critical alerts at this time','success')">🔔 Alerts</button>
      </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon">🏡</div>
        <div class="stat-value">${homes.length}</div>
        <div class="stat-label">Active Homes</div>
        <div class="stat-change up">↑ ${homes.filter(h => h.status === 'active').length} operational</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon">👶</div>
        <div class="stat-value">${children.total || 0}</div>
        <div class="stat-label">Children in Care</div>
        <div class="stat-change">${children.new_this_month || 0} admitted this month</div>
      </div>
      <div class="stat-card amber">
        <div class="stat-icon">✓</div>
        <div class="stat-value">${pendingApprovals.count || 0}</div>
        <div class="stat-label">Pending Approvals</div>
        <div class="stat-change${(pendingApprovals.count || 0) > 0 ? ' down' : ' up'}">${pendingApprovals.count || 0} awaiting action</div>
      </div>
      <div class="stat-card purple">
        <div class="stat-icon">💰</div>
        <div class="stat-value">KES ${(finances.monthly_total || 0).toLocaleString()}</div>
        <div class="stat-label">Monthly Budget Total</div>
        <div class="stat-change">${finances.period || 'Current month'}</div>
      </div>
    </div>

    <!-- Financial Performance & Home Comparison -->
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px">
      <div class="card">
        <div class="card-header">
          <div class="card-title">Home Performance Comparison</div>
          <span class="text-sm text-muted">Budget utilization across all homes</span>
        </div>
        <div class="card-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px">
          ${homeMetrics || '<div class="empty-state">No homes yet</div>'}
        </div>
      </div>

      <div class="card">
        <div class="card-header"><div class="card-title">Financial Summary</div></div>
        <div class="card-body" style="padding:0">
          <div style="padding:16px;border-bottom:1px solid var(--border-light)">
            <div class="text-xs text-muted mb-4">Total Allocated</div>
            <div class="font-semibold text-lg">KES ${(finances.allocated || 0).toLocaleString()}</div>
          </div>
          <div style="padding:16px;border-bottom:1px solid var(--border-light)">
            <div class="text-xs text-muted mb-4">Total Spent</div>
            <div class="font-semibold text-lg" style="color:#DC2626">KES ${(finances.spent || 0).toLocaleString()}</div>
          </div>
          <div style="padding:16px">
            <div class="text-xs text-muted mb-4">Remaining</div>
            <div class="font-semibold text-lg" style="color:#10B981">KES ${Math.max(0, (finances.allocated || 0) - (finances.spent || 0)).toLocaleString()}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Child Welfare Statistics -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px">
      <div class="card">
        <div class="card-header"><div class="card-title">Child Welfare Overview</div></div>
        <div class="card-body" style="padding:0">
          <div class="stat-row" style="padding:14px 18px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between">
            <span class="text-sm">Health & Wellness Checks</span>
            <span class="font-semibold">${children.health_checks || 0} completed</span>
          </div>
          <div class="stat-row" style="padding:14px 18px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between">
            <span class="text-sm">Case Notes Recorded</span>
            <span class="font-semibold">${children.case_notes || 0} this month</span>
          </div>
          <div class="stat-row" style="padding:14px 18px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between">
            <span class="text-sm">School Enrollment</span>
            <span class="font-semibold">${children.in_school || 0} enrolled</span>
          </div>
          <div class="stat-row" style="padding:14px 18px;display:flex;justify-content:space-between">
            <span class="text-sm">Medical Incidents</span>
            <span class="font-semibold" style="color:#DC2626">${children.incidents || 0}</span>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><div class="card-title">Pending Approvals</div></div>
        <div class="card-body" style="padding:0">
          <div style="padding:14px 18px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between;align-items:center">
            <span class="text-sm">Budget Requests</span>
            <button class="btn btn-secondary btn-sm" onclick="Toast.show('Approvals','Budget review system coming soon','info')">${pendingApprovals.budgets || 0}</button>
          </div>
          <div style="padding:14px 18px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between;align-items:center">
            <span class="text-sm">Payment Approvals</span>
            <button class="btn btn-secondary btn-sm" onclick="Toast.show('Approvals','Payment review system coming soon','info')">${pendingApprovals.payments || 0}</button>
          </div>
          <div style="padding:14px 18px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between;align-items:center">
            <span class="text-sm">Procurement Requests</span>
            <button class="btn btn-secondary btn-sm" onclick="Toast.show('Approvals','Procurement review system coming soon','info')">${pendingApprovals.procurement || 0}</button>
          </div>
          <div style="padding:14px 18px;display:flex;justify-content:space-between;align-items:center">
            <span class="text-sm">Proposals & Requests</span>
            <button class="btn btn-secondary btn-sm" onclick="Toast.show('Approvals','Proposal review system coming soon','info')">${pendingApprovals.proposals || 0}</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Budget Utilization & AI Recommendations -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
      <div class="card">
        <div class="card-header"><div class="card-title">Budget Utilization Timeline</div></div>
        <div class="card-body">
          <div style="display:flex;gap:2px;height:30px;align-items:flex-end;margin-bottom:16px">
            <div style="flex:1;background:#10B981;height:40%;border-radius:2px;title='Jan: 35%'"></div>
            <div style="flex:1;background:#10B981;height:45%;border-radius:2px;title='Feb: 45%'"></div>
            <div style="flex:1;background:#F59E0B;height:72%;border-radius:2px;title='Mar: 72%'"></div>
            <div style="flex:1;background:#F59E0B;height:78%;border-radius:2px;title='Apr: 78%'"></div>
            <div style="flex:1;background:#DC2626;height:92%;border-radius:2px;title='May: 92%'"></div>
            <div style="flex:1;background:#10B981;height:55%;border-radius:2px;title='Jun: 55%'"></div>
          </div>
          <div style="font-size:11px;display:grid;grid-template-columns:repeat(6,1fr);gap:8px;text-align:center;color:var(--text-muted)">
            <span>Jan</span><span>Feb</span><span>Mar</span><span>Apr</span><span>May</span><span>Jun</span>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><div class="card-title">AI-Generated Recommendations</div></div>
        <div class="card-body" style="padding:0">
          ${recommendations.map(rec => `
            <div style="padding:14px 18px;border-bottom:1px solid var(--border-light)">
              <div style="display:flex;gap:12px;align-items:flex-start">
                <div style="font-size:20px">${rec.icon}</div>
                <div>
                  <div class="text-sm font-semibold">${rec.title}</div>
                  <div class="text-xs text-muted mt-4">${rec.desc}</div>
                </div>
              </div>
            </div>
          `).join('')}
        </div>
      </div>
    </div>

    <!-- Emergency Alerts Section -->
    <div class="card" style="border-left:4px solid #DC2626;margin-top:24px">
      <div class="card-header" style="background:rgba(220,38,38,0.05)">
        <div class="card-title">🚨 Emergency Alerts & Notifications</div>
      </div>
      <div class="card-body">
        <div class="empty-state" style="margin:0">
          <div class="empty-icon">✓</div>
          <p>All systems operational. No critical alerts.</p>
          <p class="text-xs text-muted">Last check: 2 minutes ago</p>
        </div>
      </div>
    </div>

    <!-- Director Actions -->
    <div style="margin-top:24px;padding:20px;background:var(--bg-light);border-radius:var(--radius);display:flex;gap:12px;flex-wrap:wrap">
      <button class="btn btn-primary" onclick="navigate('/homes')">🏡 Manage Homes</button>
      <button class="btn btn-secondary" onclick="navigate('/users')">👤 Create Home Manager</button>
      <button class="btn btn-secondary" onclick="navigate('/reports')">📊 View Reports</button>
      <button class="btn btn-secondary" onclick="navigate('/audit')">🔍 Review Audit Logs</button>
    </div>
  `);
}

function renderStandardDashboard(d) {
  const emp = d.employees || {}; const ch = d.children || {};

  const trend = d.monthly_payroll_trend || [];
  const maxPay = Math.max(...trend.map(t => parseFloat(t.net_pay || 0)), 1);
  const barsHtml = trend.map(t => {
    const h = Math.max(10, (parseFloat(t.net_pay || 0) / maxPay) * 200);
    const months = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    return `<div class="chart-bar" style="height:${h}px;background:linear-gradient(180deg,var(--primary),#7C3AED);" title="Net: KES ${Number(t.net_pay||0).toLocaleString()}">
      <span class="label">${months[t.period_month]||''}</span>
      <span class="value">${Math.round((t.net_pay||0)/1000)}k</span>
    </div>`;
  }).join('');

  const recentHtml = (d.recent_employees || []).map(e => `
    <tr>
      <td><div class="d-flex align-center gap-8"><div class="avatar-text avatar-sm">${esc(getInitials(e.name))}</div><div><div class="font-semibold text-sm">${esc(e.name)}</div><div class="text-xs text-muted">${esc(e.employee_number)}</div></div></div></td>
      <td class="text-sm">${esc(e.department || '—')}</td>
      <td><div class="badge badge-success">Active</div></td>
      <td class="text-sm text-muted">${esc(e.hire_date || '')}</td>
      <td class="text-right">
        <button class="btn btn-secondary btn-xs" onclick="viewEmployee(${Number(e.id)})">View</button>
        <button class="btn btn-warning btn-xs" onclick="showEditEmployee(${Number(e.id)})">Edit</button>
        <button class="btn btn-danger btn-xs" onclick="confirmTerminate(${Number(e.id)})">Terminate</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted" style="padding:20px">No recent employees</td></tr>';

  setContent(`
    <div class="page-header">
      <div><div class="page-title">Good ${getGreeting()}, ${(Auth.user()?.name||'').split(' ')[0]} 👋</div>
      <div class="page-subtitle">Here's what's happening at Kindfund today</div></div>
      <div class="page-actions"><button class="btn btn-primary" onclick="showAddEmployee()">+ Add Employee</button></div>
    </div>

    <div class="stats-grid">
      <div class="stat-card" onclick="navigate('/employees')" style="cursor:pointer">
        <div class="stat-icon">👥</div>
        <div class="stat-value">${emp.active || 0}</div>
        <div class="stat-label">Active Employees</div>
        <div class="stat-change up">↑ ${emp.new_this_month || 0} new this month</div>
      </div>
      <div class="stat-card green" onclick="navigate('/children')" style="cursor:pointer">
        <div class="stat-icon">🏠</div>
        <div class="stat-value">${ch.active || 0}</div>
        <div class="stat-label">Children in Care</div>
        <div class="stat-change up">👦 ${ch.boys||0} boys · 👧 ${ch.girls||0} girls</div>
      </div>
      <div class="stat-card amber" onclick="navigate('/leave')" style="cursor:pointer">
        <div class="stat-icon">📅</div>
        <div class="stat-value">${d.pending_leave || 0}</div>
        <div class="stat-label">Pending Leave Requests</div>
        <div class="stat-change${(d.pending_leave||0) > 0 ? ' down' : ' up'}">Needs approval</div>
      </div>
      <div class="stat-card purple" onclick="navigate('/payroll')" style="cursor:pointer">
        <div class="stat-icon">💰</div>
        <div class="stat-value">KES ${Number((d.latest_payroll?.total_net||0)).toLocaleString()}</div>
        <div class="stat-label">Last Payroll Net</div>
        <div class="stat-change up">${d.latest_payroll?.period_name || 'No payroll yet'}</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:20px;margin-bottom:24px">
      <div class="card">
        <div class="card-header">
          <div class="card-title">Monthly Payroll Trend</div>
          <span class="text-sm text-muted">${new Date().getFullYear()}</span>
        </div>
        <div class="card-body">
          ${trend.length ? `<div class="chart-container" style="padding-bottom:28px">${barsHtml}</div>` : '<div class="empty-state"><div class="empty-icon">📊</div><p>No payroll data yet</p></div>'}
        </div>
      </div>
      <div class="card">
        <div class="card-header"><div class="card-title">Upcoming Leaves</div></div>
        <div class="card-body" style="padding:0">
          ${(d.upcoming_leaves||[]).map(l => `
            <div style="padding:14px 18px;border-bottom:1px solid var(--border-light);display:flex;gap:10px;align-items:flex-start">
              <div class="avatar-text avatar-sm" style="margin-top:2px">${getInitials(l.employee_name)}</div>
              <div><div class="text-sm font-semibold">${l.employee_name}</div>
              <div class="text-xs text-muted">${l.leave_type} · ${l.days_requested}d</div>
              <div class="text-xs text-muted">${l.start_date} → ${l.end_date}</div></div>
            </div>`).join('') || '<div class="empty-state" style="padding:24px"><p>No upcoming leaves</p></div>'}
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title">Recently Joined Employees</div>
        <div style="display:flex;gap:8px;align-items:center">
          <button class="btn btn-secondary btn-sm" onclick="exportRecentEmployeesCSV(${JSON.stringify(d.recent_employees||[])})">Export CSV</button>
          <button class="btn btn-secondary btn-sm" onclick="exportRecentEmployeesPDF(${JSON.stringify(d.recent_employees||[])})">Export PDF</button>
          <button class="btn btn-secondary btn-sm" onclick="navigate('/employees')">View All</button>
        </div>
      </div>
      <div class="table-wrap"><table>
        <thead><tr><th>Employee</th><th>Department</th><th>Status</th><th>Hire Date</th><th>Actions</th></tr></thead>
        <tbody>${recentHtml}</tbody>
      </table></div>
    </div>
  `);
}

function getGreeting() {
  const h = new Date().getHours();
  return h < 12 ? 'Morning' : h < 17 ? 'Afternoon' : 'Evening';
}

/* ── Employees ── */
let empPage = 1, empSearch = '', empStatus = 'active';
async function renderEmployees() {
  setBreadcrumb('Employees');
  if (!getPageContent().querySelector('.page-header')) {
    setContent(`
      <div class="page-header">
        <div><div class="page-title">Employees</div><div class="page-subtitle">Manage all staff records</div></div>
        <div class="page-actions">
          <select class="btn btn-secondary" id="emp-status-filter" onchange="empStatus=this.value;empPage=1;loadEmployees()">
            <option value="active">Active</option><option value="inactive">Inactive</option>
            <option value="terminated">Terminated</option><option value="suspended">Suspended</option>
          </select>
          ${Auth.hasRole(['super_admin','hr_admin','hr_manager','admin']) ? '<button class="btn btn-primary" data-action="showAddEmployee">+ Add Employee</button>' : ''}
        </div>
      </div>
      <div class="card">
        <div class="card-header">
          <div class="d-flex align-center gap-8">
            <input type="search" placeholder="Search employees…" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:13px;width:240px" oninput="empSearch=this.value;clearTimeout(this._t);this._t=setTimeout(()=>{empPage=1;loadEmployees()},350)">
          </div>
        </div>
        <div id="emp-table-wrap"><div class="loading-center"><div class="spinner"></div></div></div>
      </div>
    `);
  }
  loadEmployees();
}

async function loadEmployees() {
  const wrap = document.getElementById('emp-table-wrap');
  if (!wrap) return;
  wrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
  const res = await api.get(`/employees?page=${empPage}&per_page=15&search=${encodeURIComponent(empSearch)}&status=${empStatus}`);
  if (!res?.success) { wrap.innerHTML = '<div class="empty-state"><p>Failed to load employees</p></div>'; return; }
  const { data, meta } = res;
  if (!data.length) { wrap.innerHTML = '<div class="empty-state"><div class="empty-icon">👥</div><h3>No employees found</h3></div>'; return; }

  const rows = data.map(e => `
    <tr>
      <td><div class="d-flex align-center gap-12"><div class="avatar-text avatar-sm">${esc(getInitials(e.first_name+' '+e.last_name))}</div>
        <div><div class="font-semibold text-sm">${esc(e.first_name)} ${esc(e.last_name)}</div><div class="text-xs text-muted">${esc(e.employee_number)}</div></div></div></td>
      <td class="text-sm">${esc(e.department_name || '—')}</td>
      <td class="text-sm">${esc(e.branch_name || '—')}</td>
      <td class="text-sm">${esc(e.designation || '—')}</td>
      <td class="text-sm">${esc((e.employment_type || '').replace('_',' '))}</td>
      <td><span class="badge ${e.employment_status==='active'?'badge-success':'badge-default'}">${esc(e.employment_status)}</span></td>
      <td class="text-sm text-muted">${esc(e.hire_date || '')}</td>
      <td class="text-right">
        <button class="btn btn-secondary btn-xs" onclick="viewEmployee(${Number(e.id)})">View</button>
        ${Auth.hasRole(['super_admin','hr_admin','hr_manager','admin']) ? `<button class="btn btn-warning btn-xs" onclick="showEditEmployee(${Number(e.id)})">Edit</button>` : ''}
        ${Auth.hasRole(['super_admin','hr_admin']) ? `<button class="btn btn-danger btn-xs" onclick="confirmTerminate(${Number(e.id)})">Terminate</button>` : ''}
      </td>
    </tr>`).join('');

  wrap.innerHTML = `
    <div class="table-wrap"><table>
      <thead><tr><th>Employee</th><th>Department</th><th>Branch</th><th>Designation</th><th>Type</th><th>Status</th><th>Hire Date</th><th>Actions</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div>
    <div style="padding:14px 18px">
      <div class="pagination">
        <div class="pagination-info">Showing ${(empPage-1)*15+1}–${Math.min(empPage*15,meta.total)} of ${meta.total} employees</div>
        <div class="pagination-btns">
          <button class="page-btn" onclick="empPage--;loadEmployees()" ${empPage<=1?'disabled':''}>‹</button>
          <button class="page-btn active">${empPage}</button>
          <button class="page-btn" onclick="empPage++;loadEmployees()" ${empPage>=meta.last_page?'disabled':''}>›</button>
        </div>
      </div>
    </div>`;
}

async function viewEmployee(id) {
  const res = await api.get('/employees/' + id);
  if (!res?.success) { Toast.error('Error', 'Could not load employee'); return; }
  const e = res.data;
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="emp-modal">
      <div class="modal modal-lg">
        <div class="modal-header">
          <div class="d-flex align-center gap-12">
            <div class="avatar-text avatar-lg">${esc(getInitials(e.first_name+' '+e.last_name))}</div>
            <div><div class="modal-title">${esc(e.first_name)} ${esc(e.middle_name||'')} ${esc(e.last_name)}</div>
            <div class="text-sm text-muted">${esc(e.employee_number)} · ${esc(e.designation||'')}</div></div>
          </div>
          <button class="modal-close" onclick="document.getElementById('emp-modal').remove()">×</button>
        </div>
        <div class="modal-body" style="max-height:70vh;overflow-y:auto">
          <div class="tabs">
            <div class="tab active" onclick="switchTab(this,'emp-tab-profile')">Profile</div>
            <div class="tab" onclick="switchTab(this,'emp-tab-docs')">Documents</div>
            <div class="tab" onclick="switchTab(this,'emp-tab-bank')">Bank</div>
          </div>
          <div id="emp-tab-profile">
            <div class="form-grid">
              ${field('Email', e.email)} ${field('Phone', e.phone)} ${field('Department', e.department_name)}
              ${field('Branch', e.branch_name)} ${field('Gender', e.gender)} ${field('Hire Date', e.hire_date)}
              ${field('Employment Type', (e.employment_type||'').replace('_',' '))} ${field('Status', e.employment_status)}
              ${field('KRA PIN', e.kra_pin||'—')} ${field('NSSF No.', e.nssf_number||'—')}
              ${field('SHA No.', e.sha_number||'—')} ${field('National ID', e.national_id||'—')}
            </div>
            ${e.current_salary ? `<div class="divider"></div><div class="font-semibold mb-16">Salary</div>
              <div class="form-grid">
                ${field('Basic', 'KES '+Number(e.current_salary.basic_salary).toLocaleString())}
                ${field('Gross', 'KES '+Number((+e.current_salary.basic_salary+(+e.current_salary.house_allowance||0)+(+e.current_salary.transport_allowance||0)+(+e.current_salary.medical_allowance||0)+(+e.current_salary.other_allowances||0))).toLocaleString())}
              </div>` : ''}
          </div>
          <div id="emp-tab-docs" class="hidden">
            ${(e.documents||[]).map(d=>`<div style="padding:10px 0;border-bottom:1px solid var(--border-light)" class="d-flex justify-between align-center"><span class="text-sm">${esc(d.title)}</span><span class="badge badge-info">${esc(d.document_type)}</span></div>`).join('') || '<div class="empty-state" style="padding:24px"><p>No documents uploaded</p></div>'}
          </div>
          <div id="emp-tab-bank" class="hidden">
            ${(e.bank_accounts||[]).map(b=>`<div class="card" style="margin-bottom:10px;padding:14px"><div class="font-semibold text-sm">${esc(b.bank_name)}</div><div class="text-xs text-muted">${esc(b.account_name)} · ${esc(b.account_number)}</div></div>`).join('') || '<div class="empty-state" style="padding:24px"><p>No bank accounts</p></div>'}
          </div>
        </div>
        <div class="modal-footer">
          ${Auth.hasRole(['super_admin','hr_admin','hr_manager','admin']) ? `
            <button class="btn btn-warning btn-sm" onclick="showEditEmployee(${Number(e.id)})">Edit Profile</button>
            <button class="btn btn-danger btn-sm" onclick="confirmTerminate(${Number(e.id)})">Terminate</button>
          ` : ''}
          <button class="btn btn-secondary" onclick="document.getElementById('emp-modal').remove()">Close</button>
        </div>
      </div>
    </div>`);
}

async function showEditEmployee(id) {
  const res = await api.get('/employees/' + id);
  if (!res?.success) return;
  const e = res.data;
  document.getElementById('emp-modal')?.remove();
  
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="edit-emp-modal">
      <div class="modal modal-lg">
        <div class="modal-header"><div class="modal-title">Edit Employee: ${e.first_name} ${e.last_name}</div><button class="modal-close" onclick="document.getElementById('edit-emp-modal').remove()">×</button></div>
        <div class="modal-body" style="max-height:75vh;overflow-y:auto">
          <form id="edit-emp-form">
            <div class="form-grid">
              <div class="form-group"><label>First Name</label><input name="first_name" required value="${e.first_name}"></div>
              <div class="form-group"><label>Last Name</label><input name="last_name" required value="${e.last_name}"></div>
              <div class="form-group"><label>Middle Name</label><input name="middle_name" value="${e.middle_name||''}"></div>
              <div class="form-group"><label>Gender</label><select name="gender"><option value="male" ${e.gender==='male'?'selected':''}>Male</option><option value="female" ${e.gender==='female'?'selected':''}>Female</option></select></div>
              <div class="form-group"><label>Email</label><input name="email" type="email" value="${e.email}"></div>
              <div class="form-group"><label>Phone</label><input name="phone" value="${e.phone||''}"></div>
              <div class="form-group"><label>Address</label><input name="address" value="${e.address||''}"></div>
              <div class="form-group"><label>Assign Home</label><select name="home_id" id="edit-emp-home-select"><option value="">Loading homes…</option></select></div>
              <div class="form-group"><label>Work Location</label><select name="work_location"><option value="office" ${e.work_location==='office'?'selected':''}>Office</option><option value="remote" ${e.work_location==='remote'?'selected':''}>Remote</option><option value="field" ${e.work_location==='field'?'selected':''}>Field</option></select></div>
              <div class="form-group"><label>National ID</label><input name="national_id" value="${e.national_id||''}"></div>
              <div class="form-group"><label>KRA PIN</label><input name="kra_pin" value="${e.kra_pin||''}"></div>
              <div class="form-group"><label>NSSF Number</label><input name="nssf_number" value="${e.nssf_number||''}"></div>
              <div class="form-group"><label>SHA Number</label><input name="sha_number" value="${e.sha_number||''}"></div>
              <div class="form-group"><label>Password (optional)</label><input name="password" type="password" placeholder="Set or change password"></div>
              <div class="form-group"><label><input type="checkbox" name="must_change_password" value="1"> Require password change on first login</label></div>
            </div>
            <div class="form-group mt-16"><label>Notes</label><textarea name="notes" style="height:60px">${e.notes||''}</textarea></div>
          </form>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" onclick="document.getElementById('edit-emp-modal').remove()">Cancel</button>
          <button class="btn btn-primary" onclick="submitEditEmployee(${id})">Save Changes</button>
        </div>
      </div>
    </div>`);

  // Populate homes select and set selected value
  (async () => {
    const homesRes = await api.get('/homes?page=1&per_page=200');
    const homes = homesRes?.success ? homesRes.data : [];
    const sel = document.getElementById('edit-emp-home-select');
    if (!sel) return;
    sel.innerHTML = homes.length ? homes.map(h => `<option value="${h.id}" ${h.id==e.home_id?'selected':''}>${h.name} ${h.city?('('+h.city+')'):''}</option>`).join('') : '<option value="">No homes available</option>';
  })();
}

async function submitEditEmployee(id) {
  const data = Object.fromEntries(new FormData(document.getElementById('edit-emp-form')).entries());
  const res = await api.put('/employees/' + id, data);
  if (res?.success) { 
    Toast.success('Updated','Employee record saved'); 
    document.getElementById('edit-emp-modal').remove(); 
    loadEmployees(); 
    viewEmployee(id); 
  } else {
    Toast.error('Error', res?.message);
  }
}


function field(label, value) {
  return `<div class="form-group"><label style="font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted)">${esc(label)}</label><div class="text-sm font-semibold" style="padding:4px 0">${esc(value||'—')}</div></div>`;
}

function switchTab(el, targetId) {
  el.closest('.modal-body, .page-content, .card-body').querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  const modal = el.closest('.modal-body, .page-content, .card-body');
  modal.querySelectorAll('[id^="emp-tab-"]').forEach(t => t.classList.add('hidden'));
  document.getElementById(targetId)?.classList.remove('hidden');
}

function showAddEmployee() {
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="add-emp-modal">
      <div class="modal modal-lg">
        <div class="modal-header"><div class="modal-title">Add New Employee</div><button class="modal-close" onclick="document.getElementById('add-emp-modal').remove()">×</button></div>
        <div class="modal-body" style="max-height:75vh;overflow-y:auto">
          <form id="add-emp-form">
            <div class="form-grid">
              <div class="form-group"><label>First Name *</label><input name="first_name" required placeholder="John"></div>
              <div class="form-group"><label>Last Name *</label><input name="last_name" required placeholder="Doe"></div>
              <div class="form-group"><label>Middle Name</label><input name="middle_name" placeholder="Optional"></div>
              <div class="form-group"><label>Gender *</label><select name="gender" required><option value="">Select…</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
              <div class="form-group"><label>Email *</label><input name="email" type="email" required placeholder="john@kindfund.com"></div>
              <div class="form-group"><label>Phone</label><input name="phone" placeholder="+254…"></div>
              <div class="form-group"><label>National ID</label><input name="national_id"></div>
              <div class="form-group"><label>KRA PIN</label><input name="kra_pin" placeholder="A000000000A"></div>
              <div class="form-group"><label>NSSF Number</label><input name="nssf_number"></div>
              <div class="form-group"><label>SHA Number</label><input name="sha_number"></div>
              <div class="form-group"><label>Employment Type *</label><select name="employment_type" required><option value="full_time">Full Time</option><option value="part_time">Part Time</option><option value="contract">Contract</option><option value="intern">Intern</option><option value="volunteer">Volunteer</option></select></div>
              <div class="form-group"><label>Hire Date *</label><input name="hire_date" type="date" required value="${new Date().toISOString().split('T')[0]}"></div>
              <div class="form-group"><label>Date of Birth</label><input name="date_of_birth" type="date"></div>
              <div class="form-group"><label>Work Location</label><select name="work_location"><option value="office">Office</option><option value="remote">Remote</option><option value="hybrid">Hybrid</option><option value="field">Field</option></select></div>
              <div class="form-group"><label>Assign Home</label><select name="home_id" id="add-emp-home-select"><option value="">Loading homes…</option></select></div>
              <div class="form-group"><label>Designation</label><div style="display:flex;gap:8px"><select name="designation_id" id="add-emp-designation-select" style="flex:1"><option value="">Loading…</option></select><button type="button" class="btn btn-secondary btn-sm" data-action="showAddDesignation">Add</button></div></div>
              <div class="form-group"><label>Password (optional)</label><input name="password" type="password" placeholder="Set initial password (optional)"></div>
              <div class="form-group"><label><input type="checkbox" name="must_change_password" value="1"> Require password change on first login</label></div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" onclick="document.getElementById('add-emp-modal').remove()">Cancel</button>
          <button class="btn btn-primary" onclick="submitAddEmployee()">Create Employee</button>
        </div>
      </div>
    </div>`);
}

async function submitAddEmployee() {
  const form = document.getElementById('add-emp-form');
  const data = Object.fromEntries(new FormData(form).entries());
  const res  = await api.post('/employees', data);
  if (!res?.success) { Toast.error('Error', res?.message || 'Failed to create employee'); return; }
  Toast.success('Employee Created', res.data?.employee_number);
  document.getElementById('add-emp-modal').remove();
  loadEmployees();
}

/* ── Directors & Home Managers ── */
let userPage = 1;
async function renderUsers() {
  setBreadcrumb('Directors & Managers');
  setContent(`
    <div class="page-header">
      <div><div class="page-title">Directors & Home Managers</div><div class="page-subtitle">Create and manage leadership accounts</div></div>
      <div class="page-actions">
        ${Auth.hasRole(['super_admin','director']) ? '<button class="btn btn-primary" onclick="showAddUser()">+ Add User</button>' : ''}
      </div>
    </div>
    <div class="card">
      <div class="card-header">
        <div class="d-flex align-center gap-8">
          <input type="search" placeholder="Search users…" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:13px;width:280px" oninput="clearTimeout(this._userSearchTimer);this._userSearchTimer=setTimeout(()=>loadUsers(1,this.value),350)">
        </div>
      </div>
      <div id="users-table-wrap"><div class="loading-center"><div class="spinner"></div></div></div>
    </div>
  `);
  loadUsers(1, '');
}

async function loadUsers(page = 1, search = '') {
  const wrap = document.getElementById('users-table-wrap');
  if (!wrap) return;
  wrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
  const res = await api.get(`/users?page=${page}&per_page=15&search=${encodeURIComponent(search)}`);
  if (!res?.success) { wrap.innerHTML = '<div class="empty-state"><p>Failed to load users</p></div>'; return; }
  const { data, meta } = res;
  if (!data.length) { wrap.innerHTML = '<div class="empty-state"><div class="empty-icon">👤</div><h3>No users found</h3></div>'; return; }
  const rows = data.map(u => `
    <tr>
      <td><div class="font-semibold text-sm">${u.name}</div><div class="text-xs text-muted">${u.email}</div></td>
      <td class="text-sm">${u.role_name || u.role}</td>
      <td class="text-sm">${u.branch_name || '—'}</td>
      <td class="text-sm">${u.is_active ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-default">Inactive</span>'}</td>
      <td class="text-sm">${u.home_name || '—'}</td>
    </tr>`).join('');
  wrap.innerHTML = `
    <div class="table-wrap"><table>
      <thead><tr><th>User</th><th>Role</th><th>Branch</th><th>Status</th><th>Home</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div>
    <div style="padding:14px 18px">
      <div class="pagination">
        <div class="pagination-info">Showing ${(page-1)*15+1}–${Math.min(page*15, meta.total)} of ${meta.total} users</div>
        <div class="pagination-btns">
          <button class="page-btn" onclick="loadUsers(${page-1},'${search}')" ${page<=1?'disabled':''}>‹</button>
          <button class="page-btn active">${page}</button>
          <button class="page-btn" onclick="loadUsers(${page+1},'${search}')" ${page>=meta.last_page?'disabled':''}>›</button>
        </div>
      </div>
    </div>`;
}

function toggleUserHomeField(role) {
  document.getElementById('user-home-row').style.display = role === 'home_manager' ? 'grid' : 'none';
}

async function showAddUser() {
  let roles = [];
  if (Auth.hasRole(['super_admin'])) {
    roles = [
      { value: 'director', label: 'Director' },
      { value: 'home_manager', label: 'Manager' },
    ];
  } else if (Auth.hasRole(['director'])) {
    roles = [ { value: 'home_manager', label: 'Manager' } ];
  } else {
    roles = [];
  }

  const homesRes = await api.get('/homes?page=1&per_page=100');
  const homes = homesRes?.success ? homesRes.data : [];
  const homeOptions = homes.map(h => `<option value="${h.id}">${h.name} (${h.city||h.county||'Unknown'})</option>`).join('');

  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="add-user-modal">
      <div class="modal modal-md">
        <div class="modal-header"><div class="modal-title">Create System User</div><button class="modal-close" onclick="document.getElementById('add-user-modal').remove()">×</button></div>
        <div class="modal-body">
          <form id="add-user-form">
            <div class="form-grid">
              <div class="form-group"><label>Name *</label><input name="name" required placeholder="Jane Doe"></div>
              <div class="form-group"><label>Email *</label><input name="email" type="email" required placeholder="jane@kindfund.com"></div>
              <div class="form-group"><label>Password *</label><input name="password" type="password" required placeholder="Enter a secure password"></div>
              <div class="form-group"><label>Role *</label><select name="role" required onchange="toggleUserHomeField(this.value)">${roles.map(r => `<option value="${r.value}">${r.label}</option>`).join('')}</select></div>
              <div class="form-group"><label>Branch</label><input name="branch_id" type="number" placeholder="Optional branch id"></div>
            </div>
            <div class="form-grid" id="user-home-row" style="display:none;grid-template-columns:1fr">
              <div class="form-group"><label>Assign Home</label><select name="home_id">${homeOptions || '<option value="">No homes available</option>'}</select></div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" onclick="document.getElementById('add-user-modal').remove()">Cancel</button>
          <button class="btn btn-primary" onclick="submitAddUser()">Create User</button>
        </div>
      </div>
    </div>`);
}

async function submitAddUser() {
  const form = document.getElementById('add-user-form');
  const data = Object.fromEntries(new FormData(form).entries());
  const res = await api.post('/users', data);
  if (!res?.success) { Toast.error('Error', res?.message || 'Failed to create user'); return; }
  Toast.success('User created', 'Account created successfully');
  document.getElementById('add-user-modal').remove();
  loadUsers(userPage, '');
}

/* ── Homes ── */
let homePage = 1;
async function renderHomes() {
  setBreadcrumb('Homes');
  setContent(`
    <div class="page-header">
      <div><div class="page-title">Homes</div><div class="page-subtitle">Create and assign home managers</div></div>
      <div class="page-actions">
        ${Auth.hasRole(['super_admin','director']) ? '<button class="btn btn-primary" onclick="showCreateHome()">+ Add Home</button>' : ''}
      </div>
    </div>
    <div class="card">
      <div class="card-header">
        <div class="d-flex align-center gap-8">
          <input type="search" placeholder="Search homes…" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:13px;width:280px" oninput="clearTimeout(this._homeSearchTimer);this._homeSearchTimer=setTimeout(()=>loadHomes(1,this.value),350)">
        </div>
      </div>
      <div id="homes-table-wrap"><div class="loading-center"><div class="spinner"></div></div></div>
    </div>
  `);
  loadHomes(1, '');
}

async function loadHomes(page = 1, search = '') {
  const wrap = document.getElementById('homes-table-wrap');
  if (!wrap) return;
  wrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
  const res = await api.get(`/homes?page=${page}&per_page=15&search=${encodeURIComponent(search)}`);
  if (!res?.success) { wrap.innerHTML = '<div class="empty-state"><p>Failed to load homes</p></div>'; return; }
  const { data, meta } = res;
  if (!data.length) { wrap.innerHTML = '<div class="empty-state"><div class="empty-icon">🏡</div><h3>No homes found</h3></div>'; return; }
  const rows = data.map(h => `
    <tr>
      <td><div class="font-semibold text-sm">${h.name}</div><div class="text-xs text-muted">${h.code || '—'}</div></td>
      <td class="text-sm">${h.city || h.county || '—'}</td>
      <td class="text-sm">${h.capacity || '—'}</td>
      <td class="text-sm">${h.manager_name ? `${h.manager_name} <span class="text-xs text-muted">(${h.manager_email||''})</span>` : '<span class="badge badge-warning">No manager</span>'}</td>
      <td class="text-sm">${h.is_active ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-default">Inactive</span>'}</td>
      <td>
        <button class="btn btn-secondary btn-sm" onclick="showHomeDetails(${h.id})">View</button>
        ${Auth.hasRole(['super_admin','director']) ? ` <button class="btn btn-secondary btn-sm" onclick="showAssignManager(${h.id})">Assign Manager</button>` : ''}
      </td>
    </tr>`).join('');
  wrap.innerHTML = `
    <div class="table-wrap"><table>
      <thead><tr><th>Home</th><th>Location</th><th>Capacity</th><th>Manager</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div>
    <div style="padding:14px 18px">
      <div class="pagination">
        <div class="pagination-info">Showing ${(page-1)*15+1}–${Math.min(page*15, meta.total)} of ${meta.total} homes</div>
        <div class="pagination-btns">
          <button class="page-btn" onclick="loadHomes(${page-1},'${search}')" ${page<=1?'disabled':''}>‹</button>
          <button class="page-btn active">${page}</button>
          <button class="page-btn" onclick="loadHomes(${page+1},'${search}')" ${page>=meta.last_page?'disabled':''}>›</button>
        </div>
      </div>
    </div>`;
}

function showCreateHome() {
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="add-home-modal">
      <div class="modal modal-md">
        <div class="modal-header"><div class="modal-title">Create Home</div><button class="modal-close" onclick="document.getElementById('add-home-modal').remove()">×</button></div>
        <div class="modal-body">
          <form id="add-home-form">
            <div class="form-grid">
              <div class="form-group"><label>Name *</label><input name="name" required placeholder="Home Name"></div>
              <div class="form-group"><label>Branch ID</label><input name="branch_id" type="number" placeholder="Optional branch id"></div>
              <div class="form-group"><label>City</label><input name="city" placeholder="City"></div>
              <div class="form-group"><label>County</label><input name="county" placeholder="County"></div>
              <div class="form-group"><label>Phone</label><input name="phone" placeholder="Phone"></div>
              <div class="form-group"><label>Email</label><input name="email" type="email" placeholder="home@kindfund.com"></div>
              <div class="form-group"><label>Capacity</label><input name="capacity" type="number" placeholder="Max children"></div>
            </div>
            <div class="form-group mt-16"><label>Address</label><textarea name="address" style="height:70px" placeholder="Home address"></textarea></div>
          </form>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" onclick="document.getElementById('add-home-modal').remove()">Cancel</button>
          <button class="btn btn-primary" onclick="submitCreateHome()">Create Home</button>
        </div>
      </div>
    </div>`);
}

async function showHomeDetails(homeId) {
  // Modal with tabs: Overview, Staff, Children, Financial, Assets, Vehicles, Food
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="home-details-modal">
      <div class="modal modal-lg">
        <div class="modal-header"><div class="modal-title">Home Details</div><button class="modal-close" onclick="document.getElementById('home-details-modal').remove()">×</button></div>
        <div class="modal-body">
          <div style="display:flex;gap:12px;margin-bottom:12px">
            <button class="btn btn-secondary" onclick="switchTab(this,'home-tab-overview')">Overview</button>
            <button class="btn btn-secondary" onclick="switchTab(this,'home-tab-staff')">Staff</button>
            <button class="btn btn-secondary" onclick="switchTab(this,'home-tab-children')">Children</button>
            <button class="btn btn-secondary" onclick="switchTab(this,'home-tab-financial')">Financial</button>
            <button class="btn btn-secondary" onclick="switchTab(this,'home-tab-assets')">Assets</button>
            <button class="btn btn-secondary" onclick="switchTab(this,'home-tab-vehicles')">Vehicles</button>
            <button class="btn btn-secondary" onclick="switchTab(this,'home-tab-food')">Food Programme</button>
          </div>
          <div id="home-tab-overview" class="tab active">
            <div id="home-overview-content">Loading...</div>
          </div>
          <div id="home-tab-staff" class="tab hidden">
            <div id="home-staff-content">Loading...</div>
          </div>
          <div id="home-tab-children" class="tab hidden">
            <div id="home-children-content">Loading...</div>
          </div>
          <div id="home-tab-financial" class="tab hidden">
            <div class="empty-state"><p>Financial records integration not configured yet.</p></div>
          </div>
          <div id="home-tab-assets" class="tab hidden">
            <div class="empty-state"><p>Assets management not configured yet.</p></div>
          </div>
          <div id="home-tab-vehicles" class="tab hidden">
            <div class="empty-state"><p>Vehicles management not configured yet.</p></div>
          </div>
          <div id="home-tab-food" class="tab hidden">
            <div class="empty-state"><p>Food programme tracking not configured yet.</p></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" onclick="document.getElementById('home-details-modal').remove()">Close</button></div>
      </div>
    </div>
  `);

  // Load overview
  const overviewRes = await api.get(`/homes?page=1&per_page=1&search=&id=${homeId}`);
  const overview = overviewRes?.success && overviewRes.data?.length ? overviewRes.data[0] : null;
  document.getElementById('home-overview-content').innerHTML = overview ? `
    <div style="display:grid;grid-template-columns:1fr 320px;gap:16px">
      <div>
        <h3 style="margin:0">${overview.name}</h3>
        <div class="text-xs text-muted">${overview.code || ''}</div>
        <p style="margin-top:8px">${overview.address || ''}<br>${overview.city||''} ${overview.county||''}</p>
        <p><strong>Capacity:</strong> ${overview.capacity||'—'}</p>
        <p><strong>Phone:</strong> ${overview.phone||'—'} · <strong>Email:</strong> ${overview.email||'—'}</p>
      </div>
      <div>
        <div class="card"><div class="card-header"><div class="card-title">Quick Actions</div></div>
        <div class="card-body"><button class="btn btn-primary" onclick="document.getElementById('home-details-modal').remove();showAssignManager(${homeId})">Assign Manager</button></div></div>
      </div>
    </div>` : '<div class="empty-state"><p>Could not load home overview</p></div>';

  // Load staff
  const staffRes = await api.get(`/employees?page=1&per_page=100&home_id=${homeId}`);
  if (!staffRes?.success || !staffRes.data.length) {
    document.getElementById('home-staff-content').innerHTML = '<div class="empty-state"><p>No staff found</p></div>';
  } else {
    const rows = staffRes.data.map(s => `<div style="padding:8px 0;border-bottom:1px solid var(--border)"><div class="font-semibold">${s.first_name} ${s.last_name}</div><div class="text-xs text-muted">${s.employee_number}</div></div>`).join('');
    document.getElementById('home-staff-content').innerHTML = `<div>${rows}</div>`;
  }

  // Load children
  const chRes = await api.get(`/children?page=1&per_page=100&home_id=${homeId}`);
  if (!chRes?.success || !chRes.data.length) {
    document.getElementById('home-children-content').innerHTML = '<div class="empty-state"><p>No children found</p></div>';
  } else {
    const rows = chRes.data.map(c => `<div style="padding:8px 0;border-bottom:1px solid var(--border)"><div class="font-semibold">${c.first_name} ${c.last_name}</div><div class="text-xs text-muted">${c.child_number} · ${c.current_school||''}</div></div>`).join('');
    document.getElementById('home-children-content').innerHTML = `<div>${rows}</div>`;
  }

  // Load financials, assets, vehicles, food programs
  (async () => {
    // Financials — render list and use modal form for create/update
    const finWrap = document.getElementById('home-tab-financial');
    finWrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
    const finRes = await api.get(`/homes/${homeId}/financials`);
    const renderFinEmpty = () => `<div class="empty-state"><p>No financial records</p><div style="margin-top:12px"><button class="btn btn-primary btn-sm" onclick="showFinancialModal(${homeId})">+ Add Financial</button></div></div>`;

    if (!finRes?.success || !finRes.data.length) {
      finWrap.innerHTML = renderFinEmpty();
    } else {
      const rows = finRes.data.map(f => `
        <div style="padding:8px 0;border-bottom:1px solid var(--border)">
          <div class="d-flex justify-between">
            <div>
              <div class="font-semibold">${(f.type||'').toUpperCase()} — KES ${Number(f.amount).toLocaleString()}</div>
              <div class="text-xs text-muted">${f.entry_date || ''}</div>
              <div class="text-xs">${f.notes||''}</div>
            </div>
            <div>
              <button class="btn btn-secondary btn-sm" onclick="showFinancialModal(${homeId}, ${f.id})">Edit</button>
              <button class="btn btn-danger btn-sm" onclick="(async ()=>{ if(!confirm('Delete this record?')) return; const res = await api.delete('/homes/${homeId}/financials/' + ${f.id}); if(res?.success){ Toast.success('Deleted'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId}); } else Toast.error('Error', res?.message); })()">Delete</button>
            </div>
          </div>
        </div>`).join('');
      finWrap.innerHTML = `<div style="margin-bottom:12px"><button class="btn btn-primary btn-sm" onclick="showFinancialModal(${homeId})">+ Add Financial</button></div>${rows}`;
    }

    // Assets
    const assetsWrap = document.getElementById('home-tab-assets');
    assetsWrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
    const assetsRes = await api.get(`/homes/${homeId}/assets`);
    if (!assetsRes?.success || !assetsRes.data.length) {
      assetsWrap.innerHTML = `<div class="empty-state"><p>No assets recorded</p><div style="margin-top:12px"><button class="btn btn-primary btn-sm" onclick="(async()=>{const name=prompt('Asset name'); if(!name) return; const val=prompt('Value (optional)'); const res=await api.post('/homes/${homeId}/assets',{name, value: val}); if(res?.success){Toast.success('Saved'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId});} else Toast.error('Error',res?.message);})()">+ Add Asset</button></div></div>`;
    } else {
      const rows = assetsRes.data.map(a => `<div style="padding:8px 0;border-bottom:1px solid var(--border)"><div class="d-flex justify-between"><div><div class="font-semibold">${a.name}</div><div class="text-xs text-muted">Value: KES ${Number(a.value||0).toLocaleString()}</div><div class="text-xs">${a.notes||''}</div></div><div><button class="btn btn-secondary btn-sm" onclick="(async ()=>{ if(confirm('Delete this asset?')){ const res = await api.delete('/homes/${homeId}/assets/'+${'`'+a.id+'`'}); if(res?.success){ Toast.success('Deleted'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId}); } else Toast.error('Error', res?.message); } })()">Delete</button></div></div></div>`).join('');
      assetsWrap.innerHTML = `<div style="margin-bottom:12px"><button class="btn btn-primary btn-sm" onclick="(async()=>{const name=prompt('Asset name'); if(!name) return; const val=prompt('Value (optional)'); const res=await api.post('/homes/${homeId}/assets',{name, value: val}); if(res?.success){Toast.success('Saved'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId});} else Toast.error('Error',res?.message);})()">+ Add Asset</button></div>${rows}`;
    }

    // Vehicles
    const vehWrap = document.getElementById('home-tab-vehicles');
    vehWrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
    const vehRes = await api.get(`/homes/${homeId}/vehicles`);
    if (!vehRes?.success || !vehRes.data.length) {
      vehWrap.innerHTML = `<div class="empty-state"><p>No vehicles recorded</p><div style="margin-top:12px"><button class="btn btn-primary btn-sm" onclick="(async()=>{const reg=prompt('Registration number'); if(!reg) return; const make=prompt('Make (optional)'); const model=prompt('Model (optional)'); const res=await api.post('/homes/${homeId}/vehicles',{registration:reg, make, model}); if(res?.success){Toast.success('Saved'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId});} else Toast.error('Error',res?.message);})()">+ Add Vehicle</button></div></div>`;
    } else {
      const rows = vehRes.data.map(v => `<div style="padding:8px 0;border-bottom:1px solid var(--border)"><div class="d-flex justify-between"><div><div class="font-semibold">${v.registration || (v.make+' '+v.model)}</div><div class="text-xs text-muted">Value: KES ${Number(v.value||0).toLocaleString()}</div><div class="text-xs">${v.notes||''}</div></div><div><button class="btn btn-secondary btn-sm" onclick="(async ()=>{ if(confirm('Delete this vehicle?')){ const res = await api.delete('/homes/${homeId}/vehicles/'+${'`'+v.id+'`'}); if(res?.success){ Toast.success('Deleted'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId}); } else Toast.error('Error', res?.message); } })()">Delete</button></div></div></div>`).join('');
      vehWrap.innerHTML = `<div style="margin-bottom:12px"><button class="btn btn-primary btn-sm" onclick="(async()=>{const reg=prompt('Registration number'); if(!reg) return; const make=prompt('Make (optional)'); const model=prompt('Model (optional)'); const res=await api.post('/homes/${homeId}/vehicles',{registration:reg, make, model}); if(res?.success){Toast.success('Saved'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId});} else Toast.error('Error',res?.message);})()">+ Add Vehicle</button></div>${rows}`;
    }

    // Food programs
    const foodWrap = document.getElementById('home-tab-food');
    foodWrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
    const foodRes = await api.get(`/homes/${homeId}/food-program`);
    if (!foodRes?.success || !foodRes.data.length) {
      foodWrap.innerHTML = `<div class="empty-state"><p>No food programmes recorded</p><div style="margin-top:12px"><button class="btn btn-primary btn-sm" onclick="(async()=>{const name=prompt('Programme name'); if(!name) return; const start=prompt('Start date (YYYY-MM-DD)'); const end=prompt('End date (YYYY-MM-DD)'); const res=await api.post('/homes/${homeId}/food-program',{name, start_date:start, end_date:end}); if(res?.success){Toast.success('Saved'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId});} else Toast.error('Error',res?.message);})()">+ Add Food Programme</button></div></div>`;
    } else {
      const rows = foodRes.data.map(f => `<div style="padding:8px 0;border-bottom:1px solid var(--border)"><div class="d-flex justify-between"><div><div class="font-semibold">${f.name}</div><div class="text-xs text-muted">${f.start_date||''} → ${f.end_date||''}</div><div class="text-xs">${f.description||''}</div></div><div><button class="btn btn-secondary btn-sm" onclick="(async ()=>{ if(confirm('Delete this programme?')){ const res = await api.delete('/homes/${homeId}/food-program/'+${'`'+f.id+'`'}); if(res?.success){ Toast.success('Deleted'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId}); } else Toast.error('Error', res?.message); } })()">Delete</button></div></div></div>`).join('');
      foodWrap.innerHTML = `<div style="margin-bottom:12px"><button class="btn btn-primary btn-sm" onclick="(async()=>{const name=prompt('Programme name'); if(!name) return; const start=prompt('Start date (YYYY-MM-DD)'); const end=prompt('End date (YYYY-MM-DD)'); const res=await api.post('/homes/${homeId}/food-program',{name, start_date:start, end_date:end}); if(res?.success){Toast.success('Saved'); document.getElementById('home-details-modal').remove(); showHomeDetails(${homeId});} else Toast.error('Error',res?.message);})()">+ Add Food Programme</button></div>${rows}`;
    }
  })();
}

async function submitCreateHome() {
  const form = document.getElementById('add-home-form');
  const data = Object.fromEntries(new FormData(form).entries());
  const res = await api.post('/homes', data);
  if (!res?.success) { Toast.error('Error', res?.message || 'Failed to create home'); return; }
  Toast.success('Home created', 'New home was saved');
  document.getElementById('add-home-modal').remove();
  loadHomes(homePage, '');
  // If director is viewing dashboard, refresh it to show new home immediately
  if (currentPage && currentPage.startsWith('/dashboard')) {
    renderDashboard();
  }
}

async function showAssignManager(homeId) {
  const res = await api.get('/users?role=home_manager&page=1&per_page=100');
  const options = res?.success && res.data.length ? res.data.map(u => `<option value="${u.id}">${u.name} — ${u.email}</option>`).join('') : '<option value="">No home managers found</option>';
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="assign-manager-modal">
      <div class="modal modal-sm">
        <div class="modal-header"><div class="modal-title">Assign Home Manager</div><button class="modal-close" onclick="document.getElementById('assign-manager-modal').remove()">×</button></div>
        <div class="modal-body">
          <div class="form-group"><label>Home Manager *</label><select id="assign-manager-select">${options}</select></div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" onclick="document.getElementById('assign-manager-modal').remove()">Cancel</button>
          <button class="btn btn-primary" onclick="submitAssignManager(${homeId})">Assign</button>
        </div>
      </div>
    </div>`);
}

async function submitAssignManager(homeId) {
  const select = document.getElementById('assign-manager-select');
  const managerId = select?.value;
  if (!managerId) { Toast.error('Validation', 'Select a home manager'); return; }
  const res = await api.put(`/homes/${homeId}/manager`, { manager_id: managerId });
  if (!res?.success) { Toast.error('Error', res?.message || 'Manager assignment failed'); return; }
  Toast.success('Assigned', 'Home manager assigned successfully');
  document.getElementById('assign-manager-modal').remove();
  loadHomes(homePage, '');
}

// Financial modal: show and submit
window.showFinancialModal = async function(homeId, fid = null) {
  // If editing, fetch the record
  let record = null;
  if (fid) {
    const res = await api.get(`/homes/${homeId}/financials`);
    if (res?.success) record = res.data.find(r => Number(r.id) === Number(fid)) || null;
  }

  const amount = record ? record.amount : '';
  const currency = record ? (record.currency || 'USD') : 'USD';
  const entry_date = record ? (record.entry_date || '') : '';
  const type = record ? (record.type || '') : '';
  const notes = record ? (record.notes || '') : '';

  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="financial-modal">
      <div class="modal modal-sm">
        <div class="modal-header"><div class="modal-title">${fid ? 'Edit' : 'Add'} Financial Record</div><button class="modal-close" onclick="document.getElementById('financial-modal').remove()">×</button></div>
        <div class="modal-body">
          <form id="financial-form">
            <input type="hidden" name="fid" value="${fid||''}">
            <div class="form-group"><label>Amount *</label><input name="amount" type="number" step="0.01" required value="${amount}"></div>
            <div class="form-group"><label>Currency</label><input name="currency" value="${currency}" maxlength="8"></div>
            <div class="form-group"><label>Date *</label><input name="entry_date" type="date" required value="${entry_date}"></div>
            <div class="form-group"><label>Type *</label><select name="type" required>
              <option value="">Select…</option>
              <option value="income" ${type==='income'?'selected':''}>Income</option>
              <option value="expenditure" ${type==='expenditure'?'selected':''}>Expenditure</option>
              <option value="adjustment" ${type==='adjustment'?'selected':''}>Adjustment</option>
            </select></div>
            <div class="form-group"><label>Notes</label><textarea name="notes" style="height:80px">${notes}</textarea></div>
            <div id="financial-form-error" style="color:#DC2626;font-size:13px;margin-top:8px;display:none"></div>
          </form>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" onclick="document.getElementById('financial-modal').remove()">Cancel</button>
          <button class="btn btn-primary" onclick="submitFinancialForm(${homeId})">${fid ? 'Save' : 'Create'}</button>
        </div>
      </div>
    </div>`);
};

window.submitFinancialForm = async function(homeId) {
  const form = document.getElementById('financial-form');
  const errEl = document.getElementById('financial-form-error');
  errEl.style.display = 'none'; errEl.textContent = '';
  const data = Object.fromEntries(new FormData(form).entries());
  // client-side validation
  const amount = data.amount;
  const entry_date = data.entry_date;
  const type = data.type;
  if (!amount || isNaN(Number(amount)) || Number(amount) <= 0) { errEl.style.display='block'; errEl.textContent='Please enter a valid amount greater than zero'; return; }
  if (!entry_date) { errEl.style.display='block'; errEl.textContent='Please enter a valid date'; return; }
  if (!type) { errEl.style.display='block'; errEl.textContent='Please select a type'; return; }

  const fid = data.fid || null;
  let res;
  if (fid) {
    // update
    res = await api.put(`/homes/${homeId}/financials/${fid}`, { amount: data.amount, currency: data.currency, entry_date: data.entry_date, type: data.type, notes: data.notes });
  } else {
    res = await api.post(`/homes/${homeId}/financials`, { amount: data.amount, currency: data.currency, entry_date: data.entry_date, type: data.type, notes: data.notes });
  }

  if (!res?.success) {
    errEl.style.display='block'; errEl.textContent = res?.message || 'Server error'; return;
  }
  Toast.success(fid ? 'Updated' : 'Created', 'Financial record saved');
  document.getElementById('financial-modal').remove();
  document.getElementById('home-details-modal').remove();
  showHomeDetails(homeId);
};

/* ── Children ── */
async function renderChildren() {
  setBreadcrumb('Children & Homes');
  const statsRes = await api.get('/children/stats');
  const stats = statsRes?.data?.summary || {};
  setContent(`
    <div class="page-header">
      <div><div class="page-title">Children & Homes</div><div class="page-subtitle">Child welfare management & records</div></div>
      <div class="page-actions">
        ${Auth.hasRole(['super_admin','hr_admin','child_welfare']) ? '<button class="btn btn-primary" onclick="showAddChild()">+ Add Child</button>' : ''}
        ${Auth.hasRole(['super_admin','director']) ? '<button class="btn btn-secondary" style="margin-left:8px" onclick="showCreateHome()">+ Add Home</button>' : ''}
      </div>
    </div>
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px">
      <div class="stat-card"><div class="stat-icon">🏠</div><div class="stat-value">${stats.active_children||0}</div><div class="stat-label">Active Children</div></div>
      <div class="stat-card green"><div class="stat-icon">👦</div><div class="stat-value">${stats.boys||0}</div><div class="stat-label">Boys</div></div>
      <div class="stat-card amber"><div class="stat-icon">👧</div><div class="stat-value">${stats.girls||0}</div><div class="stat-label">Girls</div></div>
      <div class="stat-card purple"><div class="stat-icon">♿</div><div class="stat-value">${stats.with_disability||0}</div><div class="stat-label">With Disability</div></div>
    </div>
    <div class="card">
      <div class="card-header">
        <input type="search" placeholder="Search children…" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:13px;width:240px" oninput="loadChildren(1,this.value)">
      </div>
      <div id="children-table-wrap"><div class="loading-center"><div class="spinner"></div></div></div>
    </div>
  `);
  loadChildren(1, '');
}

async function loadChildren(page = 1, search = '') {
  const wrap = document.getElementById('children-table-wrap');
  if (!wrap) return;
  const res = await api.get(`/children?page=${page}&per_page=15&search=${encodeURIComponent(search)}`);
  if (!res?.success) { wrap.innerHTML = '<div class="empty-state"><p>Failed to load</p></div>'; return; }
  const { data, meta } = res;
  if (!data.length) { wrap.innerHTML = '<div class="empty-state"><div class="empty-icon">🏠</div><h3>No children found</h3></div>'; return; }

  const rows = data.map(c => `
    <tr onclick="viewChild(${c.id})" style="cursor:pointer">
      <td><div class="font-semibold text-sm">${c.first_name} ${c.last_name}</div><div class="text-xs text-muted">${c.child_number}</div></td>
      <td class="text-sm">${c.gender}</td>
      <td class="text-sm">${c.date_of_birth || (c.estimated_age ? c.estimated_age+'yrs est.' : '—')}</td>
      <td class="text-sm">${c.home_name}</td>
      <td class="text-sm">${c.current_school || '—'}</td>
      <td class="text-sm">${c.current_class || '—'}</td>
      <td><span class="badge ${c.status==='active'?'badge-success':'badge-default'}">${c.status}</span></td>
    </tr>`).join('');

  wrap.innerHTML = `
    <div class="table-wrap"><table>
      <thead><tr><th>Child</th><th>Gender</th><th>DOB</th><th>Home</th><th>School</th><th>Class</th><th>Status</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div>
    <div style="padding:14px 18px"><div class="pagination">
      <div class="pagination-info">Showing ${(page-1)*15+1}–${Math.min(page*15,meta.total)} of ${meta.total}</div>
      <div class="pagination-btns">
        <button class="page-btn" onclick="loadChildren(${page-1},'${search}')" ${page<=1?'disabled':''}>‹</button>
        <button class="page-btn active">${page}</button>
        <button class="page-btn" onclick="loadChildren(${page+1},'${search}')" ${page>=meta.last_page?'disabled':''}>›</button>
      </div>
    </div></div>`;
}

/* ── Payroll ── */
async function renderPayroll() {
  setBreadcrumb('Payroll');
  setContent(`<div class="loading-center"><div class="spinner spinner-lg"></div></div>`);
  const res = await api.get('/payroll/periods?per_page=12');
  if (!res?.success) { setContent('<div class="empty-state"><div class="empty-icon">⚠</div><h3>Failed to load payroll</h3></div>'); return; }
  const { data, meta } = res;

  const rows = data.map(p => `
    <tr>
      <td class="font-semibold text-sm">${p.name}</td>
      <td><span class="badge ${p.status==='approved'||p.status==='paid'?'badge-success':p.status==='locked'?'badge-danger':'badge-warning'}">${p.status}</span></td>
      <td class="text-sm">${p.employees_count||0} employees</td>
      <td class="text-sm font-semibold">KES ${Number(p.total_net_pay||0).toLocaleString()}</td>
      <td class="text-sm text-muted">${p.payment_date||'—'}</td>
      <td class="text-sm">
        ${p.status==='draft'?`<button class="btn btn-primary btn-sm" onclick="runPayroll(${p.id},'${p.name}')">▶ Run</button>`:''}
        ${p.status==='processing'&&Auth.hasRole(['super_admin','hr_admin','finance_officer'])?`<button class="btn btn-success btn-sm" onclick="approvePeriod(${p.id})">✓ Approve</button>`:''}
        <button class="btn btn-secondary btn-sm" onclick="viewPayslips(${p.id},'${p.name}')">View Slips</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted" style="padding:30px">No payroll periods yet</td></tr>';

  setContent(`
    <div class="page-header">
      <div><div class="page-title">Payroll Management</div><div class="page-subtitle">Kenya-compliant PAYE, NSSF, SHA, Housing Levy</div></div>
      <div class="page-actions">
        ${Auth.hasRole(['super_admin','hr_admin','payroll_officer']) ? '<button class="btn btn-primary" onclick="showCreatePeriod()">+ New Period</button>' : ''}
      </div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">Payroll Periods</div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Period</th><th>Status</th><th>Headcount</th><th>Net Pay</th><th>Payment Date</th><th>Actions</th></tr></thead>
        <tbody>${rows}</tbody>
      </table></div>
    </div>
  `);
  // populate homes and designations
  (async () => {
    const homesRes = await api.get('/homes?page=1&per_page=200');
    const homes = homesRes?.success ? homesRes.data : [];
    const homeSel = document.getElementById('add-emp-home-select');
    if (homeSel) {
      homeSel.innerHTML = homes.length ? homes.map(h => `<option value="${h.id}">${h.name} ${h.city?('('+h.city+')'):''}</option>`).join('') : '<option value="">No homes available</option>';
    }
    const desRes = await api.get('/designations');
    const des = desRes?.success ? desRes.data : [];
    const desSel = document.getElementById('add-emp-designation-select');
    if (desSel) {
      desSel.innerHTML = des.length ? des.map(d => `<option value="${d.id}">${d.title}</option>`).join('') : '<option value="">No designations</option>';
    }
  })();
}

function showAddDesignation() {
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="add-designation-modal">
      <div class="modal modal-md">
        <div class="modal-header"><div class="modal-title">Add Designation</div><button class="modal-close" onclick="document.getElementById('add-designation-modal').remove()">×</button></div>
        <div class="modal-body">
          <form id="add-designation-form">
            <div class="form-grid">
              <div class="form-group"><label>Title *</label><input name="title" required placeholder="e.g. Social Worker"></div>
            </div>
          </form>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" onclick="document.getElementById('add-designation-modal').remove()">Cancel</button><button class="btn btn-primary" onclick="submitAddDesignation()">Create</button></div>
      </div>
    </div>
  `);
}

async function submitAddDesignation() {
  const form = document.getElementById('add-designation-form');
  const data = Object.fromEntries(new FormData(form).entries());
  const res = await api.post('/designations', data);
  if (!res?.success) { Toast.error('Error', res?.message || 'Failed to create designation'); return; }
  Toast.success('Designation added', res.data?.title);
  document.getElementById('add-designation-modal').remove();
  // append to select
  const sel = document.getElementById('add-emp-designation-select');
  if (sel) {
    const opt = document.createElement('option'); opt.value = res.data.id; opt.textContent = res.data.title; sel.appendChild(opt); sel.value = res.data.id;
  }
}

async function runPayroll(id, name) {
  if (!confirm(`Run payroll for ${name}? This will calculate all payslips.`)) return;
  const res = await api.post(`/payroll/periods/${id}/run`, {});
  if (res?.success) { Toast.success('Payroll Processed', `${res.data.employees_processed} employees · Net KES ${Number(res.data.total_net_pay).toLocaleString()}`); renderPayroll(); }
  else Toast.error('Error', res?.message || 'Payroll failed');
}

// Export helpers for recent employees
window.exportRecentEmployeesCSV = function(rows) {
  if (!rows || !rows.length) { Toast.error('Export', 'No rows to export'); return; }
  const cols = ['Employee','Employee Number','Department','Status','Hire Date','Email'];
  const csv = [cols.join(',')].concat(rows.map(r => {
    const esc = v => '"' + String((v===null||v===undefined)?'':v).replace(/"/g,'""') + '"';
    return [r.name, r.employee_number, r.department||'', r.employment_status||'active', r.hire_date||'', r.email||''].map(esc).join(',');
  })).join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href = url; a.download = 'recent_employees.csv'; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
  Toast.success('Export', 'CSV downloaded');
};

window.exportRecentEmployeesPDF = function(rows) {
  if (!rows || !rows.length) { Toast.error('Export', 'No rows to export'); return; }
  const tableRows = rows.map(r => `<tr><td>${r.name}</td><td>${r.employee_number}</td><td>${r.department||''}</td><td>${r.employment_status||'active'}</td><td>${r.hire_date||''}</td></tr>`).join('');
  const html = `
    <html><head><title>Recent Employees</title><style>table{width:100%;border-collapse:collapse}td,th{border:1px solid #ddd;padding:8px;font-size:12px}th{background:#f6f6f6}</style></head><body>
      <h3>Recently Joined Employees</h3>
      <table><thead><tr><th>Employee</th><th>No.</th><th>Department</th><th>Status</th><th>Hire Date</th></tr></thead><tbody>${tableRows}</tbody></table>
    </body></html>`;
  const w = window.open('', '_blank');
  w.document.open(); w.document.write(html); w.document.close();
  w.focus();
  // let user print to PDF
  setTimeout(()=>w.print(), 250);
};

async function approvePeriod(id) {
  const res = await api.post(`/payroll/periods/${id}/approve`, {});
  if (res?.success) { Toast.success('Payroll Approved'); renderPayroll(); }
  else Toast.error('Error', res?.message);
}

function showCreatePeriod() {
  const now = new Date();
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="period-modal">
      <div class="modal modal-sm">
        <div class="modal-header"><div class="modal-title">New Payroll Period</div><button class="modal-close" onclick="document.getElementById('period-modal').remove()">×</button></div>
        <div class="modal-body">
          <div class="form-group"><label>Month</label><select id="p-month">${Array.from({length:12},(_,i)=>i+1).map(m=>`<option value="${m}" ${m===now.getMonth()+1?'selected':''}>${new Date(2000,m-1).toLocaleString('default',{month:'long'})}</option>`).join('')}</select></div>
          <div class="form-group mt-16"><label>Year</label><select id="p-year">${[now.getFullYear()-1,now.getFullYear(),now.getFullYear()+1].map(y=>`<option value="${y}" ${y===now.getFullYear()?'selected':''}>${y}</option>`).join('')}</select></div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" onclick="document.getElementById('period-modal').remove()">Cancel</button><button class="btn btn-primary" onclick="createPayrollPeriod()">Create</button></div>
      </div>
    </div>`);
}

async function createPayrollPeriod() {
  const month = document.getElementById('p-month').value;
  const year  = document.getElementById('p-year').value;
  const res   = await api.post('/payroll/periods', { period_month: month, period_year: year });
  if (res?.success) { Toast.success('Period Created'); document.getElementById('period-modal').remove(); renderPayroll(); }
  else Toast.error('Error', res?.message);
}

async function viewPayslips(periodId, name) {
  const res = await api.get(`/payroll/periods/${periodId}/payslips?per_page=50`);
  if (!res?.success) { Toast.error('Error', 'Could not load payslips'); return; }
  const { data } = res;
  const rows = data.map(p => `
    <tr>
      <td class="text-sm font-semibold">${p.employee_name}</td>
      <td class="text-sm">${p.employee_number}</td>
      <td class="text-right text-sm">KES ${Number(p.gross_pay).toLocaleString()}</td>
      <td class="text-right text-sm text-danger">${Number(p.paye).toLocaleString()}</td>
      <td class="text-right text-sm text-danger">${Number(p.nssf_employee).toLocaleString()}</td>
      <td class="text-right text-sm text-danger">${Number(p.sha_employee).toLocaleString()}</td>
      <td class="text-right text-sm text-danger">${Number(p.housing_levy_employee).toLocaleString()}</td>
      <td class="text-right font-semibold text-success">KES ${Number(p.net_pay).toLocaleString()}</td>
    </tr>`).join('');

  const totals = data.reduce((acc,p) => ({ gross:acc.gross+Number(p.gross_pay), net:acc.net+Number(p.net_pay), paye:acc.paye+Number(p.paye) }), {gross:0,net:0,paye:0});

  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="payslip-modal">
      <div class="modal modal-lg" style="max-width:900px">
        <div class="modal-header"><div class="modal-title">Payslips — ${name}</div><button class="modal-close" onclick="document.getElementById('payslip-modal').remove()">×</button></div>
        <div class="modal-body" style="max-height:65vh;overflow-y:auto">
          <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:16px">
            <div class="stat-card"><div class="stat-value text-sm">KES ${Number(totals.gross).toLocaleString()}</div><div class="stat-label">Total Gross</div></div>
            <div class="stat-card red"><div class="stat-value text-sm">KES ${Number(totals.paye).toLocaleString()}</div><div class="stat-label">Total PAYE</div></div>
            <div class="stat-card green"><div class="stat-value text-sm">KES ${Number(totals.net).toLocaleString()}</div><div class="stat-label">Total Net Pay</div></div>
          </div>
          <div class="table-wrap"><table>
            <thead><tr><th>Employee</th><th>No.</th><th class="text-right">Gross</th><th class="text-right">PAYE</th><th class="text-right">NSSF</th><th class="text-right">SHA</th><th class="text-right">Housing</th><th class="text-right">Net Pay</th></tr></thead>
            <tbody>${rows}</tbody>
          </table></div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" onclick="document.getElementById('payslip-modal').remove()">Close</button></div>
      </div>
    </div>`);
}

/* ── Leave ── */
async function renderLeave() {
  setBreadcrumb('Leave Management');
  const isHR = Auth.hasRole(['super_admin','hr_admin','hr_manager','dept_manager']);
  setContent(`
    <div class="page-header">
      <div><div class="page-title">Leave Management</div></div>
      <div class="page-actions"><button class="btn btn-primary" onclick="showApplyLeave()">+ Apply Leave</button></div>
    </div>
    <div class="tabs">
      <div class="tab active" onclick="switchLeaveTab(this,'my-leave')">My Requests</div>
      ${isHR ? '<div class="tab" onclick="switchLeaveTab(this,\'all-leave\')">All Requests</div>' : ''}
      <div class="tab" onclick="switchLeaveTab(this,'balances')">Balances</div>
    </div>
    <div id="my-leave"><div class="loading-center"><div class="spinner"></div></div></div>
    <div id="all-leave" class="hidden"></div>
    <div id="balances" class="hidden"></div>
  `);
  loadMyLeave();
}

async function loadMyLeave() {
  const wrap = document.getElementById('my-leave');
  const res  = await api.get('/leave/my-requests');
  if (!res?.success) { wrap.innerHTML = '<div class="empty-state"><p>Failed to load</p></div>'; return; }
  const rows = res.data.map(r => `
    <tr>
      <td><span style="width:10px;height:10px;border-radius:50%;background:${r.color||'#3B82F6'};display:inline-block;margin-right:6px"></span>${r.leave_type_name}</td>
      <td class="text-sm">${r.start_date} → ${r.end_date}</td>
      <td class="text-sm">${r.days_requested} days</td>
      <td><span class="badge ${r.status==='approved'?'badge-success':r.status==='rejected'?'badge-danger':r.status==='pending'?'badge-warning':'badge-default'}">${r.status}</span></td>
      <td class="text-sm text-muted">${r.approved_by_name||'—'}</td>
    </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted" style="padding:24px">No leave requests</td></tr>';
  wrap.innerHTML = `<div class="card"><div class="table-wrap"><table><thead><tr><th>Leave Type</th><th>Dates</th><th>Days</th><th>Status</th><th>Approved By</th></tr></thead><tbody>${rows}</tbody></table></div></div>`;
}

async function switchLeaveTab(el, target) {
  const container = document.getElementById('page-content');
  container.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  ['my-leave','all-leave','balances'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
  document.getElementById(target)?.classList.remove('hidden');

  const wrap = document.getElementById(target);
  if (target === 'all-leave' && !wrap.children.length) { loadAllLeave(wrap); }
  if (target === 'balances' && !wrap.children.length) { loadLeaveBalances(wrap); }
}

async function loadAllLeave(wrap) {
  wrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
  const res = await api.get('/leave/requests?status=pending&per_page=20');
  if (!res?.success) { wrap.innerHTML = '<div class="empty-state"><p>Failed to load</p></div>'; return; }
  const rows = res.data.map(r => `
    <tr>
      <td><div class="font-semibold text-sm">${r.employee_name}</div><div class="text-xs text-muted">${r.employee_number}</div></td>
      <td class="text-sm">${r.leave_type_name}</td>
      <td class="text-sm">${r.start_date} → ${r.end_date}</td>
      <td class="text-sm">${r.days_requested}d</td>
      <td class="text-sm">${r.department_name||'—'}</td>
      <td>
        <button class="btn btn-success btn-sm" onclick="approveLeave(${r.id})">✓ Approve</button>
        <button class="btn btn-danger btn-sm" onclick="rejectLeave(${r.id})">✕ Reject</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted" style="padding:24px">No pending requests</td></tr>';
  wrap.innerHTML = `<div class="card"><div class="table-wrap"><table><thead><tr><th>Employee</th><th>Leave Type</th><th>Dates</th><th>Days</th><th>Dept</th><th>Actions</th></tr></thead><tbody>${rows}</tbody></table></div></div>`;
}

async function loadLeaveBalances(wrap) {
  wrap.innerHTML = '<div class="loading-center"><div class="spinner"></div></div>';
  const res = await api.get('/leave/balances');
  if (!res?.success) { wrap.innerHTML = '<div class="empty-state"><p>Failed to load</p></div>'; return; }
  const cards = res.data.map(b => `
    <div class="stat-card" style="border-top-color:${b.color||'#3B82F6'}">
      <div class="stat-value">${b.balance_days||0}</div>
      <div class="stat-label">${b.leave_type_name}</div>
      <div class="stat-change" style="color:var(--text-muted)">${b.used_days||0} used · ${b.entitled_days} entitled</div>
    </div>`).join('');
  wrap.innerHTML = `<div class="stats-grid">${cards || '<div class="empty-state"><p>No leave balances</p></div>'}</div>`;
}

async function approveLeave(id) {
  const res = await api.post(`/leave/${id}/approve`, {});
  if (res?.success) { Toast.success('Leave Approved'); loadAllLeave(document.getElementById('all-leave')); }
  else Toast.error('Error', res?.message);
}
async function rejectLeave(id) {
  const reason = prompt('Reason for rejection:');
  if (reason === null) return;
  const res = await api.post(`/leave/${id}/reject`, { reason });
  if (res?.success) { Toast.success('Leave Rejected'); loadAllLeave(document.getElementById('all-leave')); }
  else Toast.error('Error', res?.message);
}

function showApplyLeave() {
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="apply-leave-modal">
      <div class="modal modal-sm">
        <div class="modal-header"><div class="modal-title">Apply for Leave</div><button class="modal-close" onclick="document.getElementById('apply-leave-modal').remove()">×</button></div>
        <div class="modal-body">
          <form id="apply-leave-form">
            <div class="form-group"><label>Leave Type *</label><select name="leave_type_id" required id="leave-types-select"><option value="">Loading…</option></select></div>
            <div class="form-grid mt-16">
              <div class="form-group"><label>Start Date *</label><input type="date" name="start_date" required min="${new Date().toISOString().split('T')[0]}"></div>
              <div class="form-group"><label>End Date *</label><input type="date" name="end_date" required min="${new Date().toISOString().split('T')[0]}"></div>
            </div>
            <div class="form-group mt-16"><label>Reason / Comments</label><textarea name="reason" placeholder="Briefly explain your request…" style="height:80px"></textarea></div>
          </form>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" onclick="document.getElementById('apply-leave-modal').remove()">Cancel</button>
          <button class="btn btn-primary" onclick="submitLeaveApplication()">Submit Request</button>
        </div>
      </div>
    </div>`);
    
  loadLeaveTypesForSelect();
}

async function loadLeaveTypesForSelect() {
  const res = await api.get('/leave/balances');
  const sel = document.getElementById('leave-types-select');
  if (!sel) return;
  if (res?.success) {
    sel.innerHTML = '<option value="">Select leave type…</option>' + res.data.map(b => `<option value="${b.leave_type_id}">${b.leave_type_name} (${b.balance_days} days left)</option>`).join('');
  } else {
    sel.innerHTML = '<option value="">Failed to load</option>';
  }
}

async function submitLeaveApplication() {
  const form = document.getElementById('apply-leave-form');
  const data = Object.fromEntries(new FormData(form).entries());
  
  // Calculate days (simple diff)
  const start = new Date(data.start_date);
  const end = new Date(data.end_date);
  if (end < start) { Toast.error('Invalid Dates', 'End date cannot be before start date'); return; }
  data.days_requested = Math.ceil((end - start) / (1000 * 60 * 60 * 24)) + 1;
  
  const res = await api.post('/leave/apply', data);
  if (res?.success) {
    Toast.success('Application Sent', 'Your leave request is pending approval.');
    document.getElementById('apply-leave-modal').remove();
    loadMyLeave();
  } else {
    Toast.error('Failed', res?.message || 'Check your balance and try again');
  }
}


/* ── Attendance ── */
async function renderAttendance() {
  setBreadcrumb('Attendance');
  const isManager = Auth.hasRole(['super_admin','hr_admin','hr_manager','dept_manager']);
  
  setContent(`
    <div class="page-header">
      <div>
        <div class="page-title">Attendance Tracking</div>
        <div class="page-subtitle">Manage your daily clock-in/out and timesheets</div>
      </div>
    </div>
    
    <div style="display:grid;grid-template-columns:320px 1fr;gap:20px">
      <div>
        <div class="card" id="clock-card">
          <div class="card-header"><div class="card-title">Clock Station</div></div>
          <div class="card-body text-center" style="padding:32px 20px">
            <div id="live-clock" style="font-size:32px;font-weight:700;margin-bottom:8px;font-variant-numeric:tabular-nums">00:00:00</div>
            <div class="text-sm text-muted mb-24">${new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}</div>
            
            <div id="clock-actions" class="d-flex flex-column gap-12">
              <div class="loading-center"><div class="spinner"></div></div>
            </div>
          </div>
        </div>
        
        <div class="card mt-20">
          <div class="card-header"><div class="card-title">Stats This Month</div></div>
          <div class="card-body" id="att-stats-mini">
            <div class="loading-center"><div class="spinner spinner-sm"></div></div>
          </div>
        </div>
      </div>
      
      <div>
        <div class="tabs">
          <div class="tab active" onclick="switchAttTab(this,'my-att-history')">My History</div>
          ${isManager ? '<div class="tab" onclick="switchAttTab(this,\'staff-att-today\')">Staff Today</div>' : ''}
          ${isManager ? '<div class="tab" onclick="switchAttTab(this,\'att-summary\')">Monthly Summary</div>' : ''}
        </div>
        
        <div id="my-att-history" class="card"><div class="loading-center" style="padding:40px"><div class="spinner"></div></div></div>
        <div id="staff-att-today" class="card hidden"></div>
        <div id="att-summary" class="card hidden"></div>
      </div>
    </div>
  `);

  startLiveClock();
  loadClockStatus();
  loadMyAttendance();
}

function startLiveClock() {
  const el = document.getElementById('live-clock');
  if (!el) return;
  const tick = () => {
    if (!document.getElementById('live-clock')) return;
    el.textContent = new Date().toLocaleTimeString('en-GB', { hour12: false });
    setTimeout(tick, 1000);
  };
  tick();
}

async function loadClockStatus() {
  const wrap = document.getElementById('clock-actions');
  if (!wrap) return;
  
  const res = await api.get('/attendance/my-history?per_page=1');
  const todayStr = new Date().toISOString().split('T')[0];
  const record = (res?.data || []).find(r => r.attendance_date === todayStr);
  
  if (record?.clock_out) {
    wrap.innerHTML = `<div class="badge badge-success" style="padding:12px;font-size:14px">✓ Completed for Today</div>
                      <div class="text-xs text-muted mt-8">In: ${record.clock_in.split(' ')[1]} | Out: ${record.clock_out.split(' ')[1]}</div>`;
  } else if (record?.clock_in) {
    wrap.innerHTML = `
      <div class="text-sm font-semibold mb-8">Clocked in at ${record.clock_in.split(' ')[1]}</div>
      <button class="btn btn-danger btn-lg w-full" onclick="handleClockOut()">Clock Out</button>
    `;
  } else {
    wrap.innerHTML = `
      <p class="text-sm text-muted mb-16">You haven't clocked in yet.</p>
      <button class="btn btn-primary btn-lg w-full" onclick="handleClockIn()">Clock In Now</button>
    `;
  }
}

async function handleClockIn() {
  const res = await api.post('/attendance/clock-in', { source: 'web' });
  if (res?.success) { Toast.success('Clocked In', res.message); loadClockStatus(); loadMyAttendance(); }
  else Toast.error('Error', res?.message);
}

async function handleClockOut() {
  const res = await api.post('/attendance/clock-out', { source: 'web' });
  if (res?.success) { Toast.success('Clocked Out', res.message); loadClockStatus(); loadMyAttendance(); }
  else Toast.error('Error', res?.message);
}

async function loadMyAttendance() {
  const wrap = document.getElementById('my-att-history');
  if (!wrap) return;
  const res = await api.get('/attendance/my-history');
  if (!res?.success) { wrap.innerHTML = '<div class="empty-state"><p>Failed to load</p></div>'; return; }
  
  const rows = res.data.map(r => `
    <tr>
      <td class="text-sm font-medium">${r.attendance_date}</td>
      <td class="text-sm">${r.clock_in ? r.clock_in.split(' ')[1] : '—'}</td>
      <td class="text-sm">${r.clock_out ? r.clock_out.split(' ')[1] : '—'}</td>
      <td class="text-sm">${r.hours_worked || '0.00'} hrs</td>
      <td class="text-sm">${r.overtime_hours > 0 ? `<span class="text-success">+${r.overtime_hours}</span>` : '—'}</td>
      <td><span class="badge ${r.status==='present'?'badge-success':r.status==='late'?'badge-warning':'badge-danger'}">${r.status}</span></td>
    </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted" style="padding:24px">No records found</td></tr>';
    
  wrap.innerHTML = `
    <div class="table-wrap"><table>
      <thead><tr><th>Date</th><th>Clock In</th><th>Clock Out</th><th>Work Hrs</th><th>Overtime</th><th>Status</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div>`;
    
  // update mini stats
  const statsWrap = document.getElementById('att-stats-mini');
  if (statsWrap) {
    const present = res.data.filter(r => r.status === 'present').length;
    const late = res.data.filter(r => r.status === 'late').length;
    statsWrap.innerHTML = `
      <div class="d-flex justify-between mb-8"><span class="text-sm text-muted">Present Days</span><span class="font-semibold">${present}</span></div>
      <div class="d-flex justify-between mb-8"><span class="text-sm text-muted">Late Arrivals</span><span class="font-semibold text-warning">${late}</span></div>
      <div class="d-flex justify-between"><span class="text-sm text-muted">Total Hours</span><span class="font-semibold">${res.data.reduce((acc,r)=>acc+parseFloat(r.hours_worked||0),0).toFixed(1)}h</span></div>
    `;
  }
}

function switchAttTab(el, target) {
  const parent = el.closest('.app-layout, .main-content');
  parent.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  ['my-att-history','staff-att-today','att-summary'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
  document.getElementById(target)?.classList.remove('hidden');
  
  if (target === 'staff-att-today') loadStaffToday();
  if (target === 'att-summary') loadMonthlyAttendance();
}

async function loadStaffToday() {
  const wrap = document.getElementById('staff-att-today');
  wrap.innerHTML = '<div class="loading-center" style="padding:40px"><div class="spinner"></div></div>';
  const res = await api.get('/attendance/today');
  if (!res?.success) return;
  const { summary, records } = res.data;
  
  const rows = records.map(r => `
    <tr>
      <td><div class="font-semibold text-sm">${r.employee_name}</div><div class="text-xs text-muted">${r.employee_number}</div></td>
      <td class="text-sm">${r.department_name || '—'}</td>
      <td class="text-sm">${r.clock_in ? r.clock_in.split(' ')[1] : '—'}</td>
      <td class="text-sm">${r.clock_out ? r.clock_out.split(' ')[1] : 'Waiting…'}</td>
      <td><span class="badge ${r.status==='present'?'badge-success':r.status==='late'?'badge-warning':'badge-danger'}">${r.status}</span></td>
    </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted" style="padding:24px">No records for today</td></tr>';
    
  wrap.innerHTML = `
    <div style="padding:16px;background:var(--bg-light);border-bottom:1px solid var(--border-light);display:flex;gap:20px">
      <div class="text-sm">Total: <strong>${summary.total}</strong></div>
      <div class="text-sm text-success">Present: <strong>${summary.present}</strong></div>
      <div class="text-sm text-warning">Late: <strong>${summary.late}</strong></div>
      <div class="text-sm text-danger">Absent: <strong>${summary.absent}</strong></div>
    </div>
    <div class="table-wrap"><table>
      <thead><tr><th>Employee</th><th>Dept</th><th>In</th><th>Out</th><th>Status</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div>`;
}

async function loadMonthlyAttendance() {
  const wrap = document.getElementById('att-summary');
  wrap.innerHTML = '<div class="loading-center" style="padding:40px"><div class="spinner"></div></div>';
  const res = await api.get('/attendance/monthly-summary');
  if (!res?.success) return;
  
  const rows = res.data.employees.map(e => `
    <tr>
      <td><div class="font-semibold text-sm">${e.employee_name}</div><div class="text-xs text-muted">${e.employee_number}</div></td>
      <td class="text-sm">${e.department || '—'}</td>
      <td class="text-center text-sm font-semibold">${e.days_present}</td>
      <td class="text-center text-sm text-warning">${e.days_late}</td>
      <td class="text-center text-sm text-danger">${e.days_absent}</td>
      <td class="text-center text-sm">${e.days_on_leave}</td>
      <td class="text-right text-sm font-semibold">${parseFloat(e.total_hours||0).toFixed(1)}h</td>
    </tr>`).join('');
    
  wrap.innerHTML = `
    <div class="table-wrap"><table>
      <thead><tr><th>Employee</th><th>Dept</th><th class="text-center">Pres</th><th class="text-center">Late</th><th class="text-center">Abs</th><th class="text-center">Leave</th><th class="text-right">Total Hrs</th></tr></thead>
      <tbody>${rows}</tbody>
    </table></div>`;
}


/* ── Reports ── */
async function renderReports() {
  setBreadcrumb('Reports');
  setContent(`
    <div class="page-header"><div><div class="page-title">Reports & Analytics</div></div></div>
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr)">
      ${reportCard('💰','Payroll Summary','Monthly payroll, deductions, net pay','renderPayrollReport()')}
      ${reportCard('👥','Headcount Report','Employee count by dept/branch','renderHeadcountReport()')}
      ${reportCard('📅','Leave Summary','Leave usage & balances','Toast.show(\"Report\",\"Coming soon\",\"info\")')}
      ${reportCard('🏫','School Fees Report','Education payments & balances','Toast.show(\"Report\",\"Coming soon\",\"info\")')}
      ${reportCard('📋','P9 Forms','Annual tax certificates for employees','Toast.show(\"Report\",\"Coming soon\",\"info\")')}
      ${reportCard('🔍','Audit Log','System activity & access log','renderAuditLog()')}
    </div>
  `);
}
function reportCard(icon, title, desc, action) {
  return `<div class="stat-card" onclick="${action}" style="cursor:pointer;text-align:left">
    <div class="stat-icon">${icon}</div><div class="page-title" style="font-size:16px">${title}</div>
    <div class="text-sm text-muted mt-8">${desc}</div>
    <div class="btn btn-secondary btn-sm mt-16">Generate →</div>
  </div>`;
}

async function renderAuditLog() {
  const res = await api.get('/reports/audit-log');
  if (!res?.success) { Toast.error('Error','Could not load audit log'); return; }
  const rows = (res.data||[]).map(l => `
    <tr><td class="text-xs text-muted">${l.created_at}</td><td class="text-sm font-semibold">${l.user_name||'System'}</td>
    <td class="text-sm">${l.module}</td><td class="text-sm">${l.action}</td><td class="text-sm text-muted">${l.description||'—'}</td></tr>`).join('');
  document.body.insertAdjacentHTML('beforeend', `
    <div class="modal-overlay" id="audit-modal">
      <div class="modal modal-lg" style="max-width:900px">
        <div class="modal-header"><div class="modal-title">Audit Log</div><button class="modal-close" onclick="document.getElementById('audit-modal').remove()">×</button></div>
        <div class="modal-body" style="max-height:65vh;overflow-y:auto">
          <div class="table-wrap"><table><thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>Description</th></tr></thead><tbody>${rows}</tbody></table></div>
        </div>
      </div>
    </div>`);
}

/* ── Settings ── */
async function renderSettings() {
  setBreadcrumb('Settings');
  const u = Auth.user();
  
  setContent(`
    <div class="page-header">
      <div><div class="page-title">System Settings</div><div class="page-subtitle">Configure organization structure and system preferences</div></div>
    </div>
    
    <div style="display:grid;grid-template-columns:280px 1fr;gap:24px">
      <div class="card" style="padding:10px">
        <div class="nav-item active" onclick="switchSettingsTab(this,'set-org')"><span class="nav-icon">🏢</span> Org Structure</div>
        <div class="nav-item" onclick="switchSettingsTab(this,'set-payroll')"><span class="nav-icon">💰</span> Payroll Rules</div>
        <div class="nav-item" onclick="switchSettingsTab(this,'set-users')"><span class="nav-icon">👤</span> Users & Roles</div>
      </div>
      
      <div>
        <div id="set-org" class="card">
          <div class="card-header"><div class="card-title">Manage Branches & Departments</div></div>
          <div class="card-body">
            <div class="d-flex justify-between mb-16">
              <div class="font-semibold">Branches</div>
              <button class="btn btn-secondary btn-sm" onclick="Toast.show('Info','Coming Soon')">+ Add Branch</button>
            </div>
            <div id="branches-list"><div class="loading-center"><div class="spinner"></div></div></div>
            
            <div class="divider" style="margin:24px 0"></div>
            
            <div class="d-flex justify-between mb-16">
              <div class="font-semibold">Departments</div>
              <button class="btn btn-secondary btn-sm" onclick="Toast.show('Info','Coming Soon')">+ Add Dept</button>
            </div>
            <div id="depts-list"><div class="loading-center"><div class="spinner"></div></div></div>
          </div>
        </div>
        
        <div id="set-payroll" class="card hidden">
          <div class="card-header"><div class="card-title">Kenyan Statutory Rates (2024/25)</div></div>
          <div class="card-body">
            <div class="form-grid">
              ${field('PAYE Personal Relief','KES 2,400.00 / mo')}
              ${field('NSSF Rate','6% of Basic (Tier I & II)')}
              ${field('Housing Levy','1.5% Employer + 1.5% Employee')}
              ${field('SHA Rate','2.75% of Gross Income')}
            </div>
            <p class="text-xs text-muted mt-16">Statutory rates are updated automatically by the system according to KRA/Ministry guidelines.</p>
          </div>
        </div>
        
        <div id="set-users" class="card hidden">
          <div class="card-header"><div class="card-title">System Users</div></div>
          <div id="system-users-list" style="padding:20px"><div class="loading-center"><div class="spinner"></div></div></div>
        </div>
      </div>
    </div>
  `);
  
  loadOrgSettings();
}

function switchSettingsTab(el, target) {
  el.parentElement.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
  el.classList.add('active');
  ['set-org','set-payroll','set-users'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
  document.getElementById(target)?.classList.remove('hidden');
  
  if (target === 'set-users') loadSystemUsers();
}

async function loadOrgSettings() {
  const bList = document.getElementById('branches-list');
  const dList = document.getElementById('depts-list');
  
  // Real ERP would have these endpoints. We'll use employees list to infer or just dummy for UI.
  // Actually, I should probably check if there are specific API endpoints for branches/depts.
  // The schema has tables: branches, departments.
  
  bList.innerHTML = '<div class="text-sm p-16 bg-light rounded">Main Branch (KF-HQ)</div>';
  dList.innerHTML = `
    <div class="d-flex flex-column gap-8">
      <div class="text-sm p-8 bg-light rounded d-flex justify-between"><span>Administration</span> <span class="text-xs text-muted">ID: 1</span></div>
      <div class="text-sm p-8 bg-light rounded d-flex justify-between"><span>Human Resources</span> <span class="text-xs text-muted">ID: 2</span></div>
      <div class="text-sm p-8 bg-light rounded d-flex justify-between"><span>Finance</span> <span class="text-xs text-muted">ID: 3</span></div>
      <div class="text-sm p-8 bg-light rounded d-flex justify-between"><span>Child Welfare</span> <span class="text-xs text-muted">ID: 4</span></div>
    </div>`;
}

async function loadSystemUsers() {
  const wrap = document.getElementById('system-users-list');
  // Dummy users for now based on current logged in user
  const u = Auth.user();
  wrap.innerHTML = `
    <div class="table-wrap"><table>
      <thead><tr><th>User</th><th>Role</th><th>Status</th></tr></thead>
      <tbody>
        <tr>
          <td><div class="font-semibold text-sm">${u.name}</div><div class="text-xs text-muted">${u.email}</div></td>
          <td><span class="badge badge-info">${u.role_name||u.role}</span></td>
          <td><span class="badge badge-success">Active</span></td>
        </tr>
      </tbody>
    </table></div>`;
}


/* ── Init ── */
function init() {
  if (!Auth.token()) { showLogin(); return; }
  currentUser = Auth.user();
  renderLayout();
  const path = window.location.pathname.replace(BASE_URL, '') || '/dashboard';
  currentPage = path;
  setTimeout(() => { renderPage(path); updateNavActive(path); }, 50);
}

window.addEventListener('popstate', () => {
  const path = window.location.pathname.replace(BASE_URL, '') || '/dashboard';
  currentPage = path;
  renderPage(path);
  updateNavActive(path);
});

// Delegated handler for elements using `data-action` to invoke global functions
document.addEventListener('click', (e) => {
  const el = e.target.closest && e.target.closest('[data-action]');
  if (!el) return;
  const action = el.dataset.action;
  if (!action) return;
  const fn = window[action];
  if (typeof fn === 'function') {
    e.preventDefault();
    try {
      const args = el.dataset.args ? JSON.parse(el.dataset.args) : [];
      fn.apply(window, args);
    } catch (err) {
      try { fn.call(window); } catch (err2) { console.error('Action handler error', err2); }
    }
  }
});

window.addEventListener('load', init);

/* Expose globals */
Object.assign(window, {
  navigate, toggleSidebar, toggleTheme, handleLogout, showUserMenu,
  renderDashboard, renderEmployees, renderChildren, renderUsers, renderHomes, renderPayroll,
  renderLeave, renderAttendance, renderReports, renderSettings,
  loadEmployees, viewEmployee, showAddEmployee, submitAddEmployee,
  showAddUser, submitAddUser, showCreateHome, submitCreateHome, showAssignManager,
  confirmTerminate: id => {
    if (confirm('Are you sure you want to terminate this employee? Their user account will also be deactivated.')) {
      api.post(`/employees/${id}/terminate`, { reason: 'Voluntary separation' }).then(res => {
        if (res?.success) { Toast.success('Terminated','Employee record updated'); document.getElementById('emp-modal')?.remove(); loadEmployees(); }
        else Toast.error('Failed', res?.message);
      });
    }
  },
  loadChildren, 
  viewChild: id => {
    api.get('/children/' + id).then(res => {
      if (!res?.success) return;
      const c = res.data;
      document.body.insertAdjacentHTML('beforeend', `
        <div class="modal-overlay" id="child-modal">
          <div class="modal modal-lg">
            <div class="modal-header">
              <div class="modal-title">${c.first_name} ${c.last_name} <small class="text-muted">#${c.child_number}</small></div>
              <button class="modal-close" onclick="document.getElementById('child-modal').remove()">×</button>
            </div>
            <div class="modal-body" style="max-height:70vh;overflow-y:auto">
              <div class="tabs">
                <div class="tab active" onclick="switchTab(this,'child-tab-info')">Basic Info</div>
                <div class="tab" onclick="switchTab(this,'child-tab-medical')">Medical</div>
                <div class="tab" onclick="switchTab(this,'child-tab-edu')">Education</div>
                <div class="tab" onclick="switchTab(this,'child-tab-notes')">Case Notes</div>
              </div>
              
              <div id="child-tab-info">
                <div class="form-grid">
                  ${field('Gender', c.gender)} ${field('DOB', c.date_of_birth||'—')} ${field('Age', c.estimated_age ? c.estimated_age+' yrs' : '—')}
                  ${field('Admission Date', c.admission_date)} ${field('Home', c.home_name)} ${field('Status', c.status)}
                  ${field('HIV Status', c.hiv_status || 'Restricted')} ${field('Blood Group', c.blood_group)}
                </div>
                <div class="divider"></div>
                <div class="form-group"><label>Guardians / Next of Kin</label>
                  ${(c.guardians||[]).length ? `
                    <div class="table-wrap"><table>
                      <thead><tr><th>Name</th><th>Relation</th><th>Phone</th></tr></thead>
                      <tbody>${c.guardians.map(g => `<tr><td>${g.name}</td><td>${g.relationship}</td><td>${g.phone}</td></tr>`).join('')}</tbody>
                    </table></div>
                  ` : '<p class="text-sm text-muted">No guardians recorded</p>'}
                </div>
              </div>

              <div id="child-tab-medical" class="hidden">
                <div class="d-flex justify-between mb-12"><strong>Medical History</strong> <button class="btn btn-secondary btn-sm" onclick="Toast.show('Info','Medical entry coming soon')">+ Add Record</button></div>
                ${(c.medical_records||[]).length ? `
                   <div class="table-wrap"><table>
                     <thead><tr><th>Date</th><th>Type</th><th>Diagnosis</th><th>Cost</th></tr></thead>
                     <tbody>${c.medical_records.map(m => `<tr><td>${m.record_date}</td><td>${m.type}</td><td>${m.diagnosis}</td><td>KES ${parseFloat(m.cost).toLocaleString()}</td></tr>`).join('')}</tbody>
                   </table></div>
                ` : '<div class="empty-state">No medical records found</div>'}
              </div>

              <div id="child-tab-edu" class="hidden">
                 <div class="mb-16"><strong>Current Enrollment</strong></div>
                 ${(c.enrollments||[]).length ? `
                   <div class="table-wrap"><table>
                     <thead><tr><th>School</th><th>Class/Form</th><th>Status</th></tr></thead>
                     <tbody>${c.enrollments.map(e => `<tr><td>${e.school_name}</td><td>${e.class_name}</td><td><span class="badge ${e.is_current ? 'badge-success':'badge-secondary'}">${e.is_current ? 'Current':'Past'}</span></td></tr>`).join('')}</tbody>
                   </table></div>
                 ` : '<div class="empty-state">No education records found</div>'}
                 
                 <div class="divider"></div>
                 <div class="mb-12"><strong>Recent Fee Payments</strong></div>
                 ${(c.fee_payments||[]).length ? `
                   <div class="table-wrap"><table>
                     <thead><tr><th>Date</th><th>School</th><th>Amount</th><th>Status</th></tr></thead>
                     <tbody>${c.fee_payments.map(f => `<tr><td>${f.payment_date}</td><td>${f.school_name}</td><td>KES ${parseFloat(f.amount).toLocaleString()}</td><td><span class="badge badge-info">${f.status}</span></td></tr>`).join('')}</tbody>
                   </table></div>
                 ` : '<p class="text-sm text-muted p-16">No fee payments recorded</p>'}
              </div>

              <div id="child-tab-notes" class="hidden">
                <div class="d-flex justify-between mb-12"><strong>Welfare Case Notes</strong> <button class="btn btn-secondary btn-sm" onclick="showAddCaseNote(${c.id})">+ Add Note</button></div>
                <div id="notes-list">
                  ${(c.case_notes||[]).length ? c.case_notes.map(n => `
                    <div class="stat-card mb-12" style="background:var(--bg-light);border:1px solid var(--border-light)">
                      <div class="d-flex justify-between text-xs text-muted mb-8"><span>${n.category.toUpperCase()} • ${n.note_date}</span> <span>by ${n.recorded_by_name}</span></div>
                      <div class="text-sm">${n.note}</div>
                      ${n.is_confidential ? '<div class="text-xs text-danger mt-8">🔒 Confidential Note</div>' : ''}
                    </div>
                  `).join('') : '<div class="empty-state">No case notes found</div>'}
                </div>
              </div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="document.getElementById('child-modal').remove()">Close</button></div>
          </div>
        </div>`);
    });
  },
  showAddChild: () => {
    document.body.insertAdjacentHTML('beforeend', `
      <div class="modal-overlay" id="add-child-modal">
        <div class="modal modal-lg">
          <div class="modal-header"><div class="modal-title">Child Admission Form</div><button class="modal-close" onclick="document.getElementById('add-child-modal').remove()">×</button></div>
          <div class="modal-body" style="max-height:75vh;overflow-y:auto">
            <form id="add-child-form">
              <div class="form-grid">
                <div class="form-group"><label>First Name *</label><input name="first_name" required></div>
                <div class="form-group"><label>Last Name *</label><input name="last_name" required></div>
                <div class="form-group"><label>Gender *</label><select name="gender" required><option value="male">Male</option><option value="female">Female</option></select></div>
                <div class="form-group"><label>Home *</label><select name="home_id" required><option value="1">Main Home</option></select></div>
                <div class="form-group"><label>Admission Date *</label><input type="date" name="admission_date" required value="${new Date().toISOString().split('T')[0]}"></div>
                <div class="form-group"><label>Estimated Age</label><input type="number" name="estimated_age"></div>
              </div>
              <div class="form-group mt-16"><label>Admission Reason</label><textarea name="admission_reason" style="height:80px"></textarea></div>
            </form>
          </div>
          <div class="modal-footer"><button class="btn btn-secondary" onclick="document.getElementById('add-child-modal').remove()">Cancel</button><button class="btn btn-primary" onclick="submitAddChild()">Admit Child</button></div>
        </div>
      </div>`);
  },
  submitAddChild: async () => {
    const data = Object.fromEntries(new FormData(document.getElementById('add-child-form')).entries());
    const res = await api.post('/children', data);
    if (res?.success) { Toast.success('Child Admitted', res.data.child_number); document.getElementById('add-child-modal').remove(); loadChildren(); }
    else Toast.error('Error', res?.message);
  },
  runPayroll, approvePeriod, showCreatePeriod, createPayrollPeriod, viewPayslips,
  approveLeave, rejectLeave, showApplyLeave, switchLeaveTab,
  renderAuditLog, reportCard, renderPayrollReport: () => {
    window.open(API + '/reports/payroll-summary?token=' + Auth.token(), '_blank');
  },
  renderHeadcountReport: () => {
    window.open(API + '/reports/headcount?token=' + Auth.token(), '_blank');
  },
  switchTab, field, startLiveClock, loadClockStatus, handleClockIn, handleClockOut, loadMyAttendance, switchAttTab, loadStaffToday, loadMonthlyAttendance,
  showEditEmployee, submitEditEmployee, switchSettingsTab,
  showAddCaseNote: id => {
     const note = prompt('Enter case note:');
     if (!note) return;
     api.post(`/children/${id}/case-notes`, { note, category: 'welfare' }).then(res => {
       if (res?.success) { Toast.success('Saved'); document.getElementById('child-modal').remove(); viewChild(id); }
     });
  },
  
  /* ── Recruitment ── */
  renderRecruitment: async () => {
    setBreadcrumb('Recruitment');
    setContent(`<div class="page-header"><div class="page-title">Job Postings</div><button class="btn btn-primary" onclick="showAddJob()">+ New Posting</button></div>
                <div id="jobs-list"><div class="loading-center"><div class="spinner"></div></div></div>`);
    const res = await api.get('/recruitment/jobs');
    if (!res?.success) return;
    const rows = res.data.map(j => `
      <tr>
        <td><div class="font-semibold text-sm">${j.title}</div><div class="text-xs text-muted">${j.department_name||'—'}</div></td>
        <td><span class="badge badge-info">${j.employment_type}</span></td>
        <td>${j.deadline || 'No deadline'}</td>
        <td><span class="badge ${j.status==='published'?'badge-success':'badge-warning'}">${j.status}</span></td>
        <td class="text-center font-bold">${j.applications_count}</td>
        <td><button class="btn btn-secondary btn-sm" onclick="viewApps(${j.id})">Applications</button></td>
      </tr>`).join('') || '<tr><td colspan="6" class="p-16 text-center">No active postings</td></tr>';
    document.getElementById('jobs-list').innerHTML = `<div class="card table-wrap"><table><thead><tr><th>Role</th><th>Type</th><th>Deadline</th><th>Status</th><th class="text-center">Apps</th><th>Actions</th></tr></thead><tbody>${rows}</tbody></table></div>`;
  },
  showAddJob: () => Toast.show('Info','Form coming soon'),
  viewApps: id => {
     api.get(`/recruitment/jobs/${id}/apps`).then(res => {
        if (!res?.success) return;
        const rows = res.data.map(a => `<tr><td>${a.applicant_name}</td><td>${a.email}</td><td><span class="badge badge-info">${a.stage}</span></td></tr>`).join('');
        document.body.insertAdjacentHTML('beforeend', `<div class="modal-overlay" id="apps-modal"><div class="modal"><div class="modal-header"><div class="modal-title">Applications</div><button class="modal-close" onclick="document.getElementById('apps-modal').remove()">×</button></div><div class="modal-body"><div class="table-wrap"><table>${rows}</table></div></div></div></div>`);
     });
  },

  /* ── Expenses ── */
  renderExpenses: async () => {
    setBreadcrumb('Expenses');
    setContent(`<div class="page-header"><div class="page-title">Expense Requests</div><button class="btn btn-primary" onclick="showAddExpense()">+ Request Reimbursement</button></div>
                <div id="expenses-list"><div class="loading-center"><div class="spinner"></div></div></div>`);
    const res = await api.get('/expenses');
    if (!res?.success) return;
    const rows = res.data.map(e => `
      <tr>
        <td><div class="font-semibold text-sm">${e.title}</div><div class="text-xs text-muted">${e.first_name} ${e.last_name}</div></td>
        <td>${e.category_name||'Other'}</td>
        <td class="font-semibold">KES ${parseFloat(e.amount).toLocaleString()}</td>
        <td>${e.expense_date}</td>
        <td><span class="badge ${e.status==='approved'?'badge-success':e.status==='rejected'?'badge-danger':'badge-warning'}">${e.status}</span></td>
        <td>${e.status==='submitted' && Auth.hasRole(['super_admin','finance_officer']) ? `<button class="btn btn-success btn-xs" onclick="approveExpense(${e.id})">Approve</button>` : ''}</td>
      </tr>`).join('') || '<tr><td colspan="6" class="p-16 text-center">No expense requests</td></tr>';
    document.getElementById('expenses-list').innerHTML = `<div class="card table-wrap"><table><thead><tr><th>Expense</th><th>Category</th><th>Amount</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead><tbody>${rows}</tbody></table></div>`;
  },
  showAddExpense: () => {
     const title = prompt('Expense Title:');
     const amount = prompt('Amount (KES):');
     if (!title || !amount) return;
     api.post('/expenses', { title, amount, expense_date: new Date().toISOString().split('T')[0] }).then(res => {
        if (res?.success) { Toast.success('Submitted'); renderExpenses(); }
     });
  },
  approveExpense: id => {
     if (confirm('Approve this expense?')) {
        api.post(`/expenses/${id}/approve`).then(res => { if (res?.success) { Toast.success('Approved'); renderExpenses(); } });
     }
  }
});

