<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;
use App\Services\PayrollService;

class PayrollController extends BaseController {
    private Database $db;
    private PayrollService $payrollService;

    public function __construct() {
        $this->db             = Database::getInstance();
        $this->payrollService = new PayrollService();
    }

    public function periods(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','payroll_officer','finance_officer']);
        $companyId = $this->currentUser($request)['company'];
        [$page, $perPage, $offset] = $this->paginationParams($request);

        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM payroll_periods WHERE company_id = ?", [$companyId]
        );
        $items = $this->db->fetchAll(
            "SELECT pp.*, u.name AS approved_by_name,
                    (SELECT COUNT(*) FROM payslips ps WHERE ps.payroll_period_id = pp.id) AS employees_count,
                    (SELECT SUM(net_pay) FROM payslips ps WHERE ps.payroll_period_id = pp.id) AS total_net_pay
             FROM payroll_periods pp
             LEFT JOIN users u ON u.id = pp.approved_by
             WHERE pp.company_id = ?
             ORDER BY pp.period_year DESC, pp.period_month DESC
             LIMIT {$perPage} OFFSET {$offset}",
            [$companyId]
        );
        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function createPeriod(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','payroll_officer']);
        $errors = $request->validate([
            'period_month' => 'required|numeric',
            'period_year'  => 'required|numeric',
        ]);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data      = $request->all();
        $companyId = $this->currentUser($request)['company'];
        $month     = (int)$data['period_month'];
        $year      = (int)$data['period_year'];

        $exists = $this->db->fetchColumn(
            "SELECT id FROM payroll_periods WHERE company_id=? AND period_month=? AND period_year=?",
            [$companyId, $month, $year]
        );
        if ($exists) $this->error($response, 'Payroll period already exists for this month', 409);

        $startDate = date("$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01");
        $endDate   = date('Y-m-t', strtotime($startDate));

        $id = $this->db->insert('payroll_periods', [
            'company_id'   => $companyId,
            'name'         => date('F Y', strtotime($startDate)),
            'period_month' => $month,
            'period_year'  => $year,
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'status'       => 'draft',
        ]);

        AuditLogger::log('create_period', 'payroll', 'payroll_period', $id);
        $this->success($response, ['id' => $id], 'Payroll period created', 201);
    }

    public function runPayroll(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','payroll_officer']);
        $periodId  = (int)$request->param('id');
        $companyId = $this->currentUser($request)['company'];

        $period = $this->db->fetchOne(
            "SELECT * FROM payroll_periods WHERE id = ? AND company_id = ?", [$periodId, $companyId]
        );
        if (!$period) $this->error($response, 'Period not found', 404);
        if ($period['status'] === 'locked') $this->error($response, 'Payroll is locked', 400);

        try {
            $result = $this->payrollService->processPayroll($periodId, $companyId);
            AuditLogger::log('run_payroll', 'payroll', 'payroll_period', $periodId);
            $this->success($response, $result, 'Payroll processed successfully');
        } catch (\Exception $e) {
            $this->error($response, $e->getMessage(), 500);
        }
    }

    public function getPayslips(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','payroll_officer','finance_officer']);
        $periodId = (int)$request->param('id');
        [$page, $perPage, $offset] = $this->paginationParams($request);

        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM payslips WHERE payroll_period_id = ?", [$periodId]
        );
        $items = $this->db->fetchAll(
            "SELECT ps.*, CONCAT(e.first_name,' ',e.last_name) AS employee_name,
                    e.employee_number, d.name AS department_name, b.name AS branch_name
             FROM payslips ps
             JOIN employees e     ON e.id = ps.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN branches b    ON b.id = e.branch_id
             WHERE ps.payroll_period_id = ?
             ORDER BY e.first_name ASC
             LIMIT {$perPage} OFFSET {$offset}",
            [$periodId]
        );
        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function myPayslips(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $empId = $this->db->fetchColumn("SELECT employee_id FROM users WHERE id = ?", [$user['sub']]);
        if (!$empId) $this->error($response, 'No employee record found', 404);

        [$page, $perPage, $offset] = $this->paginationParams($request);
        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM payslips WHERE employee_id = ?", [$empId]
        );
        $items = $this->db->fetchAll(
            "SELECT ps.*, pp.name AS period_name, pp.payment_date
             FROM payslips ps JOIN payroll_periods pp ON pp.id = ps.payroll_period_id
             WHERE ps.employee_id = ?
             ORDER BY pp.period_year DESC, pp.period_month DESC
             LIMIT {$perPage} OFFSET {$offset}",
            [$empId]
        );
        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function approvePeriod(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','finance_officer']);
        $periodId = (int)$request->param('id');
        $userId   = $this->currentUser($request)['sub'];
        $companyId= $this->currentUser($request)['company'];

        $this->db->update('payroll_periods', [
            'status'      => 'approved',
            'approved_by' => $userId,
            'approved_at' => date('Y-m-d H:i:s'),
        ], ['id' => $periodId]);

        // Notify employees
        $payslips = $this->db->fetchAll("SELECT employee_id FROM payslips WHERE payroll_period_id = ?", [$periodId]);
        $notif = new \App\Services\NotificationService();
        foreach ($payslips as $ps) {
            $notif->notifyUser($ps['employee_id'], 'payroll_approved', 'Payslip Ready',
                "Your payslip for " . date('F Y') . " is now available.");
        }

        AuditLogger::log('approve_payroll', 'payroll', 'payroll_period', $periodId);
        $this->success($response, null, 'Payroll approved');
    }

    public function summaryStats(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','payroll_officer','finance_officer']);
        $companyId = $this->currentUser($request)['company'];
        $year      = (int)$request->query('year', date('Y'));

        $stats = $this->db->fetchAll(
            "SELECT pp.period_month, pp.period_year, pp.status,
                    COUNT(ps.id) AS headcount,
                    SUM(ps.gross_pay) AS total_gross,
                    SUM(ps.paye) AS total_paye,
                    SUM(ps.nssf_employee + ps.nssf_employer) AS total_nssf,
                    SUM(ps.sha_employee + ps.sha_employer) AS total_sha,
                    SUM(ps.housing_levy_employee + ps.housing_levy_employer) AS total_housing_levy,
                    SUM(ps.net_pay) AS total_net
             FROM payroll_periods pp
             LEFT JOIN payslips ps ON ps.payroll_period_id = pp.id
             WHERE pp.company_id = ? AND pp.period_year = ?
             GROUP BY pp.id ORDER BY pp.period_month ASC",
            [$companyId, $year]
        );
        $this->success($response, $stats);
    }
}
