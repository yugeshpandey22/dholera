<?php
/**
 * MineCRM Webhook Integration Helper
 * Forwards website & ad leads in real-time (and historical sync) to https://minecrm.in
 */

if (!isset($MINECRM_WEBHOOK_URL)) {
    require_once __DIR__ . '/../config.php';
}

/**
 * Send a single lead record to MineCRM Universal Webhook API.
 *
 * @param array $leadData
 * @param bool  $isHistoricalSync
 * @return array ['ok' => bool, 'status' => string, 'lead_id' => int|null, 'http_code' => int, 'error' => string|null]
 */
function sendLeadToMineCRM(array $leadData, bool $isHistoricalSync = false): array {
    global $MINECRM_ENABLED, $MINECRM_WEBHOOK_URL, $LIVE_DOMAIN;

    if (empty($MINECRM_ENABLED) || empty($MINECRM_WEBHOOK_URL)) {
        return ['ok' => false, 'status' => 'disabled', 'lead_id' => null, 'http_code' => 0, 'error' => 'MineCRM integration disabled'];
    }

    $rawPhone = trim((string)($leadData['phone_raw'] ?? $leadData['phone'] ?? ''));
    if ($rawPhone === '') {
        return ['ok' => false, 'status' => 'missing_phone', 'lead_id' => null, 'http_code' => 0, 'error' => 'Missing phone number'];
    }

    $emailVal = trim((string)($leadData['email'] ?? ''));
    if (!$isHistoricalSync && ($emailVal === '' || !filter_var($emailVal, FILTER_VALIDATE_EMAIL))) {
        return ['ok' => false, 'status' => 'missing_email', 'lead_id' => null, 'http_code' => 0, 'error' => 'Valid email required for live MineCRM lead'];
    }

    $digits = preg_replace('/\D/', '', $rawPhone);
    if (strlen($digits) >= 10) {
        $formattedPhone = '+91 ' . substr($digits, -10);
    } else {
        $formattedPhone = $rawPhone;
    }

    $interest      = trim((string)($leadData['interest'] ?? 'Residential Plots'));
    $budget        = trim((string)($leadData['budget'] ?? ''));
    $enquirySource = trim((string)($leadData['enquiry_source'] ?? ''));
    $trafficSource = trim((string)($leadData['source'] ?? 'Website'));
    $formName      = trim((string)($leadData['form'] ?? $leadData['form_source'] ?? 'Website Form'));
    $device        = trim((string)($leadData['device'] ?? ''));
    $timeStr       = trim((string)($leadData['time'] ?? date('d-M-Y h:i:s A')));
    $pageUrl       = trim((string)($leadData['page_url'] ?? ('https://' . ($LIVE_DOMAIN ?? 'dholera.top') . '/')));

    $noteParts = [];
    if ($interest !== '') {
        $noteParts[] = "Plot Interest: {$interest}";
    }
    if ($budget !== '') {
        $noteParts[] = "Budget: {$budget}";
    }
    if ($enquirySource !== '') {
        $noteParts[] = "Enquiry Source: {$enquirySource}";
    }
    if ($formName !== '') {
        $noteParts[] = "Form: {$formName}";
    }
    if ($device !== '') {
        $noteParts[] = "Device: {$device}";
    }
    if (!empty($leadData['raw_message'])) {
        $noteParts[] = "Message: " . trim((string)$leadData['raw_message']);
    } elseif (!empty($leadData['message'])) {
        $noteParts[] = trim((string)$leadData['message']);
    }
    if ($isHistoricalSync && $timeStr !== '') {
        $noteParts[] = "Original Lead Time: {$timeStr}";
    }

    $payload = [
        'name'           => trim((string)($leadData['name'] ?? 'Website Visitor')),
        'phone'          => $formattedPhone,
        'email'          => trim((string)($leadData['email'] ?? '')),
        'interest'       => $interest,
        'budget'         => $budget,
        'enquiry_source' => $enquirySource,
        'source'         => $trafficSource,
        'utm_source'     => trim((string)($leadData['utm_source'] ?? '')),
        'utm_medium'     => trim((string)($leadData['utm_medium'] ?? '')),
        'utm_campaign'   => trim((string)($leadData['utm_campaign'] ?? '')),
        'utm_content'    => trim((string)($leadData['utm_content'] ?? '')),
        'fbclid'         => trim((string)($leadData['fbclid'] ?? '')),
        'gclid'          => trim((string)($leadData['gclid'] ?? '')),
        'campaign_name'  => trim((string)($leadData['utm_campaign'] ?? '')) ?: ($interest ?: 'Dholera Smart City Plots'),
        'page_url'       => $pageUrl,
        'notes'          => implode(" | ", array_unique($noteParts)),
        'sync_mode'      => $isHistoricalSync ? 'historical' : 'live',
    ];

    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $responseBody = '';
    $httpCode = 0;
    $errMsg = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($MINECRM_WEBHOOK_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonPayload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $responseBody = (string)curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (curl_errno($ch)) {
            $errMsg = curl_error($ch);
        }
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'content'       => $jsonPayload,
                'timeout'       => 5,
                'ignore_errors' => true,
            ]
        ]);
        $responseBody = (string)@file_get_contents($MINECRM_WEBHOOK_URL, false, $ctx);
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpCode = (int)$m[1];
        }
    }

    $decoded = json_decode($responseBody, true);
    $status = is_array($decoded) ? (string)($decoded['status'] ?? '') : '';
    $crmLeadId = is_array($decoded) && isset($decoded['lead_id']) ? (int)$decoded['lead_id'] : null;

    $isOk = ($httpCode >= 200 && $httpCode < 300) && in_array($status, ['success', 'duplicate_skipped'], true);

    return [
        'ok'        => $isOk,
        'status'    => $status ?: ($httpCode > 0 ? 'http_' . $httpCode : 'network_error'),
        'lead_id'   => $crmLeadId,
        'http_code' => $httpCode,
        'error'     => $errMsg ?: ($isOk ? null : ($decoded['message'] ?? 'Sync failed')),
    ];
}
