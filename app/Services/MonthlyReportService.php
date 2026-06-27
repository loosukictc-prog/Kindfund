<?php
namespace App\Services;

use App\Core\Database;

class MonthlyReportService {
    private string $baseDir;
    private Database $db;

    public function __construct() {
        $this->baseDir = __DIR__ . '/../../storage/exports/monthly_reports';
        if (!is_dir($this->baseDir)) mkdir($this->baseDir, 0755, true);
        $this->db = Database::getInstance();
    }

    public function generateDraft(int $companyId, string $period): array {
        $data = $this->collectData($companyId, $period);
        // Simple AI placeholder: build an executive summary
        $summary = 'This is an auto-generated executive summary for ' . $period . '.';
        $report = [
            'id' => uniqid('mr_'),
            'company_id' => $companyId,
            'period' => $period,
            'status' => 'draft',
            'generated_at' => date('c'),
            'executive_summary' => $summary,
            'data' => $data,
            'comments' => [],
            'history' => [],
        ];
        $this->saveReportFile($report['id'], $report);
        return $report;
    }

    public function listReports(int $companyId): array {
        $idx = $this->indexFilePath();
        $items = [];
        if (file_exists($idx)) {
            $all = json_decode(file_get_contents($idx), true) ?: [];
            foreach ($all as $r) if ((int)($r['company_id'] ?? 0) === (int)$companyId) $items[] = $r;
        }
        return $items;
    }

    public function getReport(int $companyId, string $id): ?array {
        $path = $this->reportPath($id);
        if (!file_exists($path)) return null;
        $r = json_decode(file_get_contents($path), true);
        if ((int)$r['company_id'] !== (int)$companyId) return null;
        return $r;
    }

    public function addManagerComments(int $companyId, string $id, string $comments, array $user): array {
        $r = $this->getReport($companyId, $id);
        if (!$r) return [];
        $r['comments'][] = ['by' => $user['sub'] ?? $user['id'] ?? 'unknown', 'role' => $user['role'] ?? '', 'text' => $comments, 'at' => date('c')];
        $r['status'] = 'manager_reviewed';
        $r['history'][] = ['when' => date('c'), 'by' => $user['sub'] ?? $user['id'] ?? 'unknown', 'action' => 'manager_review'];
        $this->saveReportFile($id, $r);
        return $r;
    }

    public function directorAction(int $companyId, string $id, string $action, string $notes, array $user): array {
        $r = $this->getReport($companyId, $id);
        if (!$r) return [];
        if ($action === 'approve') {
            $r['status'] = 'director_approved';
        } else {
            $r['status'] = 'director_requested_changes';
        }
        $r['director_notes'] = $notes;
        $r['history'][] = ['when' => date('c'), 'by' => $user['sub'] ?? $user['id'] ?? 'unknown', 'action' => 'director_'.$action];
        $this->saveReportFile($id, $r);
        return $r;
    }

    public function financeValidate(int $companyId, string $id, array $user): array {
        $r = $this->getReport($companyId, $id);
        if (!$r) return [];
        $r['finance_validated'] = true;
        $r['status'] = 'finance_validated';
        $r['history'][] = ['when' => date('c'), 'by' => $user['sub'] ?? $user['id'] ?? 'unknown', 'action' => 'finance_validated'];
        $this->saveReportFile($id, $r);
        return $r;
    }

    // Manager submits the report to Director for approval
    public function submitToDirector(int $companyId, string $id, array $user, string $note = ''): array {
        $r = $this->getReport($companyId, $id);
        if (!$r) return [];
        $r['status'] = 'submitted_to_director';
        $r['submitted_by'] = $user['sub'] ?? $user['id'] ?? 'unknown';
        $r['submitted_at'] = date('c');
        if (!empty($note)) $r['manager_submission_note'] = $note;
        $r['history'][] = ['when' => date('c'), 'by' => $user['sub'] ?? $user['id'] ?? 'unknown', 'action' => 'manager_submitted'];
        $this->saveReportFile($id, $r);
        return $r;
    }

