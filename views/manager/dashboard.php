<?php
// Manager dashboard — home-level operational overview for Home Manager role
// Data is fetched directly from the database by AppController via ManagerData::forPage('dashboard')
// Variables available: $mgUser, $mgHome, $mgPageData
$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

// Unpack data (safe defaults)
$homeName    = $mgHome['home_name'] ?? null;
$homeId      = (int)($mgHome['home_id'] ?? -1);
$branchId    = (int)($mgHome['branch_id'] ?? -1);
$assigned    = $homeId > 0;

$emp            = $mgPageData['employees']      ?? ['active_count' => 0, 'total' => 0];
$children       = $mgPageData['children']       ?? ['active_count' => 0, 'total' => 0, 'boys' => 0, 'girls' => 0];
$pendingLeave   = $mgPageData['pending_leave']  ?? 0;
$reportsCount   = $mgPageData['reports_count']  ?? 0;
$childrenList   = $mgPageData['children_list']  ?? [];
$staffList      = $mgPageData['staff_list']     ?? [];
$attendance     = $mgPageData['attendance']     ?? [];
$leaveRequests  = $mgPageData['leave_requests'] ?? [];
$reports        = $mgPageData['reports']        ?? [];
$alerts         = $mgPageData['alerts']         ?? [];

require __DIR__ . '/_layout.php';

function fmtDate(?string $d): string {
    if (!$d) return '—';
    try { return (new DateTime($d))->format('d M Y'); } catch (Exception $e) { return $d; }
}
function fmtTime(?string $d): string {
    if (!$d) return '—';
    try { return (new DateTime($d))->format('H:i'); } catch (Exception $e) { return $d; }
}
?>

