<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\JWT;
use App\Core\Session;
use App\Helpers\AuditLogger;

class AuthController extends BaseController {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function login(Request $request, Response $response): never {
        $errors = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $email    = trim($request->input('email'));
        $password = $request->input('password');

        $user = $this->db->fetchOne(
            "SELECT u.*, r.slug AS role_slug, r.name AS role_name, c.name AS company_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             JOIN companies c ON c.id = u.company_id
             WHERE u.email = ? AND u.is_active = 1 LIMIT 1",
            [$email]
        );

        if (!$user) {
            $this->error($response, 'Invalid credentials', 401);
        }

        // Check lockout: clear expired locks and return remaining minutes when locked
        if (!empty($user['locked_until'])) {
            $lockedTs = strtotime($user['locked_until']);
            if ($lockedTs <= time() || $lockedTs === false) {
                // expired or invalid timestamp: reset lock fields
                $this->db->update('users', [
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                ], ['id' => $user['id']]);
            } else {
                $minutes = (int) ceil(($lockedTs - time()) / 60);
                $this->error($response, "Account locked. Try again in {$minutes} minute(s).", 423);
            }
        }

        if (!password_verify($password, $user['password'])) {
            $attempts = $user['failed_login_attempts'] + 1;
            $lockUntil = $attempts >= 5 ? date('Y-m-d H:i:s', strtotime('+30 minutes')) : null;
            $this->db->update('users', [
                'failed_login_attempts' => $attempts,
                'locked_until' => $lockUntil,
            ], ['id' => $user['id']]);
            $this->error($response, 'Invalid credentials', 401);
        }

        // Reset failed attempts
        $this->db->update('users', [
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $request->ip(),
        ], ['id' => $user['id']]);

        $payload = [
            'sub'      => $user['id'],
            'email'    => $user['email'],
            'name'     => $user['name'],
            'role'     => $user['role_slug'],
            'company'  => $user['company_id'],
            'branch'   => $user['branch_id'],
        ];

        $accessToken  = JWT::generate($payload);
        $refreshToken = JWT::generateRefresh($payload);

        // Store refresh token
        $this->db->insert('refresh_tokens', [
            'user_id'     => $user['id'],
            'token'       => hash('sha256', $refreshToken),
            'device_info' => substr($request->header('User-Agent') ?? '', 0, 300),
            'ip_address'  => $request->ip(),
            'expires_at'  => date('Y-m-d H:i:s', time() + (int)($_ENV['JWT_REFRESH_EXPIRY'] ?? 604800)),
        ]);

        Session::set('auth_token', $accessToken);
        Session::set('user_id', $user['id']);
        Session::regenerate();

        AuditLogger::log('login', 'auth', 'user', $user['id'], null, null, 'User logged in');

        $redirect = null;
        switch ($user['role_slug'] ?? '') {
            case 'director':
                $redirect = '/director/dashboard';
                break;
            case 'home_manager':
                $redirect = '/manager/dashboard';
                break;
            case 'super_admin':
                $redirect = '/admin/dashboard';
                break;
            case 'finance_officer':
                $redirect = '/finance/dashboard';
                break;
            default:
                $redirect = '/dashboard';
        }

        $this->success($response, [
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type'    => 'Bearer',
            'expires_in'    => (int)($_ENV['JWT_EXPIRY'] ?? 3600),
            'redirect_to'   => $redirect,
            'user' => [
                'id'           => $user['id'],
                'name'         => $user['name'],
                'email'        => $user['email'],
                'role'         => $user['role_slug'],
                'role_name'    => $user['role_name'],
                'company_name' => $user['company_name'],
                'avatar'       => $user['avatar'],
                'must_change_password' => (bool)$user['must_change_password'],
            ],
        ], 'Login successful');
    }

