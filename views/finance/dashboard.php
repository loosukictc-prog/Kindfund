<?php
// Finance Officer dashboard
$appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Finance Dashboard — Kindfund</title>
    <link rel="stylesheet" href="/assets/css/app.css" />
    <style>
        .wrap { max-width: 1100px; margin: 28px auto; padding: 18px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .topbar h1 { font-size: 22px; font-weight: 800; margin: 0; }
        .topbar .sub { font-size: 13px; color: #64748b; margin-top: 3px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .kpi-card { background: #fff; border-radius: 10px; padding: 20px 22px; box-shadow: 0 4px 16px rgba(2,6,23,0.07); border-top: 3px solid var(--ac, #059669); }
        .kpi-card.amber  { --ac: #D97706; }
        .kpi-card.purple { --ac: #7C3AED; }
        .kpi-card.red    { --ac: #DC2626; }
        .kpi-value { font-size: 28px; font-weight: 800; color: #0f172a; }
        .kpi-label { font-size: 13px; color: #64748b; margin-top: 4px; }
        .quick-links { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 24px; }
        .ql-btn { display: flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 8px; font-size: 13px; font-weight: 600; border: 1.5px solid #e2e8f0; background: #fff; color: #0f172a; cursor: pointer; text-decoration: none; transition: all .15s; }
        .ql-btn:hover { background: #ECFDF5; border-color: #059669; color: #059669; }
        .ql-btn.primary { background: #059669; border-color: #059669; color: #fff; }
        .panel { background: #fff; border-radius: 10px; padding: 18px 22px; box-shadow: 0 4px 16px rgba(2,6,23,0.07); margin-bottom: 16px; }
        .section-title { font-size: 15px; font-weight: 700; margin: 0 0 12px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead th { background: #f8fafc; color: #64748b; font-weight: 600; font-size: 11px; text-transform: uppercase; padding: 10px 14px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        tbody td { padding: 11px 14px; border-bottom: 1px solid #f1f5f9; }
        .muted { color: #64748b; }
        .loading { text-align: center; padding: 32px; color: #64748b; font-size: 13px; }
        .spinner { display: inline-block; width: 20px; height: 20px; border: 2.5px solid #e2e8f0; border-top-color: #059669; border-radius: 50%; animation: spin .7s linear infinite; vertical-align: middle; }
        @keyframes spin { to { transform: rotate(360deg); } }
        /* User menu dropdown styles */
        .user-menu-wrapper { position: relative; }
        .user-btn { background: linear-gradient(135deg, #059669, #0284C7); border: none; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; font-size: 13px; cursor: pointer; transition: all .2s; }
        .user-btn:hover { transform: scale(1.05); }
        #userMenu { display: none; position: absolute; top: calc(100% + 10px); right: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,.1); min-width: 160px; z-index: 1000; overflow: hidden; }
        #userMenu button { width: 100%; padding: 10px 16px; background: none; border: none; text-align: left; font-size: 13px; color: #0f172a; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: background .15s; border-bottom: 1px solid #f1f5f9; }
        #userMenu button:hover { background: #f0f4fa; color: #059669; }
        #userMenu button:last-child { border-bottom: none; }
        #userMenu svg { flex-shrink: 0; }
    </style>
</head>
<body>
<div class="wrap">

    <div class="topbar">
        <div>
            <h1>💰 Finance Dashboard</h1>
            <div class="sub">Financial validation, payroll oversight, and expense approvals</div>
        </div>
        <div style="display: flex; align-items: center; gap: 14px;">
            <div id="userGreeting" class="muted" style="font-size:13px;"></div>
            <div style="width: 1px; height: 20px; background: #e2e8f0;"></div>
            <div class="user-menu-wrapper">
                <button class="user-btn" id="userBtn" title="User menu">FO</button>
                <div id="userMenu">
                    <button id="logoutBtn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Logout</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick links -->
    <div class="quick-links">
        <a href="<?= $appUrl ?>/payroll" class="ql-btn primary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
            Payroll
        </a>
        <a href="<?= $appUrl ?>/expenses" class="ql-btn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Expenses
        </a>
        <a href="<?= $appUrl ?>/reports" class="ql-btn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Reports
        </a>
    </div>

    <!-- KPIs -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div style="font-size:22px;float:right;">💵</div>
            <div class="kpi-value" id="kpi-net">—</div>
            <div class="kpi-label">Latest Net Payroll (KES)</div>
        </div>
        <div class="kpi-card amber">
            <div style="font-size:22px;float:right;">📋</div>
            <div class="kpi-value" id="kpi-pending-expenses">—</div>
            <div class="kpi-label">Pending Expense Approvals</div>
        </div>
        <div class="kpi-card purple">
            <div style="font-size:22px;float:right;">📊</div>
            <div class="kpi-value" id="kpi-reports">—</div>
            <div class="kpi-label">Reports Awaiting Validation</div>
        </div>
        <div class="kpi-card red">
            <div style="font-size:22px;float:right;">🏫</div>
            <div class="kpi-value" id="kpi-fees">—</div>
            <div class="kpi-label">School Fees This Month (KES)</div>
        </div>
    </div>

    <!-- Pending expenses -->
    <div class="panel">
        <div class="section-title">⏳ Pending Expense Approvals</div>
        <div id="expensesPanel"><div class="loading"><span class="spinner"></span> Loading…</div></div>
    </div>

    <!-- Monthly reports awaiting finance validation -->
    <div class="panel">
        <div class="section-title">📋 Reports Awaiting Finance Validation</div>
        <div id="reportsPanel"><div class="loading"><span class="spinner"></span> Loading…</div></div>
    </div>

</div>
<script>
(function () {
    const API = '<?= $appUrl ?>/api/v1';

    function authHeaders() {
        const h = { 'Content-Type': 'application/json' };
        try {
            const t = localStorage.getItem('kf_access_token') || localStorage.getItem('accessToken');
            if (t) h['Authorization'] = 'Bearer ' + t;
        } catch (e) {}
        return h;
    }

    // Role guard
    const token = localStorage.getItem('kf_access_token');
    if (!token) { window.location.href = '<?= $appUrl ?>/login'; }
    try {
        const u = JSON.parse(localStorage.getItem('kf_user') || '{}');
        if (u.role && !['finance_officer','super_admin'].includes(u.role)) {
            const roleMap = { director:'<?= $appUrl ?>/director/dashboard', home_manager:'<?= $appUrl ?>/manager/dashboard', super_admin:'<?= $appUrl ?>/admin/dashboard' };
            if (roleMap[u.role]) { window.location.href = roleMap[u.role]; }
        }
        if (u.name) {
            const hr = new Date().getHours();
            document.getElementById('userGreeting').textContent = (hr < 12 ? 'Good morning' : hr < 17 ? 'Good afternoon' : 'Good evening') + ', ' + u.name;
        }
    } catch(e) {}

    async function loadStats() {
        try {
            const res = await fetch(API + '/dashboard/stats', { headers: authHeaders() });
            if (!res.ok) return;
            const j = await res.json(); const d = j.data || j;
            if (d.latest_payroll) document.getElementById('kpi-net').textContent = parseFloat(d.latest_payroll.total_net || 0).toLocaleString();
            if (d.fees_this_month !== undefined) document.getElementById('kpi-fees').textContent = parseFloat(d.fees_this_month || 0).toLocaleString();
        } catch(e) {}
    }

    async function loadExpenses() {
        const p = document.getElementById('expensesPanel');
        try {
            const res = await fetch(API + '/reports/finance-pending', { headers: authHeaders() });
            if (!res.ok) throw new Error();
            const j = await res.json(); const rows = j.data || [];
            document.getElementById('kpi-pending-expenses').textContent = rows.length;
            if (!rows.length) { p.innerHTML = '<div class="muted">No pending expense approvals.</div>'; return; }
            p.innerHTML = `<table><thead><tr><th>Title</th><th>Amount (KES)</th><th>Requested By</th><th>Date</th></tr></thead>
                <tbody>${rows.map(r => `<tr>
                    <td>${r.title}</td>
                    <td>${parseFloat(r.amount||0).toLocaleString()}</td>
                    <td>${r.requested_by || '—'}</td>
                    <td>${r.created_at ? new Date(r.created_at).toLocaleDateString() : '—'}</td>
                </tr>`).join('')}</tbody></table>`;
        } catch(e) { p.innerHTML = '<div class="muted">Could not load expenses.</div>'; }
    }

    async function loadReports() {
        const p = document.getElementById('reportsPanel');
        try {
            const res = await fetch(API + '/reports/monthly', { headers: authHeaders() });
            if (!res.ok) throw new Error();
            const j = await res.json();
            const rows = (j.data || j || []).filter(r => r.status === 'director_approved');
            document.getElementById('kpi-reports').textContent = rows.length;
            if (!rows.length) { p.innerHTML = '<div class="muted">No reports awaiting validation.</div>'; return; }
            p.innerHTML = `<table><thead><tr><th>Report ID</th><th>Period</th><th>Status</th></tr></thead>
                <tbody>${rows.map(r => `<tr>
                    <td>${r.id}</td><td>${r.period}</td>
                    <td><span style="color:#D97706;font-weight:600;">Awaiting Finance Validation</span></td>
                </tr>`).join('')}</tbody></table>`;
        } catch(e) { p.innerHTML = '<div class="muted">Could not load reports.</div>'; }
    }

    // User menu and logout
    const userBtn = document.getElementById('userBtn');
    const userMenu = document.getElementById('userMenu');
    const logoutBtn = document.getElementById('logoutBtn');

    if (userBtn && userMenu) {
        userBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userMenu.style.display = userMenu.style.display === 'none' ? 'block' : 'none';
        });
        document.addEventListener('click', function() {
            userMenu.style.display = 'none';
        });
    }

    if (logoutBtn) {
        logoutBtn.addEventListener('click', async function(e) {
            e.preventDefault();
            try {
                const res = await fetch(API + '/auth/logout', {
                    method: 'POST',
                    headers: authHeaders()
                });
                const data = await res.json();
            } catch (err) {
                console.error('Logout error:', err);
            }
            localStorage.removeItem('kf_access_token');
            localStorage.removeItem('kf_refresh_token');
            localStorage.removeItem('kf_user');
            localStorage.removeItem('accessToken');
            localStorage.removeItem('token');
            window.location.href = '<?= $appUrl ?>/login';
        });
    }

    // Update user avatar initials
    try {
        const user = JSON.parse(localStorage.getItem('kf_user') || '{}');
        if (user.name && userBtn) {
            const ini = user.name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();
            userBtn.textContent = ini;
        }
    } catch (e) {}

    loadStats();
    loadExpenses();
    loadReports();
})();
</script>
</body>
</html>
