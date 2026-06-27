<?php
/**
 * Director layout partial.
 * Include at the top of each director view:
 *   $pageTitle   = 'Page Title';
 *   $activeNav   = 'homes';   // matches data-nav on nav items
 *   require __DIR__ . '/_layout.php';
 * Then close at the bottom with:
 *   require __DIR__ . '/_layout_end.php';
 */
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
$navItems = [
  ['href'=>'/director/dashboard',   'key'=>'dashboard',   'label'=>'Dashboard',       'icon'=>'grid'],
  ['href'=>'/director/homes',       'key'=>'homes',       'label'=>'Homes',            'icon'=>'home'],
  ['href'=>'/director/children',    'key'=>'children',    'label'=>'Children',         'icon'=>'users'],
  ['href'=>'/director/employees',   'key'=>'employees',   'label'=>'Employees',        'icon'=>'user'],
  ['href'=>'/director/attendance',  'key'=>'attendance',  'label'=>'Attendance',       'icon'=>'calendar'],
  ['href'=>'/director/leave',       'key'=>'leave',       'label'=>'Leave',            'icon'=>'file-text'],
  ['href'=>'/director/approvals',   'key'=>'approvals',   'label'=>'Approvals',        'icon'=>'check-circle'],
  ['href'=>'/director/budgets',     'key'=>'budgets',     'label'=>'Budgets',          'icon'=>'dollar'],
  ['href'=>'/director/payroll',     'key'=>'payroll',     'label'=>'Payroll',          'icon'=>'credit-card'],
  ['href'=>'/director/recruitment', 'key'=>'recruitment', 'label'=>'Recruitment',      'icon'=>'message'],
  ['href'=>'/director/logistics',   'key'=>'logistics',   'label'=>'Logistics',        'icon'=>'truck'],
  ['href'=>'/director/reports',     'key'=>'reports',     'label'=>'Monthly Reports',  'icon'=>'activity'],
  ['href'=>'/director/audit',       'key'=>'audit',       'label'=>'Audit Log',        'icon'=>'file'],
  ['href'=>'/director/users',       'key'=>'users',       'label'=>'Manage Users',     'icon'=>'user-plus'],
  ['href'=>'/director/settings',    'key'=>'settings',    'label'=>'Settings',         'icon'=>'settings'],
];
$sections = [
  'dashboard'   => 'Overview',
  'homes'       => 'Operations',
  'approvals'   => 'Finance',
  'recruitment' => 'HR & Staffing',
  'reports'     => 'Reports',
  'users'       => 'Admin',
];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= htmlspecialchars($pageTitle ?? 'Director') ?> — Kindfund</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css" />
  <style>
    :root{--sidebar-w:260px;--topbar-h:64px;--sidebar-bg:#0F1E3A}
    [data-theme="dark"]{--bg:#0A0F1E;--card:#111827;--border:#1E2A3A;--border-l:#1A2332;--text:#F1F5F9;--text-2:#CBD5E1;--muted:#94A3B8;--primary-l:rgba(30,80,213,.15);--sidebar-bg:#070C18}
    body{background:var(--bg,#F0F4FA);color:var(--text,#0F172A);font-family:'Inter',system-ui,sans-serif}
    .app{display:flex;min-height:100vh}
    /* Sidebar */
    .sidebar{width:var(--sidebar-w);background:var(--sidebar-bg);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;overflow-y:auto;overflow-x:hidden;transition:width .18s ease,left .18s ease}
    .sidebar.collapsed{width:72px}
    .sidebar-brand{padding:20px 20px 16px;display:flex;align-items:center;gap:12px;border-bottom:1px solid rgba(255,255,255,.08);flex-shrink:0}
    .brand-icon{width:40px;height:40px;flex-shrink:0;background:linear-gradient(135deg,#1E50D5,#7C3AED);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;font-weight:800}
    .brand-text{color:#fff;font-size:15px;font-weight:700;white-space:nowrap;overflow:hidden;transition:opacity .18s}
    .brand-text small{display:block;font-size:11px;font-weight:400;opacity:.6;margin-top:1px}
    .sidebar.collapsed .brand-text{opacity:0;pointer-events:none}
    .nav-section{padding:12px 16px 4px;color:rgba(255,255,255,.35);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;white-space:nowrap;overflow:hidden;transition:opacity .18s}
    .sidebar.collapsed .nav-section{opacity:0}
    .nav-item{display:flex;align-items:center;gap:12px;padding:10px 20px;margin:1px 8px;border-radius:10px;color:rgba(255,255,255,.7);font-size:14px;font-weight:500;cursor:pointer;transition:all .18s;white-space:nowrap;text-decoration:none}
    .nav-item:hover{background:rgba(255,255,255,.08);color:#fff}
    .nav-item.active{background:rgba(30,80,213,.7);color:#fff}
    .nav-item svg{flex-shrink:0;width:20px;height:20px}
    .nav-label{white-space:nowrap;overflow:hidden;transition:opacity .18s}
    .sidebar.collapsed .nav-label{opacity:0;pointer-events:none}
    .nav-badge{margin-left:auto;background:#DC2626;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;flex-shrink:0}
    .sidebar.collapsed .nav-badge{display:none}
    .sidebar-footer{padding:16px;border-top:1px solid rgba(255,255,255,.08);margin-top:auto}
    .u-card{display:flex;align-items:center;gap:10px;padding:10px;border-radius:10px;cursor:pointer;transition:background .18s}
    .u-card:hover{background:rgba(255,255,255,.08)}
    .u-av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#1E50D5,#7C3AED);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0}
    .u-info{flex:1;min-width:0;overflow:hidden;transition:opacity .18s}
    .sidebar.collapsed .u-info{opacity:0;pointer-events:none}
    .u-info .name{color:#fff;font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis}
    .u-info .role{color:rgba(255,255,255,.5);font-size:11px}
    /* Main */
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;transition:margin .18s}
    .main.expanded{margin-left:72px}
    /* Topbar */
    .topbar{height:var(--topbar-h);background:var(--card,#fff);border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;padding:0 28px;gap:16px;position:sticky;top:0;z-index:50;box-shadow:0 1px 3px rgba(0,0,0,.06)}
    .tb-left{display:flex;align-items:center;gap:12px;flex:1}
    .tb-right{display:flex;align-items:center;gap:8px}
    .toggle-btn{background:none;border:none;color:var(--muted,#64748B);padding:7px;border-radius:8px;cursor:pointer;transition:all .18s;display:flex;align-items:center}
    .toggle-btn:hover{background:var(--primary-l,#EBF0FF);color:#1E50D5}
    .breadcrumb{font-size:14px;color:var(--muted,#64748B)}
    .breadcrumb strong{color:var(--text,#0F172A);font-weight:600}
    .icon-btn{background:none;border:none;width:38px;height:38px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--muted,#64748B);cursor:pointer;transition:all .18s;position:relative}
    .icon-btn:hover{background:var(--primary-l,#EBF0FF);color:#1E50D5}
    .notif-dot{position:absolute;top:6px;right:6px;width:8px;height:8px;background:#DC2626;border-radius:50%;border:2px solid var(--card,#fff)}
    .page-content{flex:1;padding:28px}
    /* Mobile overlay */
    #mob-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:99}
    @media(max-width:768px){
      .sidebar{left:calc(-1 * var(--sidebar-w))}.sidebar.mobile-open{left:0}
      .main{margin-left:0!important}.page-content{padding:16px}
      .topbar{padding:0 16px}
      #mob-overlay.show{display:block}
    }
    ::-webkit-scrollbar{width:5px;height:5px}
    ::-webkit-scrollbar-thumb{background:var(--border,#E2E8F0);border-radius:3px}
  </style>
  <script>
  /* Bootstrap: runs before page content scripts */
  (function(){
    var BASE='<?= $appUrl ?>';
    var tk=localStorage.getItem('kf_access_token');
    if(!tk){window.location.href=BASE+'/login';}
    var u={};try{u=JSON.parse(localStorage.getItem('kf_user')||'{}');}catch(e){}
    if(u.role&&!['director','super_admin'].includes(u.role)){
      var rm={home_manager:'/manager/dashboard',finance_officer:'/finance/dashboard',super_admin:'/admin/dashboard'};
      if(rm[u.role]){window.location.href=BASE+rm[u.role];}
    }
    window.KF_API=BASE+'/api/v1';
    window.KF_BASE=BASE;
    window.kfH=function(json){var h={};if(json!==false)h['Content-Type']='application/json';if(tk)h['Authorization']='Bearer '+tk;return h;};
    window.kfToast=function(msg,type){
      var c=document.getElementById('kf-toasts');
      if(!c){setTimeout(function(){window.kfToast(msg,type);},100);return;}
      var el=document.createElement('div');
      el.style.cssText='background:var(--card,#fff);border:1px solid var(--border,#E2E8F0);border-radius:10px;padding:14px 18px;box-shadow:0 8px 24px rgba(0,0,0,.1);display:flex;align-items:center;gap:10px;font-size:13px;border-left:4px solid '+(type==='success'?'#059669':type==='error'?'#DC2626':type==='warning'?'#D97706':'#1E50D5');
      el.innerHTML='<span>'+({'success':'✅','error':'❌','warning':'⚠️','info':'ℹ️'}[type]||'ℹ️')+'</span><span style="flex:1">'+msg+'</span><button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-size:16px;color:#64748B">×</button>';
      c.appendChild(el);setTimeout(function(){el.remove();},5000);
    };
    // store user for views
    window.KF_USER=u;
  })();
  </script>
</head>
<body>
<div class="app">

<aside class="sidebar" id="kf-sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">K</div>
    <div class="brand-text">Kindfund<small>Director Portal</small></div>
  </div>
  <nav style="flex:1;padding:12px 0;overflow-y:auto">
<?php
$sectionKeys = array_keys($sections);
foreach ($navItems as $item):
  $key = $item['key'];
  // print section header before this item if it opens a section
  if (isset($sections[$key])):
?>
    <div class="nav-section"><?= $sections[$key] ?></div>
<?php endif; ?>
    <a href="<?= $appUrl . $item['href'] ?>" class="nav-item<?= ($activeNav ?? '') === $key ? ' active' : '' ?>">
      <?= _dirNavIcon($item['icon']) ?>
      <span class="nav-label"><?= $item['label'] ?></span>
      <?php if ($key === 'reports'): ?><span class="nav-badge" id="badge-reports" style="display:none">0</span><?php endif; ?>
    </a>
<?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="u-card">
      <div class="u-av" id="kf-av">DI</div>
      <div class="u-info">
        <div class="name" id="kf-name">Director</div>
        <div class="role">Director</div>
      </div>
    </div>
  </div>
</aside>
<div id="mob-overlay" onclick="kfSidebarClose()"></div>

<div class="main" id="kf-main">
  <header class="topbar">
    <div class="tb-left">
      <button class="toggle-btn" id="kf-toggle" aria-label="Toggle sidebar">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="breadcrumb">
        <a href="<?= $appUrl ?>/director/dashboard" style="color:var(--muted);text-decoration:none">Director</a>
        <span style="margin:0 4px;color:var(--muted)"> / </span>
        <strong><?= htmlspecialchars($pageTitle ?? '') ?></strong>
      </div>
    </div>
    <div class="tb-right">
      <button class="icon-btn" id="kf-theme" title="Toggle theme">
        <svg id="ico-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        <svg id="ico-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
      </button>
      <div style="width:1px;height:24px;background:var(--border,#E2E8F0)"></div>
      <div style="position:relative">
        <button class="u-av" id="kf-tb-av" style="width:32px;height:32px;font-size:12px;background:linear-gradient(135deg,#1E50D5,#7C3AED);border:none;cursor:pointer;border-radius:50%">DI</button>
        <div id="kf-user-menu" style="display:none;position:absolute;top:100%;right:0;margin-top:8px;background:var(--card,#fff);border:1px solid var(--border,#E2E8F0);border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.1);min-width:160px;z-index:1000;overflow:hidden">
          <button id="kf-logout-btn" style="width:100%;padding:10px 16px;background:none;border:none;text-align:left;font-size:13px;color:var(--text,#0F172A);cursor:pointer;display:flex;align-items:center;gap:8px;border-bottom:1px solid var(--border,#E2E8F0)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Logout</span>
          </button>
        </div>
      </div>
    </div>
  </header>
  <main class="page-content">
<?php
/* ── Icon helper ─────────────────────────────────────────────── */
function _dirNavIcon(string $name): string {
  $icons = [
    'grid'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
    'home'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
    'users'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>',
    'user'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    'calendar'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
    'file-text'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
    'check-circle'=> '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
    'dollar'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>',
    'credit-card' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
    'message'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>',
    'truck'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>',
    'activity'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
    'file'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>',
    'user-plus'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="23" y1="11" x2="17" y2="11"/><line x1="20" y1="8" x2="20" y2="14"/></svg>',
    'settings'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>',
  ];
  return $icons[$name] ?? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/></svg>';
}
?>
