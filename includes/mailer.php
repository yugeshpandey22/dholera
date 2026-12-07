<?php
/**
 * Dholera Smart City Mailer (Authenticated SMTP + RFC MIME mail() fallback)
 * Supports SMTP config from data/mail_config.json or .env (SMTP_HOST, SMTP_PORT, etc.)
 */

if (!function_exists('getDholeraMailConfigPath')) {
    function getDholeraMailConfigPath(): string {
        return dirname(__DIR__) . '/data/mail_config.json';
    }
}

if (!function_exists('getDholeraMailConfig')) {
    function getDholeraMailConfig(): array {
        global $LIVE_DOMAIN;
        $domain = !empty($LIVE_DOMAIN) ? (string)$LIVE_DOMAIN : 'dholera.top';
        $defaultFrom = 'leads@' . $domain;

        $fileData = [];
        $cfgPath = getDholeraMailConfigPath();
        if (is_file($cfgPath)) {
            $decoded = @json_decode((string)@file_get_contents($cfgPath), true);
            if (is_array($decoded)) {
                $fileData = $decoded;
            }
        }

        $env = function (string $key, string $default = ''): string {
            return function_exists('envVal') ? envVal($key, $default) : $default;
        };

        $host   = trim((string)($fileData['smtp_host'] ?? $env('SMTP_HOST', '')));
        $port   = (int)($fileData['smtp_port'] ?? ($env('SMTP_PORT', '') ?: 587));
        $secure = strtolower(trim((string)($fileData['smtp_secure'] ?? $env('SMTP_SECURE', ''))));
        $user   = trim((string)($fileData['smtp_user'] ?? $env('SMTP_USER', '')));
        $pass   = (string)($fileData['smtp_pass'] ?? $env('SMTP_PASS', ''));
        $from   = trim((string)($fileData['from_email'] ?? $env('SMTP_FROM', '')));
        $name   = trim((string)($fileData['from_name'] ?? $env('SMTP_FROM_NAME', 'Dholera Smart City')));

        if ($secure === '') {
            $secure = ($port === 465) ? 'ssl' : 'tls';
        }
        if ($from === '') {
            $from = ($host !== '' && stripos($host, 'gmail') !== false && filter_var($user, FILTER_VALIDATE_EMAIL))
                ? $user
                : $defaultFrom;
        }
        if ($name === '') {
            $name = 'Dholera Smart City';
        }

        return [
            'smtp_host'   => $host,
            'smtp_port'   => $port > 0 ? $port : 587,
            'smtp_secure' => $secure,
            'smtp_user'   => $user,
            'smtp_pass'   => $pass,
            'from_email'  => $from,
            'from_name'   => $name,
            'smtp_ready'  => ($host !== '' && $user !== '' && $pass !== ''),
        ];
    }
}

