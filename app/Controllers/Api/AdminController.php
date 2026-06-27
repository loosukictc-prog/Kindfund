<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;

/**
 * AdminController — all /api/v1/admin/* endpoints.
 * Every method requires super_admin role.
 */
class AdminController extends BaseController {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    // ── helpers ──────────────────────────────────────────────────
    private function adminUser(Request $r, Response $res): array {
        return $this->requireRole($r, $res, ['super_admin']);
    }

    private function setting(string $key, mixed $default = null): mixed {
        $row = $this->db->fetchOne("SELECT value FROM system_settings WHERE `key`=?", [$key]);
        return $row ? $row['value'] : $default;
    }

    private function setSetting(string $key, mixed $value, int $userId): void {
        $this->db->query(
            "INSERT INTO system_settings (`key`,`value`,`updated_by`) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE `value`=VALUES(`value`), `updated_by`=VALUES(`updated_by`)",
            [$key, (string)$value, $userId]
        );
    }

    // ══════════════════════════════════════════════════════════════
    // OVERVIEW / STATS
    // ══════════════════════════════════════════════════════════════
    public function overviewStats(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $cid = $u['company'];

        $users     = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM users WHERE company_id=? AND is_active=1", [$cid]);
        $employees = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM employees WHERE company_id=? AND employment_status='active'", [$cid]);
        $homes     = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM homes WHERE company_id=?", [$cid]);
        $children  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM children WHERE company_id=? AND status='active'", [$cid]);
        $openBugs  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM bug_reports WHERE status IN('open','in_progress')");
        $incidents = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM system_incidents WHERE status!='resolved'");

        // Failed logins in last 24h
        $failedLogins = (int)$this->db->fetchColumn(
            "SELECT COUNT(*) FROM audit_logs WHERE action='login_failed' AND created_at >= NOW()-INTERVAL 1 DAY"
        );

        // Error count from log file
        $logFile = BASE_PATH . '/storage/logs/php_errors.log';
        $errCount = 0;
        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $recent = array_slice($lines, -500);
            foreach ($recent as $l) {
                if (stripos($l, '[ERROR') !== false || stripos($l, 'Fatal') !== false) $errCount++;
            }
        }

        // Last backup
        $lastBackup = $this->db->fetchOne(
            "SELECT label, created_at, size_bytes FROM system_backups WHERE status='completed' ORDER BY created_at DESC LIMIT 1"
        );

