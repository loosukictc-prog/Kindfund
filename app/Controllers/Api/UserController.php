<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;

class UserController extends BaseController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    private function ensureRoleExists(string $roleSlug): ?array {
        $role = $this->db->fetchOne('SELECT id FROM roles WHERE slug = ?', [$roleSlug]);
        if ($role) {
            return $role;
        }
        $roles = [
            'super_admin' => ['Super Admin', 'Full system administrator with all permissions'],
            'director' => ['Director', 'Senior leadership role, can create home managers and assign homes'],
            'home_manager' => ['Manager', 'Manages a home and its care team'],
        ];

        if (!isset($roles[$roleSlug])) {
            return null;
        }

        $this->db->insert('roles', [
            'name'        => $roles[$roleSlug][0],
            'slug'        => $roleSlug,
            'description' => $roles[$roleSlug][1],
            'is_system'   => 1,
        ]);

        return $this->db->fetchOne('SELECT id FROM roles WHERE slug = ?', [$roleSlug]);
    }

    public function index(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);
        [$page, $perPage, $offset] = $this->paginationParams($request);

        $companyId = $this->currentUser($request)['company'];
        $search    = '%' . $request->query('search', '') . '%';
        $roleSlug  = $request->query('role');

        $where = ['u.company_id = ?'];
        $params = [$companyId];

        if ($roleSlug) {
            $where[] = 'r.slug = ?';
            $params[] = trim($roleSlug);
        }

        $whereSql = implode(' AND ', $where);
        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE {$whereSql} AND (u.name LIKE ? OR u.email LIKE ?)",
            array_merge($params, [$search, $search])
        );

        $items = $this->db->fetchAll(
            "SELECT u.id, u.name, u.email, u.branch_id, u.is_active, r.slug AS role, r.name AS role_name,
                    h.name AS home_name, h.phone AS home_phone
             FROM users u
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN homes h ON h.manager_id = u.id
             WHERE {$whereSql} AND (u.name LIKE ? OR u.email LIKE ?)
             ORDER BY u.name ASC
             LIMIT {$perPage} OFFSET {$offset}",
            array_merge($params, [$search, $search])
        );

        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function store(Request $request, Response $response): never {
        $currentUser = $this->requireRole($request, $response, ['super_admin', 'director']);
        $errors = $request->validate([
            'name'      => 'required|max:150',
            'email'     => 'required|email',
            'password'  => 'required|min:8',
            'role'      => 'required',
            'branch_id' => 'numeric',
            'home_id'   => 'numeric',
        ]);
        if ($errors) {
            $this->error($response, 'Validation failed', 422, $errors);
        }

        $roleSlug = trim($request->input('role'));
        // Accept 'admin' as an alias for 'super_admin'
        if ($roleSlug === 'admin') {
            $roleSlug = 'super_admin';
        }
        $allowedRoles = $currentUser['role'] === 'super_admin'
            ? ['director', 'home_manager']
            : ['home_manager'];

        if (!in_array($roleSlug, $allowedRoles, true)) {
            $this->error($response, 'Forbidden: Cannot create the requested role', 403);
        }

        $role = $this->ensureRoleExists($roleSlug);
        if (!$role) {
            $this->error($response, 'Role not found', 404);
        }

        $email = trim($request->input('email'));
        if ($this->db->fetchOne('SELECT id FROM users WHERE email = ?', [$email])) {
            $this->error($response, 'Email already in use', 409);
        }

        $companyId = $this->currentUser($request)['company'];
        $branchId  = $request->input('branch_id') ? (int)$request->input('branch_id') : ($currentUser['branch'] ?? null);
        $homeId    = $request->input('home_id') ? (int)$request->input('home_id') : null;

        if ($homeId) {
            if ($roleSlug !== 'home_manager') {
                $this->error($response, 'Home assignment is only valid for Home Manager accounts', 422);
            }
            $home = $this->db->fetchOne(
                'SELECT id, branch_id FROM homes WHERE id = ? AND company_id = ?',
                [$homeId, $companyId]
            );
            if (!$home) {
                $this->error($response, 'Home not found or does not belong to your company', 404);
            }
            $branchId = $branchId ?: $home['branch_id'];
        }

        $userId = $this->db->insert('users', [
            'company_id'         => $companyId,
            'branch_id'          => $branchId,
            'role_id'            => $role['id'],
            'name'               => trim($request->input('name')),
            'email'              => $email,
            'password'           => password_hash($request->input('password'), PASSWORD_ARGON2ID),
            'is_active'          => 1,
            'email_verified_at'  => date('Y-m-d H:i:s'),
            'must_change_password' => 1,
        ]);

        if ($roleSlug === 'home_manager' && $homeId) {
            $this->db->update('homes', ['manager_id' => $userId], ['id' => $homeId]);
        }

        AuditLogger::log(
            'create',
            'users',
            'user',
            $userId,
            null,
            ['role' => $roleSlug, 'email' => $email, 'home_id' => $homeId],
            ucfirst(str_replace('_', ' ', $roleSlug)) . ' user created'
        );

        $this->success($response, ['id' => $userId, 'role' => $roleSlug, 'home_id' => $homeId], 'User created successfully', 201);
    }

    /**
     * Admin changes a user's password directly.
     * Requires: super_admin or director
     */
    public function adminChangePassword(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);

        $userId = (int)$request->param('id');
        $errors = $request->validate(['password' => 'required|min:8']);
        if ($errors) {
            $this->error($response, 'Validation failed', 422, $errors);
        }

        $hash = password_hash($request->input('password'), PASSWORD_ARGON2ID);
        $this->db->update('users', ['password' => $hash, 'must_change_password' => 0], ['id' => $userId]);

        AuditLogger::log('update', 'users', 'user', $userId, null, ['action' => 'admin_change_password'], 'Admin changed user password');

        $this->success($response, [], 'User password updated successfully');
    }

    /**
     * Admin can mark a user as required to change password on next login.
     * POST body: { require: true|false }
     */
    public function requirePasswordChange(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin', 'director']);

        $userId = (int)$request->param('id');
        $require = $request->input('require');
        $requireFlag = ($require === null) ? 1 : ((bool)$require ? 1 : 0);

        $this->db->update('users', ['must_change_password' => $requireFlag], ['id' => $userId]);

        AuditLogger::log('update', 'users', 'user', $userId, null, ['require' => $requireFlag], 'Toggled must_change_password flag');

        $this->success($response, ['must_change_password' => (bool)$requireFlag], 'User password change requirement updated');
    }

    /**
     * Delete a user (super_admin only). Prevent deleting self.
     */
    public function destroy(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin']);
        $userId = (int)$request->param('id');
        $current = $this->currentUser($request);
        if ($current && (int)($current['sub'] ?? 0) === $userId) {
            $this->error($response, 'Cannot delete your own account', 400);
        }

        $exists = $this->db->fetchOne('SELECT id, email FROM users WHERE id = ?', [$userId]);
        if (!$exists) {
            $this->error($response, 'User not found', 404);
        }

        // Soft-delete: set is_active = 0 and replace email with a tombstone value
        $tombstone = 'deleted+' . $userId . '+' . time() . '@removed';
        $this->db->update('users', [
            'is_active' => 0,
            'email'     => $tombstone,
        ], ['id' => $userId]);

        AuditLogger::log('deactivate', 'users', 'user', $userId, $exists, null, 'User deactivated by admin');

        $this->success($response, null, 'User deactivated');
    }
}
