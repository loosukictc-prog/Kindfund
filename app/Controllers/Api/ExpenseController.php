<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;

class ExpenseController extends BaseController {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function index(Request $request, Response $response): never {
        $this->requireAuth($request, $response);
        $companyId = $this->currentUser($request)['company'];
        $role      = $this->currentUser($request)['role'];
        $userId    = $this->currentUser($request)['sub'];
        [$page, $perPage, $offset] = $this->paginationParams($request);

        // Regular users only see their own requests
        $where = "WHERE er.company_id = ?";
        $params = [$companyId];
        if (!in_array($role, ['super_admin','hr_admin','finance_officer'])) {
            $where .= " AND er.employee_id = (SELECT employee_id FROM users WHERE id = ?)";
            $params[] = $userId;
        }

        $total = $this->db->fetchColumn("SELECT COUNT(*) FROM expense_requests er {$where}", $params);
        $items = $this->db->fetchAll(
            "SELECT er.*, ec.name AS category_name, e.first_name, e.last_name
             FROM expense_requests er
             LEFT JOIN expense_categories ec ON ec.id = er.category_id
             JOIN employees e ON e.id = er.employee_id
             {$where}
             ORDER BY er.expense_date DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function store(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $empId = $this->db->fetchColumn("SELECT employee_id FROM users WHERE id = ?", [$user['sub']]);
        if (!$empId) $this->error($response, 'No employee record linked', 404);

        $errors = $request->validate(['title' => 'required', 'amount' => 'required|numeric', 'expense_date' => 'required']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data = $request->all();
        $id = $this->db->insert('expense_requests', [
            'company_id'   => $user['company'],
            'employee_id'  => $empId,
            'category_id'  => $data['category_id'] ?? null,
            'title'        => $data['title'],
            'description'  => $data['description'] ?? null,
            'amount'       => $data['amount'],
            'expense_date' => $data['expense_date'],
            'status'       => 'submitted',
        ]);

        AuditLogger::log('create_expense', 'finance', 'expense_request', $id);
        $this->success($response, ['id' => $id], 'Expense request submitted', 201);
    }

    public function approve(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','finance_officer']);
        $id = (int)$request->param('id');
        $this->db->update('expense_requests', [
            'status'      => 'approved',
            'approved_by' => $this->currentUser($request)['sub'],
            'approved_at' => date('Y-m-d H:i:s')
        ], ['id' => $id]);
        
        AuditLogger::log('approve_expense', 'finance', 'expense_request', $id);
        $this->success($response, null, 'Expense approved');
    }

    public function categories(Request $request, Response $response): never {
        $this->requireAuth($request, $response);
        $companyId = $this->currentUser($request)['company'];
        $cats = $this->db->fetchAll("SELECT id, name FROM expense_categories WHERE company_id = ? AND is_active = 1", [$companyId]);
        $this->success($response, $cats);
    }
}