if (!function_exists('saveDholeraMailConfig')) {
    function saveDholeraMailConfig(array $input): bool {
        $dataDir = dirname(getDholeraMailConfigPath());
        if (!is_dir($dataDir)) {
            @mkdir($dataDir, 0755, true);
        }

        $existing = getDholeraMailConfig();
        $passRaw = (string)($input['smtp_pass'] ?? '');
        // Preserve previously saved password if left blank on edit
        $pass = ($passRaw !== '') ? $passRaw : (string)($existing['smtp_pass'] ?? '');

        $payload = [
            'smtp_host'   => trim((string)($input['smtp_host'] ?? '')),
            'smtp_port'   => max(1, (int)($input['smtp_port'] ?? 587)),
            'smtp_secure' => strtolower(trim((string)($input['smtp_secure'] ?? 'tls'))),
            'smtp_user'   => trim((string)($input['smtp_user'] ?? '')),
            'smtp_pass'   => $pass,
            'from_email'  => trim((string)($input['from_email'] ?? '')),
            'from_name'   => trim((string)($input['from_name'] ?? 'Dholera Smart City')) ?: 'Dholera Smart City',
            'updated_at'  => date('c'),
        ];

        $written = @file_put_contents(
            getDholeraMailConfigPath(),
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
        if ($written !== false) {
            @chmod(getDholeraMailConfigPath(), 0640);
            return true;
        }
        return false;
    }
}

if (!function_exists('dholeraSmtpRead')) {
    function dholeraSmtpRead($fp): array {
        $lines = [];
        $code = 0;
        while (!feof($fp)) {
            $line = @fgets($fp, 4096);
            if ($line === false) {
                break;
            }
            $lines[] = rtrim($line, "\r\n");
            if (preg_match('/^(\d{3})([ -])/', $line, $m)) {
                $code = (int)$m[1];
                if ($m[2] === ' ') {
                    break;
                }
            } else {
                break;
            }
        }
        return ['code' => $code, 'text' => implode("\n", $lines)];
    }
}

if (!function_exists('dholeraSmtpCmd')) {
    function dholeraSmtpCmd($fp, string $cmd, array $expectedCodes, string &$errorOut): bool {
        if (@fwrite($fp, $cmd . "\r\n") === false) {
            $errorOut = 'SMTP write failed.';
            return false;
        }
        $resp = dholeraSmtpRead($fp);
        if (!in_array($resp['code'], $expectedCodes, true)) {
            $errorOut = "SMTP error ({$resp['code']}): {$resp['text']}";
            return false;
        }
        return true;
    }
}

if (!function_exists('dholeraSendSmtp')) {
    function dholeraSendSmtp(array $cfg, string $toEmail, string $subject, string $mimeBody, array $headers): array {
        $host = $cfg['smtp_host'];
        $port = (int)$cfg['smtp_port'];
        $secure = $cfg['smtp_secure'];
        $transport = ($secure === 'ssl' || $port === 465) ? 'ssl://' : 'tcp://';

        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client("{$transport}{$host}:{$port}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            return ['ok' => false, 'method' => 'smtp', 'error' => "SMTP connect failed ({$errno}): {$errstr}"];
        }
        @stream_set_timeout($fp, 15);

        $greet = dholeraSmtpRead($fp);
        if ($greet['code'] !== 220) {
            @fclose($fp);
            return ['ok' => false, 'method' => 'smtp', 'error' => "SMTP greeting error ({$greet['code']}): {$greet['text']}"];
        }

        $ehloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string)($_SERVER['SERVER_NAME'] ?? 'dholera.top')) ?: 'dholera.top';
        $err = '';

        if (!dholeraSmtpCmd($fp, "EHLO {$ehloHost}", [250], $err)) {
            @fclose($fp);
            return ['ok' => false, 'method' => 'smtp', 'error' => $err];
        }

        if ($secure === 'tls' && $transport === 'tcp://') {
            if (!dholeraSmtpCmd($fp, 'STARTTLS', [220], $err)) {
                @fclose($fp);
                return ['ok' => false, 'method' => 'smtp', 'error' => $err];
            }
            $cryptoOk = @stream_socket_enable_crypto(
                $fp,
                true,
                STREAM_CRYPTO_METHOD_TLS_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT
            );
            if (!$cryptoOk) {
                @fclose($fp);
                return ['ok' => false, 'method' => 'smtp', 'error' => 'STARTTLS negotiation failed.'];
            }
            if (!dholeraSmtpCmd($fp, "EHLO {$ehloHost}", [250], $err)) {
                @fclose($fp);
                return ['ok' => false, 'method' => 'smtp', 'error' => $err];
            }
        }

        if (!dholeraSmtpCmd($fp, 'AUTH LOGIN', [334], $err) ||
            !dholeraSmtpCmd($fp, base64_encode($cfg['smtp_user']), [334], $err) ||
            !dholeraSmtpCmd($fp, base64_encode($cfg['smtp_pass']), [235], $err)) {
            @fclose($fp);
            return ['ok' => false, 'method' => 'smtp', 'error' => $err];
        }

        $envelopeFrom = $cfg['from_email'];
        if (stripos($host, 'gmail') !== false && filter_var($cfg['smtp_user'], FILTER_VALIDATE_EMAIL)) {
            $envelopeFrom = $cfg['smtp_user'];
        }

        if (!dholeraSmtpCmd($fp, "MAIL FROM:<{$envelopeFrom}>", [250], $err) ||
            !dholeraSmtpCmd($fp, "RCPT TO:<{$toEmail}>", [250, 251], $err) ||
            !dholeraSmtpCmd($fp, 'DATA', [354], $err)) {
            @fclose($fp);
            return ['ok' => false, 'method' => 'smtp', 'error' => $err];
        }

        $encodedSubj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $fullHeaders = array_merge(["To: <{$toEmail}>", "Subject: {$encodedSubj}"], $headers);
        $rawBody = str_replace(["\r\n", "\r"], "\n", $mimeBody);
        $rawBody = str_replace("\n", "\r\n", $rawBody);
        $rawBody = preg_replace('/^\./m', '..', $rawBody);

        $dataPayload = implode("\r\n", $fullHeaders) . "\r\n\r\n" . $rawBody . "\r\n.";
        if (@fwrite($fp, $dataPayload . "\r\n") === false) {
            @fclose($fp);
            return ['ok' => false, 'method' => 'smtp', 'error' => 'Failed writing email payload to SMTP socket.'];
        }

        $dataResp = dholeraSmtpRead($fp);
        @fwrite($fp, "QUIT\r\n");
        @fclose($fp);

        if ($dataResp['code'] !== 250) {
            return ['ok' => false, 'method' => 'smtp', 'error' => "SMTP DATA rejected ({$dataResp['code']}): {$dataResp['text']}"];
        }

        return ['ok' => true, 'method' => 'smtp', 'error' => ''];
    }
}

