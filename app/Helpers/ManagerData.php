<?php
namespace App\Helpers;

use App\Core\Database;
use App\Core\JWT;
use App\Core\Session;

/**
 * ManagerData — Direct DB Fetch Helper
 *
 * Resolves the current home_manager's scope (home_id, branch_id, company_id)
 * from the session JWT and provides methods to fetch all manager-module data
 * directly from the database at PHP render time — no HTTP round-trips needed.
 *
 * Usage in AppController:
 *   $mgData = ManagerData::forCurrentUser();
 *   $response->view('manager.dashboard', ['mgData' => $mgData]);
 *
 * Usage in views:
 *   <?= $mgData['employees']['active_count'] ?>
 */
class ManagerData
{
    // ── Resolve current user from session token ─────────────────────────────

    /**
     * Decode the JWT stored in session and return the payload array.
     * Returns null if no valid token is found.
     */
    public static function resolveUser(): ?array
    {
        $token = Session::get('auth_token');
        if (!$token) return null;
        $payload = JWT::payload($token);
        return (!empty($payload['sub'])) ? $payload : null;
    }

    // ── Resolve home/branch for a manager ──────────────────────────────────

    /**
     * Given a user payload, look up the home and branch this manager controls.
     * Returns ['home_id' => int|null, 'branch_id' => int|null, 'home_name' => string|null].
     */
    public static function resolveHome(array $user): array
    {
        $db = Database::getInstance();
        if (($user['role'] ?? '') !== 'home_manager') {
            return ['home_id' => null, 'branch_id' => null, 'home_name' => null];
        }
        $home = $db->fetchOne(
            "SELECT id, branch_id, name FROM homes WHERE manager_id = ? AND company_id = ?",
            [$user['sub'], $user['company']]
        );
        if (!$home) {
            return ['home_id' => -1, 'branch_id' => -1, 'home_name' => null];
        }
        return [
            'home_id'   => (int)$home['id'],
            'branch_id' => (int)$home['branch_id'],
            'home_name' => $home['name'],
        ];
    }

    // ── Master fetch: all dashboard data in one call ────────────────────────

    /**
     * Fetch everything needed for the manager dashboard.
     * Returns a structured array ready for use in views.
     * Falls back gracefully on any DB error.
     */
    public static function getDashboard(array $user, int $homeId, int $branchId): array
    {
        $db        = Database::getInstance();
        $companyId = (int)$user['company'];

        // ── Employee stats ───────────────────────────────────────────────
        $empParams = [$companyId];
        $empFilter = '';
        if ($branchId > 0) { $empFilter = ' AND branch_id = ?'; $empParams[] = $branchId; }
        $emp = $db->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(employment_status = 'active')     AS active_count,
                    SUM(employment_status = 'terminated') AS terminated_count
             FROM employees WHERE company_id = ?{$empFilter}",
            $empParams
        ) ?: ['total' => 0, 'active_count' => 0, 'terminated_count' => 0];

