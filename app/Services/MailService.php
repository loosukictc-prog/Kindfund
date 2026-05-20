<?php
namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailService {
    public function send(string $to, string $toName, string $subject, string $body, string $altBody = ''): bool {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $_ENV['MAIL_HOST']     ?? 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $_ENV['MAIL_USERNAME']  ?? '';
            $mail->Password   = $_ENV['MAIL_PASSWORD']  ?? '';
            $mail->SMTPSecure = $_ENV['MAIL_ENCRYPTION'] ?? PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)($_ENV['MAIL_PORT'] ?? 587);
            $mail->setFrom($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@kindfund.com', $_ENV['MAIL_FROM_NAME'] ?? 'Kindfund ERP');
            $mail->addAddress($to, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $this->wrapHtml($subject, $body);
            $mail->AltBody = $altBody ?: strip_tags($body);
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("MailService error: " . $e->getMessage());
            return false;
        }
    }

    private function wrapHtml(string $subject, string $body): string {
        return <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8">
<style>body{font-family:Inter,Arial,sans-serif;background:#F0F4FA;margin:0;padding:20px}
.container{max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.08)}
.header{background:linear-gradient(135deg,#1E50D5,#7C3AED);padding:28px 32px;color:#fff}
.header h1{font-size:22px;margin:0;font-weight:700}.header p{font-size:13px;opacity:.8;margin:4px 0 0}
.body{padding:32px}.footer{padding:20px 32px;background:#F8FAFC;font-size:12px;color:#94A3B8;text-align:center}
.btn{display:inline-block;padding:12px 24px;background:#1E50D5;color:#fff;text-decoration:none;border-radius:8px;font-weight:600}
</style></head><body>
<div class="container">
  <div class="header"><h1>Kindfund ERP</h1><p>Children's Home Management System</p></div>
  <div class="body">{$body}</div>
  <div class="footer">© 2025 Kindfund Children's Home · This is an automated message</div>
</div></body></html>
HTML;
    }

    public function sendPayslip(array $employee, array $payslip, string $periodName): bool {
        $body = "
        <h2>Payslip for {$periodName}</h2>
        <p>Dear {$employee['first_name']},</p>
        <p>Please find your payslip details for <strong>{$periodName}</strong> below.</p>
        <table style='width:100%;border-collapse:collapse;font-size:14px'>
            <tr style='background:#F0F4FA'><td style='padding:10px;font-weight:600'>Gross Pay</td><td style='padding:10px;text-align:right'>KES " . number_format($payslip['gross_pay'], 2) . "</td></tr>
            <tr><td style='padding:10px;color:#DC2626'>PAYE</td><td style='padding:10px;text-align:right;color:#DC2626'>- KES " . number_format($payslip['paye'], 2) . "</td></tr>
            <tr><td style='padding:10px;color:#DC2626'>NSSF</td><td style='padding:10px;text-align:right;color:#DC2626'>- KES " . number_format($payslip['nssf_employee'], 2) . "</td></tr>
            <tr><td style='padding:10px;color:#DC2626'>SHA</td><td style='padding:10px;text-align:right;color:#DC2626'>- KES " . number_format($payslip['sha_employee'], 2) . "</td></tr>
            <tr><td style='padding:10px;color:#DC2626'>Housing Levy</td><td style='padding:10px;text-align:right;color:#DC2626'>- KES " . number_format($payslip['housing_levy_employee'], 2) . "</td></tr>
            <tr style='background:#D1FAE5;font-weight:700'><td style='padding:10px'>NET PAY</td><td style='padding:10px;text-align:right;color:#059669'>KES " . number_format($payslip['net_pay'], 2) . "</td></tr>
        </table>
        <p style='margin-top:20px;font-size:12px;color:#94A3B8'>This is a system-generated payslip. Please log in to ERP to view the full details.</p>";
        return $this->send($employee['email'], $employee['first_name'] . ' ' . $employee['last_name'], "Payslip — {$periodName}", $body);
    }

    public function sendPasswordReset(string $to, string $name, string $resetUrl): bool {
        $body = "<h2>Password Reset Request</h2><p>Hi {$name},</p><p>We received a request to reset your Kindfund ERP password. Click the button below to set a new password.</p>
        <p style='text-align:center;margin:28px 0'><a href='{$resetUrl}' class='btn'>Reset Password</a></p>
        <p style='font-size:12px;color:#94A3B8'>This link expires in 1 hour. If you didn't request this, please ignore this email.</p>";
        return $this->send($to, $name, 'Reset Your Kindfund ERP Password', $body);
    }
}
