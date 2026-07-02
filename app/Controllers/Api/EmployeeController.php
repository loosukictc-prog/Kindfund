<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;

class EmployeeController extends BaseController {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function index(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        [$page, $perPage, $offset] = $this->paginationParams($request);

        $search    = '%' . $request->query('search', '') . '%';
        $branchId  = $request->query('branch_id');
        $deptId    = $request->query('department_id');
        $status    = $request->query('status', 'active');
        $companyId = $this->currentUser($request)['company'];

        if ($user['role'] === 'home_manager') {
            $managedBranchId = $this->db->fetchColumn("SELECT branch_id FROM homes WHERE manager_id = ?", [$user['sub']]);
            $branchId = $managedBranchId ?: -1;
        }

        $where = ["e.company_id = ?", "e.employment_status = ?"];
        $params = [$companyId, $status];

        if ($branchId) {
            $where[] = "e.branch_id = ?";
            $params[] = (int)$branchId;
        }
        if ($deptId) {
            $where[] = "e.department_id = ?";
            $params[] = (int)$deptId;
        }

        $whereStr = implode(' AND ', $where);
        $searchParams = array_merge($params, [$search, $search]);

        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM employees e WHERE {$whereStr}
             AND (e.first_name LIKE ? OR e.last_name LIKE ?)",
            $searchParams
        );

        $items = $this->db->fetchAll(
            "SELECT e.id, e.employee_number, e.first_name, e.middle_name, e.last_name,
                    e.gender, e.email, e.phone, e.employment_type, e.employment_status,
                    e.hire_date, e.avatar, e.work_location,
                    d.name AS department_name, b.name AS branch_name, des.title AS designation
             FROM employees e
             LEFT JOIN departments d  ON d.id = e.department_id
             LEFT JOIN branches b     ON b.id = e.branch_id
             LEFT JOIN designations des ON des.id = e.designation_id
             WHERE {$whereStr}
             AND (e.first_name LIKE ? OR e.last_name LIKE ?)
             ORDER BY e.first_name ASC
             LIMIT {$perPage} OFFSET {$offset}",
            $searchParams
        );

        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function show(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $id   = (int)$request->param('id');

        // Company isolation — ensure employee belongs to caller's company
        $emp = $this->db->fetchOne(
            "SELECT e.*, d.name AS department_name, b.name AS branch_name,
                    des.title AS designation, c.name AS company_name,
                    CONCAT(m.first_name,' ',m.last_name) AS manager_name
             FROM employees e
             LEFT JOIN departments d  ON d.id = e.department_id
             LEFT JOIN branches b     ON b.id = e.branch_id
             LEFT JOIN designations des ON des.id = e.designation_id
             LEFT JOIN companies c    ON c.id = e.company_id
             LEFT JOIN employees m    ON m.id = e.reporting_manager_id
             WHERE e.id = ? AND e.company_id = ?",
            [$id, $user['company']]
        );
        if (!$emp) $this->error($response, 'Employee not found', 404);

        $emp['bank_accounts'] = $this->db->fetchAll(
            "SELECT * FROM employee_bank_accounts WHERE employee_id = ?", [$id]
        );
        $emp['documents'] = $this->db->fetchAll(
            "SELECT id, document_type, title, expiry_date, created_at FROM employee_documents WHERE employee_id = ?", [$id]
        );
        $emp['emergency_contacts'] = $this->db->fetchAll(
            "SELECT * FROM employee_emergency_contacts WHERE employee_id = ?", [$id]
        );
        $emp['current_salary'] = $this->db->fetchOne(
            "SELECT * FROM salary_structures WHERE employee_id = ? AND is_active = 1 ORDER BY effective_date DESC LIMIT 1", [$id]
        );

        // Mask sensitive fields for non-HR roles
        $currentUser = $this->currentUser($request);
        if (!in_array($currentUser['role'] ?? '', ['super_admin','hr_admin','hr_manager','payroll_officer'])) {
            unset($emp['kra_pin'], $emp['nssf_number'], $emp['sha_number'], $emp['national_id'], $emp['current_salary']);
        }

        $this->success($response, $emp);
    }

