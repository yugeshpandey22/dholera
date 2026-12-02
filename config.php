<?php

/**
 * ============================================================================
 * DHOLERA SMART CITY PLOTS - LANDING PAGE CONFIGURATION
 * ============================================================================
 * You can easily update the Phone Number, WhatsApp Number, and other details 
 * here anytime. Changes here will instantly reflect throughout the whole website.
 * Sensitive credentials (Admin, DB, API Tokens) are loaded securely from .env.
 * ============================================================================
 */

// 🌱 Lightweight .env Loader (keeps passwords & tokens out of GitHub)
if (!function_exists('loadEnvFile')) {
    function loadEnvFile(string $path): void {
        if (!is_file($path)) {
            return;
        }
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$key, $val] = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            if ($key === '') {
                continue;
            }
            // Strip matching surrounding quotes
            if (strlen($val) >= 2 && (($val[0] === '"' && substr($val, -1) === '"') || ($val[0] === "'" && substr($val, -1) === "'"))) {
                $val = substr($val, 1, -1);
            }
            if (!array_key_exists($key, $_ENV) && getenv($key) === false) {
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
                @putenv("{$key}={$val}");
            }
        }
    }
}

if (!function_exists('envVal')) {
    function envVal(string $key, string $default = ''): string {
        if (isset($_ENV[$key])) {
            return (string)$_ENV[$key];
        }
        $val = getenv($key);
        return ($val !== false) ? (string)$val : $default;
    }
}

loadEnvFile(dirname(__DIR__) . '/.env');
loadEnvFile(__DIR__ . '/.env');

// 📞 Primary Contact Number (Change here anytime!)
$PHONE_RAW        = "8950591781";
$PHONE_DISPLAY    = "+91 8950591781";
$PHONE_TEL        = "tel:+918950591781";

// 💬 WhatsApp Details
$WHATSAPP_NUMBER  = "918950591781";
$WHATSAPP_MESSAGE = "Hi, I am interested in Dholera Smart City plots (Residential / Industrial). Please share latest price list, brochure, and site visit details.";
$WHATSAPP_LINK    = "https://api.whatsapp.com/send?phone=" . $WHATSAPP_NUMBER . "&text=" . urlencode($WHATSAPP_MESSAGE);

// 🌐 Website & Brand Info
$SITE_NAME        = "Dholera Smart City Plots | Dholera SIR Gujarat";
$LIVE_DOMAIN      = "dholera.top";
$HTTP_HOST        = $_SERVER['HTTP_HOST'] ?? $LIVE_DOMAIN;
$IS_LOCAL         = (strpos($HTTP_HOST, 'localhost') !== false || strpos($HTTP_HOST, '127.0.0.1') !== false);
$BASE_URI         = $IS_LOCAL ? '/smartcity/' : '/';
$IS_HTTPS         = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
$SCHEME           = $IS_HTTPS ? 'https' : 'http';
$CANONICAL_URL    = $SCHEME . '://' . ($IS_LOCAL ? $HTTP_HOST : $LIVE_DOMAIN) . $BASE_URI;

// 🔍 Search Engine Verification (Google Search Console)
$GOOGLE_SITE_VERIFICATION = "s1C0gj0Ze5CXXgNYeXTxgFlQkbIRil6xjpHYkqpwasY";

// 🗄️ MySQL Database Configuration (Configured via .env)
$DB_HOST = envVal('DB_HOST', 'localhost');
$DB_NAME = envVal('DB_NAME', '');
$DB_USER = envVal('DB_USER', '');
$DB_PASS = envVal('DB_PASS', '');
$DB_PORT = envVal('DB_PORT', '3306');

// 📍 Location / Office Info
$OFFICE_LOCATION  = "Dholera Special Investment Region (SIR), TP-1 & TP-2 Activation Zone, Gujarat 382455, India";
$EMAIL_ADDRESS    = "pram.realtyrangers@gmail.com";

// 🏢 Featured Project
$PROJECT_NAME            = "Mayur Signature 2";
$PROJECT_LOCATION        = "Rojka, Dholera Smart City";
$PROJECT_TOTAL_PLOTS     = "638 Plots";
$PROJECT_TYPE            = "Residential Plots (Gated Township)";
$PROJECT_SIZES           = "121.20 to 724.21 Sq. Yds";
$PROJECT_MIN_SIZE        = 121.20;
$PROJECT_MAX_SIZE        = 724.21;
$PROJECT_BASE_RATE       = 12450;
$PROJECT_BASE_RATE_TXT   = "₹ 12,450 / sq. yd";
$PROJECT_DEV_CHARGES     = "₹ 1,003 / sq. yd (850 + 18% GST)";
$PROJECT_DEV_CHARGES_NUM = 1003;
$PROJECT_REGISTRY_MALE   = "5.9%";
$PROJECT_REGISTRY_FEMALE = "4.9%";
$PROJECT_DOC_CHARGES     = "₹ 15,400 (Fixed)";
$PROJECT_DOC_CHARGES_NUM = 15400;
$PROJECT_ASSURED_MONTHLY = "₹ 14,707 / month";
$PROJECT_ASSURED_TOTAL   = "₹ 5,29,470 (3-Year Plan, 1% TDS)";
$PROJECT_SAMPLE_SIZE     = "124.35 Sq. Yds";