    public function refresh(Request $request, Response $response): never {
        $token = $request->input('refresh_token');
        if (!$token) $this->error($response, 'Refresh token required', 400);

        $hashed = hash('sha256', $token);
        $stored = $this->db->fetchOne(
            "SELECT rt.*, u.email, u.name, u.role_id, u.company_id, u.branch_id, u.is_active,
                    r.slug AS role_slug
             FROM refresh_tokens rt
             JOIN users u ON u.id = rt.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE rt.token = ? AND rt.revoked_at IS NULL AND rt.expires_at > NOW()",
            [$hashed]
        );

        if (!$stored || !$stored['is_active']) {
            $this->error($response, 'Invalid or expired refresh token', 401);
        }

        // Rotate token
        $this->db->update('refresh_tokens', ['revoked_at' => date('Y-m-d H:i:s')], ['id' => $stored['id']]);

        $payload = [
            'sub'     => $stored['user_id'],
            'email'   => $stored['email'],
            'name'    => $stored['name'],
            'role'    => $stored['role_slug'],
            'company' => $stored['company_id'],
            'branch'  => $stored['branch_id'],
        ];

        $newAccess  = JWT::generate($payload);
        $newRefresh = JWT::generateRefresh($payload);

        $this->db->insert('refresh_tokens', [
            'user_id'     => $stored['user_id'],
            'token'       => hash('sha256', $newRefresh),
            'device_info' => substr($request->header('User-Agent') ?? '', 0, 300),
            'ip_address'  => $request->ip(),
            'expires_at'  => date('Y-m-d H:i:s', time() + (int)($_ENV['JWT_REFRESH_EXPIRY'] ?? 604800)),
        ]);

        $this->success($response, [
            'access_token'  => $newAccess,
            'refresh_token' => $newRefresh,
            'token_type'    => 'Bearer',
            'expires_in'    => (int)($_ENV['JWT_EXPIRY'] ?? 3600),
        ], 'Token refreshed');
    }

    public function logout(Request $request, Response $response): never {
        $user = $this->currentUser($request);
        if ($user) {
            $this->db->query(
                "UPDATE refresh_tokens SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL",
                [$user['sub']]
            );
            AuditLogger::log('logout', 'auth', 'user', $user['sub'], null, null, 'User logged out');
        }
        Session::destroy();
        $this->success($response, null, 'Logged out successfully');
    }

    public function me(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        $profile = $this->db->fetchOne(
            "SELECT u.id, u.name, u.email, u.phone, u.avatar, u.last_login_at, u.totp_enabled,
                    r.name AS role_name, r.slug AS role, c.name AS company_name, b.name AS branch_name,
                    e.id AS employee_id, e.employee_number, e.first_name, e.last_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             JOIN companies c ON c.id = u.company_id
             LEFT JOIN branches b ON b.id = u.branch_id
             LEFT JOIN employees e ON e.id = u.employee_id
             WHERE u.id = ?",
            [$user['sub']]
        );
        $this->success($response, $profile);
    }

    public function changePassword(Request $request, Response $response): never {
        $user   = $this->requireAuth($request, $response);
        $errors = $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:8',
        ]);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $row = $this->db->fetchOne("SELECT password FROM users WHERE id = ?", [$user['sub']]);
        if (!password_verify($request->input('current_password'), $row['password'])) {
            $this->error($response, 'Current password is incorrect', 400);
        }

        $hash = password_hash($request->input('new_password'), PASSWORD_ARGON2ID);
        $this->db->update('users', [
            'password'            => $hash,
            'password_changed_at' => date('Y-m-d H:i:s'),
            'must_change_password' => 0,
        ], ['id' => $user['sub']]);

        AuditLogger::log('password_change', 'auth', 'user', $user['sub']);
        $this->success($response, null, 'Password changed successfully');
    }

    public function updateProfile(Request $request, Response $response): never {
        $user   = $this->requireAuth($request, $response);
        $errors = $request->validate([
            'name'  => 'required|max:150',
            'email' => 'required|email|max:150',
        ]);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $name  = $this->sanitize($request->input('name'));
        $email = $this->sanitize($request->input('email'));
        $phone = $this->sanitize($request->input('phone') ?? '');

        // Check if email is already taken by another user
        $exists = $this->db->fetchColumn("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?", [$email, $user['sub']]);
        if ($exists) {
            $this->error($response, 'Email is already taken', 400);
        }

        $this->db->update('users', [
            'name'  => $name,
            'email' => $email,
            'phone' => $phone,
        ], ['id' => $user['sub']]);

        // Keep linked employee record in sync
        $empId = $this->db->fetchColumn("SELECT employee_id FROM users WHERE id = ?", [$user['sub']]);
        if ($empId) {
            $names = explode(' ', $name, 2);
            $firstName = $names[0];
            $lastName  = $names[1] ?? '';
            $this->db->update('employees', [
                'first_name' => $firstName,
                'last_name'  => $lastName ?: $firstName,
                'email'      => $email,
                'phone'      => $phone,
            ], ['id' => $empId]);
        }

        AuditLogger::log('update_profile', 'auth', 'user', $user['sub']);
        $this->success($response, null, 'Profile updated successfully');
    }
}
