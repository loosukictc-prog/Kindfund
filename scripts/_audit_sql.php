<?php
$sql = file_get_contents(dirname(__DIR__).'/database/kindfund_erp.sql');
preg_match_all('/CREATE TABLE\s+`?(\w+)`?/i', $sql, $m);
$all = $m[1];
$unique = array_unique($all); sort($unique);

echo "=== Tables defined in kindfund_erp.sql (".count($unique).") ===\n";
foreach($unique as $t) echo "  $t\n";

$counts = array_count_values($all);
echo "\n=== DUPLICATES ===\n";
$dups = 0;
foreach($counts as $t => $c) {
    if($c > 1) { echo "  $t  x$c\n"; $dups++; }
}
if(!$dups) echo "  None\n";

// Tables in SQL but NOT in live DB (57 live tables)
$live = ['alerts','assets','attendance_records','audit_logs','branches','budgets',
'child_case_notes','child_enrollments','child_guardians','child_medical_records',
'children','companies','cost_centers','departments','designations','documents',
'donations','donors','employee_bank_accounts','employee_contracts','employee_documents',
'employee_emergency_contacts','employee_loans','employees','expense_categories',
'expense_requests','home_assets','home_financials','home_food_programs','home_vehicles',
'homes','job_applications','job_postings','leave_balances','leave_requests','leave_types',
'maintenance_requests','notifications','password_reset_tokens','payments','payroll_periods',
'payslips','permissions','proposals','public_holidays','refresh_tokens','role_permissions',
'roles','salary_grades','salary_structures','school_fee_payments','school_terms','schools',
'shifts','statutory_rates','tax_brackets','users'];

echo "\n=== In SQL but NOT in live DB ===\n";
$missing = 0;
foreach($unique as $t) {
    if(!in_array($t,$live)) { echo "  $t\n"; $missing++; }
}
if(!$missing) echo "  None\n";

echo "\n=== In live DB but NOT in kindfund_erp.sql ===\n";
$extra = 0;
foreach($live as $t) {
    if(!in_array($t,$unique)) { echo "  $t\n"; $extra++; }
}
if(!$extra) echo "  None\n";
