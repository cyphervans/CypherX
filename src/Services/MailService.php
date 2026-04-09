<?php
namespace CypherX\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailService
{
    private PHPMailer $mail;

    public function __construct()
    {
        $this->mail = new PHPMailer(true);
        $this->mail->isSMTP();
        $this->mail->Host       = $_ENV['MAIL_HOST'];
        $this->mail->SMTPAuth   = true;
        $this->mail->Username   = $_ENV['MAIL_USERNAME'];
        $this->mail->Password   = $_ENV['MAIL_PASSWORD'];
        $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $this->mail->Port       = (int)$_ENV['MAIL_PORT'];
        $this->mail->setFrom($_ENV['MAIL_USERNAME'], $_ENV['MAIL_FROM_NAME']);
        $this->mail->isHTML(true);
    }

    public function send(string $to, string $name, string $subject, string $body): bool
    {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($to, $name);
            $this->mail->Subject = $subject;
            $this->mail->Body    = $this->wrap($subject, $body);
            $this->mail->AltBody = strip_tags($body);
            $this->mail->send();
            return true;
        } catch (Exception $e) {
            error_log('MailService error: ' . $e->getMessage());
            return false;
        }
    }

    // ── Notification templates ────────────────────────────

    public function newEnquiry(array $enquiry): bool
    {
        $body = "
            <h2 style='color:#fff;margin-bottom:8px'>New Enquiry Received</h2>
            <p style='color:#9a8f85;margin-bottom:20px'>Someone submitted a contact form on CypherX.</p>
            <table style='width:100%;border-collapse:collapse'>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840;width:120px'>Name</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#fff;font-weight:600'>{$enquiry['name']}</td></tr>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840'>Email</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#fff'>{$enquiry['email']}</td></tr>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840'>Phone</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#fff'>" . ($enquiry['phone'] ?? '—') . "</td></tr>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840'>Company</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#fff'>" . ($enquiry['company'] ?? '—') . "</td></tr>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840'>Service</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#2A7DE1;font-weight:600'>" . ($enquiry['service'] ?? '—') . "</td></tr>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840'>Budget</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#fff'>" . ($enquiry['budget'] ?? '—') . "</td></tr>
                <tr><td style='padding:10px 0;color:#524840'>Message</td><td style='padding:10px 0;color:#fff'>{$enquiry['message']}</td></tr>
            </table>
            <a href='" . $_ENV['APP_URL'] . "/admin/enquiries.php' style='display:inline-block;margin-top:24px;padding:12px 24px;background:#2A7DE1;color:#fff;text-decoration:none;border-radius:8px;font-weight:600'>View in Dashboard</a>
        ";
        return $this->send($_ENV['ADMIN_EMAIL'], $_ENV['ADMIN_NAME'], 'New Enquiry: ' . $enquiry['name'], $body);
    }

    public function paymentReceived(array $payment, array $invoice, array $client): bool
    {
        // Notify admin
        $adminBody = "
            <h2 style='color:#fff;margin-bottom:8px'>Payment Received!</h2>
            <p style='color:#9a8f85;margin-bottom:20px'>A client has made a payment via M-Pesa.</p>
            <table style='width:100%;border-collapse:collapse'>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840;width:140px'>Client</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#fff;font-weight:600'>{$client['name']}</td></tr>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840'>Invoice</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#fff'>{$invoice['invoice_number']}</td></tr>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840'>Amount</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#4caf7d;font-weight:700;font-size:18px'>KES " . number_format((float)$payment['amount_kes'], 2) . "</td></tr>
                <tr><td style='padding:10px 0;color:#524840'>M-Pesa Receipt</td><td style='padding:10px 0;color:#fff;font-weight:600'>{$payment['mpesa_receipt']}</td></tr>
            </table>
            <a href='" . $_ENV['APP_URL'] . "/admin/invoice-detail.php?id={$invoice['id']}' style='display:inline-block;margin-top:24px;padding:12px 24px;background:#4caf7d;color:#fff;text-decoration:none;border-radius:8px;font-weight:600'>View Invoice</a>
        ";
        $this->send($_ENV['ADMIN_EMAIL'], $_ENV['ADMIN_NAME'], 'Payment Received: KES ' . number_format((float)$payment['amount_kes'], 2), $adminBody);

        // Notify client
        $clientBody = "
            <h2 style='color:#fff;margin-bottom:8px'>Payment Confirmed ✓</h2>
            <p style='color:#9a8f85;margin-bottom:20px'>Hi {$client['name']}, we have received your payment. Thank you!</p>
            <table style='width:100%;border-collapse:collapse'>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840;width:140px'>Invoice</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#fff'>{$invoice['invoice_number']}</td></tr>
                <tr><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#524840'>Amount Paid</td><td style='padding:10px 0;border-bottom:1px solid #1e1e1e;color:#4caf7d;font-weight:700;font-size:18px'>KES " . number_format((float)$payment['amount_kes'], 2) . "</td></tr>
                <tr><td style='padding:10px 0;color:#524840'>M-Pesa Receipt</td><td style='padding:10px 0;color:#fff;font-weight:600'>{$payment['mpesa_receipt']}</td></tr>
            </table>
            <a href='" . $_ENV['APP_URL'] . "/portal/invoices.php' style='display:inline-block;margin-top:24px;padding:12px 24px;background:#2A7DE1;color:#fff;text-decoration:none;border-radius:8px;font-weight:600'>View in Portal</a>
        ";
        return $this->send($client['email'], $client['name'], 'Payment Confirmed - CypherX', $clientBody);
    }

    public function passwordReset(string $email, string $name, string $token): bool
    {
        $link = $_ENV['APP_URL'] . '/reset-password.php?token=' . $token;
        $body = "
            <h2 style='color:#fff;margin-bottom:8px'>Reset Your Password</h2>
            <p style='color:#9a8f85;margin-bottom:20px'>Hi $name, you requested a password reset for your CypherX account.</p>
            <p style='color:#9a8f85;margin-bottom:24px'>Click the button below to set a new password. This link expires in <strong style='color:#fff'>1 hour</strong>.</p>
            <a href='$link' style='display:inline-block;padding:12px 28px;background:#2A7DE1;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;font-size:15px'>Reset Password</a>
            <p style='color:#524840;margin-top:20px;font-size:12px'>If you didn't request this, ignore this email. Your password will remain unchanged.</p>
            <p style='color:#524840;font-size:12px;margin-top:8px'>Link: $link</p>
        ";
        return $this->send($email, $name, 'Password Reset - CypherX', $body);
    }

    public function welcomeClient(array $user): bool
    {
        $body = "
            <h2 style='color:#fff;margin-bottom:8px'>Welcome to CypherX! 🎉</h2>
            <p style='color:#9a8f85;margin-bottom:20px'>Hi {$user['name']}, your CypherX client account has been created successfully.</p>
            <p style='color:#9a8f85;margin-bottom:24px'>You can now access your client portal to track projects, view invoices, and make payments.</p>
            <a href='" . $_ENV['APP_URL'] . "/portal/login.php' style='display:inline-block;padding:12px 28px;background:#2A7DE1;color:#fff;text-decoration:none;border-radius:8px;font-weight:600'>Access Your Portal</a>
            <p style='color:#524840;margin-top:24px;font-size:12px'>Login with your email: {$user['email']}</p>
        ";
        return $this->send($user['email'], $user['name'], 'Welcome to CypherX Client Portal', $body);
    }

    // ── Email wrapper template ────────────────────────────
    private function wrap(string $title, string $content): string
    {
        return "<!DOCTYPE html><html><head><meta charset='UTF-8'/></head>
        <body style='margin:0;padding:0;background:#080808;font-family:Inter,Arial,sans-serif'>
        <table width='100%' cellpadding='0' cellspacing='0' style='background:#080808;padding:40px 20px'>
          <tr><td align='center'>
            <table width='600' cellpadding='0' cellspacing='0' style='background:#161616;border-radius:16px;overflow:hidden;border:1px solid #1e1e1e'>
              <tr><td style='background:linear-gradient(135deg,#0d1f3c,#1a3a6b);padding:28px 36px;border-bottom:2px solid #2A7DE1'>
                <table width='100%'><tr>
                  <td><span style='font-size:20px;font-weight:800;color:#fff;letter-spacing:-.5px'>Cypher<span style='color:#2A7DE1'>X</span></span></td>
                  <td align='right'><span style='font-size:11px;color:#9a8f85'>IT Solutions · Nairobi</span></td>
                </tr></table>
              </td></tr>
              <tr><td style='padding:36px'>$content</td></tr>
              <tr><td style='padding:20px 36px;border-top:1px solid #1e1e1e;text-align:center'>
                <p style='color:#524840;font-size:11px;margin:0'>© 2025 CypherX · cyphervans@gmail.com · +254115824300</p>
                <p style='color:#524840;font-size:11px;margin:6px 0 0'>Nairobi, Kenya</p>
              </td></tr>
            </table>
          </td></tr>
        </table>
        </body></html>";
    }
}
