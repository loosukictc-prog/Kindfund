<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Helpers\AuditLogger;

class RecruitmentController extends BaseController {
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function jobs(Request $request, Response $response): never {
        $this->requireAuth($request, $response);
        $companyId = $this->currentUser($request)['company'];
        [$page, $perPage, $offset] = $this->paginationParams($request);

        $status = $request->query('status');
        $where  = "WHERE jp.company_id = ?";
        $params = [$companyId];

        if ($status) { $where .= " AND jp.status = ?"; $params[] = $status; }

        $total = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM job_postings jp {$where}", $params
        );

        $items = $this->db->fetchAll(
            "SELECT jp.*, d.name AS department_name, des.title AS designation_title,
                    (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_posting_id = jp.id) AS applications_count
             FROM job_postings jp
             LEFT JOIN departments d   ON d.id = jp.department_id
             LEFT JOIN designations des ON des.id = jp.designation_id
             {$where}
             ORDER BY jp.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        $this->paginate($response, $items, (int)$total, $page, $perPage);
    }

    public function storeJob(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin']);
        $errors = $request->validate(['title' => 'required', 'vacancies' => 'numeric']);
        if ($errors) $this->error($response, 'Validation failed', 422, $errors);

        $data      = $request->all();
        $companyId = $this->currentUser($request)['company'];
        $id = $this->db->insert('job_postings', [
            'company_id'      => $companyId,
            'department_id'   => $data['department_id'] ?? null,
            'title'           => $data['title'],
            'description'     => $data['description'] ?? null,
            'requirements'    => $data['requirements'] ?? null,
            'employment_type' => $data['employment_type'] ?? 'full_time',
            'vacancies'       => $data['vacancies'] ?? 1,
            'deadline'        => $data['deadline'] ?? null,
            'status'          => 'published',
            'created_by'      => $this->currentUser($request)['sub'],
        ]);

        AuditLogger::log('create_job', 'recruitment', 'job_posting', $id);
        $this->success($response, ['id' => $id], 'Job posted successfully', 201);
    }

    public function applications(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','hr_admin']);
        $jobId = (int)$request->param('jobId');
        $apps  = $this->db->fetchAll(
            "SELECT * FROM job_applications WHERE job_posting_id = ? ORDER BY applied_at DESC",
            [$jobId]
        );
        $this->success($response, $apps);
    }
}