if (!function_exists('sendDholeraEmail')) {
    /**
     * Send transactional/OTP email via configured SMTP or RFC-compliant PHP mail() fallback.
     *
     * @return array{ok:bool, method:string, error:string}
     */
    function sendDholeraEmail(string $toEmail, string $subject, string $htmlBody, string $textBody = '', string $replyTo = ''): array {
        $cfg = getDholeraMailConfig();
        $fromEmail = $cfg['from_email'];
        $fromName  = $cfg['from_name'];
        $replyAddr = filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : $fromEmail;

        if ($textBody === '') {
            $textBody = trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $htmlBody)), ENT_QUOTES, 'UTF-8')));
        }

        $domainHost = preg_replace('/^www\./i', '', (string)($_SERVER['HTTP_HOST'] ?? 'dholera.top'));
        $domainHost = preg_replace('/[^a-zA-Z0-9.-]/', '', $domainHost) ?: 'dholera.top';
        $msgId = '<' . bin2hex(random_bytes(8)) . '@' . $domainHost . '>';
        $boundary = 'b_' . bin2hex(random_bytes(10));
        $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

        $mimeHeaders = [
            "Date: " . date('r'),
            "Message-ID: {$msgId}",
            "From: {$encodedFromName} <{$fromEmail}>",
            "Reply-To: <{$replyAddr}>",
            "Return-Path: <{$fromEmail}>",
            "MIME-Version: 1.0",
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            "X-Mailer: PHP/" . phpversion(),
        ];

        $mimeBody = "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($textBody)) . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($htmlBody)) . "\r\n"
            . "--{$boundary}--";

        if (!empty($cfg['smtp_ready'])) {
            return dholeraSendSmtp($cfg, $toEmail, $subject, $mimeBody, $mimeHeaders);
        }

        // PHP mail() fallback with -f Return-Path envelope alignment
        $encodedSubj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headerStr = implode("\r\n", $mimeHeaders);
        $safeEnvelope = filter_var($fromEmail, FILTER_VALIDATE_EMAIL) ? "-f{$fromEmail}" : '';

        $ok = ($safeEnvelope !== '')
            ? @mail($toEmail, $encodedSubj, $mimeBody, $headerStr, $safeEnvelope)
            : @mail($toEmail, $encodedSubj, $mimeBody, $headerStr);

        if (!$ok && $safeEnvelope !== '') {
            $ok = @mail($toEmail, $encodedSubj, $mimeBody, $headerStr);
        }

        if (!$ok) {
            $last = error_get_last();
            return [
                'ok'     => false,
                'method' => 'mail',
                'error'  => !empty($last['message']) ? (string)$last['message'] : 'PHP mail() failed on server. Please configure SMTP in Admin Panel.',
            ];
        }

        return ['ok' => true, 'method' => 'mail', 'error' => ''];
    }
}