// 🏡 Featured Residential Project 2: Mayur Swastik II
$RES2_PROJECT_NAME            = "Mayur Swastik II";
$RES2_PROJECT_LOCATION        = "Anandpur - Kamiyala Road, Kamiyala, Dholera Smart City";
$RES2_PROJECT_TOTAL           = "433 Plots";
$RES2_PROJECT_TYPE            = "Residential Plots (Gated Community)";
$RES2_PROJECT_SIZES           = "123.78 to 403.76 Sq. Yds";
$RES2_PROJECT_APPROVALS       = "NA, NOC, Title Clear & Unit Plan Pass";
$RES2_PROJECT_BASE_RATE       = 10750;
$RES2_PROJECT_BASE_RATE_TXT   = "₹ 10,750 / sq. yd";
$RES2_PROJECT_DEV_CHARGES     = "₹ 1,003 / sq. yd (850 + 18% GST)";
$RES2_PROJECT_REGISTRY_MALE   = "5.9%";
$RES2_PROJECT_REGISTRY_FEMALE = "4.9%";
$RES2_PROJECT_DOC_CHARGES     = "₹ 15,400 (Fixed)";
$RES2_PROJECT_ASSURED_MONTHLY = "₹ 14,707 / month";
$RES2_PROJECT_ASSURED_TOTAL   = "₹ 5,29,470 (3-Year Plan, 1% TDS)";
$RES2_PROJECT_SAMPLE_SIZE     = "123.78 Sq. Yds";

// 🏭 Featured Industrial Project
$IND_PROJECT_NAME        = "Mayur Business Park";
$IND_PROJECT_LOCATION    = "Haripura, Fedra-Dhandhuka State Highway, Dholera";
$IND_PROJECT_TOTAL       = "227 Plots";
$IND_PROJECT_TYPE        = "Industrial Plots (Gated Community)";
$IND_PROJECT_SIZES       = "327.49 to 5,912.09 Sq. Yds";
$IND_PROJECT_APPROVALS   = "NA, NOC, Title Clear & Unit Plan Pass";
$IND_PROJECT_HIGHWAY     = "0 KM on 4-Lane State Highway";
$IND_PROJECT_AIRPORT     = "20 KM to Dholera Airport";
$IND_PROJECT_RATE        = 9750;
$IND_PROJECT_RATE_TXT    = "₹ 9,750 / sq. yd";
$IND_PROJECT_DEV_CHARGES = "₹ 1,003 / sq. yd (850 + 18% GST)";
$IND_PROJECT_DEV_CHARGES_NUM = 1003;
$IND_PROJECT_REGISTRY_MALE   = "5.9%";
$IND_PROJECT_REGISTRY_FEMALE = "4.9%";
$IND_PROJECT_DOC_CHARGES     = "₹ 15,400 (Fixed)";
$IND_PROJECT_DOC_CHARGES_NUM = 15400;
$IND_PROJECT_ASSURED_MONTHLY = "₹ 36,638 / month";
$IND_PROJECT_ASSURED_TOTAL   = "₹ 1,354,997 (3-Year Plan, 1% TDS)";
$IND_PROJECT_SAMPLE_SIZE     = "414.65 Sq. Yds";

// 📈 Quick Stats
$HERO_START_PRICE        = "₹ 12,450 / sq. yd*";
$ALL_IN_START_PRICE      = "₹ 14,950 / sq. yd*";
$RESIDENTIAL_START_PRICE = "₹ 12,450 / sq. yd*";
$INDUSTRIAL_START_PRICE  = "₹ 9,750 / sq. yd*";
$INDUSTRIAL_BASE_RATE    = 9750;

// 🔐 Admin Dashboard Security Credentials (.env overrides; bcrypt hash keeps plaintext password off GitHub)
$ADMIN_USERNAME      = envVal('ADMIN_USERNAME', 'admin');
$ADMIN_PASSWORD      = envVal('ADMIN_PASSWORD', '');
$ADMIN_PASSWORD_HASH = envVal('ADMIN_PASSWORD_HASH', '$2y$10$FFyEg0.v3A/wQiDSy9WHpu0YsOX7pyv1FzscWvvqTRBVS6wzXjVnK');

// 🔗 MineCRM Integration (https://minecrm.in - Central Lead CRM Sync; .env override supported)
$MINECRM_WEBHOOK_TOKEN = envVal('MINECRM_WEBHOOK_TOKEN', 'wh_5809b7984a6dddbd8556cdb031b7cb5e');
if ($MINECRM_WEBHOOK_TOKEN === 'wh_2fd8caa30aedd1bab32e078cc9039e95') {
    $MINECRM_WEBHOOK_TOKEN = 'wh_5809b7984a6dddbd8556cdb031b7cb5e';
}
$MINECRM_ENABLED       = filter_var(envVal('MINECRM_ENABLED', 'true'), FILTER_VALIDATE_BOOLEAN) && $MINECRM_WEBHOOK_TOKEN !== '';
$MINECRM_WEBHOOK_URL   = $MINECRM_WEBHOOK_TOKEN !== '' ? ("https://minecrm.in/webhooks/lead.php?token=" . urlencode($MINECRM_WEBHOOK_TOKEN)) : '';
$MINECRM_PIXEL_URL     = $MINECRM_WEBHOOK_TOKEN !== '' ? ("https://minecrm.in/webhooks/pixel.php?token=" . urlencode($MINECRM_WEBHOOK_TOKEN)) : '';
