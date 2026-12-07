<?php
/**
 * Shared Lead Input & Email OTP Validation Helpers
 * Used by both send-otp.php and save-lead.php.
 */

if (!function_exists('validateStrictIndianMobile')) {
    /**
     * Strictly validate a 10-digit Indian mobile number starting with 6-9.
     *
     * @return array{valid:bool, clean:string, message:string}
     */
    function validateStrictIndianMobile(string $raw): array {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['valid' => false, 'clean' => '', 'message' => 'Please enter your 10-digit mobile number.'];
        }

        // Only allow pure 10 digits or an explicit +91/91/0-prefixed 10-digit Indian number.
        // Reject arbitrary extra digits instead of silently slicing long inputs down to 10 digits.
        $digits = preg_replace('/\D/', '', $trimmed);
        if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
            $phoneClean = substr($digits, 2);
        } elseif (strlen($digits) === 11 && strpos($digits, '0') === 0) {
            $phoneClean = substr($digits, 1);
        } elseif (strlen($digits) === 10) {
            $phoneClean = $digits;
        } else {
            return ['valid' => false, 'clean' => $digits, 'message' => 'Please enter an exact 10-digit mobile number only.'];
        }

        if (!preg_match('/^[6-9]\d{9}$/', $phoneClean)) {
            return ['valid' => false, 'clean' => $phoneClean, 'message' => 'Please enter a valid 10-digit Indian mobile number starting with 6, 7, 8 or 9.'];
        }

        // Reject all identical digits (e.g. 9999999999, 8888888888)
        if (preg_match('/^(\d)\1{9}$/', $phoneClean)) {
            return ['valid' => false, 'clean' => $phoneClean, 'message' => 'Please enter your genuine mobile number (repeated digits detected).'];
        }

        // Reject fewer than 3 unique digits (e.g. 9999999991, 9111111111)
        if (count(count_chars($phoneClean, 1)) < 3) {
            return ['valid' => false, 'clean' => $phoneClean, 'message' => 'Please enter your genuine 10-digit Indian mobile number.'];
        }

        // Reject 6 or more identical consecutive digits (e.g. 9999991234, 9000000123)
        if (preg_match('/(\d)\1{5,}/', $phoneClean)) {
            return ['valid' => false, 'clean' => $phoneClean, 'message' => 'Please enter a valid mobile number (unrealistic consecutive digits).'];
        }

        // Reject repetitive 2-digit, 3-digit, or 5-digit patterns (e.g. 9898989898, 9879879879, 9876598765)
        if (
            preg_match('/^(\d{2})\1{4}$/', $phoneClean) ||
            preg_match('/^(\d{3})\1{2}\d$/', $phoneClean) ||
            preg_match('/^(\d{5})\1$/', $phoneClean)
        ) {
            return ['valid' => false, 'clean' => $phoneClean, 'message' => 'Please enter your genuine mobile number (pattern detected).'];
        }

        // Reject 7 or more trailing zeros (e.g. 9000000000, 8900000000)
        if (preg_match('/^[6-9]0{7,}$/', $phoneClean)) {
            return ['valid' => false, 'clean' => $phoneClean, 'message' => 'Please enter your genuine 10-digit mobile number.'];
        }

        // Reject sequential runs of 7+ ascending or descending digits (e.g. 9123456789, 9876543210, 8765432109)
        $asc = '01234567890123456789';
        $desc = '98765432109876543210';
        for ($i = 0; $i <= 3; $i++) {
            $slice = substr($phoneClean, $i, 7);
            if (strpos($asc, $slice) !== false || strpos($desc, $slice) !== false) {
                return ['valid' => false, 'clean' => $phoneClean, 'message' => 'Please enter your genuine 10-digit mobile number (sequential digits detected).'];
            }
        }

        $blacklistedPhones = [
            '1234567890', '0123456789', '9876543210', '8765432109', '7654321098',
            '6789012345', '9123456789', '9898989898', '9797979797', '9090909090',
            '8989898989', '7878787878', '6767676767', '9999988888', '8888899999',
            '9876500000', '9876598765', '9988776655', '9012345678', '9999999999',
            '8888888888', '7777777777', '6666666666', '9111111111', '9222222222',
            '9333333333', '9444444444', '9555555555', '9666666666', '9777777777',
            '9888888888', '9000000000', '8000000000', '7000000000', '6000000000'
        ];
        if (in_array($phoneClean, $blacklistedPhones, true)) {
            return ['valid' => false, 'clean' => $phoneClean, 'message' => 'Please enter your genuine 10-digit mobile number to receive rates & details.'];
        }

        return ['valid' => true, 'clean' => $phoneClean, 'message' => 'Valid 10-digit Indian mobile'];
    }
}

