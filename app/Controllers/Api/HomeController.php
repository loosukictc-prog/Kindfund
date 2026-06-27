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
            "SELECT h.id, h.name, h.code, h.city, h.county, h.phone, h.capacity,
                    h.monthly_budget, h.is_active,
                    u.id AS manager_id, u.name AS manager_name, u.email AS manager_email,
                    (SELECT COUNT(*) FROM children c WHERE c.home_id = h.id AND c.status = 'active') AS children_count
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
            'company_id'     => $companyId,
            'branch_id'      => $request->input('branch_id')      ? (int)$request->input('branch_id')      : null,
            'name'           => trim($request->input('name')),
            'code'           => $code,
            'address'        => $request->input('address')         ?: null,
            'city'           => $request->input('city')            ?: null,
            'county'         => $request->input('county')          ?: null,
            'phone'          => $request->input('phone')           ?: null,
            'email'          => $request->input('email')           ?: null,
            'capacity'       => ($request->input('capacity') !== null && $request->input('capacity') !== '')
                                    ? (int)$request->input('capacity') : null,
            'monthly_budget' => ($request->input('monthly_budget') !== null && $request->input('monthly_budget') !== '')
                                    ? (float)$request->input('monthly_budget') : null,
            'is_active'      => 1,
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

    // Return full details for a single home
    public function show(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director', 'home_manager']);
        $id = (int)$request->param('id');
        $companyId = $this->currentUser($request)['company'];

        $home = $this->db->fetchOne(
            "SELECT h.*, u.id AS manager_id, u.name AS manager_name, u.email AS manager_email
             FROM homes h
             LEFT JOIN users u ON u.id = h.manager_id
             WHERE h.id = ? AND h.company_id = ?",
            [$id, $companyId]
        );

        if (!$home) $this->error($response, 'Home not found', 404);

        // children count
        try {
            $childrenCount = (int)$this->db->fetchColumn('SELECT COUNT(*) FROM children WHERE home_id = ?', [$id]);
        } catch (\Throwable $e) { $childrenCount = 0; }

        // staff count — employees linked to the home's branch
        try {
            $staffCount = (int)$this->db->fetchColumn(
                'SELECT COUNT(*) FROM employees WHERE branch_id = ? AND employment_status = ?',
                [$home['branch_id'] ?? 0, 'active']
            );
        } catch (\Throwable $e) { $staffCount = 0; }

        $home['children_count'] = $childrenCount;
        $home['staff_count'] = $staffCount;

        $this->success($response, $home);
    }

    // Lightweight endpoints for home-related data — best-effort, return empty array on error
    public function financials(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director', 'home_manager', 'finance_officer']);
        $id = (int)$request->param('id');
        try {
            $items = $this->db->fetchAll('SELECT * FROM home_financials WHERE home_id = ? ORDER BY entry_date DESC LIMIT 200', [$id]);
        } catch (\Throwable $e) { $items = []; }
        $this->success($response, $items);
    }

    public function assets(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director', 'home_manager']);
        $id = (int)$request->param('id');
        try { $items = $this->db->fetchAll('SELECT * FROM home_assets WHERE home_id = ? LIMIT 200', [$id]); } catch (\Throwable $e) { $items = []; }
        $this->success($response, $items);
    }

    public function vehicles(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director', 'home_manager']);
        $id = (int)$request->param('id');
        try { $items = $this->db->fetchAll('SELECT * FROM home_vehicles WHERE home_id = ? LIMIT 200', [$id]); } catch (\Throwable $e) { $items = []; }
        $this->success($response, $items);
    }

    public function foodProgram(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director', 'home_manager']);
        $id = (int)$request->param('id');
        try { $items = $this->db->fetchAll('SELECT * FROM home_food_programs WHERE home_id = ? LIMIT 200', [$id]); } catch (\Throwable $e) { $items = []; }
        $this->success($response, $items);
    }

    // Authorization helper: allow super_admin/director or home_manager who manages this home
    private function authorizeHomeEdit(Request $request, Response $response, int $homeId): array {
        $user = $this->requireAuth($request, $response);
        $role = $user['role'] ?? '';

        // Super admins and directors may edit any home in their company
        if (in_array($role, ['super_admin', 'director'])) return $user;

        // Fetch home and validate company ownership
        $home = $this->db->fetchOne('SELECT manager_id, company_id FROM homes WHERE id = ?', [$homeId]);
        if (!$home) $this->error($response, 'Home not found', 404);

        $companyId = $user['company'] ?? null;
        if ($companyId && (int)$home['company_id'] !== (int)$companyId) {
            $this->error($response, 'Forbidden: home does not belong to your company', 403);
        }

        if ($role === 'home_manager') {
            if ((int)$home['manager_id'] === (int)($user['sub'] ?? 0)) return $user;
        }

        $this->error($response, 'Forbidden: insufficient permissions for this home', 403);
    }

    // Financials CRUD
    public function createFinancial(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $user = $this->authorizeHomeEdit($request, $response, $homeId);

        $errors = $request->validate([
            'amount' => 'required|numeric',
            'entry_date' => 'date',
            'currency' => 'max:8',
            'type' => 'max:50',
        ]);

        // Additional stricter checks
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $extra = [];
        $amount = $request->input('amount');
        if (!is_numeric($amount) || (float)$amount <= 0) $extra['amount'] = 'Amount must be a number greater than zero';

        $currency = $request->input('currency');
        if ($currency && !preg_match('/^[A-Za-z]{3,8}$/', $currency)) $extra['currency'] = 'Currency must be 3-8 alphabetic characters (e.g. USD)';

        $type = $request->input('type');
        $allowedTypes = ['income', 'expenditure', 'adjustment'];
        if ($type && !in_array(strtolower($type), $allowedTypes)) $extra['type'] = 'Invalid type. Allowed: ' . implode(', ', $allowedTypes);

        $entryDate = $request->input('entry_date');
        if ($entryDate) {
            $d = date_create_from_format('Y-m-d', $entryDate);
            if (!$d || $d->format('Y-m-d') !== $entryDate) $extra['entry_date'] = 'entry_date must be in YYYY-MM-DD format';
        }

        if ($extra) $this->error($response, 'Validation failed', 422, $extra);

        $data = [
            'home_id' => $homeId,
            'amount'  => (float)$amount,
            'currency'=> $currency ? strtoupper($currency) : 'USD',
            'entry_date' => $entryDate ?? null,
            'type'    => $type ? strtolower($type) : null,
            'notes'   => $request->input('notes') ?? null,
            'created_by' => $user['sub'] ?? null,
        ];

        $id = $this->db->insert('home_financials', $data);
        AuditLogger::log('create', 'home_financials', 'financial', $id, null, $data, 'Home financial record created');
        $this->success($response, ['id' => $id], 'Created', 201);
    }

    public function updateFinancial(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $fid = (int)$request->param('fid');
        $user = $this->authorizeHomeEdit($request, $response, $homeId);

        $errors = $request->validate(['amount' => 'numeric', 'entry_date' => 'date', 'currency' => 'max:8', 'type' => 'max:50']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $row = $this->db->fetchOne('SELECT id FROM home_financials WHERE id = ? AND home_id = ?', [$fid, $homeId]);
        if (!$row) $this->error($response, 'Not found', 404);

        $extra = [];
        $data = [];
        if ($request->has('amount')) {
            $amt = $request->input('amount');
            if (!is_numeric($amt) || (float)$amt <= 0) $extra['amount'] = 'Amount must be a number greater than zero';
            else $data['amount'] = (float)$amt;
        }
        if ($request->has('currency')) {
            $cur = $request->input('currency');
            if ($cur && !preg_match('/^[A-Za-z]{3,8}$/', $cur)) $extra['currency'] = 'Currency must be 3-8 alphabetic characters';
            else $data['currency'] = strtoupper($cur);
        }
        if ($request->has('entry_date')) {
            $ed = $request->input('entry_date');
            $d = date_create_from_format('Y-m-d', $ed);
            if (!$d || $d->format('Y-m-d') !== $ed) $extra['entry_date'] = 'entry_date must be in YYYY-MM-DD format';
            else $data['entry_date'] = $ed;
        }
        if ($request->has('type')) {
            $t = $request->input('type');
            $allowedTypes = ['income', 'expenditure', 'adjustment'];
            if ($t && !in_array(strtolower($t), $allowedTypes)) $extra['type'] = 'Invalid type. Allowed: ' . implode(', ', $allowedTypes);
            else $data['type'] = strtolower($t);
        }
        if ($request->has('notes')) $data['notes'] = $request->input('notes');

        if ($extra) $this->error($response, 'Validation failed', 422, $extra);

        if (empty($data)) $this->error($response, 'No fields to update', 400);

        $this->db->update('home_financials', $data, ['id' => $fid]);
        AuditLogger::log('update', 'home_financials', 'financial', $fid, null, $data, 'Home financial record updated');
        $this->success($response, null, 'Updated');
    }

    public function deleteFinancial(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $fid = (int)$request->param('fid');
        $this->authorizeHomeEdit($request, $response, $homeId);

        $row = $this->db->fetchOne('SELECT id FROM home_financials WHERE id = ? AND home_id = ?', [$fid, $homeId]);
        if (!$row) $this->error($response, 'Not found', 404);

        $this->db->delete('home_financials', ['id' => $fid]);
        AuditLogger::log('delete', 'home_financials', 'financial', $fid, null, null, 'Home financial record deleted');
        $this->success($response, null, 'Deleted');
    }

    // Assets CRUD
    public function createAsset(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $user = $this->authorizeHomeEdit($request, $response, $homeId);
        $errors = $request->validate(['name' => 'required|max:191', 'value' => 'numeric']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data = [
            'home_id' => $homeId,
            'name' => $this->sanitize($request->input('name')),
            'value' => $request->input('value') ? (float)$request->input('value') : 0.00,
            'purchased_at' => $request->input('purchased_at') ?? null,
            'notes' => $request->input('notes') ?? null,
            'created_by' => $user['sub'] ?? null,
        ];

        $id = $this->db->insert('home_assets', $data);
        AuditLogger::log('create', 'home_assets', 'asset', $id, null, $data, 'Home asset created');
        $this->success($response, ['id' => $id], 'Created', 201);
    }

    public function updateAsset(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $aid = (int)$request->param('aid');
        $this->authorizeHomeEdit($request, $response, $homeId);

        $row = $this->db->fetchOne('SELECT id FROM home_assets WHERE id = ? AND home_id = ?', [$aid, $homeId]);
        if (!$row) $this->error($response, 'Not found', 404);

        $data = [];
        if ($request->has('name')) $data['name'] = $this->sanitize($request->input('name'));
        if ($request->has('value')) $data['value'] = (float)$request->input('value');
        if ($request->has('purchased_at')) $data['purchased_at'] = $request->input('purchased_at');
        if ($request->has('notes')) $data['notes'] = $request->input('notes');

        if (empty($data)) $this->error($response, 'No fields to update', 400);

        $this->db->update('home_assets', $data, ['id' => $aid]);
        AuditLogger::log('update', 'home_assets', 'asset', $aid, null, $data, 'Home asset updated');
        $this->success($response, null, 'Updated');
    }

    public function deleteAsset(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $aid = (int)$request->param('aid');
        $this->authorizeHomeEdit($request, $response, $homeId);

        $row = $this->db->fetchOne('SELECT id FROM home_assets WHERE id = ? AND home_id = ?', [$aid, $homeId]);
        if (!$row) $this->error($response, 'Not found', 404);

        $this->db->delete('home_assets', ['id' => $aid]);
        AuditLogger::log('delete', 'home_assets', 'asset', $aid, null, null, 'Home asset deleted');
        $this->success($response, null, 'Deleted');
    }

    // Vehicles CRUD
    public function createVehicle(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $user = $this->authorizeHomeEdit($request, $response, $homeId);
        $errors = $request->validate(['registration' => 'required|max:80']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data = [
            'home_id' => $homeId,
            'make' => $request->input('make') ?? null,
            'model' => $request->input('model') ?? null,
            'registration' => $this->sanitize($request->input('registration')),
            'value' => $request->input('value') ? (float)$request->input('value') : 0.00,
            'purchased_at' => $request->input('purchased_at') ?? null,
            'notes' => $request->input('notes') ?? null,
            'created_by' => $user['sub'] ?? null,
        ];

        $id = $this->db->insert('home_vehicles', $data);
        AuditLogger::log('create', 'home_vehicles', 'vehicle', $id, null, $data, 'Home vehicle created');
        $this->success($response, ['id' => $id], 'Created', 201);
    }

    public function updateVehicle(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $vid = (int)$request->param('vid');
        $this->authorizeHomeEdit($request, $response, $homeId);

        $row = $this->db->fetchOne('SELECT id FROM home_vehicles WHERE id = ? AND home_id = ?', [$vid, $homeId]);
        if (!$row) $this->error($response, 'Not found', 404);

        $data = [];
        if ($request->has('make')) $data['make'] = $request->input('make');
        if ($request->has('model')) $data['model'] = $request->input('model');
        if ($request->has('registration')) $data['registration'] = $this->sanitize($request->input('registration'));
        if ($request->has('value')) $data['value'] = (float)$request->input('value');
        if ($request->has('purchased_at')) $data['purchased_at'] = $request->input('purchased_at');
        if ($request->has('notes')) $data['notes'] = $request->input('notes');

        if (empty($data)) $this->error($response, 'No fields to update', 400);

        $this->db->update('home_vehicles', $data, ['id' => $vid]);
        AuditLogger::log('update', 'home_vehicles', 'vehicle', $vid, null, $data, 'Home vehicle updated');
        $this->success($response, null, 'Updated');
    }

    public function deleteVehicle(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $vid = (int)$request->param('vid');
        $this->authorizeHomeEdit($request, $response, $homeId);

        $row = $this->db->fetchOne('SELECT id FROM home_vehicles WHERE id = ? AND home_id = ?', [$vid, $homeId]);
        if (!$row) $this->error($response, 'Not found', 404);

        $this->db->delete('home_vehicles', ['id' => $vid]);
        AuditLogger::log('delete', 'home_vehicles', 'vehicle', $vid, null, null, 'Home vehicle deleted');
        $this->success($response, null, 'Deleted');
    }

    // Food programs CRUD
    public function createFoodProgram(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $user = $this->authorizeHomeEdit($request, $response, $homeId);
        $errors = $request->validate(['name' => 'required|max:191']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data = [
            'home_id' => $homeId,
            'name' => $this->sanitize($request->input('name')),
            'description' => $request->input('description') ?? null,
            'start_date' => $request->input('start_date') ?? null,
            'end_date' => $request->input('end_date') ?? null,
            'status' => $request->input('status') ?? 'active',
            'created_by' => $user['sub'] ?? null,
        ];

        $id = $this->db->insert('home_food_programs', $data);
        AuditLogger::log('create', 'home_food_programs', 'food_program', $id, null, $data, 'Home food program created');
        $this->success($response, ['id' => $id], 'Created', 201);
    }

    public function updateFoodProgram(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $fid = (int)$request->param('fid');
        $this->authorizeHomeEdit($request, $response, $homeId);

        $row = $this->db->fetchOne('SELECT id FROM home_food_programs WHERE id = ? AND home_id = ?', [$fid, $homeId]);
        if (!$row) $this->error($response, 'Not found', 404);

        $data = [];
        if ($request->has('name')) $data['name'] = $this->sanitize($request->input('name'));
        if ($request->has('description')) $data['description'] = $request->input('description');
        if ($request->has('start_date')) $data['start_date'] = $request->input('start_date');
        if ($request->has('end_date')) $data['end_date'] = $request->input('end_date');
        if ($request->has('status')) $data['status'] = $request->input('status');

        if (empty($data)) $this->error($response, 'No fields to update', 400);

        $this->db->update('home_food_programs', $data, ['id' => $fid]);
        AuditLogger::log('update', 'home_food_programs', 'food_program', $fid, null, $data, 'Home food program updated');
        $this->success($response, null, 'Updated');
    }

    public function deleteFoodProgram(Request $request, Response $response): never {
        $homeId = (int)$request->param('id');
        $fid = (int)$request->param('fid');
        $this->authorizeHomeEdit($request, $response, $homeId);

        $row = $this->db->fetchOne('SELECT id FROM home_food_programs WHERE id = ? AND home_id = ?', [$fid, $homeId]);
        if (!$row) $this->error($response, 'Not found', 404);

        $this->db->delete('home_food_programs', ['id' => $fid]);
        AuditLogger::log('delete', 'home_food_programs', 'food_program', $fid, null, null, 'Home food program deleted');
        $this->success($response, null, 'Deleted');
    }
}
