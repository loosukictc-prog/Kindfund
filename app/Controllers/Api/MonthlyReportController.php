<?php
namespace App\Controllers\Api;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\AuditLogger;
use App\Services\MonthlyReportService;

class MonthlyReportController extends BaseController {
    private MonthlyReportService $svc;

    public function __construct() {
        $this->svc = new MonthlyReportService();
    }

    // Generate a draft report (AI placeholder)
    public function generateDraft(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','director','home_manager']);
        $companyId = $this->currentUser($request)['company'];
        $period    = $request->input('period', date('Y-m'));
        $report    = $this->svc->generateDraft($companyId, $period);
        AuditLogger::log('generate_draft', 'monthly_reports', 'report', $report['id'] ?? null, null, $report, 'Generated draft monthly report');
        $this->success($response, $report, 'Draft generated');
    }

    // List reports
    public function index(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','director','home_manager','finance_officer','auditor']);
        $companyId = $this->currentUser($request)['company'];
        $items = $this->svc->listReports($companyId);
        $this->success($response, $items);
    }

    // Get a single report
    public function show(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','director','home_manager','finance_officer','auditor']);
        $companyId = $this->currentUser($request)['company'];
        $id = $request->param('id');
        $report = $this->svc->getReport($companyId, $id);
        if (!$report) $this->error($response, 'Report not found', 404);
        $this->success($response, $report);
    }

    // Manager review: add comments/changes
    public function managerReview(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager','super_admin']);
        $companyId = $this->currentUser($request)['company'];
        $id = $request->param('id');
        $comments = $request->input('comments', '');
        $updated = $this->svc->addManagerComments($companyId, $id, $comments, $this->currentUser($request));
        AuditLogger::log('manager_review', 'monthly_reports', 'report', $id, null, ['comments'=>$comments], 'Manager reviewed report');
        $this->success($response, $updated, 'Manager review saved');
    }

    // Manager submits a draft to Director
    public function managerSubmit(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager','super_admin']);
        $companyId = $this->currentUser($request)['company'];
        $id = $request->param('id');
        $note = $request->input('note', '');
        $res = $this->svc->submitToDirector($companyId, $id, $this->currentUser($request), $note);
        AuditLogger::log('manager_submit', 'monthly_reports', 'report', $id, null, ['note'=>$note], 'Manager submitted report to Director');
        $this->success($response, $res, 'Submitted to Director');
    }

    // Upload attachment for a report (manager)
    public function uploadAttachment(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['home_manager','super_admin']);
        $companyId = $this->currentUser($request)['company'];
        $id = $request->param('id');
        if (empty($_FILES['file'])) {
            $this->error($response, 'No file uploaded', 400);
        }
        $file = $_FILES['file'];
        try {
            $uploader = new \App\Services\FileUploadService();
            // store under monthly_reports/<report id>
            $folder = 'monthly_reports/' . $id;
            $info = $uploader->upload($file, $folder, $this->currentUser($request)['sub'] ?? $this->currentUser($request)['id'] ?? null);
            $entry = $this->svc->addAttachment($companyId, $id, $info, $this->currentUser($request));
            AuditLogger::log('attachment_upload', 'monthly_reports', 'report', $id, null, $entry, 'Uploaded attachment');
            $this->success($response, $entry, 'Uploaded');
        } catch (\Throwable $e) {
            $this->error($response, 'Upload failed: ' . $e->getMessage(), 500);
        }
    }

    // Director approval or request changes
    public function directorAction(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['director','super_admin']);
        $companyId = $this->currentUser($request)['company'];
        $id = $request->param('id');
        $action = $request->input('action', 'approve'); // approve|request_changes
        $notes  = $request->input('notes', '');
        $res = $this->svc->directorAction($companyId, $id, $action, $notes, $this->currentUser($request));
        AuditLogger::log('director_action', 'monthly_reports', 'report', $id, null, ['action'=>$action,'notes'=>$notes], 'Director action on report');
        $this->success($response, $res, 'Director action recorded');
    }

    // Finance validation of figures
    public function financeValidate(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['finance_officer','super_admin']);
        $companyId = $this->currentUser($request)['company'];
        $id = $request->param('id');
        $validated = $this->svc->financeValidate($companyId, $id, $this->currentUser($request));
        AuditLogger::log('finance_validate', 'monthly_reports', 'report', $id, null, null, 'Finance validated financial figures');
        $this->success($response, $validated, 'Finance validated');
    }

    // Finalize report: generate PDF/Word placeholders and archive
    public function finalize(Request $request, Response $response): never {
        $this->requireRole($request, $response, ['super_admin','director']);
        $companyId = $this->currentUser($request)['company'];
        $id = $request->param('id');
        $artifact = $this->svc->finalizeReport($companyId, $id);
        AuditLogger::log('finalize_report', 'monthly_reports', 'report', $id, null, $artifact, 'Finalized report and generated artifacts');
        $this->success($response, $artifact, 'Report finalized');
    }
}