    public function store(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','director']);
        $errors = $request->validate([
            'first_name'       => 'required|max:80',
            'last_name'        => 'required|max:80',
            'gender'           => 'required',
            'email'            => 'required|email',
            'hire_date'        => 'required',
            'employment_type'  => 'required',
        ]);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data = $request->all();
        $companyId = $this->currentUser($request)['company'] ?? 1;

        // Generate employee number
        $count = $this->db->fetchColumn("SELECT COUNT(*) FROM employees WHERE company_id = ?", [$companyId]);
        $empNumber = 'KF-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);

        $id = $this->db->insert('employees', [
            'company_id'       => $companyId,
            'branch_id'        => $data['branch_id'] ?? null,
            'department_id'    => $data['department_id'] ?? null,
            'designation_id'   => $data['designation_id'] ?? null,
            'employee_number'  => $empNumber,
            'first_name'       => trim($data['first_name']),
            'middle_name'      => $data['middle_name'] ?? null,
            'last_name'        => trim($data['last_name']),
            'gender'           => $data['gender'],
            'date_of_birth'    => $data['date_of_birth'] ?? null,
            'national_id'      => $data['national_id'] ?? null,
            'kra_pin'          => $data['kra_pin'] ?? null,
            'nssf_number'      => $data['nssf_number'] ?? null,
            'sha_number'       => $data['sha_number'] ?? null,
            'email'            => trim($data['email']),
            'phone'            => $data['phone'] ?? null,
            'employment_type'  => $data['employment_type'],
            'employment_status'=> 'active',
            'hire_date'        => $data['hire_date'],
            'work_location'    => $data['work_location'] ?? 'office',
            'marital_status'   => $data['marital_status'] ?? 'single',
            'nationality'      => $data['nationality'] ?? 'Kenyan',
            'reporting_manager_id' => $data['reporting_manager_id'] ?? null,
            'cost_center_id'       => $data['cost_center_id'] ?? null,
            'created_by'           => $this->currentUser($request)['sub'] ?? null,
        ]);

        AuditLogger::log('create', 'employees', 'employee', $id, null, $data, 'Employee created');
        $result = ['id' => $id, 'employee_number' => $empNumber];

        // Optionally create a linked user account when a password is provided
        $password = $request->input('password');
        if (!empty($password)) {
            // Ensure 'employee' role exists (create if missing)
            $role = $this->db->fetchOne('SELECT id FROM roles WHERE slug = ?', ['employee']);
            if (!$role) {
                $this->db->insert('roles', [
                    'name' => 'Employee',
                    'slug' => 'employee',
                    'description' => 'Standard employee user',
                    'is_system' => 0,
                ]);
                $role = $this->db->fetchOne('SELECT id FROM roles WHERE slug = ?', ['employee']);
            }

            $userData = [
                'company_id' => $companyId,
                'branch_id'  => $data['branch_id'] ?? null,
                'role_id'    => $role['id'],
                'name'       => trim($data['first_name'] . ' ' . ($data['last_name'] ?? '')),
                'email'      => trim($data['email']),
                'password'   => password_hash($password, PASSWORD_ARGON2ID),
                'is_active'  => 1,
                'employee_id'=> $id,
                'email_verified_at' => date('Y-m-d H:i:s'),
                'must_change_password' => $request->input('must_change_password') ? 1 : 0,
            ];

            try {
                $userId = $this->db->insert('users', $userData);
                AuditLogger::log('create', 'users', 'user', $userId, null, ['employee_id' => $id, 'email' => $userData['email']], 'User created for employee');
                $result['user_id'] = $userId;
            } catch (\Throwable $e) {
                // Log but don't fail employee creation
                AuditLogger::log('error', 'users', 'user', null, null, ['error' => $e->getMessage()], 'Failed to create user for employee');
                $result['user_create_error'] = $e->getMessage();
            }
        }

        $this->success($response, $result, 'Employee created successfully', 201);
    }

