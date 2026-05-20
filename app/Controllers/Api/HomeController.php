<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;

class HomeController extends BaseController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        [$page, $perPage, $offset] = $this->paginationParams($request);

        $companyId = $this->currentUser($request)['company'];
        $search    = '%' . $request->query('search', '') . '%';

        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM homes WHERE company_id = ? AND (name LIKE ? OR city LIKE ?)",
            [$companyId, $search, $search]
        );

        $items = $this->db->fetchAll(
            "SELECT h.id, h.name, h.code, h.city, h.county, h.phone, h.capacity, h.is_active,
                    u.id AS manager_id, u.name AS manager_name, u.email AS manager_email
             FROM homes h
             LEFT JOIN users u ON u.id = h.manager_id
             WHERE h.company_id = ? AND (h.name LIKE ? OR h.city LIKE ?)
             ORDER BY h.name ASC
             LIMIT {$perPage} OFFSET {$offset}",
            [$companyId, $search, $search]
        );

        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function store(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        $errors = $request->validate([
            'name'      => 'required|max:150',
            'branch_id' => 'numeric',
            'capacity'  => 'numeric',
        ]);
        if ($errors) {
            $this->error($response, 'Validation failed', 422, $errors);
        }

        $companyId = $this->currentUser($request)['company'];
        $count = $this->db->fetchColumn('SELECT COUNT(*) FROM homes WHERE company_id = ?', [$companyId]);
        $code = 'HOME-' . str_pad((int)$count + 1, 4, '0', STR_PAD_LEFT);

        $homeId = $this->db->insert('homes', [
            'company_id' => $companyId,
            'branch_id'  => $request->input('branch_id') ? (int)$request->input('branch_id') : null,
            'name'       => trim($request->input('name')),
            'code'       => $code,
            'address'    => $request->input('address') ?? null,
            'city'       => $request->input('city') ?? null,
            'county'     => $request->input('county') ?? null,
            'phone'      => $request->input('phone') ?? null,
            'email'      => $request->input('email') ?? null,
            'capacity'   => $request->input('capacity') ? (int)$request->input('capacity') : null,
            'is_active'  => 1,
        ]);

        AuditLogger::log('create', 'homes', 'home', $homeId, null, ['name' => $request->input('name'), 'code' => $code], 'Home created');
        $this->success($response, ['id' => $homeId, 'code' => $code], 'Home created successfully', 201);
    }

    public function assignManager(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);

        $homeId = (int)$request->param('id');
        $managerId = $request->input('manager_id');

        if (!$managerId || !is_numeric($managerId)) {
            $this->error($response, 'manager_id is required and must be numeric', 422);
        }

        $companyId = $this->currentUser($request)['company'];
        $home = $this->db->fetchOne('SELECT id FROM homes WHERE id = ? AND company_id = ?', [$homeId, $companyId]);
        if (!$home) {
            $this->error($response, 'Home not found', 404);
        }

        $manager = $this->db->fetchOne(
            "SELECT u.id FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.company_id = ? AND u.is_active = 1 AND r.slug = 'home_manager'",
            [(int)$managerId, $companyId]
        );
        if (!$manager) {
            $this->error($response, 'Home Manager not found or not active', 404);
        }

        $this->db->update('homes', ['manager_id' => $manager['id']], ['id' => $homeId]);
        AuditLogger::log('assign_manager', 'homes', 'home', $homeId, null, ['manager_id' => $manager['id']], 'Home manager assigned');
        $this->success($response, ['home_id' => $homeId, 'manager_id' => $manager['id']], 'Home manager assigned successfully');
    }
}
