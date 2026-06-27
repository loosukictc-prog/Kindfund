<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class DesignationController extends BaseController {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function index(Request $request, Response $response): never {
        $this->requireAuth($request, $response);
        $companyId = $this->currentUser($request)['company'] ?? 1;
        $items = $this->db->fetchAll("SELECT id, title, department_id, is_active FROM designations WHERE company_id = ? ORDER BY title ASC", [$companyId]);
        $this->success($response, $items);
    }

    public function store(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','director']);
        $errors = $request->validate(['title' => 'required|max:150']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $companyId = $this->currentUser($request)['company'] ?? 1;
        $title = trim($request->input('title'));
        $id = $this->db->insert('designations', [
            'company_id' => $companyId,
            'department_id' => $request->input('department_id') ?: null,
            'title' => $title,
        ]);
        $this->success($response, ['id' => $id, 'title' => $title], 'Designation created', 201);
    }
}
