<?php
/**
 * API Routes — v1
 */
use App\Controllers\Api\AuthController;
use App\Controllers\Api\EmployeeController;
use App\Controllers\Api\PayrollController;
use App\Controllers\Api\ChildController;
use App\Controllers\Api\LeaveController;
use App\Controllers\Api\AttendanceController;
use App\Controllers\Api\DashboardController;
use App\Controllers\Api\ReportController;
use App\Controllers\Api\RecruitmentController;
use App\Controllers\Api\ExpenseController;
use App\Controllers\Api\UserController;
use App\Controllers\Api\HomeController;


$router->group('/api/v1', function($r) {
    // ── Auth (public) ──────────────────────────────────
    $r->post('/auth/login',           [AuthController::class, 'login']);
    $r->post('/auth/refresh',         [AuthController::class, 'refresh']);
    $r->post('/auth/logout',          [AuthController::class, 'logout']);
    $r->get('/auth/me',               [AuthController::class, 'me']);
    $r->post('/auth/change-password', [AuthController::class, 'changePassword']);
    // Admin user management: change user password or require password change
    $r->post('/users/{id}/password', [UserController::class, 'adminChangePassword']);
    $r->post('/users/{id}/require-password-change', [UserController::class, 'requirePasswordChange']);

    // ── Dashboard ──────────────────────────────────────
    $r->get('/dashboard/stats',       [DashboardController::class, 'stats']);
    $r->get('/dashboard/recent',      [DashboardController::class, 'recentActivity']);

    // ── Employees ──────────────────────────────────────
    $r->get('/employees',                    [EmployeeController::class, 'index']);
    $r->post('/employees',                   [EmployeeController::class, 'store']);
    $r->get('/employees/{id}',               [EmployeeController::class, 'show']);
    $r->put('/employees/{id}',               [EmployeeController::class, 'update']);
    $r->post('/employees/{id}/terminate',    [EmployeeController::class, 'terminate']);

    // ── Users & Homes ──────────────────────────────────
    $r->get('/users',                        [UserController::class, 'index']);
    $r->post('/users',                       [UserController::class, 'store']);
    $r->get('/homes',                        [HomeController::class, 'index']);
    $r->post('/homes',                       [HomeController::class, 'store']);
    $r->put('/homes/{id}/manager',           [HomeController::class, 'assignManager']);

    // ── Payroll ────────────────────────────────────────
    $r->get('/payroll/periods',                   [PayrollController::class, 'periods']);
    $r->post('/payroll/periods',                  [PayrollController::class, 'createPeriod']);
    $r->post('/payroll/periods/{id}/run',         [PayrollController::class, 'runPayroll']);
    $r->post('/payroll/periods/{id}/approve',     [PayrollController::class, 'approvePeriod']);
    $r->get('/payroll/periods/{id}/payslips',     [PayrollController::class, 'getPayslips']);
    $r->get('/payroll/my-payslips',               [PayrollController::class, 'myPayslips']);
    $r->get('/payroll/stats',                     [PayrollController::class, 'summaryStats']);

    // ── Leave ──────────────────────────────────────────
    $r->get('/leave/requests',          [LeaveController::class, 'allRequests']);
    $r->get('/leave/my-requests',       [LeaveController::class, 'myRequests']);
    $r->post('/leave/apply',            [LeaveController::class, 'apply']);
    $r->post('/leave/{id}/approve',     [LeaveController::class, 'approve']);
    $r->post('/leave/{id}/reject',      [LeaveController::class, 'reject']);
    $r->get('/leave/balances',          [LeaveController::class, 'balances']);

    // ── Children ───────────────────────────────────────
    $r->get('/children',                      [ChildController::class, 'index']);
    $r->post('/children',                     [ChildController::class, 'store']);
    $r->get('/children/stats',                [ChildController::class, 'stats']);
    $r->get('/children/{id}',                 [ChildController::class, 'show']);
    $r->put('/children/{id}',                 [ChildController::class, 'update']);
    $r->post('/children/{id}/case-notes',     [ChildController::class, 'addCaseNote']);

    // ── Attendance ────────────────────────────────────
    $r->post('/attendance/clock-in',          [AttendanceController::class, 'clockIn']);
    $r->post('/attendance/clock-out',         [AttendanceController::class, 'clockOut']);
    $r->get('/attendance/today',              [AttendanceController::class, 'today']);
    $r->get('/attendance/my-history',         [AttendanceController::class, 'myHistory']);
    $r->get('/attendance/monthly-summary',    [AttendanceController::class, 'monthlySummary']);

    // ── Reports ────────────────────────────────────────
    $r->get('/reports/payroll-summary',     [ReportController::class, 'payrollSummary']);
    $r->get('/reports/p9/{employeeId}',     [ReportController::class, 'p9']);
    $r->get('/reports/leave-summary',       [ReportController::class, 'leaveSummary']);
    $r->get('/reports/headcount',           [ReportController::class, 'headcount']);
    $r->get('/reports/school-fees',         [ReportController::class, 'schoolFees']);
    $r->get('/reports/audit-log',           [ReportController::class, 'auditLog']);
    // Additional reporting endpoints used by Director dashboard
    $r->get('/reports/finance-pending',     [ReportController::class, 'financePending']);
    $r->get('/reports/donor-insights',      [ReportController::class, 'donorInsights']);
    $r->get('/children/home-performance',   [ReportController::class, 'homePerformance']);
    $r->get('/alerts',                      [ReportController::class, 'alerts']);
    $r->post('/dashboard/ai-recommendations',[\App\Controllers\Api\DashboardController::class, 'aiRecommendations']);

    // ── Recruitment ─────────────────────────────────────
    $r->get('/recruitment/jobs',            [RecruitmentController::class, 'jobs']);
    $r->post('/recruitment/jobs',           [RecruitmentController::class, 'storeJob']);
    $r->get('/recruitment/jobs/{jobId}/apps', [RecruitmentController::class, 'applications']);

    // ── Expenses ────────────────────────────────────────
    $r->get('/expenses',                    [ExpenseController::class, 'index']);
    $r->post('/expenses',                   [ExpenseController::class, 'store']);
    $r->post('/expenses/{id}/approve',      [ExpenseController::class, 'approve']);
    $r->get('/expense-categories',          [ExpenseController::class, 'categories']);
});