if (!function_exists('validateLeadEmail')) {
    /**
     * Validate required customer email address.
     *
     * @return array{valid:bool, email:string, message:string}
     */
    function validateLeadEmail(string $rawEmail): array {
        $email = strtolower(trim($rawEmail));
        if ($email === '') {
            return ['valid' => false, 'email' => '', 'message' => 'Please enter your email address (compulsory for OTP verification).'];
        }
        if (strlen($email) > 180 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i', $email)) {
            return ['valid' => false, 'email' => $email, 'message' => 'Please enter a valid email address (e.g. name@gmail.com).'];
        }
        return ['valid' => true, 'email' => $email, 'message' => 'Valid email address'];
    }
}

if (!function_exists('verifyLeadEmailOtp')) {
    /**
     * Verify the 6-digit OTP stored in session for the given email.
     * Clears session OTP once verified or expired/exhausted.
     *
     * @return array{valid:bool, message:string}
     */
    function verifyLeadEmailOtp(string $email, string $otpInput): array {
        $normalizedEmail = strtolower(trim($email));
        $otpClean = preg_replace('/\D/', '', trim($otpInput));

        if ($otpClean === '' || strlen($otpClean) !== 6) {
            return ['valid' => false, 'message' => 'Please enter the 6-digit OTP sent to your email address.'];
        }

        $record = $_SESSION['dholera_email_otp'] ?? null;
        if (!is_array($record) || empty($record['otp_hash']) || empty($record['email'])) {
            return ['valid' => false, 'message' => 'Please click "Send OTP" first and enter the OTP sent to your email.'];
        }

        if (time() > (int)($record['expires_at'] ?? 0)) {
            unset($_SESSION['dholera_email_otp']);
            return ['valid' => false, 'message' => 'Your OTP has expired. Please click "Resend OTP" to get a new code.'];
        }

        $attempts = (int)($record['attempts'] ?? 0);
        if ($attempts >= 5) {
            unset($_SESSION['dholera_email_otp']);
            return ['valid' => false, 'message' => 'Too many wrong OTP attempts. Please request a fresh OTP.'];
        }

        if ($normalizedEmail !== strtolower((string)$record['email'])) {
            return ['valid' => false, 'message' => 'Email changed after OTP was sent. Please click "Send OTP" for ' . $normalizedEmail . '.'];
        }

        $expectedHash = (string)$record['otp_hash'];
        $actualHash = hash('sha256', $normalizedEmail . '|' . $otpClean);
        if (!hash_equals($expectedHash, $actualHash)) {
            $attempts++;
            $_SESSION['dholera_email_otp']['attempts'] = $attempts;
            $remaining = max(0, 5 - $attempts);
            if ($remaining === 0) {
                unset($_SESSION['dholera_email_otp']);
                return ['valid' => false, 'message' => 'Incorrect OTP. Attempt limit reached — please request a new OTP.'];
            }
            return ['valid' => false, 'message' => "Incorrect OTP. Please check your email inbox/spam folder ({$remaining} attempt(s) left)."];
        }

        unset($_SESSION['dholera_email_otp']);
        return ['valid' => true, 'message' => 'Email OTP verified'];
    }
}
