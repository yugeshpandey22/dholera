<?php
/**
 * Lead Capture & Storage Handler with Full Source Attribution
 * Dholera Smart City Plots
 * Saves all website & ads inquiries to data/leads.json & data/leads.csv
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/lead_validation.php';
require_once __DIR__ . '/includes/mailer.php';

$name          = trim($_POST['name'] ?? '');
$phone         = trim($_POST['phone'] ?? '');
$email         = trim($_POST['email'] ?? '');
$otp           = trim($_POST['otp'] ?? '');
$interest      = trim($_POST['interest'] ?? 'Residential Plots (Starting @ ₹12,450/yd)');
$budget        = trim($_POST['budget'] ?? '');
$enquirySource = trim($_POST['enquiry_source'] ?? '');
$message       = trim($_POST['message'] ?? '');
$formType      = trim($_POST['source'] ?? 'Hero Banner Lead Form');

if (empty($name)) {
    echo json_encode(['success' => false, 'field' => 'name', 'message' => 'Please enter your full name.']);
    exit;
}

// Strict 10-digit Indian mobile validation
$phoneCheck = validateStrictIndianMobile($phone);
if (!$phoneCheck['valid']) {
    echo json_encode([
        'success' => false,
        'field'   => 'phone',
        'message' => $phoneCheck['message']
    ]);
    exit;
}
$phoneClean = $phoneCheck['clean'];

// Compulsory email validation
$emailCheck = validateLeadEmail($email);
if (!$emailCheck['valid']) {
    echo json_encode([
        'success' => false,
        'field'   => 'email',
        'message' => $emailCheck['message']
    ]);
    exit;
}
$email = $emailCheck['email'];

// Compulsory Email OTP verification before saving or dispatching lead
$otpCheck = verifyLeadEmailOtp($email, $otp);
if (!$otpCheck['valid']) {
    echo json_encode([
        'success' => false,
        'field'   => 'otp',
        'message' => $otpCheck['message']
    ]);
    exit;
}

// Resolve Traffic Source (Google Ads, Meta Ads, Instagram, etc.)
$trafficSource = $_SESSION['lead_source'] ?? ($_COOKIE['dholera_lead_source'] ?? 'Direct Traffic');
$trafficType   = $_SESSION['lead_source_type'] ?? ($_COOKIE['dholera_lead_source_type'] ?? 'Direct');

date_default_timezone_set('Asia/Kolkata');
$timestamp = date('d-M-Y h:i:s A');
$dateKey   = date('Y-m-d');
$ip        = $_SERVER['REMOTE_ADDR'] ?? 'Direct';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$device    = preg_match('/(android|iphone|ipad|mobile)/i', $userAgent) ? 'Mobile' : 'Desktop';

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0755, true);
}

// 1. Save to data/leads.json (for Admin Dashboard)
$leadsJsonFile = $dataDir . '/leads.json';
$leads = [];
if (file_exists($leadsJsonFile)) {
    $leads = @json_decode(file_get_contents($leadsJsonFile), true) ?: [];
}

$notes = [];
if (!empty($budget)) {
    $notes[] = "Budget: " . $budget;
}
if (!empty($enquirySource)) {
    $notes[] = "Source: " . $enquirySource;
}
if (!empty($message)) {
    $notes[] = "Note: " . $message;
}
$fullMessage = !empty($notes) ? implode(" | ", $notes) : '';

// Resolve Ad UTM / Click IDs if stored by tracker.php
$utmData = $_SESSION['lead_utm'] ?? [];
if (empty($utmData) && !empty($_COOKIE['dholera_lead_utm'])) {
    $utmData = @json_decode($_COOKIE['dholera_lead_utm'], true) ?: [];
}

$newLead = [
    'id'             => 'LD-' . time() . '-' . rand(100, 999),
    'name'           => $name,
    'phone'          => '+91 ' . $phoneClean,
    'phone_raw'      => $phoneClean,
    'country_code'   => '+91',
    'email'          => $email,
    'email_verified' => true,
    'interest'       => $interest,
    'budget'         => $budget,
    'enquiry_source' => $enquirySource,
    'message'        => $fullMessage,
    'raw_message'    => $message,
    'form'           => $formType,
    'source'         => !empty($enquirySource) ? ($enquirySource . ' (' . $trafficSource . ')') : $trafficSource,
    'source_type'    => $trafficType,
    'utm_source'     => $utmData['utm_source'] ?? '',
    'utm_medium'     => $utmData['utm_medium'] ?? '',
    'utm_campaign'   => $utmData['utm_campaign'] ?? ($_SESSION['lead_campaign'] ?? ''),
    'utm_content'    => $utmData['utm_content'] ?? '',
    'fbclid'         => $utmData['fbclid'] ?? '',
    'gclid'          => $utmData['gclid'] ?? '',
    'page_url'       => $_SERVER['HTTP_REFERER'] ?? ('https://' . ($LIVE_DOMAIN ?? 'dholera.top') . '/'),
    'device'         => $device,
    'ip'             => $ip,
    'time'           => $timestamp,
    'status'         => 'New',
    'crm_synced'     => false,
    'crm_lead_id'    => null
];

// Forward Real-Time Lead to MineCRM (https://minecrm.in)
require_once __DIR__ . '/includes/minecrm_helper.php';
$crmResult = sendLeadToMineCRM($newLead, false);
$newLead['crm_synced']  = !empty($crmResult['ok']);
$newLead['crm_lead_id'] = $crmResult['lead_id'] ?? null;

array_unshift($leads, $newLead);
@file_put_contents($leadsJsonFile, json_encode($leads, JSON_PRETTY_PRINT));
@chmod($leadsJsonFile, 0666);

// 2. Save to MySQL / SQLite Database (if configured)
require_once __DIR__ . '/includes/db.php';
DholeraDB::insertLead($newLead);

// 3. Save to data/leads.csv & root leads.csv (for Excel Export)
$csvFiles = [$dataDir . '/leads.csv', __DIR__ . '/leads.csv'];
foreach ($csvFiles as $csvFile) {
    $isNew = !file_exists($csvFile);
    $fp = @fopen($csvFile, 'a');
    if ($fp) {
        if ($isNew) {
            fputcsv($fp, ['Lead ID', 'Timestamp (IST)', 'Customer Name', 'Mobile Number', 'Email (OTP Verified)', 'Plot Interest', 'Budget', 'Enquiry Source', 'Form Location', 'Traffic Source', 'Device', 'IP Address'], ',', '"', '\\');
        }
        fputcsv($fp, [
            $newLead['id'],
            $timestamp,
            $name,
            '+91 ' . $phoneClean,
            $email,
            $interest,
            $budget,
            $enquirySource,
            $formType,
            $newLead['source'],
            $device,
            $ip
        ], ',', '"', '\\');
        fclose($fp);
    }
}

// 3. Send Email Notification to Admin
$to = !empty($EMAIL_ADDRESS) ? $EMAIL_ADDRESS : 'pram.realtyrangers@gmail.com';
$subject = "🔥 NEW LEAD from " . $trafficType . ": " . $name . " [" . $interest . "] (+91 " . $phoneClean . ")";
$body = "New Lead Received from Dholera Smart City Landing Page:\n\n"
      . "--------------------------------------------------\n"
      . "Customer Name    : " . $name . "\n"
      . "Mobile Number    : +91 " . $phoneClean . "\n"
      . "Email (Verified) : " . $email . "\n"
      . "Plot Interest    : " . $interest . "\n"
      . "Investment Budget: " . (!empty($budget) ? $budget : 'Not Specified') . "\n"
      . "Enquiry Source   : " . (!empty($enquirySource) ? $enquirySource : 'Direct') . "\n"
      . "Traffic Source   : " . $trafficSource . " [" . $trafficType . "]\n"
      . "Form Location    : " . $formType . "\n"
      . "Device           : " . $device . "\n"
      . "Date & Time (IST): " . $timestamp . "\n"
      . "--------------------------------------------------\n\n"
      . "📞 Call customer immediately: +91 " . $phoneClean . "\n"
      . "💬 WhatsApp customer: https://api.whatsapp.com/send?phone=91" . $phoneClean . "\n";
$htmlAdminBody = '<pre style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#0f172a;">' . htmlspecialchars($body, ENT_QUOTES, 'UTF-8') . '</pre>';
sendDholeraEmail($to, $subject, $htmlAdminBody, $body, $email);

// 4. Generate WhatsApp Redirect URL
$whatsappNum = !empty($WHATSAPP_NUMBER) ? $WHATSAPP_NUMBER : '918950591781';
$waMessage = "Hi, My name is " . $name . " (Mobile: " . $phoneClean . "). I am interested in " . $interest . " in Dholera SIR.";
if (!empty($budget)) {
    $waMessage .= " My investment budget is " . $budget . ".";
}
$waMessage .= " Please share latest price sheet, project brochure & site visit details.";
$waUrl = "https://api.whatsapp.com/send?phone=" . $whatsappNum . "&text=" . urlencode($waMessage);

// 5. Resolve Project Brochure PDF
$pdfKey = 'mayur-signature-2';
$pdfName = 'Mayur_Signature_2_Dholera_Brochure.pdf';
$pdfTitle = 'Mayur Signature 2 (Residential Plots @ Rojka)';

if (stripos($interest, 'business') !== false || stripos($interest, 'industrial') !== false) {
    $pdfKey = 'mayur-business-park';
    $pdfName = 'Mayur_Business_Park_Industrial_Brochure.pdf';
    $pdfTitle = 'Mayur Business Park (Industrial Plots)';
} elseif (stripos($interest, 'swastik') !== false || stripos($interest, 'kamiyala') !== false) {
    $pdfKey = 'mayur-swastik-2';
    $pdfName = 'Mayur_Swastik_II_Dholera_Brochure.pdf';
    $pdfTitle = 'Mayur Swastik II (Residential Plots @ Kamiyala)';
}

$pdfDownloadUrl = 'download.php?project=' . $pdfKey;
$pdfDirectUrl = 'pdf/' . rawurlencode($pdfKey === 'mayur-business-park' ? 'Mayur Business Park.pdf' : ($pdfKey === 'mayur-swastik-2' ? 'Mayur-Swastik-II-by-Mirrikh-Group_web.pdf' : 'Mayur Signature 2.pdf'));

echo json_encode([
    'success' => true,
    'message' => 'Lead captured successfully! Brochure download starting...',
    'lead_id' => $newLead['id'],
    'crm_synced' => $newLead['crm_synced'],
    'crm_lead_id' => $newLead['crm_lead_id'],
    'name' => $name,
    'phone' => $phoneClean,
    'source' => $trafficSource,
    'whatsapp_url' => $waUrl,
    'pdf_download_url' => $pdfDownloadUrl,
    'pdf_direct_url' => $pdfDirectUrl,
    'pdf_name' => $pdfName,
    'pdf_title' => $pdfTitle
]);
exit;
