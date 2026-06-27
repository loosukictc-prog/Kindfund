<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Services\PayrollService;

class ReportController extends BaseController {
    private Database $db;
    private PayrollService $ps;
    public function __construct() { $this->db = Database::getInstance(); $this->ps = new PayrollService(); }

    public function payrollSummary(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','payroll_officer','finance_officer','auditor']);
        $companyId = $this->currentUser($request)['company'];
        $year      = (int)$request->query('year', date('Y'));
        $data = $this->db->fetchAll(
            "SELECT pp.period_month, pp.period_year, pp.name, pp.status,
                    COUNT(ps.id) AS headcount,
                    SUM(ps.gross_pay) AS gross_pay, SUM(ps.paye) AS paye,
                    SUM(ps.nssf_employee) AS nssf_ee, SUM(ps.nssf_employer) AS nssf_er,
                    SUM(ps.sha_employee) AS sha_ee, SUM(ps.sha_employer) AS sha_er,
                    SUM(ps.housing_levy_employee) AS hl_ee, SUM(ps.housing_levy_employer) AS hl_er,
                    SUM(ps.total_deductions) AS deductions, SUM(ps.net_pay) AS net_pay
             FROM payroll_periods pp
             LEFT JOIN payslips ps ON ps.payroll_period_id = pp.id
             WHERE pp.company_id = ? AND pp.period_year = ?
             GROUP BY pp.id ORDER BY pp.period_month",
            [$companyId, $year]
        );
        $this->success($response, ['year' => $year, 'months' => $data]);
    }

    public function p9(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','payroll_officer']);
        $employeeId = (int)$request->param('employeeId');
        $year       = (int)$request->query('year', date('Y'));
        $data       = $this->ps->generateP9($employeeId, $year);
        $this->success($response, $data);
    }

    public function leaveSummary(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','auditor']);
        $companyId = $this->currentUser($request)['company'];
        $year      = (int)$request->query('year', date('Y'));
        $data = $this->db->fetchAll(
            "SELECT lt.name AS leave_type, lt.days_allowed,
                    COUNT(lb.id) AS employee_count,
                    SUM(lb.entitled_days) AS total_entitled,
                    SUM(lb.used_days) AS total_used,
                    SUM(lb.balance_days) AS total_balance
             FROM leave_types lt
             LEFT JOIN leave_balances lb ON lb.leave_type_id = lt.id AND lb.year = ?
             LEFT JOIN employees e ON e.id = lb.employee_id AND e.company_id = ?
             WHERE lt.company_id = ?
             GROUP BY lt.id ORDER BY lt.name",
            [$year, $companyId, $companyId]
        );
        $this->success($response, $data);
    }

    public function headcount(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','finance_officer','auditor']);
        $companyId = $this->currentUser($request)['company'];
        $data = $this->db->fetchAll(
            "SELECT d.name AS department, b.name AS branch,
                    COUNT(e.id) AS total,
                    SUM(e.employment_status='active') AS active,
                    SUM(e.gender='male') AS male,
                    SUM(e.gender='female') AS female,
                    SUM(e.employment_type='full_time') AS full_time,
                    SUM(e.employment_type='contract') AS contract,
                    SUM(e.employment_type='volunteer') AS volunteer
             FROM employees e
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN branches b ON b.id = e.branch_id
             WHERE e.company_id = ?
             GROUP BY e.department_id, e.branch_id ORDER BY d.name",
            [$companyId]
        );
        $this->success($response, $data);
    }

    public function schoolFees(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','finance_officer','auditor']);
        $companyId = $this->currentUser($request)['company'];
        $year      = (int)$request->query('year', date('Y'));
        $data = $this->db->fetchAll(
            "SELECT s.name AS school, MONTH(sfp.payment_date) AS month,
                    COUNT(sfp.id) AS payments_count, SUM(sfp.amount) AS total_paid,
                    SUM(sfp.balance) AS total_balance
             FROM school_fee_payments sfp
             JOIN schools s ON s.id = sfp.school_id
             JOIN children c ON c.id = sfp.child_id
             WHERE c.company_id = ? AND YEAR(sfp.payment_date) = ?
             GROUP BY s.id, MONTH(sfp.payment_date) ORDER BY school, month",
            [$companyId, $year]
        );
        $this->success($response, $data);
    }

    public function auditLog(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','it_admin','auditor']);
        $companyId = $this->currentUser($request)['company'];
        [$page, $perPage, $offset] = $this->paginationParams($request);
        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM audit_logs al WHERE al.user_id IN (SELECT id FROM users WHERE company_id = ?)",
            [$companyId]
        );
        $data = $this->db->fetchAll(
            "SELECT al.*, u.name AS user_name FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE al.user_id IN (SELECT id FROM users WHERE company_id = ?)
             ORDER BY al.created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            [$companyId]
        );
        $this->paginate($response, $data, (int)$total, $page, $perPage);
    }

    // Pending finance approvals (expense requests)
    public function financePending(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','finance_officer','director']);
        $companyId = $this->currentUser($request)['company'];
        try {
            $items = $this->db->fetchAll(
                "SELECT er.id, er.title, er.amount, er.status, er.created_at,
                        CONCAT(e.first_name,' ',e.last_name) AS requested_by
                 FROM expense_requests er
                 LEFT JOIN employees e ON e.id = er.employee_id
                 WHERE er.company_id = ? AND er.status IN ('submitted','pending')
                 ORDER BY er.created_at DESC LIMIT 50",
                [$companyId]
            );
        } catch (\Exception $e) {
            $items = [];
        }
        $this->success($response, $items);
    }

    // Donor funding insights (best-effort; returns empty if donations table missing)
    public function donorInsights(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','director','finance_officer']);
        $companyId = $this->currentUser($request)['company'];
        try {
            $data = $this->db->fetchAll(
                "SELECT d.name AS donor, SUM(dr.amount) AS amount
                 FROM donations dr JOIN donors d ON d.id = dr.donor_id
                 WHERE dr.company_id = ? GROUP BY d.id ORDER BY amount DESC LIMIT 10",
                [$companyId]
            );
        } catch (\Exception $e) {
            $data = [];
        }
        $this->success($response, $data);
    }

    // Home performance summary (children count + simple budget placeholders)
    public function homePerformance(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','director']);
        $companyId = $this->currentUser($request)['company'];
        try {
            $data = $this->db->fetchAll(
                "SELECT h.id, h.name, h.capacity,
                        (SELECT COUNT(*) FROM children c WHERE c.home_id = h.id AND c.status = 'active') AS children_count,
                        COALESCE(h.monthly_budget,0) AS monthly_budget,
                        0 AS spent_this_month
                 FROM homes h WHERE h.company_id = ? ORDER BY h.name LIMIT 200",
                [$companyId]
            );
            // compute utilization if budget present
            foreach ($data as &$row) {
                $row['utilization'] = $row['monthly_budget'] > 0 ? round(($row['spent_this_month'] / $row['monthly_budget']) * 100) : 0;
            }
        } catch (\Exception $e) {
            $data = [];
        }
        $this->success($response, $data);
    }

    // Alerts feed (best-effort)
    public function alerts(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','director','home_manager']);
        $companyId = $this->currentUser($request)['company'];
        try {
            $items = $this->db->fetchAll(
                "SELECT a.id, a.level, a.title AS message, a.created_at FROM alerts a WHERE a.company_id = ? ORDER BY a.created_at DESC LIMIT 50",
                [$companyId]
            );
        } catch (\Exception $e) {
            $items = [];
        }
        $this->success($response, $items);
    }
}