    public function update(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','hr_manager','director']);
        $id  = (int)$request->param('id');
        $old = $this->db->fetchOne("SELECT * FROM employees WHERE id = ?", [$id]);
        if (!$old) $this->error($response, 'Employee not found', 404);

        $data    = $request->all();
        $allowed = ['first_name','middle_name','last_name','gender','date_of_birth','phone','alt_phone',
                    'address','city','county','employment_type','employment_status','department_id',
                    'branch_id','designation_id','reporting_manager_id','work_location','marital_status',
                    'hire_date','confirmation_date','probation_end_date','national_id','kra_pin',
                    'nssf_number','sha_number','notes'];
        $update  = array_filter($data, fn($k) => in_array($k, $allowed), ARRAY_FILTER_USE_KEY);

        if (empty($update)) $this->error($response, 'No valid fields to update', 400);

        $this->db->update('employees', $update, ['id' => $id]);
        AuditLogger::log('update', 'employees', 'employee', $id, $old, $update, 'Employee updated');

            // If a password is provided in the edit, create or update linked user account
            $password = $request->input('password');
            $mustChange = $request->input('must_change_password') ? 1 : 0;
            if (!empty($password)) {
                // Ensure 'employee' role exists
                $role = $this->db->fetchOne('SELECT id FROM roles WHERE slug = ?', ['employee']);
                if (!$role) {
                    $this->db->insert('roles', [
                        'name' => 'Employee',
                        'slug' => 'employee',
                        'description' => 'Standard employee user',
                        'is_system' => 0,
                    ]);
                    $role = $this->db->fetchOne('SELECT id FROM roles WHERE slug = ?', ['employee']);
                }

                // Try find existing user by employee_id
                $user = $this->db->fetchOne('SELECT * FROM users WHERE employee_id = ? LIMIT 1', [$id]);
                $hashed = password_hash($password, PASSWORD_ARGON2ID);
                if ($user) {
                    $uUpdate = ['password' => $hashed, 'must_change_password' => $mustChange, 'is_active' => 1];
                    $this->db->update('users', $uUpdate, ['id' => $user['id']]);
                    AuditLogger::log('update', 'users', 'user', $user['id'], null, $uUpdate, 'Employee user password updated');
                } else {
                    // Create a new user linked to this employee
                    $emp = $this->db->fetchOne('SELECT first_name,last_name,email,branch_id,company_id FROM employees WHERE id = ?', [$id]);
                    $userData = [
                        'company_id' => $emp['company_id'] ?? null,
                        'branch_id'  => $emp['branch_id'] ?? null,
                        'role_id'    => $role['id'],
                        'name'       => trim(($emp['first_name'] ?? '').' '.($emp['last_name'] ?? '')),
                        'email'      => $emp['email'] ?? null,
                        'password'   => $hashed,
                        'is_active'  => 1,
                        'employee_id'=> $id,
                        'email_verified_at' => date('Y-m-d H:i:s'),
                        'must_change_password' => $mustChange,
                    ];
                    try {
                        $userId = $this->db->insert('users', $userData);
                        AuditLogger::log('create', 'users', 'user', $userId, null, $userData, 'User created for employee (edit)');
                    } catch (\Throwable $e) {
                        AuditLogger::log('error', 'users', 'user', null, null, ['error' => $e->getMessage()], 'Failed to create user for employee on edit');
                    }
                }
            }

            $this->success($response, null, 'Employee updated successfully');
    }

    public function terminate(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin']);
        $id = (int)$request->param('id');
        $data = $request->all();

        $this->db->update('employees', [
            'employment_status'  => 'terminated',
            'termination_date'   => $data['termination_date'] ?? date('Y-m-d'),
            'termination_reason' => $data['reason'] ?? null,
        ], ['id' => $id]);

        // Deactivate user account
        $this->db->update('users', ['is_active' => 0], ['employee_id' => $id]);
        AuditLogger::log('terminate', 'employees', 'employee', $id, null, $data, 'Employee terminated');
        $this->success($response, null, 'Employee terminated');
    }
}
