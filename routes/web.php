<?php
/**
 * Web Routes
 *
 * URL contract:
 *   Director      → /director/{module}
 *   Home Manager  → /manager/{module}
 *   Super Admin   → /admin/{module}
 *   Finance       → /finance/{module}
 */
use App\Controllers\Web\AppController;
use App\Middleware\AuthMiddleware;

// ── Auth ─────────────────────────────────────────────────────────
$router->get('/login',          [AppController::class, 'login']);
$router->get('/reset-password', [AppController::class, 'resetPassword']);

// ── Root redirects (role-aware, served by SPA shell) ─────────────
$router->get('/',          [AppController::class, 'index']);
$router->get('/dashboard', [AppController::class, 'index']);

// ── Protected routes (require authentication) ─────────────────────
$router->group('', function($r) {
    // ── Admin (super_admin) ───────────────────────────────────────────
    $r->get('/admin/dashboard',       [AppController::class, 'adminDashboard']);
    $r->get('/admin/monthly-reports', [AppController::class, 'adminMonthlyReports']);
    $r->get('/admin/backups',         [AppController::class, 'adminBackups']);
    $r->get('/admin/performance',     [AppController::class, 'adminPerformance']);
    $r->get('/admin/errors',          [AppController::class, 'adminErrors']);
    $r->get('/admin/security',        [AppController::class, 'adminSecurity']);
    $r->get('/admin/testing',         [AppController::class, 'adminTesting']);
    $r->get('/admin/updates',         [AppController::class, 'adminUpdates']);
    $r->get('/admin/users',           [AppController::class, 'adminUsers']);

    // ── Director module ───────────────────────────────────────────────
    $r->get('/director/dashboard',   [AppController::class, 'directorDashboard']);
    $r->get('/director/homes',       [AppController::class, 'directorHomes']);
    $r->get('/director/homes/{id}',  [AppController::class, 'directorHomeDetail']);
    $r->get('/director/children',    [AppController::class, 'directorChildren']);
    $r->get('/director/employees',   [AppController::class, 'directorEmployees']);
    $r->get('/director/employees/{id}', [AppController::class, 'directorEmployees']);
    $r->get('/director/attendance',  [AppController::class, 'directorAttendance']);
    $r->get('/director/leave',       [AppController::class, 'directorLeave']);
    $r->get('/director/payroll',     [AppController::class, 'directorPayroll']);
    $r->get('/director/recruitment', [AppController::class, 'directorRecruitment']);
    $r->get('/director/approvals',   [AppController::class, 'directorApprovals']);
    $r->get('/director/budgets',     [AppController::class, 'directorBudgets']);
    $r->get('/director/reports',     [AppController::class, 'directorMonthlyReports']);
    $r->get('/director/logistics',   [AppController::class, 'directorLogistics']);
    $r->get('/director/audit',       [AppController::class, 'directorAudit']);
    $r->get('/director/settings',    [AppController::class, 'directorSettings']);
    $r->get('/director/users',       [AppController::class, 'directorUsers']);

    // ── Manager (home_manager) ────────────────────────────────────────
    $r->get('/manager/dashboard',    [AppController::class, 'managerDashboard']);
    $r->get('/manager/reports',      [AppController::class, 'managerMonthlyReports']);
    $r->get('/manager/employees',    [AppController::class, 'managerEmployees']);
    $r->get('/manager/employees/{id}', [AppController::class, 'managerEmployees']);
    $r->get('/manager/attendance',   [AppController::class, 'managerAttendance']);
    $r->get('/manager/leave',        [AppController::class, 'managerLeave']);
    $r->get('/manager/children',     [AppController::class, 'managerChildren']);
    $r->get('/manager/expenses',     [AppController::class, 'managerExpenses']);
    $r->get('/manager/settings',     [AppController::class, 'managerSettings']);

    // ── Finance ──────────────────────────────────────────────────────
    $r->get('/finance/dashboard',    [AppController::class, 'financeDashboard']);
    $r->get('/finance/payroll',      [AppController::class, 'financePayroll']);
    $r->get('/finance/expenses',     [AppController::class, 'financeExpenses']);
}, [AuthMiddleware::class]);