    // Add an uploaded attachment to the report
    public function addAttachment(int $companyId, string $id, array $fileInfo, array $user): array {
        $r = $this->getReport($companyId, $id);
        if (!$r) return [];
        if (!isset($r['attachments'])) $r['attachments'] = [];
        $entry = [
            'filename' => $fileInfo['filename'] ?? '',
            'path'     => $fileInfo['path'] ?? '',
            'size'     => $fileInfo['size'] ?? 0,
            'mime'     => $fileInfo['mime'] ?? '',
            'uploaded_by' => $user['sub'] ?? $user['id'] ?? 'unknown',
            'uploaded_at' => date('c'),
        ];
        $r['attachments'][] = $entry;
        $r['history'][] = ['when' => date('c'), 'by' => $user['sub'] ?? $user['id'] ?? 'unknown', 'action' => 'attachment_added'];
        $this->saveReportFile($id, $r);
        return $entry;
    }

    public function finalizeReport(int $companyId, string $id): array {
        $r = $this->getReport($companyId, $id);
        if (!$r) return [];
        // create simple artifacts (placeholders)
        $pdf = $this->baseDir . '/' . $id . '.pdf';
        $doc = $this->baseDir . '/' . $id . '.docx';
        file_put_contents($pdf, "PDF placeholder for report {$id}\n" . json_encode($r, JSON_PRETTY_PRINT));
        file_put_contents($doc, "Word placeholder for report {$id}\n" . json_encode($r, JSON_PRETTY_PRINT));
        $r['artifacts'] = ['pdf' => basename($pdf), 'docx' => basename($doc)];
        $r['status'] = 'finalized';
        $r['finalized_at'] = date('c');
        $r['history'][] = ['when' => date('c'), 'action' => 'finalized'];
        $this->saveReportFile($id, $r);
        return $r;
    }

    private function saveReportFile(string $id, array $report): void {
        $path = $this->reportPath($id);
        file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT));
        // update index
        $idxPath = $this->indexFilePath();
        $all = [];
        if (file_exists($idxPath)) $all = json_decode(file_get_contents($idxPath), true) ?: [];
        // replace or add
        $found = false;
        foreach ($all as &$it) {
            if (($it['id'] ?? '') === $id) { $it = $report; $found = true; break; }
        }
        if (!$found) $all[] = $report;
        file_put_contents($idxPath, json_encode($all, JSON_PRETTY_PRINT));
    }

    private function reportPath(string $id): string {
        return $this->baseDir . '/' . $id . '.json';
    }

    private function indexFilePath(): string {
        return $this->baseDir . '/index.json';
    }

    // Best-effort data collection from existing modules
    private function collectData(int $companyId, string $period): array {
        $yearMonth = explode('-', $period);
        $year = (int)($yearMonth[0] ?? date('Y'));
        $month = (int)($yearMonth[1] ?? date('m'));
        $out = [];
        try {
            // Budgets
            $out['budgets'] = $this->db->fetchAll("SELECT id,title,amount,status FROM budgets WHERE company_id = ? LIMIT 200", [$companyId]);
        } catch (\Throwable $e) { $out['budgets'] = []; }
        try {
            // Payments
            $out['payments'] = $this->db->fetchAll("SELECT id,amount,status,created_at FROM payments WHERE company_id = ? AND MONTH(created_at)=? AND YEAR(created_at)=? LIMIT 500", [$companyId,$month,$year]);
        } catch (\Throwable $e) { $out['payments'] = []; }
        try {
            // Maintenance
            $out['maintenance'] = $this->db->fetchAll("SELECT id,title,status,cost,completed_at FROM maintenance_requests WHERE company_id = ? LIMIT 200", [$companyId]);
        } catch (\Throwable $e) { $out['maintenance'] = []; }
        try {
            // Proposals
            $out['proposals'] = $this->db->fetchAll("SELECT id,title,status,funding_requested FROM proposals WHERE company_id = ? LIMIT 200", [$companyId]);
        } catch (\Throwable $e) { $out['proposals'] = []; }
        return $out;
    }
}
