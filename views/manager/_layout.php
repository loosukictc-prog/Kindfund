<?php
/**
 * Manager layout partial.
 * Usage at top of each manager view:
 *   $pageTitle = 'Page Title';
 *   $activeNav = 'employees';
 *   require __DIR__ . '/_layout.php';
 * Close with: require __DIR__ . '/_layout_end.php';
 */
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
$navItems = [
  ['href'=>'/manager/dashboard',  'key'=>'dashboard', 'label'=>'Dashboard',      'icon'=>'grid'],
  ['href'=>'/manager/reports',    'key'=>'reports',   'label'=>'Monthly Reports', 'icon'=>'activity', 'badge'=>true],
  ['href'=>'/manager/children',   'key'=>'children',  'label'=>'Children',        'icon'=>'users'],
  ['href'=>'/manager/employees',  'key'=>'employees', 'label'=>'Employees',       'icon'=>'user'],
  ['href'=>'/manager/attendance', 'key'=>'attendance','label'=>'Attendance',      'icon'=>'calendar'],
  ['href'=>'/manager/leave',      'key'=>'leave',     'label'=>'Leave',           'icon'=>'file-text'],
  ['href'=>'/manager/expenses',   'key'=>'expenses',  'label'=>'Expenses',        'icon'=>'dollar'],
  ['href'=>'/manager/settings',   'key'=>'settings',  'label'=>'Settings',        'icon'=>'settings'],
];
$sections = [
  'dashboard'  => 'Overview',
  'children'   => 'Operations',
  'expenses'   => 'Finance',
  'settings'   => 'Account',
];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= htmlspecialchars($pageTitle ?? 'Manager') ?> — Kindfund</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css" />
  <style>
    :root{--sidebar-w:240px;--topbar-h:64px;--sidebar-bg:#0F2027}
    [data-theme="dark"]{--bg:#0A0F1E;--card:#111827;--border:#1E2A3A;--text:#F1F5F9;--muted:#94A3B8;--primary-l:rgba(5,150,105,.15);--sidebar-bg:#060F0A}
    body{background:var(--bg,#F0F4FA);color:var(--text,#0F172A);font-family:'Inter',system-ui,sans-serif}
    .app{display:flex;min-height:100vh}
    .sidebar{width:var(--sidebar-w);background:var(--sidebar-bg);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;overflow-y:auto;overflow-x:hidden;transition:width .18s,left .18s}
    .sidebar.collapsed{width:68px}
    .sidebar-brand{padding:18px 18px 14px;display:flex;align-items:center;gap:12px;border-bottom:1px solid rgba(255,255,255,.08);flex-shrink:0}
    .brand-icon{width:38px;height:38px;flex-shrink:0;background:linear-gradient(135deg,#059669,#0284C7);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:17px;color:#fff;font-weight:800}
    .brand-text{color:#fff;font-size:14px;font-weight:700;white-space:nowrap;overflow:hidden;transition:opacity .18s}
    .brand-text small{display:block;font-size:11px;font-weight:400;opacity:.6;margin-top:1px}
    .sidebar.collapsed .brand-text{opacity:0;pointer-events:none}
    .nav-section{padding:12px 14px 4px;color:rgba(255,255,255,.35);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;white-space:nowrap;transition:opacity .18s}
    .sidebar.collapsed .nav-section{opacity:0}
    .nav-item{display:flex;align-items:center;gap:11px;padding:9px 18px;margin:1px 7px;border-radius:9px;color:rgba(255,255,255,.72);font-size:13px;font-weight:500;cursor:pointer;transition:all .18s;white-space:nowrap;text-decoration:none}
    .nav-item:hover{background:rgba(255,255,255,.09);color:#fff}
    .nav-item.active{background:rgba(5,150,105,.65);color:#fff}
    .nav-item svg{flex-shrink:0;width:18px;height:18px}
    .nav-label{white-space:nowrap;overflow:hidden;transition:opacity .18s}
    .sidebar.collapsed .nav-label{opacity:0;pointer-events:none}
    .nav-badge{margin-left:auto;background:#DC2626;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;flex-shrink:0}
    .sidebar.collapsed .nav-badge{display:none}
    .sidebar-footer{padding:14px;border-top:1px solid rgba(255,255,255,.08);margin-top:auto}
    .u-card{display:flex;align-items:center;gap:9px;padding:9px;border-radius:9px;cursor:pointer;transition:background .18s}
    .u-card:hover{background:rgba(255,255,255,.08)}
    .u-av{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#059669,#0284C7);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:12px;flex-shrink:0}
    .u-info{flex:1;min-width:0;overflow:hidden;transition:opacity .18s}
    .sidebar.collapsed .u-info{opacity:0;pointer-events:none}
    .u-info .name{color:#fff;font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis}
    .u-info .role{color:rgba(255,255,255,.5);font-size:11px}
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;transition:margin .18s}
    .main.expanded{margin-left:68px}
    .topbar{height:var(--topbar-h);background:var(--card,#fff);border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;padding:0 24px;gap:14px;position:sticky;top:0;z-index:50;box-shadow:0 1px 3px rgba(0,0,0,.06)}
    .tb-left{display:flex;align-items:center;gap:10px;flex:1}
    .tb-right{display:flex;align-items:center;gap:8px}
    .toggle-btn{background:none;border:none;color:var(--muted,#64748B);padding:7px;border-radius:8px;cursor:pointer;display:flex;align-items:center;transition:all .18s}
    .toggle-btn:hover{background:rgba(5,150,105,.1);color:#059669}
    .breadcrumb{font-size:13px;color:var(--muted,#64748B)}
    .breadcrumb strong{color:var(--text,#0F172A);font-weight:600}
    .icon-btn{background:none;border:none;width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--muted,#64748B);cursor:pointer;transition:all .18s}
    .icon-btn:hover{background:rgba(5,150,105,.1);color:#059669}
    .page-content{flex:1;padding:24px}
    #mob-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:99}
    @media(max-width:768px){
      .sidebar{left:calc(-1 * var(--sidebar-w))}.sidebar.mobile-open{left:0}
      .main{margin-left:0!important}.page-content{padding:14px}
      .topbar{padding:0 14px}
      #mob-overlay.show{display:block}
    }
    ::-webkit-scrollbar{width:5px;height:5px}
    ::-webkit-scrollbar-thumb{background:var(--border,#E2E8F0);border-radius:3px}
    /* Manager user menu dropdown */
    #mgUserMenu button:hover{background:var(--primary-l);color:var(--primary)}
  </style>
</head>
<body>
<div class="app">
<aside class="sidebar" id="mg-sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">M</div>
    <div class="brand-text">Kindfund<small>Manager Portal</small></div>
  </div>
  <nav style="flex:1;padding:10px 0;overflow-y:auto">
<?php foreach($navItems as $item): $key=$item['key']; if(isset($sections[$key])): ?>
    <div class="nav-section"><?= $sections[$key] ?></div>
<?php endif; ?>
    <a href="<?= $appUrl.$item['href'] ?>" class="nav-item<?= ($activeNav??'')===$key?' active':'' ?>">
      <?= _mgNavIcon($item['icon']) ?>
      <span class="nav-label"><?= $item['label'] ?></span>
      <?php if(!empty($item['badge'])): ?><span class="nav-badge" id="mg-badge-reports" style="display:none">0</span><?php endif; ?>
    </a>
<?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="u-card">
      <div class="u-av" id="mg-av">HM</div>
      <div class="u-info"><div class="name" id="mg-name">Manager</div><div class="role">Home Manager</div></div>
    </div>
  </div>
</aside>
<div id="mob-overlay" onclick="mgSidebarClose()"></div>
<div class="main" id="mg-main">
  <header class="topbar">
    <div class="tb-left">
      <button class="toggle-btn" id="mg-toggle" aria-label="Toggle sidebar">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="breadcrumb">
        <a href="<?= $appUrl ?>/manager/dashboard" style="color:var(--muted);text-decoration:none">Manager</a>
        <span style="margin:0 4px;color:var(--muted)">/</span>
        <strong><?= htmlspecialchars($pageTitle??'') ?></strong>
      </div>
    </div>
    <div class="tb-right">
      <button class="icon-btn" id="mg-theme" title="Toggle theme">
        <svg id="mg-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/></svg>
        <svg id="mg-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
      </button>
      <div style="width:1px;height:22px;background:var(--border,#E2E8F0)"></div>
      <div style="display:flex;align-items:center;gap:8px;position:relative">
        <button class="u-av" id="mg-tb-av" style="width:30px;height:30px;font-size:11px;border:none;cursor:pointer">HM</button>
        <script>
  // Dispatch a custom event to trigger data refresh on manager pages
  setInterval(function(){
    document.dispatchEvent(new Event('managerRefresh'));
  }, 30000); // 30 seconds
</script>
<script>
document.addEventListener('managerRefresh', function(){
  if (typeof load === 'function') { load(); }
});
</script>
        <!-- User menu dropdown -->
        <div id="mgUserMenu" style="display:none;position:absolute;top:calc(100% + 8px);right:0;background:var(--card);border:1px solid var(--border);border-radius:var(--radius);box-shadow:0 8px 24px rgba(0,0,0,.1);min-width:160px;z-index:1000;overflow:hidden">
          <button id="mgLogoutBtn" style="width:100%;padding:10px 16px;background:none;border:none;text-align:left;font-size:13px;color:var(--text);cursor:pointer;display:flex;align-items:center;gap:8px;border-bottom:1px solid var(--border);transition:background var(--trans)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Logout</span>
          </button>
        </div>
      </div>
    </div>
  </header>
  <main class="page-content">
<?php
function _mgNavIcon(string $n): string {
  static $icons=[
    'grid'       =>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
    'activity'   =>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
    'users'      =>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>',
    'user'       =>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    'calendar'   =>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
    'file-text'  =>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/></svg>',
    'dollar'     =>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>',
    'settings'   =>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>',
  ];
  return $icons[$n]??'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/></svg>';
}
?>
