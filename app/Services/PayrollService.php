<?php
namespace App\Services;

use App\Core\Database;

/**
 * Kenya-compliant Payroll Processing Service
 * Implements KRA PAYE, NSSF, SHA, Housing Levy calculations
 */
class PayrollService {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function processPayroll(int $periodId, int $companyId): array {
        $period = $this->db->fetchOne(
            "SELECT * FROM payroll_periods WHERE id = ? AND company_id = ?", [$periodId, $companyId]
        );
        if (!$period) throw new \Exception("Payroll period not found");

        // Get statutory rates
        $rates    = $this->getStatutoryRates($companyId);
        $brackets = $this->getTaxBrackets($companyId, $period['end_date']);

        // Get all active employees with salary structures
        $employees = $this->db->fetchAll(
            "SELECT e.id AS employee_id, e.first_name, e.last_name, e.kra_pin, e.sha_number,
                    ss.basic_salary, ss.house_allowance, ss.transport_allowance,
                    ss.medical_allowance, ss.other_allowances,
                    el.id AS loan_id, el.monthly_deduction AS loan_deduction
             FROM employees e
             LEFT JOIN salary_structures ss ON ss.employee_id = e.id AND ss.is_active = 1
             LEFT JOIN employee_loans el ON el.employee_id = e.id AND el.status = 'active'
             WHERE e.company_id = ? AND e.employment_status = 'active'",
            [$companyId]
        );

        // Clear existing draft payslips for this period
        $this->db->query(
            "DELETE FROM payslips WHERE payroll_period_id = ? AND status = 'draft'", [$periodId]
        );

        $processed = 0;
        $totalGross = 0;
        $totalNet   = 0;

        foreach ($employees as $emp) {
            if (!$emp['basic_salary']) continue;

            $payslip    = $this->calculatePayslip($emp, $rates, $brackets);
            $totalGross += $payslip['gross_pay'];
            $totalNet   += $payslip['net_pay'];

            $this->db->insert('payslips', array_merge($payslip, [
                'payroll_period_id' => $periodId,
                'employee_id'       => $emp['employee_id'],
                'status'            => 'draft',
            ]));

            // Update loan balance if applicable
            if ($emp['loan_id'] && $payslip['loan_deduction'] > 0) {
                $this->db->query(
                    "UPDATE employee_loans SET balance = GREATEST(0, balance - ?) WHERE id = ?",
                    [$payslip['loan_deduction'], $emp['loan_id']]
                );
            }

            $processed++;
        }

        // Update period status
        $this->db->update('payroll_periods', ['status' => 'processing'], ['id' => $periodId]);

        return [
            'employees_processed' => $processed,
            'total_gross_pay'     => round($totalGross, 2),
            'total_net_pay'       => round($totalNet, 2),
            'period_id'           => $periodId,
        ];
    }

    private function calculatePayslip(array $emp, array $rates, array $brackets): array {
        $basic     = (float)($emp['basic_salary']         ?? 0);
        $house     = (float)($emp['house_allowance']      ?? 0);
        $transport = (float)($emp['transport_allowance']  ?? 0);
        $medical   = (float)($emp['medical_allowance']    ?? 0);
        $other     = (float)($emp['other_allowances']     ?? 0);
        $gross     = $basic + $house + $transport + $medical + $other;

        // --- NSSF (2024 Rates: 6% employee, 6% employer, capped at Tier I & II) ---
        $nssfEmployee = 0;
        $nssfEmployer = 0;
        if (isset($rates['nssf'])) {
            $nssfRate     = $rates['nssf'];
            $contribution = $gross * $nssfRate['employee_rate'];
            // NSSF 2024: Tier I = 6% on first KES 7,000; Tier II = 6% on next KES 29,000
            $tier1        = min($gross, 7000) * 0.06;
            $tier2        = min(max($gross - 7000, 0), 29000) * 0.06;
            $nssfEmployee = $tier1 + $tier2;
            $nssfEmployer = $nssfEmployee;
        }

        // --- Taxable Pay ---
        // Housing benefit = 15% of basic or actual (whichever is lower in KRA rules)
        $taxablePay = $gross - $nssfEmployee;


        // --- SHA (Social Health Authority — 2.75% of gross) ---
        $shaEmployee = 0;
        $shaEmployer = 0;
        if (isset($rates['sha'])) {
            $shaRate     = $rates['sha'];
            $shaEmployee = $gross * $shaRate['employee_rate'];
            $shaEmployer = $gross * $shaRate['employer_rate'];
        }

        // --- Insurance Relief (15% of SHA contribution) ---
        $insuranceRelief = $shaEmployee * 0.15;

        // --- PAYE (KRA Tax Brackets) ---
        $paye = $this->calculatePAYE($taxablePay, $brackets);
        $personalRelief = 2400; // KES 2,400/month
        $paye = max(0, $paye - ($personalRelief + $insuranceRelief));

        // --- Housing Levy (1.5% employee + 1.5% employer) ---
        $housingEmployee = 0;
        $housingEmployer = 0;
        if (isset($rates['housing_levy'])) {
            $hRate           = $rates['housing_levy'];
            $housingEmployee = $gross * $hRate['employee_rate'];
            $housingEmployer = $gross * $hRate['employer_rate'];
        }

        // --- Loan deduction ---
        $loanDeduction = (float)($emp['loan_deduction'] ?? 0);

        $totalDeductions = $paye + $nssfEmployee + $shaEmployee + $housingEmployee + $loanDeduction;
        $netPay          = $gross - $totalDeductions;

        return [
            'basic_salary'            => round($basic, 2),
            'house_allowance'         => round($house, 2),
            'transport_allowance'     => round($transport, 2),
            'medical_allowance'       => round($medical, 2),
            'other_allowances'        => round($other, 2),
            'gross_pay'               => round($gross, 2),
            'paye'                    => round($paye, 2),
            'nssf_employee'           => round($nssfEmployee, 2),
            'nssf_employer'           => round($nssfEmployer, 2),
            'sha_employee'            => round($shaEmployee, 2),
            'sha_employer'            => round($shaEmployer, 2),
            'housing_levy_employee'   => round($housingEmployee, 2),
            'housing_levy_employer'   => round($housingEmployer, 2),
            'loan_deduction'          => round($loanDeduction, 2),
            'total_deductions'        => round($totalDeductions, 2),
            'net_pay'                 => round($netPay, 2),
            'personal_relief'         => $personalRelief,
            'insurance_relief'        => round($insuranceRelief, 2),
        ];
    }

