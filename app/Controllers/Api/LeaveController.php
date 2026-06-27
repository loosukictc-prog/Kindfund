<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Services\NotificationService;
use App\Helpers\AuditLogger;

class LeaveController extends BaseController {
    private Database $db;
    private NotificationService $notif;

    public function __construct() {
        $this->db    = Database::getInstance();
        $this->notif = new NotificationService();
    }

    public function myRequests(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $empId = $this->db->fetchColumn("SELECT employee_id FROM users WHERE id = ?", [$user['sub']]);
        if (!$empId) $this->error($response, 'Employee record not found', 404);

        $requests = $this->db->fetchAll(
            "SELECT lr.*, lt.name AS leave_type_name, lt.color, lt.is_paid,
                    u.name AS approved_by_name
             FROM leave_requests lr
             JOIN leave_types lt ON lt.id = lr.leave_type_id
             LEFT JOIN users u ON u.id = lr.approved_by
             WHERE lr.employee_id = ?
             ORDER BY lr.created_at DESC",
            [$empId]
        );
        $this->success($response, $requests);
    }

    public function allRequests(Request $request, Response $response): never {
        $user = $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','dept_manager','home_manager']);
        $companyId = $user['company'];
        [$page, $perPage, $offset] = $this->paginationParams($request);

        $status = $request->query('status', 'pending');

        $branchFilter = '';
        $branchParams = [];
        if ($user['role'] === 'home_manager') {
            $branchId = $this->db->fetchColumn("SELECT branch_id FROM homes WHERE manager_id = ?", [$user['sub']]);
            $branchFilter = ' AND e.branch_id = ?';
            $branchParams[] = (int)($branchId ?: -1);
        }

        $totalParams = array_merge([$companyId, $status], $branchParams);
        $total  = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM leave_requests lr
             JOIN employees e ON e.id = lr.employee_id
             WHERE e.company_id = ? AND lr.status = ?{$branchFilter}",
            $totalParams
        );

        $itemsParams = array_merge([$companyId, $status], $branchParams);
        $items = $this->db->fetchAll(
            "SELECT lr.*, lt.name AS leave_type_name, lt.color, lt.is_paid,
                     CONCAT(e.first_name,' ',e.last_name) AS employee_name, e.employee_number,
                     d.name AS department_name
              FROM leave_requests lr
              JOIN leave_types lt ON lt.id = lr.leave_type_id
              JOIN employees e ON e.id = lr.employee_id
              LEFT JOIN departments d ON d.id = e.department_id
              WHERE e.company_id = ? AND lr.status = ?{$branchFilter}
              ORDER BY lr.created_at DESC
              LIMIT {$perPage} OFFSET {$offset}",
            $itemsParams
        );
        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function apply(Request $request, Response $response): never {
        $user   = $this->requireAuth($request, $response);
        $errors = $request->validate([
            'leave_type_id' => 'required|numeric',
            'start_date'    => 'required',
            'end_date'      => 'required',
        ]);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data = $request->all();
        $empId = $this->db->fetchColumn("SELECT employee_id FROM users WHERE id = ?", [$user['sub']]);
        if (!$empId) $this->error($response, 'Employee record not found', 404);

        $startDate = new \DateTime($data['start_date']);
        $endDate   = new \DateTime($data['end_date']);
        if ($endDate < $startDate) $this->error($response, 'End date cannot be before start date', 400);

        $days = $startDate->diff($endDate)->days + 1;

        // Check balance
        $balance = $this->db->fetchOne(
            "SELECT * FROM leave_balances WHERE employee_id = ? AND leave_type_id = ? AND year = ?",
            [$empId, $data['leave_type_id'], date('Y')]
        );
        if ($balance && ($balance['balance_days'] - $days) < 0) {
            $this->error($response, "Insufficient leave balance. Available: {$balance['balance_days']} days", 400);
        }

        // Check overlap
        $overlap = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM leave_requests
             WHERE employee_id = ? AND status IN ('pending','approved')
             AND start_date <= ? AND end_date >= ?",
            [$empId, $data['end_date'], $data['start_date']]
        );
        if ($overlap) $this->error($response, 'You have an overlapping leave request', 409);

        $id = $this->db->insert('leave_requests', [
            'employee_id'    => $empId,
            'leave_type_id'  => (int)$data['leave_type_id'],
            'start_date'     => $data['start_date'],
            'end_date'       => $data['end_date'],
            'days_requested' => $days,
            'half_day'       => (int)($data['half_day'] ?? 0),
            'reason'         => $data['reason'] ?? null,
            'status'         => 'pending',
        ]);

