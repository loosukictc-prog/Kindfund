<?php
/**
 * Admin panel layout partial.
 * Usage at top of each admin view:
 *   $pageTitle = 'Page Title';
 *   $activeNav = 'dashboard';
 *   require __DIR__ . '/_layout.php';
 * Close with: require __DIR__ . '/_layout_end.php';
 */
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
$navGroups = [
  'System' => [
    ['href'=>'/admin/dashboard',     'key'=>'dashboard',    'label'=>'Overview',        'icon'=>'grid'],
    ['href'=>'/admin/performance',   'key'=>'performance',  'label'=>'Performance',     'icon'=>'activity'],
    ['href'=>'/admin/errors',        'key'=>'errors',       'label'=>'Error Logs',      'icon'=>'alert-triangle', 'badge'=>'errors'],
  ],
  'Maintenance' => [
    ['href'=>'/admin/backups',       'key'=>'backups',      'label'=>'Backups',         'icon'=>'database'],
    ['href'=>'/admin/testing',       'key'=>'testing',      'label'=>'Testing & Bugs',  'icon'=>'check-circle'],
    ['href'=>'/admin/updates',       'key'=>'updates',      'label'=>'System Updates',  'icon'=>'refresh-cw'],
  ],
  'Security' => [
    ['href'=>'/admin/security',      'key'=>'security',     'label'=>'Security',        'icon'=>'shield', 'badge'=>'security'],
    ['href'=>'/admin/users',         'key'=>'users',        'label'=>'User Management', 'icon'=>'users'],
  ],
];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= htmlspecialchars($pageTitle ?? 'Admin') ?> — Kindfund Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css" />
  <style>
    :root{--adm-sidebar:#0A1628;--adm-accent:#1E50D5;--adm-accent2:#7C3AED}
    [data-theme="dark"]{--bg:#080E1C;--bg-card:#0F1828;--border:#1A2540;--text:#E8EDF5;--text-muted:#8899BB}
    body{background:var(--bg,#F0F4FA);color:var(--text,#0F172A);font-family:'Inter',system-ui,sans-serif}
    .adm-app{display:flex;min-height:100vh}
    /* ── Sidebar ── */
    .adm-sidebar{width:240px;background:var(--adm-sidebar);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;overflow-y:auto;transition:width .18s,left .18s}
    .adm-sidebar.collapsed{width:64px}
    .adm-brand{padding:16px 16px 14px;display:flex;align-items:center;gap:10px;border-bottom:1px solid rgba(255,255,255,.07)}
    .adm-brand-icon{width:36px;height:36px;flex-shrink:0;background:linear-gradient(135deg,var(--adm-accent),var(--adm-accent2));border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:14px;color:#fff;font-weight:800;letter-spacing:-0.5px}
    .adm-brand-text{color:#fff;font-size:13px;font-weight:700;white-space:nowrap;overflow:hidden;line-height:1.3;transition:opacity .18s}
    .adm-brand-text small{display:block;font-size:10px;font-weight:400;opacity:.5;letter-spacing:.04em}
    .adm-sidebar.collapsed .adm-brand-text{opacity:0;pointer-events:none;width:0}
    .adm-nav{flex:1;padding:10px 0;overflow-y:auto}
    .adm-nav-section{padding:14px 14px 4px;color:rgba(255,255,255,.3);font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;white-space:nowrap;transition:opacity .18s}
    .adm-sidebar.collapsed .adm-nav-section{opacity:0}
    .adm-nav-item{display:flex;align-items:center;gap:10px;padding:9px 16px;margin:1px 6px;border-radius:8px;color:rgba(255,255,255,.65);font-size:13px;font-weight:500;cursor:pointer;transition:all .18s;white-space:nowrap;text-decoration:none}
    .adm-nav-item:hover{background:rgba(255,255,255,.07);color:#fff}
    .adm-nav-item.active{background:rgba(30,80,213,.6);color:#fff}
    .adm-nav-item svg{width:16px;height:16px;flex-shrink:0;stroke:currentColor;stroke-width:2;fill:none}
    .adm-nav-label{white-space:nowrap;overflow:hidden;transition:opacity .18s}
    .adm-sidebar.collapsed .adm-nav-label{opacity:0;pointer-events:none;width:0}
    .adm-nav-badge{margin-left:auto;font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;flex-shrink:0}
    .adm-nav-badge.red{background:#DC2626;color:#fff}
    .adm-nav-badge.orange{background:#D97706;color:#fff}
    .adm-sidebar.collapsed .adm-nav-badge{display:none}
    .adm-footer{padding:12px;border-top:1px solid rgba(255,255,255,.07);margin-top:auto;flex-shrink:0}
    .adm-user{display:flex;align-items:center;gap:9px;padding:8px;border-radius:8px;cursor:pointer;transition:background .18s}
    .adm-user:hover{background:rgba(255,255,255,.07)}
    .adm-user-av{width:32px;height:32px;flex-shrink:0;border-radius:50%;background:linear-gradient(135deg,var(--adm-accent),var(--adm-accent2));display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;font-weight:700}
    .adm-user-info{flex:1;min-width:0;overflow:hidden;transition:opacity .18s}
    .adm-sidebar.collapsed .adm-user-info{opacity:0;pointer-events:none;width:0}
    .adm-user-info .name{color:#fff;font-size:12px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .adm-user-info .role{color:rgba(255,255,255,.45);font-size:10px}
    /* ── Main ── */
    .adm-main{margin-left:240px;flex:1;display:flex;flex-direction:column;min-height:100vh;transition:margin .18s}
    .adm-main.expanded{margin-left:64px}
    .adm-topbar{height:60px;background:var(--bg-card,#fff);border-bottom:1px solid var(--border,#E2E8F0);display:flex;align-items:center;padding:0 22px;gap:12px;position:sticky;top:0;z-index:50;box-shadow:0 1px 3px rgba(0,0,0,.05)}
    .adm-tb-left{display:flex;align-items:center;gap:10px;flex:1}
    .adm-tb-right{display:flex;align-items:center;gap:6px}
    .adm-toggle{background:none;border:none;color:var(--text-muted,#64748B);padding:6px;border-radius:7px;cursor:pointer;display:flex;align-items:center;transition:all .18s}
    .adm-toggle:hover{background:var(--primary-light,#EBF0FF);color:var(--adm-accent)}
    .adm-breadcrumb{font-size:13px;color:var(--text-muted,#64748B)}
    .adm-breadcrumb span{color:var(--text,#0F172A);font-weight:600}
    .adm-icon-btn{background:none;border:none;width:34px;height:34px;border-radius:7px;display:flex;align-items:center;justify-content:center;color:var(--text-muted,#64748B);cursor:pointer;transition:all .18s;position:relative;font-size:15px}
    .adm-icon-btn:hover{background:var(--primary-light,#EBF0FF);color:var(--adm-accent)}
    .adm-dot{position:absolute;top:5px;right:5px;width:7px;height:7px;background:#DC2626;border-radius:50%;border:2px solid var(--bg-card,#fff)}
    .adm-page{flex:1;padding:24px}
    /* ── Responsive ── */
    @media(max-width:768px){
      .adm-sidebar{left:-240px}.adm-sidebar.mob-open{left:0}
      .adm-main{margin-left:0!important}.adm-page{padding:14px}
    }
    ::-webkit-scrollbar{width:5px;height:5px}
    ::-webkit-scrollbar-thumb{background:var(--border,#E2E8F0);border-radius:3px}
  </style>
</head>
<body>
<div class="adm-app">
<aside class="adm-sidebar" id="adm-sb">
  <div class="adm-brand">
    <div class="adm-brand-icon">⚙</div>
    <div class="adm-brand-text">Kindfund<small>System Admin</small></div>
  </div>
  <nav class="adm-nav">
<?php foreach($navGroups as $groupLabel => $items): ?>
    <div class="adm-nav-section"><?= $groupLabel ?></div>
    <?php foreach($items as $item): $isActive = ($activeNav??'') === $item['key']; ?>
    <a href="<?= $appUrl.$item['href'] ?>" class="adm-nav-item<?= $isActive ? ' active' : '' ?>" title="<?= htmlspecialchars($item['label']) ?>">
      <?= _admIcon($item['icon']) ?>
      <span class="adm-nav-label"><?= htmlspecialchars($item['label']) ?></span>
      <?php if(!empty($item['badge'])): ?>
        <span class="adm-nav-badge red" id="adm-badge-<?= $item['badge'] ?>" style="display:none">0</span>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
<?php endforeach; ?>
  </nav>
  <div class="adm-footer">
    <div class="adm-user" id="adm-user-card">
      <div class="adm-user-av" id="adm-av">SA</div>
      <div class="adm-user-info">
        <div class="name" id="adm-uname">Admin</div>
        <div class="role">Super Administrator</div>
      </div>
    </div>
  </div>
</aside>
<div class="adm-main" id="adm-main">
  <header class="adm-topbar">
    <div class="adm-tb-left">
      <button class="adm-toggle" id="adm-toggle" title="Toggle sidebar">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="adm-breadcrumb">Admin &rsaquo; <span><?= htmlspecialchars($pageTitle ?? 'Overview') ?></span></div>
    </div>
    <div class="adm-tb-right">
      <button class="adm-icon-btn" id="adm-theme" title="Toggle dark mode">🌙</button>
      <div id="adm-alert-btn" style="display:none">
        <button class="adm-icon-btn" title="Alerts">🔔<span class="adm-dot"></span></button>
      </div>
      <button class="adm-icon-btn" id="adm-logout" title="Logout">🚪</button>
    </div>
  </header>
  <main class="adm-page">
<?php
/* ── Icon helper ── */
function _admIcon(string $n): string {
  static $icons = [
    'grid'          => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
    'activity'      => '<svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
    'alert-triangle'=> '<svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    'database'      => '<svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>',
    'check-circle'  => '<svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
    'refresh-cw'    => '<svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/></svg>',
    'shield'        => '<svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
    'users'         => '<svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>',
  ];
  $svg = $icons[$n] ?? '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/></svg>';
  // inject shared stroke attrs
  return preg_replace('/<svg /', '<svg fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" ', $svg, 1);
}
?>
