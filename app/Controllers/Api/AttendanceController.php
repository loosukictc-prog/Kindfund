<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;

class AttendanceController extends BaseController {
    private Database $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function clockIn(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $emp  = $this->db->fetchOne(
            "SELECT id FROM employees WHERE id = (SELECT employee_id FROM users WHERE id = ?)", [$user['sub']]
        );
        if (!$emp) $this->error($response, 'Employee record not found', 404);

        $today = date('Y-m-d');
        $exists = $this->db->fetchOne(
            "SELECT * FROM attendance_records WHERE employee_id = ? AND attendance_date = ?",
            [$emp['id'], $today]
        );
        if ($exists && $exists['clock_in']) $this->error($response, 'Already clocked in today', 400);

        $data = $request->all();
        if ($exists) {
            $this->db->update('attendance_records', [
                'clock_in'     => date('Y-m-d H:i:s'),
                'clock_in_lat' => $data['latitude']  ?? null,
                'clock_in_lng' => $data['longitude'] ?? null,
                'source'       => $data['source']    ?? 'web',
            ], ['id' => $exists['id']]);
            $id = $exists['id'];
        } else {
            $id = $this->db->insert('attendance_records', [
                'employee_id'      => $emp['id'],
                'attendance_date'  => $today,
                'clock_in'         => date('Y-m-d H:i:s'),
                'clock_in_lat'     => $data['latitude']  ?? null,
                'clock_in_lng'     => $data['longitude'] ?? null,
                'status'           => 'present',
                'source'           => $data['source']    ?? 'web',
            ]);
        }
        AuditLogger::log('clock_in', 'attendance', 'attendance_record', $id);
        $this->success($response, ['clock_in' => date('Y-m-d H:i:s'), 'id' => $id], 'Clocked in successfully');
    }

    public function clockOut(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $emp  = $this->db->fetchOne(
            "SELECT id FROM employees WHERE id = (SELECT employee_id FROM users WHERE id = ?)", [$user['sub']]
        );
        if (!$emp) $this->error($response, 'Employee record not found', 404);

        $today  = date('Y-m-d');
        $record = $this->db->fetchOne(
            "SELECT * FROM attendance_records WHERE employee_id = ? AND attendance_date = ?",
            [$emp['id'], $today]
        );
        if (!$record || !$record['clock_in']) $this->error($response, 'Not clocked in today', 400);
        if ($record['clock_out']) $this->error($response, 'Already clocked out today', 400);

        $data = $request->all();
        $this->db->update('attendance_records', [
            'clock_out'     => date('Y-m-d H:i:s'),
            'clock_out_lat' => $data['latitude']  ?? null,
            'clock_out_lng' => $data['longitude'] ?? null,
        ], ['id' => $record['id']]);

        // Calculate overtime (>= 9hrs worked)
        $clockIn    = new \DateTime($record['clock_in']);
        $clockOut   = new \DateTime();
        $hoursWorked = $clockIn->diff($clockOut)->h + ($clockIn->diff($clockOut)->i / 60);
        if ($hoursWorked > 9) {
            $this->db->update('attendance_records', ['overtime_hours' => round($hoursWorked - 9, 2)], ['id' => $record['id']]);
        }

        AuditLogger::log('clock_out', 'attendance', 'attendance_record', $record['id']);
        $this->success($response, ['clock_out' => date('Y-m-d H:i:s'), 'hours_worked' => round($hoursWorked, 2)], 'Clocked out successfully');
    }

    public function today(Request $request, Response $response): never {
        $user = $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','dept_manager','home_manager']);
        $companyId = $user['company'];
        $date      = $request->query('date', date('Y-m-d'));

        $branchFilter = '';
        $branchParams = [];
        if ($user['role'] === 'home_manager') {
            $branchId = $this->db->fetchColumn("SELECT branch_id FROM homes WHERE manager_id = ?", [$user['sub']]);
            $branchFilter = ' AND e.branch_id = ?';
            $branchParams[] = (int)($branchId ?: -1);
        }

        $recordsParams = array_merge([$companyId, $date], $branchParams);
        $records = $this->db->fetchAll(
            "SELECT ar.*, CONCAT(e.first_name,' ',e.last_name) AS employee_name,
                    e.employee_number, d.name AS department_name
             FROM attendance_records ar
             JOIN employees e ON e.id = ar.employee_id
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.company_id = ? AND ar.attendance_date = ?{$branchFilter}
             ORDER BY ar.clock_in ASC",
            $recordsParams
        );

        $summaryParams = array_merge([$companyId, $date], $branchParams);
        $summary = $this->db->fetchOne(
            "SELECT COUNT(*) AS total,
                     SUM(ar.status='present') AS present,
                     SUM(ar.status='absent') AS absent,
                     SUM(ar.status='late') AS late,
                     SUM(ar.status='on_leave') AS on_leave
              FROM attendance_records ar
              JOIN employees e ON e.id = ar.employee_id
              WHERE e.company_id = ? AND ar.attendance_date = ?{$branchFilter}",
            $summaryParams
        );
        $this->success($response, ['date' => $date, 'summary' => $summary, 'records' => $records]);
    }

    public function myHistory(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $emp  = $this->db->fetchOne(
            "SELECT id FROM employees WHERE id = (SELECT employee_id FROM users WHERE id = ?)", [$user['sub']]
        );
        if (!$emp) $this->error($response, 'Employee record not found', 404);

        [$page, $perPage, $offset] = $this->paginationParams($request);
        $month = $request->query('month', date('Y-m'));

        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM attendance_records WHERE employee_id = ? AND DATE_FORMAT(attendance_date,'%Y-%m') = ?",
            [$emp['id'], $month]
        );
        $records = $this->db->fetchAll(
            "SELECT * FROM attendance_records WHERE employee_id = ?
             AND DATE_FORMAT(attendance_date,'%Y-%m') = ?
             ORDER BY attendance_date DESC LIMIT {$perPage} OFFSET {$offset}",
            [$emp['id'], $month]
        );
        $this->paginate($response, $records, (int)$total, $page, $perPage);
    }

    public function monthlySummary(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','payroll_officer']);
        $companyId = $this->currentUser($request)['company'];
        $month     = $request->query('month', date('Y-m'));

        $data = $this->db->fetchAll(
            "SELECT CONCAT(e.first_name,' ',e.last_name) AS employee_name, e.employee_number,
                    d.name AS department,
                    COUNT(ar.id) AS days_recorded,
                    SUM(ar.status='present') AS days_present,
                    SUM(ar.status='absent') AS days_absent,
                    SUM(ar.status='late') AS days_late,
                    SUM(ar.status='on_leave') AS days_on_leave,
                    SUM(ar.hours_worked) AS total_hours,
                    SUM(ar.overtime_hours) AS total_overtime
             FROM employees e
             LEFT JOIN attendance_records ar ON ar.employee_id = e.id
                 AND DATE_FORMAT(ar.attendance_date,'%Y-%m') = ?
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.company_id = ? AND e.employment_status = 'active'
             GROUP BY e.id ORDER BY e.first_name",
            [$month, $companyId]
        );
        $this->success($response, ['month' => $month, 'employees' => $data]);
    }
}