        // ── Children stats ───────────────────────────────────────────────
        $childParams = [$companyId];
        $childFilter = '';
        if ($homeId > 0) { $childFilter = ' AND home_id = ?'; $childParams[] = $homeId; }
        $children = $db->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'active')   AS active_count,
                    SUM(gender = 'male')     AS boys,
                    SUM(gender = 'female')   AS girls
             FROM children WHERE company_id = ?{$childFilter}",
            $childParams
        ) ?: ['total' => 0, 'active_count' => 0, 'boys' => 0, 'girls' => 0];

        // ── Pending leave count ──────────────────────────────────────────
        $lvParams = [$companyId];
        $lvFilter = '';
        if ($branchId > 0) { $lvFilter = ' AND e.branch_id = ?'; $lvParams[] = $branchId; }
        $pendingLeave = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM leave_requests lr
             JOIN employees e ON e.id = lr.employee_id
             WHERE e.company_id = ?{$lvFilter} AND lr.status = 'pending'",
            $lvParams
        );

        // ── Recent monthly reports count ─────────────────────────────────
        $reportsCount = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM monthly_reports WHERE home_id = ?",
            [$homeId > 0 ? $homeId : 0]
        );

        // ── Assigned children list (up to 10) ───────────────────────────
        $childrenList = [];
        if ($homeId > 0) {
            try {
                $childrenList = $db->fetchAll(
                    "SELECT child_number, first_name, last_name, gender, admission_date,
                            date_of_birth, estimated_age, status
                     FROM children
                     WHERE company_id = ? AND home_id = ? AND status = 'active'
                     ORDER BY first_name ASC LIMIT 10",
                    [$companyId, $homeId]
                );
            } catch (\Exception $e) {
                error_log('[ManagerData] children list error: ' . $e->getMessage());
            }
        }

        // ── Staff list (up to 10) ────────────────────────────────────────
        $staffList = [];
        if ($branchId > 0) {
            try {
                $staffList = $db->fetchAll(
                    "SELECT e.first_name, e.last_name, e.phone, e.employment_type,
                            des.title AS designation
                     FROM employees e
                     LEFT JOIN designations des ON des.id = e.designation_id
                     WHERE e.company_id = ? AND e.branch_id = ? AND e.employment_status = 'active'
                     ORDER BY e.first_name ASC LIMIT 10",
                    [$companyId, $branchId]
                );
            } catch (\Exception $e) {
                error_log('[ManagerData] staff list error: ' . $e->getMessage());
            }
        }

        // ── Today's attendance (up to 5 for dashboard preview) ───────────
        $attendance = [];
        if ($branchId > 0) {
            try {
                $attendance = $db->fetchAll(
                    "SELECT ar.status, ar.clock_in, ar.clock_out,
                            CONCAT(e.first_name,' ',e.last_name) AS employee_name
                     FROM attendance_records ar
                     JOIN employees e ON e.id = ar.employee_id
                     WHERE e.company_id = ? AND e.branch_id = ? AND ar.attendance_date = CURDATE()
                     ORDER BY ar.clock_in ASC LIMIT 5",
                    [$companyId, $branchId]
                );
            } catch (\Exception $e) {
                error_log('[ManagerData] attendance error: ' . $e->getMessage());
            }
        }

        // ── Pending leave requests (up to 5 for dashboard preview) ───────
        $leaveRequests = [];
        if ($branchId > 0) {
            try {
                $leaveRequests = $db->fetchAll(
                    "SELECT lr.id, lr.days_requested, lr.start_date, lr.end_date,
                            lr.status, lt.name AS leave_type_name,
                            CONCAT(e.first_name,' ',e.last_name) AS employee_name
                     FROM leave_requests lr
                     JOIN leave_types lt ON lt.id = lr.leave_type_id
                     JOIN employees e ON e.id = lr.employee_id
                     WHERE e.company_id = ? AND e.branch_id = ? AND lr.status = 'pending'
                     ORDER BY lr.created_at DESC LIMIT 5",
                    [$companyId, $branchId]
                );
            } catch (\Exception $e) {
                error_log('[ManagerData] leave requests error: ' . $e->getMessage());
            }
        }

        // ── Recent monthly reports (up to 5) ─────────────────────────────
        $reports = [];
        try {
            $reports = $db->fetchAll(
                "SELECT id, period, status, generated_at, submitted_at
                 FROM monthly_reports
                 WHERE home_id = ?
                 ORDER BY generated_at DESC LIMIT 5",
                [$homeId > 0 ? $homeId : 0]
            );
        } catch (\Exception $e) {
            error_log('[ManagerData] reports error: ' . $e->getMessage());
        }

        // ── Alerts (up to 4) ────────────────────────────────────────────
        $alerts = [];
        try {
            $alerts = $db->fetchAll(
                "SELECT id, level, title AS message, created_at
                 FROM alerts WHERE company_id = ?
                 ORDER BY created_at DESC LIMIT 4",
                [$companyId]
            );
        } catch (\Exception $e) {
            error_log('[ManagerData] alerts error: ' . $e->getMessage());
        }

        return [
            'employees'     => $emp,
            'children'      => $children,
            'pending_leave' => $pendingLeave,
            'reports_count' => $reportsCount,
            'children_list' => $childrenList,
            'staff_list'    => $staffList,
            'attendance'    => $attendance,
            'leave_requests'=> $leaveRequests,
            'reports'       => $reports,
            'alerts'        => $alerts,
        ];
    }

    // ── Individual page data fetchers ───────────────────────────────────────

    public static function getEmployees(int $companyId, int $branchId, string $search = '', int $limit = 50): array
    {
        $db = Database::getInstance();
        $params = [$companyId, 'active'];
        $filter = '';
        if ($branchId > 0) { $filter .= ' AND e.branch_id = ?'; $params[] = $branchId; }
        if ($search !== '') {
            $filter .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ?)';
            $s = '%' . $search . '%';
            $params[] = $s;
            $params[] = $s;
        }
        try {
            return $db->fetchAll(
                "SELECT e.id, e.employee_number, e.first_name, e.last_name,
                        e.phone, e.employment_type, e.hire_date,
                        d.name AS department_name, des.title AS designation
                 FROM employees e
                 LEFT JOIN departments d   ON d.id = e.department_id
                 LEFT JOIN designations des ON des.id = e.designation_id
                 WHERE e.company_id = ? AND e.employment_status = ?{$filter}
                 ORDER BY e.first_name ASC LIMIT {$limit}",
                $params
            );
        } catch (\Exception $e) {
            error_log('[ManagerData] getEmployees error: ' . $e->getMessage());
            return [];
        }
    }

    public static function getChildren(int $companyId, int $homeId, string $search = '', int $limit = 50): array
    {
        $db = Database::getInstance();
        $params = [$companyId, 'active'];
        $filter = '';
        if ($homeId > 0) { $filter .= ' AND home_id = ?'; $params[] = $homeId; }
        if ($search !== '') {
            $filter .= ' AND (first_name LIKE ? OR last_name LIKE ?)';
            $s = '%' . $search . '%';
            $params[] = $s;
            $params[] = $s;
        }
        try {
            return $db->fetchAll(
                "SELECT child_number, first_name, last_name, gender, status,
                        date_of_birth, estimated_age, admission_date
                 FROM children
                 WHERE company_id = ? AND status = ?{$filter}
                 ORDER BY first_name ASC LIMIT {$limit}",
                $params
            );
        } catch (\Exception $e) {
            error_log('[ManagerData] getChildren error: ' . $e->getMessage());
            return [];
        }
    }

    public static function getChildrenStats(int $companyId, int $homeId): array
    {
        $db = Database::getInstance();
        $params = [$companyId];
        $filter = '';
        if ($homeId > 0) { $filter = ' AND home_id = ?'; $params[] = $homeId; }
        try {
            $row = $db->fetchOne(
                "SELECT COUNT(*) AS total,
                        SUM(status = 'active') AS active_count,
                        SUM(gender = 'male')   AS boys,
                        SUM(gender = 'female') AS girls
                 FROM children WHERE company_id = ?{$filter}",
                $params
            );
            return $row ?: ['total' => 0, 'active_count' => 0, 'boys' => 0, 'girls' => 0];
        } catch (\Exception $e) {
            return ['total' => 0, 'active_count' => 0, 'boys' => 0, 'girls' => 0];
        }
    }

    public static function getAttendanceToday(int $companyId, int $branchId): array
    {
        $db = Database::getInstance();
        $params = [$companyId, date('Y-m-d')];
        $filter = '';
        if ($branchId > 0) { $filter = ' AND e.branch_id = ?'; $params[] = $branchId; }
        try {
            $records = $db->fetchAll(
                "SELECT ar.status, ar.clock_in, ar.clock_out, ar.hours_worked,
                        CONCAT(e.first_name,' ',e.last_name) AS employee_name,
                        e.employee_number
                 FROM attendance_records ar
                 JOIN employees e ON e.id = ar.employee_id
                 WHERE e.company_id = ? AND ar.attendance_date = ?{$filter}
                 ORDER BY ar.clock_in ASC",
                $params
            );
            // compute summary
            $summary = ['present' => 0, 'absent' => 0, 'late' => 0, 'on_leave' => 0];
            foreach ($records as $r) {
                if (isset($summary[$r['status']])) $summary[$r['status']]++;
            }
            return ['records' => $records, 'summary' => $summary];
        } catch (\Exception $e) {
            error_log('[ManagerData] getAttendanceToday error: ' . $e->getMessage());
            return ['records' => [], 'summary' => ['present' => 0, 'absent' => 0, 'late' => 0, 'on_leave' => 0]];
        }
    }

    public static function getLeaveRequests(int $companyId, int $branchId, string $statusFilter = 'all', int $limit = 50): array
    {
        $db = Database::getInstance();
        $params = [$companyId];
        $filter = '';
        if ($branchId > 0) { $filter .= ' AND e.branch_id = ?'; $params[] = $branchId; }
        if ($statusFilter !== 'all') { $filter .= ' AND lr.status = ?'; $params[] = $statusFilter; }
        try {
            return $db->fetchAll(
                "SELECT lr.id, lr.status, lr.days_requested, lr.start_date, lr.end_date,
                        lt.name AS leave_type_name,
                        CONCAT(e.first_name,' ',e.last_name) AS employee_name,
                        e.employee_number
                 FROM leave_requests lr
                 JOIN leave_types lt ON lt.id = lr.leave_type_id
                 JOIN employees e ON e.id = lr.employee_id
                 WHERE e.company_id = ?{$filter}
                 ORDER BY lr.created_at DESC LIMIT {$limit}",
                $params
            );
        } catch (\Exception $e) {
            error_log('[ManagerData] getLeaveRequests error: ' . $e->getMessage());
            return [];
        }
    }

    public static function getExpenses(int $userId, int $limit = 30): array
    {
        $db = Database::getInstance();
        try {
            return $db->fetchAll(
                "SELECT e.id, e.title, e.amount, e.expense_date, e.status, e.description,
                        ec.name AS category_name
                 FROM expenses e
                 LEFT JOIN expense_categories ec ON ec.id = e.category_id
                 WHERE e.submitted_by = ?
                 ORDER BY e.expense_date DESC LIMIT {$limit}",
                [$userId]
            );
        } catch (\Exception $e) {
            error_log('[ManagerData] getExpenses error: ' . $e->getMessage());
            return [];
        }
    }

    public static function getProfile(int $userId): ?array
    {
        $db = Database::getInstance();
        try {
            return $db->fetchOne(
                "SELECT u.id, u.name, u.email, u.last_login_at,
                        r.name AS role_name, r.slug AS role
                 FROM users u
                 LEFT JOIN roles r ON r.id = u.role_id
                 WHERE u.id = ?",
                [$userId]
            ) ?: null;
        } catch (\Exception $e) {
            error_log('[ManagerData] getProfile error: ' . $e->getMessage());
            return null;
        }
    }

    // ── Convenience: full data bundle for a single page ─────────────────────

    /**
     * Build the data bundle needed by a specific manager page.
     * Called from AppController and returned as view variables.
     *
     * @param string $page  One of: dashboard|employees|children|attendance|leave|expenses|settings
     */
    public static function forPage(string $page): array
    {
        $user = self::resolveUser();
        if (!$user) {
            return ['mgUser' => null, 'mgHome' => null, 'mgPageData' => null];
        }

        $home      = self::resolveHome($user);
        $homeId    = (int)($home['home_id']   ?? -1);
        $branchId  = (int)($home['branch_id'] ?? -1);
        $companyId = (int)($user['company']   ?? 0);
        $userId    = (int)($user['sub']        ?? 0);

        $pageData = [];
        try {
            switch ($page) {
                case 'dashboard':
                    $pageData = self::getDashboard($user, $homeId, $branchId);
                    break;
                case 'employees':
                    $pageData = ['rows' => self::getEmployees($companyId, $branchId)];
                    break;
                case 'children':
                    $pageData = [
                        'rows'  => self::getChildren($companyId, $homeId),
                        'stats' => self::getChildrenStats($companyId, $homeId),
                    ];
                    break;
                case 'attendance':
                    $pageData = self::getAttendanceToday($companyId, $branchId);
                    break;
                case 'leave':
                    $rows = self::getLeaveRequests($companyId, $branchId);
                    $pending  = array_filter($rows, fn($r) => $r['status'] === 'pending');
                    $approved = array_filter($rows, fn($r) => $r['status'] === 'approved');
                    $pageData = [
                        'rows'     => $rows,
                        'pending'  => count($pending),
                        'approved' => count($approved),
                    ];
                    break;
                case 'expenses':
                    $pageData = ['rows' => self::getExpenses($userId)];
                    break;
                case 'settings':
                    $pageData = ['profile' => self::getProfile($userId)];
                    break;
            }
        } catch (\Exception $e) {
            error_log('[ManagerData] forPage error: ' . $e->getMessage());
        }

        return [
            'mgUser'     => $user,
            'mgHome'     => $home,
            'mgPageData' => $pageData,
        ];
    }
}
