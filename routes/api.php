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
use App\Controllers\Api\MonthlyReportController;
use App\Controllers\Api\RecruitmentController;
use App\Controllers\Api\ExpenseController;
use App\Controllers\Api\UserController;
use App\Controllers\Api\HomeController;
use App\Controllers\Api\DesignationController;
use App\Controllers\Api\AdminController;


$router->group('/api/v1', function($r) {
    // ── Auth (public) ──────────────────────────────────
    $r->post('/auth/login',           [AuthController::class, 'login']);
    $r->post('/auth/refresh',         [AuthController::class, 'refresh']);
    $r->post('/auth/logout',          [AuthController::class, 'logout']);
    $r->get('/auth/me',               [AuthController::class, 'me']);
    $r->post('/auth/change-password', [AuthController::class, 'changePassword']);
    $r->put('/auth/profile',          [AuthController::class, 'updateProfile']);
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
    $r->delete('/users/{id}',                [UserController::class, 'destroy']);
    $r->get('/homes',                        [HomeController::class, 'index']);
    $r->post('/homes',                       [HomeController::class, 'store']);
    // designations
    $r->get('/homes/{id}',                   [HomeController::class, 'show']);
    $r->get('/homes/{id}/financials',       [HomeController::class, 'financials']);
    $r->get('/homes/{id}/assets',           [HomeController::class, 'assets']);
    $r->get('/homes/{id}/vehicles',         [HomeController::class, 'vehicles']);
    $r->get('/homes/{id}/food-program',     [HomeController::class, 'foodProgram']);
    // CRUD for home-related resources
    $r->post('/homes/{id}/financials',      [HomeController::class, 'createFinancial']);
    $r->put('/homes/{id}/financials/{fid}', [HomeController::class, 'updateFinancial']);
    $r->delete('/homes/{id}/financials/{fid}', [HomeController::class, 'deleteFinancial']);

    $r->post('/homes/{id}/assets',          [HomeController::class, 'createAsset']);
    $r->put('/homes/{id}/assets/{aid}',     [HomeController::class, 'updateAsset']);
    $r->delete('/homes/{id}/assets/{aid}',  [HomeController::class, 'deleteAsset']);

    $r->post('/homes/{id}/vehicles',        [HomeController::class, 'createVehicle']);
    $r->put('/homes/{id}/vehicles/{vid}',   [HomeController::class, 'updateVehicle']);
    $r->delete('/homes/{id}/vehicles/{vid}',[HomeController::class, 'deleteVehicle']);

    $r->post('/homes/{id}/food-program',    [HomeController::class, 'createFoodProgram']);
    $r->put('/homes/{id}/food-program/{fid}', [HomeController::class, 'updateFoodProgram']);
    $r->delete('/homes/{id}/food-program/{fid}', [HomeController::class, 'deleteFoodProgram']);
    $r->get('/designations',                 [DesignationController::class, 'index']);
    $r->post('/designations',                [DesignationController::class, 'store']);
    // Departments (read-only for dropdowns)
    $r->get('/departments', function($request, $response) {
        $db = \App\Core\Database::getInstance();
        $token = $request->bearerToken() ?? \App\Core\Session::get('auth_token');
        if (!$token || !\App\Core\JWT::verify($token)) {
            $response->status(401)->json(['success'=>false,'message'=>'Unauthenticated']);
        }
        $payload = \App\Core\JWT::payload($token);
        $companyId = $payload['company'] ?? 1;
        $items = $db->fetchAll("SELECT id, name, code FROM departments WHERE company_id = ? AND is_active = 1 ORDER BY name ASC", [$companyId]);
        $response->json(['success'=>true,'data'=>$items]);
    });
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

    // ── Monthly Reports Workflow ─────────────────────────────
    $r->post('/reports/monthly/generate-draft', [MonthlyReportController::class, 'generateDraft']);
    $r->get('/reports/monthly',                 [MonthlyReportController::class, 'index']);
    $r->get('/reports/monthly/{id}',            [MonthlyReportController::class, 'show']);
    $r->post('/reports/monthly/{id}/manager-review', [MonthlyReportController::class, 'managerReview']);
    $r->post('/reports/monthly/{id}/submit', [MonthlyReportController::class, 'managerSubmit']);
    $r->post('/reports/monthly/{id}/attachments', [MonthlyReportController::class, 'uploadAttachment']);
    $r->post('/reports/monthly/{id}/director-action', [MonthlyReportController::class, 'directorAction']);
    $r->post('/reports/monthly/{id}/finance-validate', [MonthlyReportController::class, 'financeValidate']);
    $r->post('/reports/monthly/{id}/finalize', [MonthlyReportController::class, 'finalize']);

    // ── Recruitment ─────────────────────────────────────
    $r->get('/recruitment/jobs',            [RecruitmentController::class, 'jobs']);
    $r->post('/recruitment/jobs',           [RecruitmentController::class, 'storeJob']);
    $r->get('/recruitment/jobs/{jobId}/apps', [RecruitmentController::class, 'applications']);

    // ── Expenses ────────────────────────────────────────
    $r->get('/expenses',                    [ExpenseController::class, 'index']);
    $r->post('/expenses',                   [ExpenseController::class, 'store']);
    $r->post('/expenses/{id}/approve',      [ExpenseController::class, 'approve']);
    $r->get('/expense-categories',          [ExpenseController::class, 'categories']);

    // ── Admin System API ─────────────────────────────────
    $r->get('/admin/overview',                   [AdminController::class, 'overviewStats']);
    $r->get('/admin/audit-log',                  [AdminController::class, 'auditLog']);
    $r->get('/admin/error-log-stats',            [AdminController::class, 'errorLogStats']);
    $r->post('/admin/clear-error-log',           [AdminController::class, 'clearErrorLog']);
    $r->get('/admin/backup-status',              [AdminController::class, 'backupStatus']);
    $r->get('/admin/backups',                    [AdminController::class, 'listBackups']);
    $r->post('/admin/backups/run',               [AdminController::class, 'runBackup']);
    $r->delete('/admin/backups/{id}',            [AdminController::class, 'deleteBackup']);
    $r->get('/admin/backup-schedule',            [AdminController::class, 'getSchedule']);
    $r->post('/admin/backup-schedule',           [AdminController::class, 'saveSchedule']);
    $r->get('/admin/performance',                [AdminController::class, 'performanceStats']);
    $r->get('/admin/incidents',                  [AdminController::class, 'listIncidents']);
    $r->post('/admin/incidents',                 [AdminController::class, 'createIncident']);
    $r->post('/admin/incidents/{id}/resolve',    [AdminController::class, 'resolveIncident']);
    $r->get('/admin/security',                   [AdminController::class, 'securityStats']);
    $r->post('/admin/security/revoke/{id}',      [AdminController::class, 'revokeSession']);
    $r->post('/admin/security/revoke-all',       [AdminController::class, 'revokeAllSessions']);
    $r->post('/admin/security/unlock/{id}',      [AdminController::class, 'unlockAccount']);
    $r->get('/admin/security/settings',          [AdminController::class, 'getSecuritySettings']);
    $r->post('/admin/security/settings',         [AdminController::class, 'saveSecuritySettings']);
    $r->get('/admin/bugs',                       [AdminController::class, 'listBugs']);
    $r->post('/admin/bugs',                      [AdminController::class, 'createBug']);
    $r->put('/admin/bugs/{id}',                  [AdminController::class, 'updateBug']);
    $r->delete('/admin/bugs/{id}',               [AdminController::class, 'deleteBug']);
    $r->get('/admin/settings',                   [AdminController::class, 'getSettings']);
    $r->post('/admin/settings',                  [AdminController::class, 'saveSetting']);
    $r->post('/admin/users/{id}/toggle-active',  [AdminController::class, 'toggleUserActive']);
    $r->get('/admin/users/{id}',                 [AdminController::class, 'getUser']);
    $r->post('/admin/autofix',                   [AdminController::class, 'autoFix']);
});