    private function calculatePAYE(float $taxablePay, array $brackets): float {
        $tax = 0.0;
        foreach ($brackets as $bracket) {
            $min  = (float)$bracket['min_income'];
            $max  = $bracket['max_income'] !== null ? (float)$bracket['max_income'] : PHP_FLOAT_MAX;
            $rate = (float)$bracket['rate'] / 100;

            if ($taxablePay <= $min) break;

            $taxableInBracket = min($taxablePay, $max) - $min;
            $tax             += $taxableInBracket * $rate;
        }
        return $tax;
    }

    public function generateP9(int $employeeId, int $year): array {
        $payslips = $this->db->fetchAll(
            "SELECT ps.*, pp.period_month, pp.period_year, pp.payment_date
             FROM payslips ps
             JOIN payroll_periods pp ON pp.id = ps.payroll_period_id
             WHERE ps.employee_id = ? AND pp.period_year = ? AND ps.status IN ('approved','paid')
             ORDER BY pp.period_month ASC",
            [$employeeId, $year]
        );

        $emp = $this->db->fetchOne(
            "SELECT e.*, CONCAT(e.first_name,' ',e.last_name) AS full_name,
                    c.name AS employer_name, c.tax_pin AS employer_pin
             FROM employees e JOIN companies c ON c.id = e.company_id WHERE e.id = ?",
            [$employeeId]
        );

        $totals = [
            'gross_pay'              => 0,
            'basic_salary'           => 0,
            'house_allowance'        => 0,
            'paye'                   => 0,
            'nssf_employee'          => 0,
            'sha_employee'           => 0,
            'housing_levy_employee'  => 0,
            'personal_relief'        => 0,
        ];

        $monthly = [];
        foreach ($payslips as $ps) {
            foreach (array_keys($totals) as $field) {
                $totals[$field] += (float)($ps[$field] ?? 0);
            }
            $monthly[] = [
                'month'       => date('M', mktime(0,0,0,$ps['period_month'],1,$year)),
                'gross_pay'   => $ps['gross_pay'],
                'paye'        => $ps['paye'],
                'net_pay'     => $ps['net_pay'],
            ];
        }

        return [
            'employee'     => $emp,
            'year'         => $year,
            'monthly'      => $monthly,
            'annual_totals'=> $totals,
        ];
    }

    private function getStatutoryRates(int $companyId): array {
        $rows = $this->db->fetchAll(
            "SELECT * FROM statutory_rates WHERE company_id = ? AND is_active = 1", [$companyId]
        );
        $rates = [];
        foreach ($rows as $r) { $rates[$r['type']] = $r; }
        return $rates;
    }

    private function getTaxBrackets(int $companyId, ?string $date = null): array {
        $date = $date ?: date('Y-m-d');
        return $this->db->fetchAll(
            "SELECT * FROM tax_brackets WHERE company_id = ? AND is_active = 1
             AND effective_from <= ?
             AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY min_income ASC",
            [$companyId, $date, $date]
        );
    }
}
