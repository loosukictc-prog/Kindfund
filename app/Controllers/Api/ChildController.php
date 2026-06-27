<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;

class ChildController extends BaseController {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function index(Request $request, Response $response): never {
        $user = $this->requireAuth($request, $response);
        [$page, $perPage, $offset] = $this->paginationParams($request);

        $search   = '%' . $request->query('search', '') . '%';
        $homeId   = $request->query('home_id');
        $status   = $request->query('status', 'active');

        if ($user['role'] === 'home_manager') {
            $managedHomeId = $this->db->fetchColumn("SELECT id FROM homes WHERE manager_id = ?", [$user['sub']]);
            $homeId = $managedHomeId ?: -1;
        }

        $params   = [$status, $search, $search];
        $homeFilter = '';
        if ($homeId) { $homeFilter = " AND c.home_id = ?"; $params[] = (int)$homeId; }

        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM children c
             WHERE c.status = ? AND (c.first_name LIKE ? OR c.last_name LIKE ?){$homeFilter}",
            $params
        );
        $items = $this->db->fetchAll(
            "SELECT c.id, c.child_number, c.first_name, c.middle_name, c.last_name, c.gender,
                    c.date_of_birth, c.estimated_age, c.admission_date, c.status,
                    c.photo, c.disability, h.name AS home_name, b.name AS branch_name,
                    (SELECT s.name FROM schools s
                     JOIN child_enrollments ce ON ce.school_id = s.id
                     WHERE ce.child_id = c.id AND ce.is_current = 1 LIMIT 1) AS current_school,
                    (SELECT ce.class_name FROM child_enrollments ce
                     WHERE ce.child_id = c.id AND ce.is_current = 1 LIMIT 1) AS current_class
             FROM children c
             JOIN homes h ON h.id = c.home_id
             LEFT JOIN branches b ON b.id = h.branch_id
             WHERE c.status = ? AND (c.first_name LIKE ? OR c.last_name LIKE ?){$homeFilter}
             ORDER BY c.first_name ASC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function show(Request $request, Response $response): never {
        $this->requireAuth($request, $response);
        $id = (int)$request->param('id');

        $child = $this->db->fetchOne(
            "SELECT c.*, h.name AS home_name, b.name AS branch_name,
                    comp.name AS company_name
             FROM children c
             JOIN homes h ON h.id = c.home_id
             LEFT JOIN branches b ON b.id = h.branch_id
             JOIN companies comp ON comp.id = c.company_id
             WHERE c.id = ?",
            [$id]
        );
        if (!$child) $this->error($response, 'Child not found', 404);

        // Restrict HIV status — only medical/admin roles
        $currentUser = $this->currentUser($request);
        $medRoles    = ['super_admin','hr_admin','child_welfare'];
        if (!in_array($currentUser['role'] ?? '', $medRoles)) {
            unset($child['hiv_status']);
        }

        $child['guardians']       = $this->db->fetchAll("SELECT * FROM child_guardians WHERE child_id = ?", [$id]);
        $child['enrollments']     = $this->db->fetchAll(
            "SELECT ce.*, s.name AS school_name, s.type AS school_type
             FROM child_enrollments ce JOIN schools s ON s.id = ce.school_id WHERE ce.child_id = ?", [$id]
        );
        $child['fee_payments']    = $this->db->fetchAll(
            "SELECT fp.*, s.name AS school_name
             FROM school_fee_payments fp JOIN schools s ON s.id = fp.school_id WHERE fp.child_id = ?", [$id]
        );
        $child['medical_records'] = $this->db->fetchAll(
            "SELECT id, record_date, type, diagnosis, treatment, hospital, cost, follow_up_date
             FROM child_medical_records WHERE child_id = ? ORDER BY record_date DESC", [$id]
        );
        $child['case_notes'] = $this->db->fetchAll(
            "SELECT cn.*, u.name AS recorded_by_name
             FROM child_case_notes cn JOIN users u ON u.id = cn.recorded_by
             WHERE cn.child_id = ? AND (cn.is_confidential = 0 OR ? IN ('super_admin','hr_admin','child_welfare'))
             ORDER BY cn.note_date DESC",
            [$id, $currentUser['role'] ?? '']
        );

        AuditLogger::log('view', 'children', 'child', $id);
        $this->success($response, $child);
    }

    public function store(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','child_welfare','director']);
        $errors = $request->validate([
            'first_name'     => 'required|max:80',
            'last_name'      => 'required|max:80',
            'gender'         => 'required',
            'home_id'        => 'required|numeric',
            'admission_date' => 'required',
        ]);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data      = $request->all();
        $companyId = $this->currentUser($request)['company'];
        $count     = $this->db->fetchColumn("SELECT COUNT(*) FROM children WHERE company_id = ?", [$companyId]);
        $childNumber = 'KFC-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);

        $id = $this->db->insert('children', [
            'home_id'           => (int)$data['home_id'],
            'company_id'        => $companyId,
            'child_number'      => $childNumber,
            'first_name'        => trim($data['first_name']),
            'middle_name'       => $data['middle_name'] ?? null,
            'last_name'         => trim($data['last_name']),
            'gender'            => $data['gender'],
            'date_of_birth'     => $data['date_of_birth'] ?? null,
            'estimated_age'     => $data['estimated_age'] ?? null,
            'admission_date'    => $data['admission_date'],
            'admission_reason'  => $data['admission_reason'] ?? null,
            'status'            => 'active',
            'birth_county'      => $data['birth_county'] ?? null,
            'religion'          => $data['religion'] ?? null,
            'disability'        => (int)($data['disability'] ?? 0),
            'blood_group'       => $data['blood_group'] ?? null,
            'notes'             => $data['notes'] ?? null,
            'created_by'        => $this->currentUser($request)['sub'],
        ]);

        AuditLogger::log('create', 'children', 'child', $id, null, ['child_number' => $childNumber]);
        $this->success($response, ['id' => $id, 'child_number' => $childNumber], 'Child record created', 201);
    }

    public function update(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','child_welfare','director']);
        $id  = (int)$request->param('id');
        $old = $this->db->fetchOne("SELECT * FROM children WHERE id = ?", [$id]);
        if (!$old) $this->error($response, 'Child not found', 404);

        $allowed = ['first_name','middle_name','last_name','gender','date_of_birth','estimated_age',
                    'home_id','status','discharge_date','discharge_reason','religion','disability',
                    'disability_description','blood_group','notes','photo'];
        $update  = array_filter($request->all(), fn($k) => in_array($k, $allowed), ARRAY_FILTER_USE_KEY);

        $this->db->update('children', $update, ['id' => $id]);
        AuditLogger::log('update', 'children', 'child', $id, $old, $update);
        $this->success($response, null, 'Child record updated');
    }

    public function addCaseNote(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin','child_welfare']);
        $childId = (int)$request->param('id');
        $errors  = $request->validate(['note' => 'required', 'category' => 'required']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data = $request->all();
        $id   = $this->db->insert('child_case_notes', [
            'child_id'       => $childId,
            'category'       => $data['category'],
            'note'           => $data['note'],
            'note_date'      => $data['note_date'] ?? date('Y-m-d'),
            'is_confidential'=> (int)($data['is_confidential'] ?? 0),
            'recorded_by'    => $this->currentUser($request)['sub'],
        ]);
        AuditLogger::log('add_case_note', 'children', 'child', $childId);
        $this->success($response, ['id' => $id], 'Case note added', 201);
    }

    public function stats(Request $request, Response $response): never {
        $this->requireAuth($request, $response);
        $companyId = $this->currentUser($request)['company'];

        $stats = $this->db->fetchOne(
            "SELECT
                COUNT(*) AS total_children,
                SUM(status='active') AS active_children,
                SUM(status='discharged') AS discharged,
                SUM(status='transferred') AS transferred,
                SUM(gender='male') AS boys,
                SUM(gender='female') AS girls,
                SUM(disability=1) AS with_disability
             FROM children WHERE company_id = ?",
            [$companyId]
        );
        $byHome = $this->db->fetchAll(
            "SELECT h.name AS home_name, COUNT(c.id) AS children_count
             FROM homes h LEFT JOIN children c ON c.home_id = h.id AND c.status = 'active'
             WHERE h.company_id = ? GROUP BY h.id ORDER BY h.name",
            [$companyId]
        );
        $this->success($response, ['summary' => $stats, 'by_home' => $byHome]);
    }
}
