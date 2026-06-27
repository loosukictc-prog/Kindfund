<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Services\MonthlyReportService;

// Optionally override DB env here if needed
// $_ENV['DB_DATABASE'] = 'kindfund_erp';

echo "Running MonthlyReportService generateDraft test...\n";
try {
    $svc = new MonthlyReportService();
    $report = $svc->generateDraft(1, date('Y-m'));
    echo "Generated report id: " . ($report['id'] ?? 'n/a') . "\n";
    echo "Report stored at: storage/exports/monthly_reports/" . ($report['id'] ?? '') . ".json\n";
    echo json_encode($report, JSON_PRETTY_PRINT) . "\n";
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Backtrace: \n" . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "Done.\n";
