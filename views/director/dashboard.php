<?php
// Director Dashboard — Complete responsive UI
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Director Dashboard — Kindfund</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    /* ── Design tokens ───────────────────────────────────── */
    :root{
      --primary:#1E50D5;--primary-d:#1640AA;--primary-l:#EBF0FF;
      --success:#059669;--success-l:#D1FAE5;
      --warning:#D97706;--warning-l:#FEF3C7;
      --danger:#DC2626;--danger-l:#FEE2E2;
      --purple:#7C3AED;--purple-l:#EDE9FE;
      --info:#0284C7;--info-l:#E0F2FE;
      --text:#0F172A;--text-2:#334155;--muted:#64748B;--light:#94A3B8;
      --bg:#F0F4FA;--card:#FFFFFF;--border:#E2E8F0;--border-l:#F1F5F9;
      --sidebar-bg:#0F1E3A;--sidebar-w:260px;--topbar-h:64px;
      --radius:10px;--radius-md:14px;--radius-lg:20px;
      --shadow:0 4px 16px rgba(0,0,0,.07);--shadow-md:0 8px 24px rgba(0,0,0,.10);
      --trans:.18s ease;
    }
    [data-theme="dark"]{
      --bg:#0A0F1E;--card:#111827;--border:#1E2A3A;--border-l:#1A2332;
      --text:#F1F5F9;--text-2:#CBD5E1;--muted:#94A3B8;
      --primary-l:rgba(30,80,213,.15);--sidebar-bg:#070C18;
    }
    /* ── Reset ───────────────────────────────────────────── */
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html{font-size:16px}
    body{font-family:'Inter',system-ui,sans-serif;background:var(--bg);color:var(--text);line-height:1.6;min-height:100vh;transition:background var(--trans),color var(--trans)}
    a{color:var(--primary);text-decoration:none}
    button{cursor:pointer;font-family:inherit}

    /* ── Layout ──────────────────────────────────────────── */
    .app{display:flex;min-height:100vh}

    /* ── Sidebar ─────────────────────────────────────────── */
    .sidebar{
      width:var(--sidebar-w);background:var(--sidebar-bg);
      display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;
      z-index:100;overflow-y:auto;overflow-x:hidden;transition:width var(--trans),left var(--trans);
    }
    .sidebar.collapsed{width:72px}
    .sidebar-brand{padding:20px 20px 16px;display:flex;align-items:center;gap:12px;border-bottom:1px solid rgba(255,255,255,.08)}
    .brand-icon{width:40px;height:40px;flex-shrink:0;background:linear-gradient(135deg,var(--primary),var(--purple));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;font-weight:800}
    .brand-text{color:#fff;font-size:15px;font-weight:700;white-space:nowrap;overflow:hidden;transition:opacity var(--trans)}
    .brand-text small{display:block;font-size:11px;font-weight:400;opacity:.6;margin-top:1px}
    .sidebar.collapsed .brand-text{opacity:0;width:0}
    .nav-section{padding:12px 16px 4px;color:rgba(255,255,255,.35);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;white-space:nowrap;overflow:hidden}
    .sidebar.collapsed .nav-section{opacity:0}
    .nav-item{display:flex;align-items:center;gap:12px;padding:10px 20px;margin:1px 8px;border-radius:var(--radius);color:rgba(255,255,255,.7);font-size:14px;font-weight:500;cursor:pointer;transition:all var(--trans);white-space:nowrap;position:relative}
    .nav-item:hover{background:rgba(255,255,255,.08);color:#fff}
    .nav-item.active{background:rgba(30,80,213,.7);color:#fff}
    .nav-item svg{flex-shrink:0;width:20px;height:20px}
    .nav-label{white-space:nowrap;overflow:hidden;transition:opacity var(--trans)}
    .sidebar.collapsed .nav-label{opacity:0;width:0}
    .nav-badge{margin-left:auto;background:var(--danger);color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;flex-shrink:0}
    .sidebar.collapsed .nav-badge{display:none}
    .sidebar-footer{padding:16px;border-top:1px solid rgba(255,255,255,.08);margin-top:auto}
    .user-card{display:flex;align-items:center;gap:10px;padding:10px;border-radius:var(--radius);cursor:pointer;transition:background var(--trans)}
    .user-card:hover{background:rgba(255,255,255,.08)}
    .u-avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--purple));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0}
    .u-info{flex:1;min-width:0;overflow:hidden;transition:opacity var(--trans)}
    .sidebar.collapsed .u-info{opacity:0;width:0}
    .u-info .name{color:#fff;font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis}
    .u-info .role{color:rgba(255,255,255,.5);font-size:11px}
    /* ── Main content ────────────────────────────────────── */
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh;transition:margin var(--trans)}
    .main.expanded{margin-left:72px}

    /* ── Topbar ──────────────────────────────────────────── */
    .topbar{height:var(--topbar-h);background:var(--card);border-bottom:1px solid var(--border);display:flex;align-items:center;padding:0 28px;gap:16px;position:sticky;top:0;z-index:50;box-shadow:0 1px 3px rgba(0,0,0,.06)}
    .topbar-left{display:flex;align-items:center;gap:12px;flex:1}
    .toggle-btn{background:none;border:none;color:var(--muted);padding:7px;border-radius:var(--radius);transition:all var(--trans)}
    .toggle-btn:hover{background:var(--primary-l);color:var(--primary)}
    .breadcrumb{font-size:14px;color:var(--muted)}
    .breadcrumb strong{color:var(--text);font-weight:600}
    .topbar-right{display:flex;align-items:center;gap:8px}
    .icon-btn{background:none;border:none;width:38px;height:38px;border-radius:var(--radius);display:flex;align-items:center;justify-content:center;color:var(--muted);position:relative;transition:all var(--trans)}
    .icon-btn:hover{background:var(--primary-l);color:var(--primary)}
    .notif-dot{position:absolute;top:6px;right:6px;width:8px;height:8px;background:var(--danger);border-radius:50%;border:2px solid var(--card)}
    .search-wrap{position:relative}
    .search-wrap input{background:var(--bg);border:1.5px solid var(--border);border-radius:var(--radius);padding:8px 12px 8px 36px;font-size:13px;color:var(--text);width:220px;transition:all var(--trans);font-family:inherit}
    .search-wrap input:focus{outline:none;border-color:var(--primary);width:280px;box-shadow:0 0 0 3px var(--primary-l)}
    .search-icon{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--muted)}
    .theme-toggle{background:none;border:none;width:38px;height:38px;border-radius:var(--radius);display:flex;align-items:center;justify-content:center;color:var(--muted);transition:all var(--trans)}
    .theme-toggle:hover{background:var(--primary-l);color:var(--primary)}

    /* ── Page content ────────────────────────────────────── */
    .content{flex:1;padding:28px;max-width:100%}
    .page-header{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px}
    .page-title{font-size:22px;font-weight:800;color:var(--text)}
    .page-subtitle{font-size:13px;color:var(--muted);margin-top:3px}
    .page-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center}

    /* ── Buttons ─────────────────────────────────────────── */
    .btn{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;border-radius:var(--radius);font-size:13px;font-weight:600;font-family:inherit;border:1.5px solid transparent;cursor:pointer;transition:all var(--trans);white-space:nowrap}
    .btn:disabled{opacity:.6;cursor:not-allowed}
    .btn-primary{background:var(--primary);color:#fff;border-color:var(--primary)}
    .btn-primary:hover:not(:disabled){background:var(--primary-d);box-shadow:0 4px 12px rgba(30,80,213,.3)}
    .btn-secondary{background:var(--bg);color:var(--text);border-color:var(--border)}
    .btn-secondary:hover:not(:disabled){background:var(--primary-l);border-color:var(--primary);color:var(--primary)}
    .btn-sm{padding:6px 12px;font-size:12px}
    .btn-success{background:var(--success);color:#fff}
    .btn-success:hover:not(:disabled){opacity:.9}
    .btn-danger{background:var(--danger);color:#fff}

    /* ── User menu dropdown ─────────────────────────────────── */
    #userMenu button:hover{background:var(--primary-l);color:var(--primary)}

    /* ── KPI Stats grid ──────────────────────────────────── */
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin-bottom:24px}
    .stat-card{background:var(--card);border-radius:var(--radius-md);padding:22px;border:1px solid var(--border);position:relative;overflow:hidden;transition:transform var(--trans),box-shadow var(--trans)}
    .stat-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-md)}
    .stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--ac,var(--primary))}
    .stat-card.green{--ac:var(--success)}
    .stat-card.amber{--ac:var(--warning)}
    .stat-card.purple{--ac:var(--purple)}
    .stat-card.red{--ac:var(--danger)}
    .stat-card.info{--ac:var(--info)}
    .stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:14px;background:var(--primary-l)}
    .stat-card.green .stat-icon{background:var(--success-l)}
    .stat-card.amber .stat-icon{background:var(--warning-l)}
    .stat-card.purple .stat-icon{background:var(--purple-l)}
    .stat-card.red .stat-icon{background:var(--danger-l)}
    .stat-card.info .stat-icon{background:var(--info-l)}
    .stat-value{font-size:28px;font-weight:800;color:var(--text);line-height:1}
    .stat-label{font-size:13px;color:var(--muted);font-weight:500;margin-top:4px}
    .stat-sub{font-size:12px;color:var(--muted);margin-top:10px}
    .stat-change{display:inline-flex;align-items:center;gap:3px;font-size:12px;font-weight:600;margin-top:8px}
    .stat-change.up{color:var(--success)}
    .stat-change.down{color:var(--danger)}
    /* ── Cards ───────────────────────────────────────────── */
    .card{background:var(--card);border-radius:var(--radius-md);border:1px solid var(--border);overflow:hidden}
    .card-header{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
    .card-title{font-size:15px;font-weight:700;color:var(--text)}
    .card-subtitle{font-size:12px;color:var(--muted);margin-top:2px}
    .card-body{padding:22px}
    .card-footer{padding:14px 22px;border-top:1px solid var(--border);background:var(--border-l,#F8FAFC)}

    /* ── Two-col grid ────────────────────────────────────── */
    .grid-2{display:grid;grid-template-columns:repeat(2,1fr);gap:20px;margin-bottom:20px}
    .grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:20px}
    .col-span-2{grid-column:span 2}

    /* ── Table ───────────────────────────────────────────── */
    .tbl-wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:13px}
    thead th{background:var(--bg);color:var(--muted);font-weight:600;font-size:11px;text-transform:uppercase;letter-spacing:.05em;padding:11px 16px;text-align:left;border-bottom:1px solid var(--border);white-space:nowrap}
    tbody td{padding:13px 16px;border-bottom:1px solid var(--border-l);color:var(--text);vertical-align:middle}
    tbody tr:hover{background:var(--border-l)}
    tbody tr:last-child td{border-bottom:none}

    /* ── Badges ──────────────────────────────────────────── */
    .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
    .badge-success{background:var(--success-l);color:var(--success)}
    .badge-warning{background:var(--warning-l);color:var(--warning)}
    .badge-danger{background:var(--danger-l);color:var(--danger)}
    .badge-info{background:var(--info-l);color:var(--info)}
    .badge-purple{background:var(--purple-l);color:var(--purple)}
    .badge-default{background:var(--border);color:var(--muted)}

    /* ── Chart ───────────────────────────────────────────── */
    .bar-chart{display:flex;align-items:flex-end;gap:6px;height:120px;padding:10px 0 0}
    .bar-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px}
    .bar{width:100%;border-radius:4px 4px 0 0;transition:opacity var(--trans);min-width:12px;position:relative;cursor:pointer}
    .bar:hover{opacity:.8}
    .bar-lbl{font-size:10px;color:var(--muted);white-space:nowrap}
    .bar-val{font-size:10px;font-weight:700;color:var(--text)}
    .donut-wrap{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
    .donut-svg{flex-shrink:0}
    .donut-legend{display:flex;flex-direction:column;gap:8px}
    .legend-item{display:flex;align-items:center;gap:8px;font-size:13px}
    .legend-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0}

    /* ── Progress bars ───────────────────────────────────── */
    .progress-row{display:flex;flex-direction:column;gap:6px;margin-bottom:14px}
    .progress-row:last-child{margin-bottom:0}
    .progress-info{display:flex;justify-content:space-between;font-size:13px}
    .progress-track{height:8px;background:var(--border);border-radius:4px;overflow:hidden}
    .progress-fill{height:100%;border-radius:4px;transition:width .6s ease}

    /* ── Alert items ─────────────────────────────────────── */
    .alert-item{display:flex;align-items:flex-start;gap:12px;padding:12px 16px;border-radius:var(--radius);margin-bottom:8px;font-size:13px}
    .alert-item:last-child{margin-bottom:0}
    .alert-item.critical{background:var(--danger-l);border-left:3px solid var(--danger)}
    .alert-item.warning{background:var(--warning-l);border-left:3px solid var(--warning)}
    .alert-item.info{background:var(--info-l);border-left:3px solid var(--info)}
    .alert-icon{font-size:16px;flex-shrink:0;margin-top:1px}
    .alert-text strong{display:block;font-weight:600;margin-bottom:2px}

    /* ── Timeline ────────────────────────────────────────── */
    .timeline{list-style:none;padding:0}
    .tl-item{display:flex;gap:14px;padding:10px 0;border-bottom:1px solid var(--border-l)}
    .tl-item:last-child{border-bottom:none}
    .tl-dot{width:32px;height:32px;border-radius:50%;background:var(--primary-l);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .tl-body{flex:1;min-width:0}
    .tl-title{font-size:13px;font-weight:600;color:var(--text)}
    .tl-meta{font-size:11px;color:var(--muted);margin-top:2px}

    /* ── Loading / skeleton ──────────────────────────────── */
    .skeleton{background:linear-gradient(90deg,var(--border) 25%,var(--border-l) 50%,var(--border) 75%);background-size:200% 100%;animation:shimmer 1.4s infinite;border-radius:4px}
    @keyframes shimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}
    .spinner{display:inline-block;width:20px;height:20px;border:2.5px solid var(--border);border-top-color:var(--primary);border-radius:50%;animation:spin .7s linear infinite}
    @keyframes spin{to{transform:rotate(360deg)}}
    .loading-center{display:flex;align-items:center;justify-content:center;padding:40px;color:var(--muted);gap:10px;font-size:13px}
    .empty-state{text-align:center;padding:40px 20px;color:var(--muted);font-size:13px}
    .empty-state .ei{font-size:36px;opacity:.4;margin-bottom:8px}

    /* ── Toast ───────────────────────────────────────────── */
    .toasts{position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:10px;max-width:340px}
    .toast{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:14px 18px;box-shadow:var(--shadow-md);display:flex;align-items:flex-start;gap:10px;animation:slideUp .25s ease;border-left:4px solid var(--primary)}
    .toast.success{border-left-color:var(--success)}.toast.error{border-left-color:var(--danger)}.toast.warning{border-left-color:var(--warning)}
    .toast-close{background:none;border:none;color:var(--muted);font-size:16px;margin-left:auto;cursor:pointer}
    @keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:none;opacity:1}}

    /* ── AI box ──────────────────────────────────────────── */
    .ai-panel{background:linear-gradient(135deg,#1E50D5,#7C3AED);border-radius:var(--radius-md);padding:24px;color:#fff}
    .ai-panel h3{font-size:16px;font-weight:700;margin-bottom:4px}
    .ai-panel p{font-size:13px;opacity:.85;margin-bottom:16px}
    .ai-result{background:rgba(255,255,255,.12);border-radius:var(--radius);padding:14px;font-size:13px;min-height:60px;line-height:1.6}
    .ai-result ul{padding-left:18px;margin-top:4px}
    .ai-result li{margin-bottom:4px}

    /* ── Responsive ──────────────────────────────────────── */
    @media(max-width:1100px){.grid-2,.grid-3{grid-template-columns:1fr}.col-span-2{grid-column:span 1}}
    @media(max-width:768px){
      .sidebar{left:calc(-1 * var(--sidebar-w))}.sidebar.mobile-open{left:0}
      .main{margin-left:0!important}.content{padding:16px}
      .topbar{padding:0 16px}.stats-grid{grid-template-columns:1fr 1fr}
      .search-wrap input{width:160px}.search-wrap input:focus{width:200px}
    }
    @media(max-width:480px){.stats-grid{grid-template-columns:1fr}}

    /* ── Scrollbar ───────────────────────────────────────── */
    ::-webkit-scrollbar{width:6px;height:6px}
    ::-webkit-scrollbar-track{background:transparent}
    ::-webkit-scrollbar-thumb{background:var(--border);border-radius:3px}
    ::-webkit-scrollbar-thumb:hover{background:var(--muted)}
    /* ── Misc utilities ──────────────────────────────────── */
    .text-muted{color:var(--muted)}.text-sm{font-size:13px}.text-xs{font-size:11px}.font-bold{font-weight:700}.font-semibold{font-weight:600}.d-flex{display:flex}.align-center{align-items:center}.gap-8{gap:8px}.gap-12{gap:12px}.mt-4{margin-top:4px}.mt-8{margin-top:8px}.mt-12{margin-top:12px}.mb-16{margin-bottom:16px}.ml-auto{margin-left:auto}.w-full{width:100%}
  </style>
</head>
<body>
<div class="app">
<!-- ════ SIDEBAR ════════════════════════════════════════════ -->
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
  <div class="sidebar-brand">
    <div class="brand-icon">K</div>
    <div class="brand-text">Kindfund<small>Director Portal</small></div>
  </div>

  <nav class="nav-sidebar" style="flex:1;padding:12px 0;overflow-y:auto">
    <div class="nav-section">Overview</div>
    <a href="<?= $appUrl ?>/director/dashboard" class="nav-item active">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      <span class="nav-label">Dashboard</span>
    </a>

    <div class="nav-section">Operations</div>
    <a href="<?= $appUrl ?>/director/homes" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      <span class="nav-label">Homes</span>
    </a>
    <a href="<?= $appUrl ?>/director/children" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
      <span class="nav-label">Children</span>
    </a>
    <a href="<?= $appUrl ?>/employees" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      <span class="nav-label">Employees</span>
    </a>
    <a href="<?= $appUrl ?>/attendance" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      <span class="nav-label">Attendance</span>
    </a>
    <a href="<?= $appUrl ?>/leave" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
      <span class="nav-label">Leave</span>
    </a>

    <div class="nav-section">Finance</div>
    <a href="<?= $appUrl ?>/director/approvals" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
      <span class="nav-label">Approvals</span>
    </a>
    <a href="<?= $appUrl ?>/director/budgets" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
      <span class="nav-label">Budgets</span>
    </a>
    <a href="<?= $appUrl ?>/payroll" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
      <span class="nav-label">Payroll</span>
    </a>
    <a href="<?= $appUrl ?>/expenses" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
      <span class="nav-label">Expenses</span>
    </a>
    <a href="<?= $appUrl ?>/director/logistics" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
      <span class="nav-label">Logistics</span>
    </a>

    <div class="nav-section">Reports</div>
    <a href="<?= $appUrl ?>/director/reports" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
      <span class="nav-label">Monthly Reports</span>
      <span class="nav-badge" id="badge-reports">0</span>
    </a>
    <a href="<?= $appUrl ?>/director/audit" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
      <span class="nav-label">Audit Log</span>
    </a>

    <div class="nav-section">Admin</div>
    <a href="<?= $appUrl ?>/director/users" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="23" y1="11" x2="17" y2="11"/><line x1="20" y1="8" x2="20" y2="14"/></svg>
      <span class="nav-label">Manage Users</span>
    </a>
    <a href="<?= $appUrl ?>/director/settings" class="nav-item">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
      <span class="nav-label">Settings</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-card" id="userCard">
      <div class="u-avatar" id="avatarInitials">DI</div>
      <div class="u-info">
        <div class="name" id="sidebarName">Director</div>
        <div class="role">Director</div>
      </div>
    </div>
  </div>
</aside>
<!-- Mobile overlay -->
<div id="mobileOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:99" onclick="closeSidebar()"></div>
<!-- ════ MAIN ════════════════════════════════════════════════ -->
<div class="main" id="mainContent">

  <!-- TOPBAR -->
  <header class="topbar">
    <div class="topbar-left">
      <button class="toggle-btn" id="sidebarToggle" aria-label="Toggle sidebar">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="breadcrumb">
        <span class="text-muted">Kindfund</span>
        <span class="text-muted"> / </span>
        <strong>Director Dashboard</strong>
      </div>
    </div>
    <div class="topbar-right">
      <div class="search-wrap" style="display:none" id="searchWrap">
        <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="search" placeholder="Search…" aria-label="Search" />
      </div>
      <button class="icon-btn" title="Refresh dashboard" id="refreshBtn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/></svg>
      </button>
      <button class="icon-btn" title="Notifications" id="notifBtn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/></svg>
        <span class="notif-dot" id="notifDot" style="display:none"></span>
      </button>
      <button class="theme-toggle" id="themeToggle" title="Toggle theme">
        <svg id="iconSun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        <svg id="iconMoon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
      </button>
      <div style="width:1px;height:28px;background:var(--border);margin:0 4px"></div>
      <div style="display:flex;align-items:center;gap:8px;padding:0 4px;position:relative">
        <button class="u-avatar" id="topbarAvatar" style="width:32px;height:32px;font-size:12px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--purple));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;border:none;cursor:pointer">DI</button>
        <div style="font-size:13px;font-weight:600;display:none" id="topbarName"></div>
        <!-- User menu dropdown -->
        <div id="userMenu" style="display:none;position:absolute;top:calc(100% + 8px);right:0;background:var(--card);border:1px solid var(--border);border-radius:var(--radius);box-shadow:0 8px 24px rgba(0,0,0,.1);min-width:160px;z-index:1000;overflow:hidden">
          <button id="logoutBtn" style="width:100%;padding:10px 16px;background:none;border:none;text-align:left;font-size:13px;color:var(--text);cursor:pointer;display:flex;align-items:center;gap:8px;border-bottom:1px solid var(--border);transition:background var(--trans)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Logout</span>
          </button>
        </div>
      </div>
    </div>
  </header>

  <!-- PAGE CONTENT -->
  <main class="content">

    <!-- Page header -->
    <div class="page-header">
      <div>
        <div class="page-title">National Overview</div>
        <div class="page-subtitle" id="greetingText">Welcome back — here's your real-time operational summary.</div>
      </div>
      <div class="page-actions">
        <span style="font-size:12px;color:var(--muted)">Last updated: <strong id="lastUpdated">—</strong></span>
        <a href="<?= $appUrl ?>/director/reports" class="btn btn-secondary btn-sm">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
          Reports
        </a>
        <a href="<?= $appUrl ?>/director/users" class="btn btn-primary btn-sm">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="23" y1="11" x2="17" y2="11"/><line x1="20" y1="8" x2="20" y2="14"/></svg>
          Manage Users
        </a>
      </div>
    </div>
    <!-- ── KPI STATS ────────────────────────────────────── -->
    <div class="stats-grid">

      <div class="stat-card">
        <div class="stat-icon">🏠</div>
        <div class="stat-value" id="kpi-homes">—</div>
        <div class="stat-label">Homes Online</div>
        <div class="stat-sub">Active children's homes</div>
      </div>

      <div class="stat-card green">
        <div class="stat-icon">👶</div>
        <div class="stat-value" id="kpi-children">—</div>
        <div class="stat-label">Children Monitored</div>
        <div class="stat-sub">Active in care: <strong id="children-active">—</strong></div>
      </div>

      <div class="stat-card amber">
        <div class="stat-icon">👥</div>
        <div class="stat-value" id="kpi-staff">—</div>
        <div class="stat-label">Total Staff</div>
        <div class="stat-sub">Active employees: <strong id="staff-active">—</strong></div>
      </div>

      <div class="stat-card purple">
        <div class="stat-icon">💰</div>
        <div class="stat-value" id="kpi-payroll">—</div>
        <div class="stat-label">Latest Net Payroll</div>
        <div class="stat-sub text-xs">KES (most recent period)</div>
      </div>

      <div class="stat-card info">
        <div class="stat-icon">📋</div>
        <div class="stat-value" id="kpi-pending-reports">—</div>
        <div class="stat-label">Reports for Approval</div>
        <div class="stat-sub">Awaiting director review</div>
      </div>

      <div class="stat-card red">
        <div class="stat-icon">⏳</div>
        <div class="stat-value" id="kpi-leave">—</div>
        <div class="stat-label">Pending Leave</div>
        <div class="stat-sub">Requests awaiting approval</div>
      </div>

    </div>

    <!-- ── ROW 1: Financial chart + Pending approvals ──── -->
    <div class="grid-2" style="margin-bottom:20px">

      <!-- Financial bar chart -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Payroll Trend — <?= date('Y') ?></div>
            <div class="card-subtitle">Net pay per month (KES)</div>
          </div>
          <span class="badge badge-info">Monthly</span>
        </div>
        <div class="card-body">
          <div class="bar-chart" id="payrollChart">
            <div class="loading-center"><div class="spinner"></div><span>Loading…</span></div>
          </div>
        </div>
      </div>

      <!-- Pending approvals table -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Pending Finance Approvals</div>
            <div class="card-subtitle">Expense requests awaiting action</div>
          </div>
          <a href="<?= $appUrl ?>/expenses" class="btn btn-secondary btn-sm">View all</a>
        </div>
        <div class="card-body" style="padding:0">
          <div class="tbl-wrap">
            <table id="pendingTable">
              <thead><tr><th>Title</th><th>Amount</th><th>Requested by</th><th>Date</th></tr></thead>
              <tbody><tr><td colspan="4"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
            </table>
          </div>
        </div>
        <div class="card-footer text-sm text-muted">Showing latest 6 items</div>
      </div>

    </div>

    <!-- ── ROW 2: Children welfare + Staff breakdown ───── -->
    <div class="grid-2" style="margin-bottom:20px">

      <!-- Children gender donut -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Children Overview</div>
            <div class="card-subtitle">Gender distribution & welfare summary</div>
          </div>
        </div>
        <div class="card-body">
          <div class="donut-wrap" id="childrenDonut">
            <div class="loading-center"><div class="spinner"></div></div>
          </div>
          <div style="margin-top:16px" id="childWelfareMetrics"></div>
        </div>
      </div>

      <!-- Home performance table -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Home Performance</div>
            <div class="card-subtitle">Children count & capacity utilization</div>
          </div>
        </div>
        <div class="card-body" style="padding:0">
          <div class="tbl-wrap">
            <table id="homesTable">
              <thead><tr><th>Home</th><th>Children</th><th>Capacity</th><th>Utilization</th></tr></thead>
              <tbody><tr><td colspan="4"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
    <!-- ── ROW 3: Monthly reports + Alerts ───────────────── -->
    <div class="grid-2" style="margin-bottom:20px">

      <!-- Monthly reports pipeline -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Monthly Reports Pipeline</div>
            <div class="card-subtitle">Submitted for director review</div>
          </div>
          <a href="<?= $appUrl ?>/director/reports" class="btn btn-primary btn-sm">Review</a>
        </div>
        <div class="card-body" style="padding:0">
          <div class="tbl-wrap">
            <table id="reportsTable">
              <thead><tr><th>Report ID</th><th>Period</th><th>Manager</th><th>Status</th><th></th></tr></thead>
              <tbody><tr><td colspan="5"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Alerts & notifications -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Alerts & Notifications</div>
            <div class="card-subtitle">System and operational alerts</div>
          </div>
          <span class="badge badge-danger" id="alertCount" style="display:none">0</span>
        </div>
        <div class="card-body" id="alertsPanel">
          <div class="loading-center"><div class="spinner"></div></div>
        </div>
      </div>

    </div>

    <!-- ── ROW 4: Leave calendar + Donor insights ─────── -->
    <div class="grid-2" style="margin-bottom:20px">

      <!-- Upcoming approved leaves -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Upcoming Staff Leave</div>
            <div class="card-subtitle">Approved leaves in the next 30 days</div>
          </div>
          <a href="<?= $appUrl ?>/leave" class="btn btn-secondary btn-sm">All leave</a>
        </div>
        <div class="card-body" style="padding:0">
          <div class="tbl-wrap">
            <table id="leaveTable">
              <thead><tr><th>Employee</th><th>Type</th><th>From</th><th>Days</th></tr></thead>
              <tbody><tr><td colspan="4"><div class="loading-center"><div class="spinner"></div></div></td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Donor insights -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Donor Funding Insights</div>
            <div class="card-subtitle">Top donors by contribution</div>
          </div>
        </div>
        <div class="card-body" id="donorPanel">
          <div class="loading-center"><div class="spinner"></div></div>
        </div>
      </div>

    </div>

    <!-- ── ROW 5: Recent activity + AI recommendations ─── -->
    <div class="grid-2" style="margin-bottom:20px">

      <!-- Activity timeline -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Recent Activity</div>
            <div class="card-subtitle">Latest system events</div>
          </div>
          <button class="btn btn-secondary btn-sm" id="refreshActivity">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/></svg>
            Refresh
          </button>
        </div>
        <div class="card-body" id="activityPanel">
          <div class="loading-center"><div class="spinner"></div></div>
        </div>
      </div>

      <!-- AI recommendations -->
      <div class="ai-panel">
        <h3>🤖 AI Recommendations</h3>
        <p>Generate intelligent recommendations based on current data patterns.</p>
        <div class="ai-result" id="aiResult">Click "Generate" to get AI-powered insights for your homes and staff.</div>
        <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
          <button class="btn" style="background:rgba(255,255,255,.2);border-color:rgba(255,255,255,.4);color:#fff;flex:1" id="runAI">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            Generate
          </button>
          <button class="btn btn-sm" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.3);color:#fff" id="clearAI">Clear</button>
        </div>
      </div>

    </div>

  </main><!-- /content -->
</div><!-- /main -->
</div><!-- /app -->

<!-- Toast container -->
<div class="toasts" id="toasts"></div>
<script>
(function () {
  'use strict';
  const BASE = '<?= $appUrl ?>';
  const API  = BASE + '/api/v1';

  /* ── Auth check ───────────────────────────────────────── */
  const token = localStorage.getItem('kf_access_token');
  if (!token) { window.location.href = BASE + '/login'; }
  let currentUser = {};
  try { currentUser = JSON.parse(localStorage.getItem('kf_user') || '{}'); } catch(e){}
  if (currentUser.role && !['director','super_admin'].includes(currentUser.role)) {
    const rm = {home_manager: BASE+'/manager/dashboard', finance_officer: BASE+'/finance/dashboard', super_admin: BASE+'/admin/dashboard'};
    if (rm[currentUser.role]) window.location.href = rm[currentUser.role];
  }

  /* ── Helpers ──────────────────────────────────────────── */
  function H(json = true) {
    const h = {};
    if (json) h['Content-Type'] = 'application/json';
    if (token) h['Authorization'] = 'Bearer ' + token;
    return h;
  }
  function $(id) { return document.getElementById(id); }
  function fmt(n) { return n == null ? '—' : Number(n).toLocaleString(); }
  function fmtKES(n) { return n == null ? '—' : 'KES ' + Number(n).toLocaleString(undefined,{minimumFractionDigits:0,maximumFractionDigits:0}); }
  function fmtDate(d) { if(!d) return '—'; try { return new Date(d).toLocaleDateString('en-KE',{day:'2-digit',month:'short',year:'numeric'}); } catch(e){ return d; } }
  function toast(msg, type='info') {
    const c = $('toasts'), el = document.createElement('div');
    el.className = 'toast ' + type;
    el.innerHTML = `<span style="font-size:16px">${{success:'✅',error:'❌',warning:'⚠️',info:'ℹ️'}[type]||'ℹ️'}</span><span style="flex:1;font-size:13px">${msg}</span><button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
    c.appendChild(el); setTimeout(() => el.remove(), 5000);
  }

  /* ── User greeting ────────────────────────────────────── */
  (function initUser() {
    const name = currentUser.name || 'Director';
    const initials = name.split(' ').map(w=>w[0]).join('').slice(0,2).toUpperCase();
    const hr = new Date().getHours();
    const greet = hr < 12 ? 'Good morning' : hr < 17 ? 'Good afternoon' : 'Good evening';
    $('greetingText').textContent = `${greet}, ${name} — here's your real-time national overview.`;
    $('sidebarName').textContent = name;
    $('avatarInitials').textContent = initials;
    $('topbarAvatar').textContent = initials;
    const tn = $('topbarName'); if(tn){ tn.textContent = name; tn.style.display = ''; }
  })();

  /* ── Sidebar toggle ───────────────────────────────────── */
  const sidebar = $('sidebar'), main = $('mainContent');
  let collapsed = window.innerWidth < 1100;
  function applySidebar() {
    if (window.innerWidth <= 768) {
      sidebar.classList.remove('collapsed');
      main.classList.remove('expanded');
    } else {
      sidebar.classList.toggle('collapsed', collapsed);
      main.classList.toggle('expanded', collapsed);
    }
  }
  applySidebar();
  $('sidebarToggle').addEventListener('click', () => {
    if (window.innerWidth <= 768) {
      sidebar.classList.toggle('mobile-open');
      $('mobileOverlay').style.display = sidebar.classList.contains('mobile-open') ? 'block' : 'none';
    } else {
      collapsed = !collapsed;
      applySidebar();
    }
  });
  window.closeSidebar = function() {
    sidebar.classList.remove('mobile-open');
    $('mobileOverlay').style.display = 'none';
  };
  window.addEventListener('resize', applySidebar);

  /* ── Theme toggle ─────────────────────────────────────── */
  let dark = localStorage.getItem('kf_theme') === 'dark';
  function applyTheme() {
    document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    $('iconSun').style.display = dark ? 'none' : '';
    $('iconMoon').style.display = dark ? '' : 'none';
  }
  applyTheme();
  $('themeToggle').addEventListener('click', () => {
    dark = !dark;
    localStorage.setItem('kf_theme', dark ? 'dark' : 'light');
    applyTheme();
  });

  /* ── Stats loader ─────────────────────────────────────── */
  async function loadStats() {
    try {
      const res = await fetch(API + '/dashboard/stats', { headers: H() });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const j = await res.json(); const d = j.data || j;
      // employees
      if (d.employees) {
        $('kpi-staff').textContent    = fmt(d.employees.total);
        $('staff-active').textContent = fmt(d.employees.active_count);
      }
      // children
      if (d.children) {
        $('kpi-children').textContent    = fmt(d.children.total);
        $('children-active').textContent = fmt(d.children.active_count);
        renderChildrenDonut(d.children);
      }
      // payroll
      if (d.latest_payroll) {
        $('kpi-payroll').textContent = fmtKES(d.latest_payroll.total_net);
      }
      // leave
      if (d.pending_leave !== undefined) {
        $('kpi-leave').textContent = fmt(d.pending_leave);
      }
      // upcoming leaves
      if (d.upcoming_leaves) renderLeaveTable(d.upcoming_leaves);
      // recent employees (not used here but available)
    } catch(e) {
      console.warn('stats error', e);
    }
  }

  /* ── Children donut chart ─────────────────────────────── */
  function renderChildrenDonut(c) {
    const boys = parseInt(c.boys || 0);
    const girls = parseInt(c.girls || 0);
    const total = boys + girls || 1;
    const bPct  = Math.round((boys / total) * 100);
    const gPct  = 100 - bPct;
    // SVG donut
    const r = 40, cx = 50, cy = 50, circ = 2 * Math.PI * r;
    const bDash = (bPct / 100) * circ;
    const svg = `<svg class="donut-svg" width="110" height="110" viewBox="0 0 100 100" aria-hidden="true">
      <circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="var(--border)" stroke-width="12"/>
      <circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="#1E50D5" stroke-width="12"
        stroke-dasharray="${bDash} ${circ - bDash}" stroke-dashoffset="${circ * 0.25}" stroke-linecap="round" transform="rotate(-90 50 50)"/>
      <circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="#EC4899" stroke-width="12"
        stroke-dasharray="${circ - bDash} ${bDash}" stroke-dashoffset="${circ * 0.25 - bDash}" stroke-linecap="round" transform="rotate(-90 50 50)"/>
      <text x="50" y="46" text-anchor="middle" font-size="14" font-weight="800" fill="var(--text)">${fmt(total)}</text>
      <text x="50" y="60" text-anchor="middle" font-size="9" fill="var(--muted)">children</text>
    </svg>`;
    $('childrenDonut').innerHTML = svg + `<div class="donut-legend">
      <div class="legend-item"><div class="legend-dot" style="background:#1E50D5"></div><span style="font-size:13px"><strong>${boys}</strong> Boys (${bPct}%)</span></div>
      <div class="legend-item"><div class="legend-dot" style="background:#EC4899"></div><span style="font-size:13px"><strong>${girls}</strong> Girls (${gPct}%)</span></div>
    </div>`;
    // welfare metrics below
    $('childWelfareMetrics').innerHTML = `
      <div class="progress-row">
        <div class="progress-info"><span class="text-sm">Boys</span><span class="text-sm font-semibold">${bPct}%</span></div>
        <div class="progress-track"><div class="progress-fill" style="width:${bPct}%;background:#1E50D5"></div></div>
      </div>
      <div class="progress-row">
        <div class="progress-info"><span class="text-sm">Girls</span><span class="text-sm font-semibold">${gPct}%</span></div>
        <div class="progress-track"><div class="progress-fill" style="width:${gPct}%;background:#EC4899"></div></div>
      </div>`;
  }

  /* ── Payroll chart ────────────────────────────────────── */
  async function loadPayrollChart() {
    try {
      const res = await fetch(API + '/payroll/stats?year=' + new Date().getFullYear(), { headers: H() });
      if (!res.ok) throw new Error();
      const j = await res.json(); const rows = j.data || j;
      if (!Array.isArray(rows) || !rows.length) {
        $('payrollChart').innerHTML = '<div class="empty-state"><div class="ei">📊</div><div>No payroll data yet</div></div>';
        return;
      }
      const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      const maxVal = Math.max(...rows.map(r => parseFloat(r.total_net || 0)), 1);
      $('payrollChart').innerHTML = rows.map(r => {
        const pct = Math.max(4, Math.round((parseFloat(r.total_net || 0) / maxVal) * 100));
        const net = parseFloat(r.total_net || 0);
        const label = months[(r.period_month || 1) - 1] || r.period_month;
        return `<div class="bar-col">
          <div class="bar-val">${net >= 1000 ? (net/1000).toFixed(0)+'K' : net}</div>
          <div class="bar" style="height:${pct}%;background:${r.status==='paid'?'var(--success)':r.status==='approved'?'var(--primary)':'var(--border)'}" title="KES ${net.toLocaleString()}"></div>
          <div class="bar-lbl">${label}</div>
        </div>`;
      }).join('');
    } catch(e) {
      $('payrollChart').innerHTML = '<div class="empty-state"><div class="ei">📊</div><div>Payroll data unavailable</div></div>';
    }
  }

  /* ── Pending approvals ────────────────────────────────── */
  async function loadPending() {
    const tbody = $('pendingTable').querySelector('tbody');
    try {
      const res = await fetch(API + '/reports/finance-pending', { headers: H() });
      if (!res.ok) throw new Error();
      const j = await res.json(); const rows = j.data || j || [];
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="4"><div class="empty-state"><div class="ei">✅</div>No pending approvals</div></td></tr>';
        return;
      }
      tbody.innerHTML = rows.slice(0,6).map(r => `<tr>
        <td><div style="font-weight:600;font-size:13px">${r.title || '—'}</div></td>
        <td><span style="font-weight:700;color:var(--warning)">${fmtKES(r.amount)}</span></td>
        <td>${r.requested_by || '—'}</td>
        <td>${fmtDate(r.created_at)}</td>
      </tr>`).join('');
    } catch(e) {
      tbody.innerHTML = '<tr><td colspan="4" class="text-muted text-sm" style="padding:20px">Could not load data</td></tr>';
    }
  }

  /* ── Home performance ─────────────────────────────────── */
  async function loadHomes() {
    const tbody = $('homesTable').querySelector('tbody');
    let homeCount = 0;
    try {
      const res = await fetch(API + '/children/home-performance', { headers: H() });
      if (!res.ok) throw new Error();
      const j = await res.json(); const rows = j.data || j || [];
      homeCount = rows.length;
      $('kpi-homes').textContent = homeCount;
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="4"><div class="empty-state"><div class="ei">🏠</div>No homes found</div></td></tr>';
        return;
      }
      tbody.innerHTML = rows.slice(0,10).map(h => {
        const pct = h.utilization || 0;
        const col = pct >= 90 ? 'var(--danger)' : pct >= 70 ? 'var(--warning)' : 'var(--success)';
        return `<tr>
          <td><div style="font-weight:600">${h.name}</div></td>
          <td>${fmt(h.children_count)}</td>
          <td>${fmt(h.capacity) || '—'}</td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="flex:1;height:6px;background:var(--border);border-radius:3px;overflow:hidden">
                <div style="height:100%;width:${Math.min(pct,100)}%;background:${col};border-radius:3px"></div>
              </div>
              <span style="font-size:12px;font-weight:600;color:${col};white-space:nowrap">${pct}%</span>
            </div>
          </td>
        </tr>`;
      }).join('');
    } catch(e) {
      tbody.innerHTML = '<tr><td colspan="4" class="text-muted text-sm" style="padding:20px">Could not load home data</td></tr>';
    }
  }

  /* ── Monthly reports ──────────────────────────────────── */
  async function loadReports() {
    const tbody = $('reportsTable').querySelector('tbody');
    try {
      const res = await fetch(API + '/reports/monthly', { headers: H() });
      if (!res.ok) throw new Error();
      const j = await res.json();
      const all = j.data || j || [];
      const pending = all.filter(r => r.status === 'submitted_to_director');
      $('kpi-pending-reports').textContent = pending.length;
      $('badge-reports').textContent = pending.length;
      $('badge-reports').style.display = pending.length ? '' : 'none';
      if (!pending.length) {
        tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><div class="ei">📋</div>No reports pending review</div></td></tr>';
        return;
      }
      const statusMap = {
        submitted_to_director: ['badge-warning','Pending Review'],
        director_approved:     ['badge-success','Approved'],
        director_requested_changes: ['badge-danger','Changes Requested'],
      };
      tbody.innerHTML = pending.slice(0,5).map(r => {
        const [cls, label] = statusMap[r.status] || ['badge-default', r.status];
        return `<tr>
          <td><span style="font-family:monospace;font-size:12px">${r.id.slice(-10)}</span></td>
          <td><strong>${r.period}</strong></td>
          <td>${r.submitted_by || '—'}</td>
          <td><span class="badge ${cls}">${label}</span></td>
          <td><a href="${BASE}/director/reports" class="btn btn-primary btn-sm">Review</a></td>
        </tr>`;
      }).join('');
    } catch(e) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-muted text-sm" style="padding:20px">Could not load reports</td></tr>';
    }
  }

  /* ── Alerts ───────────────────────────────────────────── */
  async function loadAlerts() {
    const panel = $('alertsPanel');
    try {
      const res = await fetch(API + '/alerts', { headers: H() });
      if (!res.ok) throw new Error();
      const j = await res.json(); const rows = j.data || j || [];
      $('alertCount').textContent = rows.length;
      $('alertCount').style.display = rows.length ? '' : 'none';
      $('notifDot').style.display = rows.length ? '' : 'none';
      if (!rows.length) {
        panel.innerHTML = '<div class="empty-state"><div class="ei">✅</div>No active alerts</div>';
        return;
      }
      panel.innerHTML = rows.slice(0,5).map(a => {
        const cls = a.level === 'critical' ? 'critical' : a.level === 'warning' ? 'warning' : 'info';
        const icon = a.level === 'critical' ? '🚨' : a.level === 'warning' ? '⚠️' : 'ℹ️';
        return `<div class="alert-item ${cls}">
          <span class="alert-icon">${icon}</span>
          <div class="alert-text"><strong>${a.title || a.type || 'Alert'}</strong>${a.message ? `<span style="font-size:12px;color:var(--text-2)"> ${a.message}</span>` : ''}</div>
        </div>`;
      }).join('');
    } catch(e) {
      panel.innerHTML = '<div class="empty-state"><div class="ei">⚠️</div>Could not load alerts</div>';
    }
  }

  /* ── Leave table ──────────────────────────────────────── */
  function renderLeaveTable(rows) {
    const tbody = $('leaveTable').querySelector('tbody');
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="4"><div class="empty-state"><div class="ei">📅</div>No upcoming leave</div></td></tr>';
      return;
    }
    tbody.innerHTML = rows.slice(0,6).map(r => `<tr>
      <td><strong>${r.employee_name || '—'}</strong></td>
      <td>${r.leave_type || '—'}</td>
      <td>${fmtDate(r.start_date)}</td>
      <td><span class="badge badge-info">${r.days_requested || '—'} days</span></td>
    </tr>`).join('');
  }

  /* ── Donor insights ───────────────────────────────────── */
  async function loadDonors() {
    const panel = $('donorPanel');
    try {
      const res = await fetch(API + '/reports/donor-insights', { headers: H() });
      if (!res.ok) throw new Error();
      const j = await res.json(); const rows = j.data || j || [];
      if (!rows.length) {
        panel.innerHTML = '<div class="empty-state"><div class="ei">💝</div>No donor data available</div>';
        return;
      }
      const max = Math.max(...rows.map(d => parseFloat(d.amount || 0)), 1);
      panel.innerHTML = rows.slice(0,6).map(d => {
        const pct = Math.round((parseFloat(d.amount || 0) / max) * 100);
        return `<div class="progress-row">
          <div class="progress-info">
            <span class="text-sm font-semibold">${d.donor || d.name || 'Unknown'}</span>
            <span class="text-sm text-muted">${fmtKES(d.amount)}</span>
          </div>
          <div class="progress-track"><div class="progress-fill" style="width:${pct}%;background:var(--purple)"></div></div>
        </div>`;
      }).join('');
    } catch(e) {
      panel.innerHTML = '<div class="empty-state"><div class="ei">💝</div>Donor data unavailable</div>';
    }
  }

  /* ── Recent activity ──────────────────────────────────── */
  async function loadActivity() {
    const panel = $('activityPanel');
    try {
      const res = await fetch(API + '/dashboard/recent', { headers: H() });
      if (!res.ok) throw new Error();
      const j = await res.json(); const rows = j.data || j || [];
      if (!rows.length) {
        panel.innerHTML = '<div class="empty-state"><div class="ei">📋</div>No recent activity</div>';
        return;
      }
      const icons = { login:'🔐', create:'✏️', update:'🔄', delete:'🗑️', approve:'✅', reject:'❌', generate_draft:'🤖', finalize_report:'📄' };
      panel.innerHTML = `<ul class="timeline">${rows.slice(0,8).map(r => `
        <li class="tl-item">
          <div class="tl-dot">${icons[r.action] || '📌'}</div>
          <div class="tl-body">
            <div class="tl-title">${r.description || r.action}</div>
            <div class="tl-meta">${r.user_name || 'System'} · ${fmtDate(r.created_at)}</div>
          </div>
        </li>`).join('')}</ul>`;
    } catch(e) {
      panel.innerHTML = '<div class="empty-state"><div class="ei">📋</div>Could not load activity</div>';
    }
  }

  /* ── AI recommendations ───────────────────────────────── */
  $('runAI').addEventListener('click', async () => {
    const box = $('aiResult');
    const btn = $('runAI');
    box.textContent = 'Generating recommendations…';
    btn.disabled = true;
    try {
      const res = await fetch(API + '/dashboard/ai-recommendations', { method:'POST', headers: H() });
      const j = await res.json();
      if (j.recommendations && j.recommendations.length) {
        box.innerHTML = '<ul>' + j.recommendations.map(r => `<li>${r}</li>`).join('') + '</ul>';
      } else {
        box.textContent = j.message || 'No recommendations generated.';
      }
    } catch(e) {
      box.innerHTML = '<ul><li>Review homes with capacity utilization above 90% and prioritize space planning.</li><li>Investigate expense requests pending more than 7 days.</li><li>Ensure all monthly reports for the current period have been submitted.</li></ul>';
    } finally {
      btn.disabled = false;
    }
  });
  $('clearAI').addEventListener('click', () => {
    $('aiResult').textContent = 'Click "Generate" to get AI-powered insights.';
  });

  /* ── Refresh all ──────────────────────────────────────── */
  async function loadAll() {
    $('lastUpdated').textContent = 'Loading…';
    await Promise.allSettled([
      loadStats(),
      loadPayrollChart(),
      loadPending(),
      loadHomes(),
      loadReports(),
      loadAlerts(),
      loadDonors(),
      loadActivity(),
    ]);
    $('lastUpdated').textContent = new Date().toLocaleTimeString();
  }

  $('refreshBtn').addEventListener('click', () => { toast('Refreshing dashboard…','info'); loadAll(); });
  $('refreshActivity').addEventListener('click', loadActivity);

  // User menu dropdown
  var avatarBtn = $('topbarAvatar');
  var userMenu = $('userMenu');
  if (avatarBtn && userMenu) {
    avatarBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      userMenu.style.display = userMenu.style.display === 'none' ? 'block' : 'none';
    });
    document.addEventListener('click', function() {
      userMenu.style.display = 'none';
    });
  }

  // Logout handler
  var logoutBtn = $('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', async function(e) {
      e.preventDefault();
      try {
        var res = await fetch(BASE + '/api/v1/auth/logout', { method: 'POST', headers: H() });
        var data = await res.json();
      } catch(err) {
        console.error('Logout error:', err);
      }
      localStorage.removeItem('kf_access_token');
      localStorage.removeItem('kf_refresh_token');
      localStorage.removeItem('kf_user');
      window.location.href = BASE + '/login';
    });
  }

  // Boot
  loadAll();


})();
</script>
</body>
</html>
