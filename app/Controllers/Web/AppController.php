<?php
namespace App\Controllers\Web;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\ManagerData;

class AppController extends BaseController {

    // ── SPA shell / root ─────────────────────────────────────
    public function index(Request $request, Response $response): never {
        $response->view('app');
    }

    // ── Auth ─────────────────────────────────────────────────
    public function login(Request $request, Response $response): never {
        $response->view('auth.login');
    }

    public function resetPassword(Request $request, Response $response): never {
        $response->view('auth.reset_password');
    }

    // ═══════════════════════════════════════════════════════
    // ADMIN (super_admin)
    // ═══════════════════════════════════════════════════════
    public function adminDashboard(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $response->view('admin.dashboard');
    }

    public function adminMonthlyReports(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director', 'home_manager']);
        $response->view('admin.monthly_reports');
    }

    public function adminBackups(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $response->view('admin.backups');
    }

    public function adminPerformance(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $response->view('admin.performance');
    }

    public function adminErrors(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $response->view('admin.errors');
    }

    public function adminSecurity(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $response->view('admin.security');
    }

    public function adminTesting(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $response->view('admin.testing');
    }

    public function adminUpdates(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $response->view('admin.updates');
    }

    public function adminUsers(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $response->view('admin.users');
    }

    // ═══════════════════════════════════════════════════════
    // DIRECTOR
    // ═══════════════════════════════════════════════════════
    public function directorDashboard(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.dashboard');
    }

    public function directorHomes(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.homes');
    }

    public function directorHomeDetail(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.home_detail');
    }

    public function directorChildren(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.children');
    }

    public function directorEmployees(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.employees');
    }

    public function directorAttendance(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.attendance');
    }

    public function directorLeave(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.leave');
    }

    public function directorPayroll(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.payroll');
    }

    public function directorRecruitment(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.recruitment');
    }

    public function directorApprovals(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.approvals');
    }

    public function directorBudgets(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.budgets');
    }

    public function directorMonthlyReports(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['director', 'super_admin']);
        $response->view('director.monthly_reports');
    }

    public function directorLogistics(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.logistics');
    }

    public function directorAudit(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.audit');
    }

    public function directorSettings(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.settings');
    }

    public function directorUsers(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $response->view('director.users');
    }

    // ═══════════════════════════════════════════════════════
    // MANAGER (home_manager) — Data fetched directly from DB
    // ═══════════════════════════════════════════════════════
    public function managerDashboard(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager', 'super_admin']);
        $response->view('manager.dashboard', ManagerData::forPage('dashboard'));
    }

    public function managerMonthlyReports(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager', 'super_admin']);
        $response->view('manager.monthly_reports', ManagerData::forPage('dashboard'));
    }

    public function managerEmployees(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager', 'super_admin']);
        $response->view('manager.employees', ManagerData::forPage('employees'));
    }

    public function managerAttendance(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager', 'super_admin']);
        $response->view('manager.attendance', ManagerData::forPage('attendance'));
    }

    public function managerLeave(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager', 'super_admin']);
        $response->view('manager.leave', ManagerData::forPage('leave'));
    }

    public function managerChildren(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager', 'super_admin']);
        $response->view('manager.children', ManagerData::forPage('children'));
    }

    public function managerExpenses(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager', 'super_admin']);
        $response->view('manager.expenses', ManagerData::forPage('expenses'));
    }

    public function managerSettings(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager', 'super_admin']);
        $response->view('manager.settings', ManagerData::forPage('settings'));
    }

    // ═══════════════════════════════════════════════════════
    // FINANCE (finance_officer)
    // ═══════════════════════════════════════════════════════
    public function financeDashboard(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['finance_officer', 'super_admin']);
        $response->view('finance.dashboard');
    }

    public function financePayroll(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['finance_officer', 'super_admin', 'director']);
        $response->view('finance.payroll');
    }

    public function financeExpenses(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['finance_officer', 'super_admin', 'director']);
        $response->view('finance.expenses');
    }
}