<style>
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 28px;
    }
    .kpi-card {
        background: var(--card, #fff);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        border: 1px solid var(--border, #e2e8f0);
        position: relative;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-card:hover { transform: translateY(-4px); box-shadow: 0 10px 25px rgba(0,0,0,0.08); }
    .kpi-card::before {
        content: '';
        position: absolute; top: 0; left: 0;
        width: 4px; height: 100%;
        background: var(--accent-color, #059669);
    }
    .kpi-card.blue   { --accent-color:#3b82f6; --accent-rgb:59,130,246; }
    .kpi-card.green  { --accent-color:#10b981; --accent-rgb:16,185,129; }
    .kpi-card.amber  { --accent-color:#f59e0b; --accent-rgb:245,158,11; }
    .kpi-card.purple { --accent-color:#8b5cf6; --accent-rgb:139,92,246; }
    .kpi-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
    .kpi-icon {
        font-size:24px; width:42px; height:42px; border-radius:10px;
        background:rgba(var(--accent-rgb,5,150,105),0.1);
        display:flex; align-items:center; justify-content:center;
    }
    .kpi-value { font-size:32px; font-weight:800; color:var(--text,#0f172a); line-height:1; }
    .kpi-label { font-size:13px; font-weight:500; color:var(--muted,#64748b); margin-top:6px; }

    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
        margin-bottom: 24px;
    }
    @media (max-width: 1024px) { .dashboard-grid { grid-template-columns: 1fr; } }

    .panel {
        background: var(--card, #fff);
        border-radius: 12px;
        padding: 22px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        border: 1px solid var(--border, #e2e8f0);
        margin-bottom: 24px;
    }
    .panel-header {
        display:flex; justify-content:space-between; align-items:center;
        margin-bottom:18px; border-bottom:1px solid var(--border,#e2e8f0); padding-bottom:12px;
    }
    .panel-title { font-size:16px; font-weight:700; color:var(--text,#0f172a); display:flex; align-items:center; gap:8px; }

    .quick-links { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:12px; margin-bottom:28px; }
    .ql-btn {
        display:flex; align-items:center; gap:10px; padding:12px 16px;
        border-radius:10px; font-size:13px; font-weight:600;
        border:1px solid var(--border,#e2e8f0); background:var(--card,#fff);
        color:var(--text,#0f172a); cursor:pointer; text-decoration:none;
        transition:all 0.2s ease;
    }
    .ql-btn:hover { background:rgba(5,150,105,0.08); border-color:var(--primary,#059669); color:var(--primary,#059669); transform:translateY(-2px); }
    .ql-btn.primary { background:var(--primary,#059669); border-color:var(--primary,#059669); color:#fff; }
    .ql-btn.primary:hover { background:#047857; color:#fff; }

    table { width:100%; border-collapse:collapse; font-size:13px; }
    th {
        background:var(--bg,#f8fafc); color:var(--muted,#64748b);
        font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:0.05em;
        padding:12px 14px; text-align:left; border-bottom:1px solid var(--border,#e2e8f0);
    }
    td { padding:12px 14px; border-bottom:1px solid var(--border,#e2e8f0); color:var(--text,#0f172a); }
    tr:last-child td { border-bottom:none; }

    .badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; text-transform:capitalize; }
    .badge-success { background:#D1FAE5; color:#059669; }
    .badge-warning { background:#FEF3C7; color:#D97706; }
    .badge-danger  { background:#FEE2E2; color:#DC2626; }
    .badge-info    { background:#E0F2FE; color:#0284C7; }

    .empty-state { padding:32px; text-align:center; color:var(--muted,#64748b); font-size:13px; }

    .alert-item {
        padding:12px 16px; border-radius:8px; margin-bottom:10px; font-size:13px;
        display:flex; align-items:flex-start; gap:10px; border-left:4px solid #3b82f6;
    }
    .alert-item.warn { background:rgba(245,158,11,0.08); color:#92400e; border-left-color:#f59e0b; }
    .alert-item.info { background:rgba(59,130,246,0.08); color:#1e40af; border-left-color:#3b82f6; }
    .alert-icon { font-size:16px; }

    .unassigned-banner {
        background: linear-gradient(135deg, rgba(245,158,11,0.12), rgba(251,191,36,0.08));
        border: 1px solid rgba(245,158,11,0.3);
        border-radius: 12px;
        padding: 20px 24px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 16px;
        font-size: 14px;
        color: #92400e;
    }
    .unassigned-banner strong { display:block; font-size:16px; margin-bottom:4px; }
</style>

<!-- Welcome / Header -->
<div style="margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
    <div>
        <h2 style="margin:0;font-size:24px;font-weight:800;letter-spacing:-0.02em;" id="welcomeMessage">
            Welcome back<?= $mgUser && isset($mgUser['name']) ? ', ' . htmlspecialchars($mgUser['name']) : '' ?>
        </h2>
        <p style="margin:4px 0 0;font-size:14px;color:var(--muted,#64748b);">
            <?php if ($homeName): ?>
                Managing <strong><?= htmlspecialchars($homeName) ?></strong> — here's what's happening today.
            <?php else: ?>
                Here is what is happening at your home location today.
            <?php endif; ?>
        </p>
    </div>
    <div id="syncStatus" style="display:none;align-items:center;gap:8px;">
        <span class="spinner" style="width:16px;height:16px;border-width:2px;border:2px solid var(--border);border-top-color:var(--primary,#059669);border-radius:50%;animation:spin 0.8s linear infinite;display:inline-block;"></span>
        <span id="syncMessage" style="font-size:12px;color:var(--muted);">Refreshing…</span>
    </div>
</div>
<style>@keyframes spin{to{transform:rotate(360deg);}}</style>

<?php if (!$assigned): ?>
<div class="unassigned-banner">
    <span style="font-size:28px;">⚠️</span>
    <div>
        <strong>No Home Assigned Yet</strong>
        You have not been assigned to manage a home. Contact your director to be assigned to a home location. KPI data will appear once assigned.
    </div>
</div>
<?php endif; ?>

<!-- Quick Actions -->
<div class="quick-links">
    <a href="<?= $appUrl ?>/manager/reports" class="ql-btn primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="16" x2="12" y2="16"/></svg>
        Monthly Reports
    </a>
    <a href="<?= $appUrl ?>/manager/children" class="ql-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
        Children
    </a>
    <a href="<?= $appUrl ?>/manager/employees" class="ql-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Employees
    </a>
    <a href="<?= $appUrl ?>/manager/attendance" class="ql-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        Attendance
    </a>
    <a href="<?= $appUrl ?>/manager/leave" class="ql-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        Leave Requests
    </a>
    <a href="<?= $appUrl ?>/manager/expenses" class="ql-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
        Expenses
    </a>
</div>

<!-- KPI Grid — rendered from PHP, no fetch needed -->
<div class="kpi-grid">
    <div class="kpi-card blue">
        <div class="kpi-header"><span class="kpi-icon">👶</span></div>
        <div class="kpi-value" id="kpi-children"><?= (int)($children['active_count'] ?? 0) ?></div>
        <div class="kpi-label">Active Children</div>
    </div>
    <div class="kpi-card green">
        <div class="kpi-header"><span class="kpi-icon">👥</span></div>
        <div class="kpi-value" id="kpi-staff"><?= (int)($emp['active_count'] ?? 0) ?></div>
        <div class="kpi-label">Active Staff</div>
    </div>
    <div class="kpi-card amber">
        <div class="kpi-header"><span class="kpi-icon">📋</span></div>
        <div class="kpi-value" id="kpi-leave"><?= $pendingLeave ?></div>
        <div class="kpi-label">Pending Leave Requests</div>
    </div>
    <div class="kpi-card purple">
        <div class="kpi-header"><span class="kpi-icon">📊</span></div>
        <div class="kpi-value" id="kpi-reports"><?= $reportsCount ?></div>
        <div class="kpi-label">Monthly Reports</div>
    </div>
</div>

<!-- Assigned Children & Staff — server rendered -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
    <div class="panel">
        <div class="panel-header" style="border-bottom:none;padding-bottom:0;margin-bottom:8px;">
            <div class="panel-title">👶 Assigned Children</div>
            <a href="<?= $appUrl ?>/manager/children" style="font-size:12px;color:var(--primary,#059669);font-weight:600;text-decoration:none;">View All</a>
        </div>
        <?php if (empty($childrenList)): ?>
            <div class="empty-state"><?= $assigned ? 'No active children assigned to this home.' : 'Assign a home to see children.' ?></div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead><tr><th>Child</th><th>Admission</th><th>Age</th></tr></thead>
                <tbody>
                    <?php foreach ($childrenList as $c):
                        $age = '';
                        if (!empty($c['date_of_birth'])) {
                            try { $age = (int)(new DateTime())->diff(new DateTime($c['date_of_birth']))->y . ' yrs'; } catch (Exception $e) {}
                        } elseif (!empty($c['estimated_age'])) {
                            $age = $c['estimated_age'];
                        }
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></strong></td>
                        <td><?= fmtDate($c['admission_date'] ?? null) ?></td>
                        <td><?= htmlspecialchars((string)$age) ?: '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header" style="border-bottom:none;padding-bottom:0;margin-bottom:8px;">
            <div class="panel-title">👥 Staff at your home</div>
            <a href="<?= $appUrl ?>/manager/employees" style="font-size:12px;color:var(--primary,#059669);font-weight:600;text-decoration:none;">View All</a>
        </div>
        <?php if (empty($staffList)): ?>
            <div class="empty-state"><?= $assigned ? 'No active staff found for this home.' : 'Assign a home to see staff.' ?></div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead><tr><th>Name</th><th>Role</th><th>Phone</th></tr></thead>
                <tbody>
                    <?php foreach ($staffList as $s): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></strong></td>
                        <td><?= htmlspecialchars($s['designation'] ?? $s['employment_type'] ?? 'Staff') ?></td>
                        <td><?= htmlspecialchars($s['phone'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Today's Attendance & Pending Leave -->
<div class="dashboard-grid">
    <!-- Today's Attendance -->
    <div class="panel" style="margin-bottom:0;">
        <div class="panel-header">
            <div class="panel-title">📅 Today's Attendance</div>
            <a href="<?= $appUrl ?>/manager/attendance" style="font-size:12px;color:var(--primary,#059669);font-weight:600;text-decoration:none;">View All</a>
        </div>
        <?php if (empty($attendance)): ?>
            <div class="empty-state">No staff attendance records logged today.</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead><tr><th>Employee</th><th>Clock In</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($attendance as $r):
                        $sMap = ['present' => 'badge-success', 'absent' => 'badge-danger', 'late' => 'badge-warning', 'on_leave' => 'badge-info', 'half_day' => 'badge-warning'];
                        $cls = $sMap[$r['status'] ?? ''] ?? 'badge-info';
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['employee_name'] ?? '—') ?></strong></td>
                        <td style="font-family:monospace;"><?= fmtTime($r['clock_in'] ?? null) ?></td>
                        <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($r['status'] ?? '—') ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Pending Leave Requests -->
    <div class="panel" style="margin-bottom:0;">
        <div class="panel-header">
            <div class="panel-title">🌴 Pending Leave Requests</div>
            <a href="<?= $appUrl ?>/manager/leave" style="font-size:12px;color:var(--primary,#059669);font-weight:600;text-decoration:none;">Manage</a>
        </div>
        <?php if (empty($leaveRequests)): ?>
            <div class="empty-state">No pending leave requests to review.</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table>
                <thead><tr><th>Employee</th><th>Type</th><th>Days</th></tr></thead>
                <tbody>
                    <?php foreach ($leaveRequests as $r): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['employee_name'] ?? '—') ?></strong></td>
                        <td><?= htmlspecialchars($r['leave_type_name'] ?? 'Leave') ?></td>
                        <td><span class="badge badge-info"><?= (int)$r['days_requested'] ?> Days</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Monthly Reports -->
<div class="panel" style="margin-top:24px;">
    <div class="panel-header">
        <div class="panel-title">📋 Recent Monthly Reports</div>
        <a href="<?= $appUrl ?>/manager/reports" style="font-size:12px;color:var(--primary,#059669);font-weight:600;text-decoration:none;">View All Reports</a>
    </div>
    <?php if (empty($reports)): ?>
        <div class="empty-state">
            No monthly reports compiled yet.
            <a href="<?= $appUrl ?>/manager/reports" style="color:var(--primary,#059669);font-weight:600;text-decoration:none;">Create report →</a>
        </div>
    <?php else:
        $statusClass = fn($s) => ['draft' => 'badge-info', 'manager_reviewed' => 'badge-info', 'submitted_to_director' => 'badge-warning', 'director_approved' => 'badge-success', 'director_requested_changes' => 'badge-danger', 'finance_validated' => 'badge-success', 'finalized' => 'badge-success'][$s] ?? 'badge-info';
    ?>
    <div style="overflow-x:auto;">
        <table>
            <thead><tr><th>Report</th><th>Period</th><th>Generated</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($reports as $r): ?>
                <tr>
                    <td><a href="<?= $appUrl ?>/manager/reports" style="color:var(--primary,#059669);font-weight:600;text-decoration:none;">Report #<?= (int)$r['id'] ?></a></td>
                    <td><strong><?= htmlspecialchars($r['period'] ?? '—') ?></strong></td>
                    <td><?= fmtDate($r['generated_at'] ?? null) ?></td>
                    <td><span class="badge <?= $statusClass($r['status'] ?? '') ?>"><?= htmlspecialchars(str_replace('_', ' ', $r['status'] ?? '')) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Alerts & Notifications -->
<div class="panel">
    <div class="panel-header">
        <div class="panel-title">🔔 Alerts &amp; Notifications</div>
    </div>
    <?php if (empty($alerts)): ?>
        <div style="padding:16px;text-align:center;color:var(--muted,#64748b);font-size:13px;">No critical alerts or warnings.</div>
    <?php else: ?>
        <?php foreach ($alerts as $a):
            $isWarn = in_array($a['level'] ?? '', ['critical','error','warning']);
        ?>
        <div class="alert-item <?= $isWarn ? 'warn' : 'info' ?>">
            <span class="alert-icon"><?= $isWarn ? '⚠️' : 'ℹ️' ?></span>
            <div style="flex:1;">
                <strong style="font-size:13px;"><?= htmlspecialchars($a['message'] ?? $a['title'] ?? 'Alert') ?></strong>
                <div style="font-size:12px;margin-top:2px;opacity:0.9;"><?= fmtDate($a['created_at'] ?? null) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
(function () {
    'use strict';

    // Set welcome greeting based on time of day
    try {
        const el = document.getElementById('welcomeMessage');
        if (el) {
            const user = JSON.parse(localStorage.getItem('kf_user') || '{}');
            const name = user.name || <?= json_encode($mgUser['name'] ?? 'Manager') ?>;
            const hour = new Date().getHours();
            const greet = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
            el.textContent = `${greet}, ${name}`;
        }
    } catch (e) {}

    // ── Background refresh (lightweight, every 2 minutes) ──────────────────
    // Only refreshes KPI counters silently — no spinners on page load
    async function silentRefresh() {
        try {
            const res = await fetch(window.MG_API + '/dashboard/stats', {
                headers: { ...window.mgH(), 'Cache-Control': 'no-cache' }
            });
            if (!res.ok) return;
            const j = await res.json();
            const d = j.data || j;
            if (d.children !== undefined) {
                const el = document.getElementById('kpi-children');
                if (el) el.textContent = d.children.active_count ?? d.children.total ?? 0;
            }
            if (d.employees !== undefined) {
                const el = document.getElementById('kpi-staff');
                if (el) el.textContent = d.employees.active_count ?? d.employees.total ?? 0;
            }
            if (d.pending_leave !== undefined) {
                const el = document.getElementById('kpi-leave');
                if (el) el.textContent = d.pending_leave;
            }
        } catch (e) { /* silent */ }
    }

    // Background refresh every 2 minutes (not on load — PHP already has fresh data)
    setInterval(silentRefresh, 120000);
})();
</script>

<?php require __DIR__ . '/_layout_end.php'; ?>
