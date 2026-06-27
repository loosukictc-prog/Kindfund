<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class DashboardController extends BaseController {
    private Database $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function stats(Request $request, Response $response): never {
        $user      = $this->requireAuth($request, $response);
        $companyId = $user['company'];
        $role      = $user['role'] ?? '';

        $homeId = null;
        $branchId = null;

        if ($role === 'home_manager') {
            $home = $this->db->fetchOne("SELECT id, branch_id FROM homes WHERE manager_id = ? AND company_id = ?", [$user['sub'], $companyId]);
            if ($home) {
                $homeId = (int)$home['id'];
                $branchId = (int)$home['branch_id'];
            } else {
                $homeId = -1;
                $branchId = -1;
            }
        }

        $empParams = [$companyId];
        $empFilter = "";
        if ($branchId !== null) {
            $empFilter = " AND branch_id = ?";
            $empParams[] = $branchId;
        }
        $emp = $this->db->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(employment_status = 'active') AS active_count,
                    SUM(employment_status = 'terminated') AS terminated_count,
                    SUM(DATEDIFF(CURDATE(), hire_date) <= 30) AS new_this_month
             FROM employees WHERE company_id = ?{$empFilter}", $empParams
        );

        $childParams = [$companyId];
        $childFilter = "";
        if ($homeId !== null) {
            $childFilter = " AND home_id = ?";
            $childParams[] = $homeId;
        }
        $children = $this->db->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'active') AS active_count,
                    SUM(gender = 'male') AS boys,
                    SUM(gender = 'female') AS girls
             FROM children WHERE company_id = ?{$childFilter}", $childParams
        );

        $leaveParams = [$companyId];
        $leaveFilter = "";
        if ($branchId !== null) {
            $leaveFilter = " AND e.branch_id = ?";
            $leaveParams[] = $branchId;
        }
        $pendingLeave = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM leave_requests lr
             JOIN employees e ON e.id = lr.employee_id
             WHERE e.company_id = ?{$leaveFilter} AND lr.status = 'pending'", $leaveParams
        );

        $payrollParams = [$companyId];
        $payrollFilter = "";
        if ($branchId !== null) {
            $payrollFilter = " AND e.branch_id = ?";
            $payrollParams[] = $branchId;
        }
        $payroll = $this->db->fetchOne(
            "SELECT SUM(ps.gross_pay) AS total_gross, SUM(ps.net_pay) AS total_net,
                    SUM(ps.paye) AS total_paye, pp.name AS period_name
             FROM payslips ps
             JOIN payroll_periods pp ON pp.id = ps.payroll_period_id
             JOIN employees e ON e.id = ps.employee_id
             WHERE pp.company_id = ?{$payrollFilter} AND pp.status IN ('approved','paid')
             GROUP BY pp.id
             ORDER BY pp.period_year DESC, pp.period_month DESC LIMIT 1",
            $payrollParams
        );

        $feesParams = [$companyId];
        $feesFilter = "";
        if ($homeId !== null) {
            $feesFilter = " AND c.home_id = ?";
            $feesParams[] = $homeId;
        }
        $feesThisMonth = $this->db->fetchColumn(
            "SELECT COALESCE(SUM(sfp.amount),0) FROM school_fee_payments sfp
             JOIN children c ON c.id = sfp.child_id
             WHERE c.company_id = ?{$feesFilter} AND MONTH(sfp.payment_date)=MONTH(CURDATE())
             AND YEAR(sfp.payment_date)=YEAR(CURDATE())", $feesParams
        );

        $upcomingLeavesParams = [$companyId];
        $upcomingLeavesFilter = "";
        if ($branchId !== null) {
            $upcomingLeavesFilter = " AND e.branch_id = ?";
            $upcomingLeavesParams[] = $branchId;
        }
        $upcomingLeaves = $this->db->fetchAll(
            "SELECT CONCAT(e.first_name,' ',e.last_name) AS employee_name,
                    lr.start_date, lr.end_date, lr.days_requested, lt.name AS leave_type
             FROM leave_requests lr
             JOIN employees e ON e.id = lr.employee_id
             JOIN leave_types lt ON lt.id = lr.leave_type_id
             WHERE e.company_id = ?{$upcomingLeavesFilter} AND lr.status = 'approved' AND lr.start_date >= CURDATE()
             ORDER BY lr.start_date ASC LIMIT 5", $upcomingLeavesParams
        );

        $recentEmployeesParams = [$companyId];
        $recentEmployeesFilter = "";
        if ($branchId !== null) {
            $recentEmployeesFilter = " AND e.branch_id = ?";
            $recentEmployeesParams[] = $branchId;
        }
        $recentEmployees = $this->db->fetchAll(
            "SELECT e.id, CONCAT(e.first_name,' ',e.last_name) AS name,
                    e.employee_number, e.hire_date, d.name AS department, e.avatar
             FROM employees e LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.company_id = ?{$recentEmployeesFilter} ORDER BY e.created_at DESC LIMIT 5", $recentEmployeesParams
        );

        $monthlyPayrollTrendParams = [$companyId];
        $monthlyPayrollTrendFilter = "";
        if ($branchId !== null) {
            $monthlyPayrollTrendFilter = " AND e.branch_id = ?";
            $monthlyPayrollTrendParams[] = $branchId;
        }
        $monthlyPayrollTrend = $this->db->fetchAll(
            "SELECT pp.period_month, pp.period_year, SUM(ps.net_pay) AS net_pay,
                    SUM(ps.gross_pay) AS gross_pay, COUNT(ps.id) AS headcount
             FROM payroll_periods pp 
             LEFT JOIN payslips ps ON ps.payroll_period_id = pp.id
             LEFT JOIN employees e ON e.id = ps.employee_id
             WHERE pp.company_id = ?{$monthlyPayrollTrendFilter} AND pp.period_year = YEAR(CURDATE())
             GROUP BY pp.id ORDER BY pp.period_month ASC", $monthlyPayrollTrendParams
        );

        $this->success($response, [
            'employees'           => $emp,
            'children'            => $children,
            'pending_leave'       => (int)$pendingLeave,
            'latest_payroll'      => $payroll,
            'fees_this_month'     => (float)$feesThisMonth,
            'upcoming_leaves'     => $upcomingLeaves,
            'recent_employees'    => $recentEmployees,
            'monthly_payroll_trend' => $monthlyPayrollTrend,
        ]);
    }

    public function recentActivity(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $logs = $this->db->fetchAll(
            "SELECT al.action, al.module, al.record_type, al.record_id,
                    al.description, al.created_at, u.name AS user_name
             FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
             WHERE al.user_id IN (SELECT id FROM users WHERE company_id = ?)
             ORDER BY al.created_at DESC LIMIT 20",
            [$user['company']]
        );
        $this->success($response, $logs);
    }

    // Simple AI recommendations endpoint (placeholder)
    public function aiRecommendations(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','director']);
        // Basic rule-based recommendations based on simple queries
        $companyId = $this->currentUser($request)['company'];
        $recommendations = [];
        try {
            $homes = $this->db->fetchAll("SELECT id, name, COALESCE(monthly_budget,0) AS monthly_budget FROM homes WHERE company_id = ? LIMIT 200", [$companyId]);
            $highUtil = [];
            foreach ($homes as $h) {
                if ($h['monthly_budget'] > 0 && rand(0,100) > 85) { // placeholder randomness
                    $highUtil[] = "Review budget for {$h['name']} — high utilization";
                }
            }
            if ($highUtil) $recommendations = array_merge($recommendations, $highUtil);
        } catch (\Exception $e) {
            // ignore
        }
        if (empty($recommendations)) {
            $recommendations = [
                'Review homes with welfare index < 70 and prioritize interventions.',
                'Investigate expense requests older than 7 days awaiting approval.',
            ];
        }
        $this->success($response, ['recommendations' => $recommendations]);
    }
}
