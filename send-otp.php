<?php
/**
 * Email OTP Sender Endpoint
 * Generates and emails a 6-digit OTP stored hashed in the user's PHP session.
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/lead_validation.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$emailRaw = trim($_POST['email'] ?? '');
$phoneRaw = trim($_POST['phone'] ?? '');
$nameRaw  = trim($_POST['name'] ?? '');

$emailCheck = validateLeadEmail($emailRaw);
if (!$emailCheck['valid']) {
    echo json_encode(['success' => false, 'field' => 'email', 'message' => $emailCheck['message']]);
    exit;
}

if ($phoneRaw !== '') {
    $phoneCheck = validateStrictIndianMobile($phoneRaw);
    if (!$phoneCheck['valid']) {
        echo json_encode(['success' => false, 'field' => 'phone', 'message' => $phoneCheck['message']]);
        exit;
    }
}

$email = $emailCheck['email'];
$cooldownSeconds = 30;
$existing = $_SESSION['dholera_email_otp'] ?? null;

if (is_array($existing) && !empty($existing['sent_at'])) {
    $elapsed = time() - (int)$existing['sent_at'];
    if ($elapsed < $cooldownSeconds) {
        $wait = $cooldownSeconds - $elapsed;
        echo json_encode([
            'success' => false,
            'retry_after' => $wait,
            'message' => "Please wait {$wait}s before requesting another OTP."
        ]);
        exit;
    }
}

$otp = (string)random_int(100000, 999999);
$expiresIn = 600; // 10 minutes
$now = time();

$_SESSION['dholera_email_otp'] = [
    'email'      => $email,
    'otp_hash'   => hash('sha256', $email . '|' . $otp),
    'sent_at'    => $now,
    'expires_at' => $now + $expiresIn,
    'attempts'   => 0
];

$safeName = htmlspecialchars($nameRaw !== '' ? $nameRaw : 'Investor', ENT_QUOTES, 'UTF-8');
$domainHost = !empty($LIVE_DOMAIN) ? $LIVE_DOMAIN : 'dholera.top';
$subject = "Your Dholera Smart City Verification OTP: {$otp}";

$htmlBody = '<!DOCTYPE html><html><body style="font-family:Arial,Helvetica,sans-serif;background:#f8fafc;padding:24px;color:#0f172a;">'
    . '<div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">'
    . '<div style="background:#0f172a;padding:18px 22px;color:#fbbf24;font-weight:700;font-size:18px;">Dholera Smart City — Email Verification</div>'
    . '<div style="padding:22px;">'
    . "<p style=\"margin:0 0 12px;font-size:15px;\">Hello {$safeName},</p>"
    . '<p style="margin:0 0 16px;font-size:14px;color:#475569;">Use the 6-digit verification code below to submit your enquiry and download the official project brochure:</p>'
    . '<div style="background:#fef3c7;border:1px dashed #f59e0b;border-radius:10px;padding:16px;text-align:center;margin:18px 0;">'
    . "<span style=\"font-size:30px;font-weight:800;letter-spacing:6px;color:#0f172a;\">{$otp}</span>"
    . '</div>'
    . '<p style="margin:0 0 8px;font-size:13px;color:#64748b;">This OTP is valid for <strong>10 minutes</strong>. Never share this code with anyone.</p>'
    . '<p style="margin:14px 0 0;font-size:12px;color:#94a3b8;">If you did not request this verification on ' . htmlspecialchars($domainHost, ENT_QUOTES, 'UTF-8') . ', you can safely ignore this email.</p>'
    . '</div></div></body></html>';

$headers = "MIME-Version: 1.0\r\n"
    . "Content-Type: text/html; charset=UTF-8\r\n"
    . "From: Dholera Smart City <leads@{$domainHost}>\r\n"
    . "Reply-To: leads@{$domainHost}\r\n"
    . "X-Mailer: PHP/" . phpversion();

$mailSent = @mail($email, $subject, $htmlBody, $headers);
if (!$mailSent) {
    unset($_SESSION['dholera_email_otp']);
    echo json_encode([
        'success' => false,
        'message' => 'Could not send OTP email right now. Please check your email address or try again in a moment.'
    ]);
    exit;
}

echo json_encode([
    'success'     => true,
    'message'     => "OTP sent to {$email}. Please check your Inbox or Spam folder.",
    'expires_in'  => $expiresIn,
    'retry_after' => $cooldownSeconds
]);