        $this->success($res, [
            'users'          => $users,
            'employees'      => $employees,
            'homes'          => $homes,
            'children'       => $children,
            'open_bugs'      => $openBugs,
            'open_incidents' => $incidents,
            'failed_logins'  => $failedLogins,
            'errors_24h'     => $errCount,
            'last_backup'    => $lastBackup ?: null,
        ]);
    }

    // ══════════════════════════════════════════════════════════════
    // AUDIT / ACTIVITY LOG
    // ══════════════════════════════════════════════════════════════
    public function auditLog(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        [$page, $perPage, $offset] = $this->paginationParams($r);
        $module  = $r->query('module', '');
        $action  = $r->query('action', '');
        $search  = '%' . $r->query('search', '') . '%';

        $where = ['1=1'];
        $params = [];
        if ($module) { $where[] = 'al.module = ?'; $params[] = $module; }
        if ($action) { $where[] = 'al.action = ?'; $params[] = $action; }
        $params[] = $search; $params[] = $search;

        $sql = "SELECT al.id, al.action, al.module, al.record_type, al.record_id,
                       al.description, al.ip_address, al.created_at,
                       u.name AS user_name, u.email AS user_email
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id
                WHERE " . implode(' AND ', $where) . "
                  AND (al.action LIKE ? OR al.description LIKE ?)
                ORDER BY al.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $countSql = "SELECT COUNT(*) FROM audit_logs al
                     LEFT JOIN users u ON u.id = al.user_id
                     WHERE " . implode(' AND ', $where) .
                    " AND (al.action LIKE ? OR al.description LIKE ?)";

        $items = $this->db->fetchAll($sql, $params);
        $total = (int)$this->db->fetchColumn($countSql, $params);
        $this->paginate($res, $items, $total, $page, $perPage);
    }

    // ══════════════════════════════════════════════════════════════
    // ERROR LOGS (read PHP error log file)
    // ══════════════════════════════════════════════════════════════
    public function errorLogStats(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        $logFile = BASE_PATH . '/storage/logs/php_errors.log';
        $errCount = 0; $warnCount = 0; $total = 0;
        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $recent24h = array_filter($lines, function($l) {
                // PHP error log date format: [DD-Mon-YYYY HH:MM:SS UTC]
                if (preg_match('/\[(\d{2}-\w{3}-\d{4} \d{2}:\d{2}:\d{2}[^\]]*)\]/', $l, $m)) {
                    return strtotime($m[1]) >= strtotime('-24 hours');
                }
                return true; // include unformatted lines
            });
            foreach ($recent24h as $l) {
                $total++;
                if (stripos($l,'[ERROR')!==false || stripos($l,'Fatal')!==false || stripos($l,'EXCEPTION')!==false) $errCount++;
                elseif (stripos($l,'[WARNING')!==false || stripos($l,'Notice')!==false) $warnCount++;
            }
        }
        $this->success($res, ['count_24h'=>$errCount,'warnings_24h'=>$warnCount,'total_24h'=>$total]);
    }

    public function clearErrorLog(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $logFile = BASE_PATH . '/storage/logs/php_errors.log';
        if (file_exists($logFile)) { file_put_contents($logFile, ''); }
        AuditLogger::log('clear_error_log', 'admin', 'system', null, null, null, 'PHP error log cleared');
        $this->success($res, null, 'Error log cleared');
    }

    // ══════════════════════════════════════════════════════════════
    // BACKUPS
    // ══════════════════════════════════════════════════════════════
    public function backupStatus(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        $last = $this->db->fetchOne(
            "SELECT label, created_at, size_bytes FROM system_backups WHERE status='completed' ORDER BY created_at DESC LIMIT 1"
        );
        $enabled  = (bool)(int)$this->setting('backup_auto_enabled', '0');
        $interval = (int)$this->setting('backup_interval_days', '7');
        $time     = $this->setting('backup_time', '02:00');
        $next     = null;
        if ($enabled && $last) {
            $next = date('Y-m-d', strtotime($last['created_at'] . " +{$interval} days")) . ' ' . $time;
        }
        $this->success($res, [
            'last_backup'       => $last,
            'last_backup_label' => $last ? date('d M Y', strtotime($last['created_at'])) : 'None',
            'ok'                => (bool)$last,
            'auto_enabled'      => $enabled,
            'interval_days'     => $interval,
            'next_backup'       => $next ? 'Next: ' . date('d M Y H:i', strtotime($next)) : 'Auto-backup off',
        ]);
    }

    public function listBackups(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        [$page, $perPage, $offset] = $this->paginationParams($r);
        $items = $this->db->fetchAll(
            "SELECT b.*, u.name AS triggered_by_name FROM system_backups b
             LEFT JOIN users u ON u.id = b.triggered_by
             ORDER BY b.created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $total = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM system_backups");
        $this->paginate($res, $items, $total, $page, $perPage);
    }

    public function runBackup(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $include = $r->input('include', 'all');
        $label   = 'backup_' . date('Ymd_His');
        $backupDir = BASE_PATH . '/storage/backups';
        if (!is_dir($backupDir)) { @mkdir($backupDir, 0750, true); }

        $id = $this->db->insert('system_backups', [
            'label'        => $label,
            'type'         => 'manual',
            'include'      => $include,
            'status'       => 'running',
            'triggered_by' => $u['sub'],
        ]);

        try {
            $sizeBytes = 0;
            if (in_array($include, ['db','all'])) {
                $host   = $_ENV['DB_HOST']     ?? '127.0.0.1';
                $dbname = $_ENV['DB_DATABASE'] ?? 'kindfund_erp';
                $user   = $_ENV['DB_USERNAME'] ?? 'root';
                $pass   = $_ENV['DB_PASSWORD'] ?? '';
                $outFile = $backupDir . '/' . $label . '.sql';
                $cmd = sprintf(
                    'mysqldump --host=%s --user=%s %s %s > %s 2>&1',
                    escapeshellarg($host),
                    escapeshellarg($user),
                    $pass ? '--password=' . escapeshellarg($pass) : '',
                    escapeshellarg($dbname),
                    escapeshellarg($outFile)
                );
                exec($cmd, $output, $code);
                if ($code === 0 && file_exists($outFile)) {
                    $sizeBytes += filesize($outFile);
                } else {
                    throw new \RuntimeException('mysqldump failed: ' . implode("\n", $output));
                }
            }
            $this->db->update('system_backups', [
                'status'       => 'completed',
                'size_bytes'   => $sizeBytes,
                'file_path'    => $backupDir . '/' . $label . '.sql',
                'completed_at' => date('Y-m-d H:i:s'),
            ], ['id' => $id]);

            // Enforce retention
            $retain = (int)$this->setting('backup_retain', '5');
            if ($retain > 0) {
                $old = $this->db->fetchAll(
                    "SELECT id, file_path FROM system_backups WHERE status='completed' ORDER BY created_at DESC LIMIT 1000 OFFSET {$retain}"
                );
                foreach ($old as $o) {
                    if ($o['file_path'] && file_exists($o['file_path'])) { @unlink($o['file_path']); }
                    $this->db->delete('system_backups', ['id' => $o['id']]);
                }
            }

            AuditLogger::log('backup_created', 'admin', 'backup', $id, null, ['label'=>$label,'size'=>$sizeBytes], 'Manual backup created');
            $this->success($res, ['id'=>$id,'label'=>$label,'size_bytes'=>$sizeBytes], 'Backup completed successfully');
        } catch (\Throwable $e) {
            $this->db->update('system_backups', ['status'=>'failed','error_msg'=>$e->getMessage()], ['id'=>$id]);
            $this->error($res, 'Backup failed: ' . $e->getMessage(), 500);
        }
    }

    public function deleteBackup(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $id = (int)$r->param('id');
        $row = $this->db->fetchOne("SELECT * FROM system_backups WHERE id=?", [$id]);
        if (!$row) { $this->error($res, 'Backup not found', 404); }
        if ($row['file_path'] && file_exists($row['file_path'])) { @unlink($row['file_path']); }
        $this->db->delete('system_backups', ['id' => $id]);
        AuditLogger::log('backup_deleted', 'admin', 'backup', $id, $row, null, 'Backup deleted');
        $this->success($res, null, 'Backup deleted');
    }

    public function getSchedule(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        $this->success($res, [
            'enabled'  => (bool)(int)$this->setting('backup_auto_enabled','0'),
            'interval' => (int)$this->setting('backup_interval_days','7'),
            'time'     => $this->setting('backup_time','02:00'),
            'retain'   => (int)$this->setting('backup_retain','5'),
            'include'  => $this->setting('backup_include','all'),
        ]);
    }

    public function saveSchedule(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $fields = ['backup_auto_enabled','backup_interval_days','backup_time','backup_retain','backup_include'];
        foreach ($fields as $f) {
            $v = $r->input(str_replace('backup_','',$f), null) ?? $r->input($f, null);
            // handle both key formats
            $raw = $r->input($f) ?? $r->input(str_replace('backup_','',$f));
            if ($raw !== null) { $this->setSetting($f, $raw, $u['sub']); }
        }
        // direct fields from JS
        foreach (['enabled','interval','time','retain','include'] as $k) {
            $v = $r->input($k);
            if ($v !== null) { $this->setSetting('backup_'.$k, $v, $u['sub']); }
        }
        AuditLogger::log('backup_schedule_updated','admin','settings',null,null,null,'Backup schedule updated');
        $this->success($res, null, 'Schedule saved');
    }

    // ══════════════════════════════════════════════════════════════
    // PERFORMANCE / SYSTEM INFO
    // ══════════════════════════════════════════════════════════════
    public function performanceStats(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        $logDir = BASE_PATH . '/storage/logs';
        $logSize = 0;
        if (is_dir($logDir)) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($logDir)) as $f) {
                if ($f->isFile()) $logSize += $f->getSize();
            }
        }
        // Count today's API requests from audit log
        $reqToday = (int)$this->db->fetchColumn(
            "SELECT COUNT(*) FROM audit_logs WHERE DATE(created_at)=CURDATE()"
        );
        $this->success($res, [
            'php_version'      => PHP_VERSION,
            'php_memory_usage' => memory_get_usage(true),
            'php_memory_peak'  => memory_get_peak_usage(true),
            'php_memory_limit' => ini_get('memory_limit'),
            'php_max_exec'     => ini_get('max_execution_time'),
            'opcache_enabled'  => extension_loaded('Zend OPcache'),
            'pdo_mysql'        => extension_loaded('pdo_mysql'),
            'display_errors'   => ini_get('display_errors'),
            'server_software'  => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'php_os'           => PHP_OS_FAMILY,
            'log_size_bytes'   => $logSize,
            'requests_today'   => $reqToday,
            'uptime_label'     => 'Online',
        ]);
    }

    public function listIncidents(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        [$page, $perPage, $offset] = $this->paginationParams($r);
        $items = $this->db->fetchAll(
            "SELECT i.*, u.name AS resolved_by_name, c.name AS created_by_name
             FROM system_incidents i
             LEFT JOIN users u ON u.id = i.resolved_by
             LEFT JOIN users c ON c.id = i.created_by
             ORDER BY i.created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $total = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM system_incidents");
        $this->paginate($res, $items, $total, $page, $perPage);
    }

    public function createIncident(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $errors = $r->validate(['title'=>'required|max:200','severity'=>'required']);
        if ($errors) { $this->error($res,'Validation failed',422,$errors); }
        $id = $this->db->insert('system_incidents', [
            'title'       => $this->sanitize($r->input('title')),
            'description' => $this->sanitize($r->input('description','') ?: ''),
            'severity'    => $r->input('severity','medium'),
            'status'      => 'open',
            'created_by'  => $u['sub'],
        ]);
        AuditLogger::log('incident_created','admin','incident',$id);
        $this->success($res, ['id'=>$id], 'Incident logged', 201);
    }

    public function resolveIncident(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $id = (int)$r->param('id');
        $this->db->update('system_incidents', [
            'status'      => 'resolved',
            'resolved_at' => date('Y-m-d H:i:s'),
            'resolved_by' => $u['sub'],
        ], ['id'=>$id]);
        AuditLogger::log('incident_resolved','admin','incident',$id);
        $this->success($res, null, 'Incident resolved');
    }

    // ══════════════════════════════════════════════════════════════
    // SECURITY
    // ══════════════════════════════════════════════════════════════
    public function securityStats(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $cid = $u['company'];
        // Failed login attempts last 24h
        $failedLogins = $this->db->fetchAll(
            "SELECT al.ip_address, al.description, al.created_at, u.name AS user_name, u.email
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE al.action IN('login_failed','login') AND al.created_at >= NOW()-INTERVAL 24 HOUR
             ORDER BY al.created_at DESC LIMIT 50"
        );
        $failedCount = (int)$this->db->fetchColumn(
            "SELECT COUNT(*) FROM audit_logs WHERE action='login_failed' AND created_at >= NOW()-INTERVAL 24 HOUR"
        );
        // Active sessions (refresh tokens not revoked)
        $sessions = $this->db->fetchAll(
            "SELECT rt.id, rt.device_info, rt.ip_address, rt.created_at, rt.expires_at,
                    u.id AS user_id, u.name, u.email, r.slug AS role
             FROM refresh_tokens rt
             JOIN users u ON u.id = rt.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE u.company_id=? AND rt.revoked_at IS NULL AND rt.expires_at > NOW()
             ORDER BY rt.created_at DESC LIMIT 50",
            [$cid]
        );
        // Locked accounts
        $locked = $this->db->fetchAll(
            "SELECT id, name, email, failed_login_attempts, locked_until
             FROM users WHERE company_id=? AND locked_until > NOW()",
            [$cid]
        );
        $this->success($res, [
            'failed_logins'  => $failedLogins,
            'failed_count'   => $failedCount,
            'active_sessions'=> $sessions,
            'locked_accounts'=> $locked,
        ]);
    }

    public function revokeSession(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $id = (int)$r->param('id');
        $this->db->update('refresh_tokens', ['revoked_at'=>date('Y-m-d H:i:s')], ['id'=>$id]);
        AuditLogger::log('session_revoked','admin','session',$id,null,null,'Session revoked by admin');
        $this->success($res, null, 'Session revoked');
    }

    public function revokeAllSessions(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $cid = $u['company'];
        $this->db->query(
            "UPDATE refresh_tokens rt JOIN users u ON u.id=rt.user_id
             SET rt.revoked_at=NOW() WHERE u.company_id=? AND rt.revoked_at IS NULL AND rt.user_id!=?",
            [$cid, $u['sub']]
        );
        AuditLogger::log('sessions_revoked_all','admin','session',null,null,null,'All sessions revoked by admin');
        $this->success($res, null, 'All sessions revoked');
    }

    public function unlockAccount(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $id = (int)$r->param('id');
        $this->db->update('users', ['locked_until'=>null,'failed_login_attempts'=>0], ['id'=>$id]);
        AuditLogger::log('account_unlocked','admin','user',$id);
        $this->success($res, null, 'Account unlocked');
    }

    public function getSecuritySettings(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        $keys = ['sec_force_https','sec_xframe','sec_csp','sec_rate_limit','sec_2fa',
                 'sec_session_expire','sec_audit_log','sec_pass_strength'];
        $result = [];
        foreach ($keys as $k) { $result[$k] = (bool)(int)$this->setting($k,'1'); }
        $this->success($res, $result);
    }

    public function saveSecuritySettings(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $keys = ['sec_force_https','sec_xframe','sec_csp','sec_rate_limit','sec_2fa',
                 'sec_session_expire','sec_audit_log','sec_pass_strength'];
        foreach ($keys as $k) {
            $v = $r->input($k);
            if ($v !== null) { $this->setSetting($k, $v ? '1':'0', $u['sub']); }
        }
        AuditLogger::log('security_settings_saved','admin','settings');
        $this->success($res, null, 'Security settings saved');
    }

    // ══════════════════════════════════════════════════════════════
    // BUG TRACKER
    // ══════════════════════════════════════════════════════════════
    public function listBugs(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        [$page, $perPage, $offset] = $this->paginationParams($r);
        $status = $r->query('status','');
        $where = '1=1'; $params = [];
        if ($status) { $where .= ' AND b.status=?'; $params[] = $status; }
        $items = $this->db->fetchAll(
            "SELECT b.*, u.name AS reported_by_name, a.name AS assigned_to_name
             FROM bug_reports b
             LEFT JOIN users u ON u.id = b.reported_by
             LEFT JOIN users a ON a.id = b.assigned_to
             WHERE {$where} ORDER BY b.created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        $total = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM bug_reports WHERE {$where}", $params);
        $this->paginate($res, $items, $total, $page, $perPage);
    }

    public function createBug(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $errors = $r->validate(['title'=>'required|max:250']);
        if ($errors) { $this->error($res,'Validation failed',422,$errors); }
        $id = $this->db->insert('bug_reports', [
            'title'       => $this->sanitize($r->input('title')),
            'severity'    => $r->input('severity','medium'),
            'module'      => $this->sanitize($r->input('module','') ?: ''),
            'steps'       => $this->sanitize($r->input('steps','') ?: ''),
            'status'      => 'open',
            'reported_by' => $u['sub'],
        ]);
        AuditLogger::log('bug_reported','admin','bug',$id);
        $this->success($res, ['id'=>$id], 'Bug reported', 201);
    }

    public function updateBug(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $id = (int)$r->param('id');
        $data = ['updated_at'=>date('Y-m-d H:i:s')];
        if ($r->input('status')) { $data['status'] = $r->input('status'); }
        if ($r->input('status') === 'resolved') { $data['resolved_at'] = date('Y-m-d H:i:s'); }
        if ($r->input('assigned_to')) { $data['assigned_to'] = (int)$r->input('assigned_to'); }
        $this->db->update('bug_reports', $data, ['id'=>$id]);
        AuditLogger::log('bug_updated','admin','bug',$id);
        $this->success($res, null, 'Bug updated');
    }

    public function deleteBug(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        $id = (int)$r->param('id');
        $this->db->delete('bug_reports', ['id'=>$id]);
        $this->success($res, null, 'Bug deleted');
    }

    // ══════════════════════════════════════════════════════════════
    // SYSTEM SETTINGS (general)
    // ══════════════════════════════════════════════════════════════
    public function getSettings(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        $rows = $this->db->fetchAll("SELECT `key`,`value`,`updated_at` FROM system_settings ORDER BY `key`");
        $map = [];
        foreach ($rows as $row) { $map[$row['key']] = $row['value']; }
        $this->success($res, $map);
    }

    public function saveSetting(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $key = $r->input('key'); $value = $r->input('value');
        if (!$key) { $this->error($res,'key required',422); }
        $this->setSetting($key, $value, $u['sub']);
        $this->success($res, null, 'Setting saved');
    }

    // ══════════════════════════════════════════════════════════════
    // USER MANAGEMENT (enhanced)
    // ══════════════════════════════════════════════════════════════
    public function toggleUserActive(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $id = (int)$r->param('id');
        $row = $this->db->fetchOne("SELECT id,is_active,name FROM users WHERE id=?",[$id]);
        if (!$row) { $this->error($res,'User not found',404); }
        $new = $row['is_active'] ? 0 : 1;
        $this->db->update('users',['is_active'=>$new],['id'=>$id]);
        AuditLogger::log($new?'user_activated':'user_deactivated','admin','user',$id);
        $this->success($res,['is_active'=>(bool)$new],$new?'User activated':'User deactivated');
    }

    public function getUser(Request $r, Response $res): never {
        $this->adminUser($r, $res);
        $id = (int)$r->param('id');
        $user = $this->db->fetchOne(
            "SELECT u.id,u.name,u.email,u.phone,u.is_active,u.last_login_at,
                    u.failed_login_attempts,u.locked_until,u.must_change_password,
                    u.created_at, r.slug AS role, r.name AS role_name,
                    h.name AS home_name
             FROM users u JOIN roles r ON r.id=u.role_id
             LEFT JOIN homes h ON h.manager_id=u.id
             WHERE u.id=?", [$id]
        );
        if (!$user) { $this->error($res,'User not found',404); }
        $this->success($res, $user);
    }

    // ══════════════════════════════════════════════════════════════
    // AUTO-FIX ENGINE
    // ══════════════════════════════════════════════════════════════
    public function autoFix(Request $r, Response $res): never {
        $u = $this->adminUser($r, $res);
        $type = $r->input('type','all');
        $fixes = []; $errors = [];

        // Fix 1: unlock expired locked accounts
        if (in_array($type,['all','unlock_accounts'])) {
            try {
                $cnt = $this->db->query(
                    "UPDATE users SET locked_until=NULL,failed_login_attempts=0 WHERE locked_until IS NOT NULL AND locked_until <= NOW()"
                )->rowCount();
                $fixes[] = "Unlocked {$cnt} expired account lock(s)";
            } catch (\Throwable $e) { $errors[] = 'unlock_accounts: '.$e->getMessage(); }
        }

        // Fix 2: revoke expired refresh tokens
        if (in_array($type,['all','revoke_tokens'])) {
            try {
                $cnt = $this->db->query(
                    "UPDATE refresh_tokens SET revoked_at=NOW() WHERE expires_at <= NOW() AND revoked_at IS NULL"
                )->rowCount();
                $fixes[] = "Revoked {$cnt} expired token(s)";
            } catch (\Throwable $e) { $errors[] = 'revoke_tokens: '.$e->getMessage(); }
        }

        // Fix 3: clear error log if > 5MB
        if (in_array($type,['all','clear_large_log'])) {
            try {
                $logFile = BASE_PATH.'/storage/logs/php_errors.log';
                if (file_exists($logFile) && filesize($logFile) > 5*1024*1024) {
                    file_put_contents($logFile,'');
                    $fixes[] = 'Error log truncated (was >5MB)';
                } else {
                    $fixes[] = 'Error log OK (under 5MB limit)';
                }
            } catch (\Throwable $e) { $errors[] = 'clear_large_log: '.$e->getMessage(); }
        }

        // Fix 4: resolve ghost backup records (running > 1 hour = timed out)
        if (in_array($type,['all','ghost_backups'])) {
            try {
                $cnt = $this->db->query(
                    "UPDATE system_backups SET status='failed',error_msg='Timed out'
                     WHERE status='running' AND created_at <= NOW()-INTERVAL 1 HOUR"
                )->rowCount();
                $fixes[] = "Marked {$cnt} timed-out backup(s) as failed";
            } catch (\Throwable $e) { $errors[] = 'ghost_backups: '.$e->getMessage(); }
        }

        AuditLogger::log('autofix_run','admin','system',null,null,['type'=>$type,'fixes'=>count($fixes)],'Auto-fix ran');
        $this->success($res, ['fixes'=>$fixes,'errors'=>$errors,'total'=>count($fixes)]);
    }
}