        // Update pending balance
        if ($balance) {
            $this->db->update('leave_balances', [
                'pending_days' => $balance['pending_days'] + $days
            ], ['id' => $balance['id']]);
        }

        // Notify HR
        $this->notif->notifyHR($user['company'], 'leave_request', 'New Leave Request',
            "{$user['name']} has requested {$days} days of leave from {$data['start_date']}.");

        AuditLogger::log('apply_leave', 'leave', 'leave_request', $id);
        $this->success($response, ['id' => $id], 'Leave request submitted', 201);
    }

    public function approve(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','dept_manager','home_manager']);
        $id      = (int)$request->param('id');
        $user    = $this->currentUser($request);
        $lr      = $this->db->fetchOne("SELECT * FROM leave_requests WHERE id = ?", [$id]);
        if (!$lr) $this->error($response, 'Leave request not found', 404);
        if ($lr['status'] !== 'pending') $this->error($response, 'Leave request is not pending', 400);

        $this->db->update('leave_requests', [
            'status'      => 'approved',
            'approved_by' => $user['sub'],
            'approved_at' => date('Y-m-d H:i:s'),
        ], ['id' => $id]);

        // Update leave balance
        $balance = $this->db->fetchOne(
            "SELECT * FROM leave_balances WHERE employee_id = ? AND leave_type_id = ? AND year = ?",
            [$lr['employee_id'], $lr['leave_type_id'], date('Y', strtotime($lr['start_date']))]
        );
        if ($balance) {
            $this->db->update('leave_balances', [
                'used_days'    => $balance['used_days'] + $lr['days_requested'],
                'pending_days' => max(0, $balance['pending_days'] - $lr['days_requested']),
            ], ['id' => $balance['id']]);
        }

        // Notify Employee
        $this->notif->notifyUser($lr['employee_id'], 'leave_approved', 'Leave Request Approved',
            "Your leave request for {$lr['days_requested']} days has been approved.");

        AuditLogger::log('approve_leave', 'leave', 'leave_request', $id);
        $this->success($response, null, 'Leave approved');
    }

    public function reject(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','dept_manager','home_manager']);
        $id   = (int)$request->param('id');
        $data = $request->all();
        $user = $this->currentUser($request);
        $lr   = $this->db->fetchOne("SELECT * FROM leave_requests WHERE id = ?", [$id]);
        if (!$lr || $lr['status'] !== 'pending') $this->error($response, 'Invalid request', 400);

        $this->db->update('leave_requests', [
            'status'           => 'rejected',
            'approved_by'      => $user['sub'],
            'approved_at'      => date('Y-m-d H:i:s'),
            'rejection_reason' => $data['reason'] ?? null,
        ], ['id' => $id]);

        // Restore pending balance
        $balance = $this->db->fetchOne(
            "SELECT * FROM leave_balances WHERE employee_id = ? AND leave_type_id = ? AND year = ?",
            [$lr['employee_id'], $lr['leave_type_id'], date('Y', strtotime($lr['start_date']))]
        );
        if ($balance) {
            $this->db->update('leave_balances', [
                'pending_days' => max(0, $balance['pending_days'] - $lr['days_requested']),
            ], ['id' => $balance['id']]);
        }

        // Notify Employee
        $this->notif->notifyUser($lr['employee_id'], 'leave_rejected', 'Leave Request Rejected',
            "Your leave request for {$lr['days_requested']} days has been rejected. Reason: " . ($data['reason'] ?? 'None provided'));

        AuditLogger::log('reject_leave', 'leave', 'leave_request', $id);
        $this->success($response, null, 'Leave rejected');
    }

    public function balances(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $empId = $request->query('employee_id');

        // Employees can only see their own; HR can see anyone
        if ($empId && !in_array($user['role'] ?? '', ['super_admin','hr_admin','hr_manager'])) {
            $empId = null;
        }

        if (!$empId) {
            $emp   = $this->db->fetchOne(
                "SELECT id FROM employees WHERE id = (SELECT employee_id FROM users WHERE id = ?)", [$user['sub']]
            );
            $empId = $emp['id'] ?? null;
        }

        if (!$empId) $this->error($response, 'Employee not found', 404);

        $year     = (int)$request->query('year', date('Y'));
        $balances = $this->db->fetchAll(
            "SELECT lb.*, lt.name AS leave_type_name, lt.color, lt.is_paid
             FROM leave_balances lb
             JOIN leave_types lt ON lt.id = lb.leave_type_id
             WHERE lb.employee_id = ? AND lb.year = ?",
            [(int)$empId, $year]
        );
        $this->success($response, $balances);
    }
}
