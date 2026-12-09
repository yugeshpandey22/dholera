<?php
/**
 * DHOLERA SMART CITY - ADMIN TRAFFIC & LEADS CRM DASHBOARD
 * View all traffic sources (Google Ads, Meta/Instagram Ads, Direct)
 * View, filter, call, WhatsApp, and export customer leads
 */

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

if (session_status() === PHP_SESSION_NONE) {
    @session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/minecrm_helper.php';
require_once __DIR__ . '/includes/gallery_helper.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/banner_helper.php';

$adminUser     = trim((string)($ADMIN_USERNAME ?? ''));
$adminPass     = trim((string)($ADMIN_PASSWORD ?? ''));
$adminPassHash = trim((string)($ADMIN_PASSWORD_HASH ?? ''));
$adminConfigured = ($adminUser !== '' && ($adminPass !== '' || $adminPassHash !== ''));

// 1. Handle Logout & Auto-Logout (on leaving page without clicking logout)
if (isset($_GET['action']) && $_GET['action'] === 'auto_logout') {
    unset($_SESSION['dholera_admin'], $_SESSION['dholera_admin_last_active']);
    @session_destroy();
    http_response_code(204);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['dholera_admin'], $_SESSION['dholera_admin_last_active']);
    @session_destroy();
    header('Location: admin.php#leads');
    exit;
}

// 2. Handle CSV Export
if (isset($_GET['action']) && $_GET['action'] === 'export_csv') {
    if (empty($_SESSION['dholera_admin'])) {
        header('Location: admin.php');
        exit;
    }
    $csvFile = __DIR__ . '/data/leads.csv';
    if (!file_exists($csvFile)) {
        $csvFile = __DIR__ . '/leads.csv';
    }
    if (file_exists($csvFile)) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="dholera_leads_' . date('Y-m-d') . '.csv"');
        readfile($csvFile);
        exit;
    } else {
        die("No leads CSV found yet.");
    }
}

// 3. Handle Delete Lead
if (isset($_GET['action']) && $_GET['action'] === 'delete_lead' && !empty($_GET['id'])) {
    if (empty($_SESSION['dholera_admin'])) {
        header('Location: admin.php');
        exit;
    }
    $leadId = trim($_GET['id']);
    DholeraDB::deleteLead($leadId);
    $leadsFile = __DIR__ . '/data/leads.json';
    if (file_exists($leadsFile)) {
        $leadsData = @json_decode(file_get_contents($leadsFile), true) ?: [];
        $leadsData = array_values(array_filter($leadsData, function($l) use ($leadId) {
            return ($l['id'] ?? '') !== $leadId;
        }));
        @file_put_contents($leadsFile, json_encode($leadsData, JSON_PRETTY_PRINT));
    }
    header('Location: admin.php#leads');
    exit;
}

// 4. Handle 1-Click Historical Sync to MineCRM
if (isset($_GET['action']) && $_GET['action'] === 'sync_minecrm') {
    if (empty($_SESSION['dholera_admin'])) {
        header('Location: admin.php');
        exit;
    }

    $dataDir = __DIR__ . '/data';
    $leadsFile = $dataDir . '/leads.json';
    $leadsById = [];

    foreach (DholeraDB::getLeads() as $l) {
        if (!empty($l['id'])) $leadsById[$l['id']] = $l;
    }
    $jsonLeads = file_exists($leadsFile) ? (@json_decode(file_get_contents($leadsFile), true) ?: []) : [];
    foreach ($jsonLeads as $l) {
        if (!empty($l['id'])) {
            $leadsById[$l['id']] = array_merge($leadsById[$l['id']] ?? [], $l);
        } else {
            $leadsById[uniqid('ld_')] = $l;
        }
    }

    // Fallback: include any historical leads from data/leads.csv or root leads.csv
    foreach ([$dataDir . '/leads.csv', __DIR__ . '/leads.csv'] as $csvPath) {
        if (!file_exists($csvPath)) continue;
        if (($fp = @fopen($csvPath, 'r')) !== false) {
            $header = fgetcsv($fp, 0, ',', '"', '\\');
            while (($row = fgetcsv($fp, 0, ',', '"', '\\')) !== false) {
                $cid = trim((string)($row[0] ?? ''));
                $cPhone = trim((string)($row[3] ?? ''));
                if ($cPhone === '' || isset($leadsById[$cid])) continue;
                $leadsById[$cid ?: uniqid('csv_')] = [
                    'id'             => $cid,
                    'time'           => trim((string)($row[1] ?? '')),
                    'name'           => trim((string)($row[2] ?? 'Website Visitor')),
                    'phone'          => $cPhone,
                    'interest'       => trim((string)($row[4] ?? '')),
                    'budget'         => trim((string)($row[5] ?? '')),
                    'enquiry_source' => trim((string)($row[6] ?? '')),
                    'form'           => trim((string)($row[7] ?? 'CSV')),
                    'source'         => trim((string)($row[8] ?? 'Website')),
                    'device'         => trim((string)($row[9] ?? '')),
                ];
            }
            fclose($fp);
        }
    }

    $syncedNew = 0;
    $skippedDup = 0;
    $failedCount = 0;

    foreach ($leadsById as $key => &$leadItem) {
        $res = sendLeadToMineCRM($leadItem, true);
        if ($res['ok']) {
            if ($res['status'] === 'duplicate_skipped') {
                $skippedDup++;
            } else {
                $syncedNew++;
            }
            $leadItem['crm_synced'] = true;
            if (!empty($res['lead_id'])) {
                $leadItem['crm_lead_id'] = $res['lead_id'];
            }
        } else {
            $failedCount++;
        }
    }
    unset($leadItem);

    if (!empty($jsonLeads)) {
        foreach ($jsonLeads as &$jl) {
            $jid = $jl['id'] ?? '';
            if ($jid && isset($leadsById[$jid])) {
                $jl['crm_synced'] = $leadsById[$jid]['crm_synced'] ?? false;
                $jl['crm_lead_id'] = $leadsById[$jid]['crm_lead_id'] ?? null;
            }
        }
        unset($jl);
        @file_put_contents($leadsFile, json_encode($jsonLeads, JSON_PRETTY_PRINT));
    }

    $_SESSION['crm_sync_flash'] = "MineCRM Sync Complete: {$syncedNew} newly pushed, {$skippedDup} already existed in MineCRM" . ($failedCount > 0 ? ", {$failedCount} failed." : ".");
    header('Location: admin.php#leads');
    exit;
}

// 5. Handle Login Submission
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_btn'])) {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');
    $passwordValid = false;
    if ($adminPass !== '') {
        $passwordValid = hash_equals($adminPass, $p);
    } elseif ($adminPassHash !== '') {
        $passwordValid = password_verify($p, $adminPassHash);
    }

    if (!$adminConfigured) {
        $loginError = 'Admin credentials are not configured. Please add ADMIN_USERNAME and ADMIN_PASSWORD to your .env file.';
    } elseif (hash_equals($adminUser, $u) && $passwordValid) {
        @session_regenerate_id(true);
        $_SESSION['dholera_admin'] = true;
        $_SESSION['dholera_admin_last_active'] = time();
        header('Location: admin.php');
        exit;
    } else {
        $loginError = 'Invalid Username or Password! Please try again.';
    }
}

// Auto-logout if inactive for 10+ minutes
if (!empty($_SESSION['dholera_admin'])) {
    $lastActive = (int)($_SESSION['dholera_admin_last_active'] ?? 0);
    if ($lastActive > 0 && (time() - $lastActive) > 600) {
        unset($_SESSION['dholera_admin'], $_SESSION['dholera_admin_last_active']);
        @session_destroy();
    } else {
        $_SESSION['dholera_admin_last_active'] = time();
    }
}

$isLoggedIn = !empty($_SESSION['dholera_admin']);

// 6. Project Gallery & Updates CRUD Handlers (Authenticated Admin Only)
$galleryPosts = [];
$editingGalleryPost = null;

if ($isLoggedIn) {
    // Instant AJAX upload for inline mid-article image insertion
    if (isset($_GET['action']) && $_GET['action'] === 'upload_inline_image' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        if (empty($_FILES['inline_image'])) {
            echo json_encode(['ok' => false, 'error' => 'No image file received.']);
            exit;
        }
        $res = handleGalleryImageUpload($_FILES['inline_image']);
        echo json_encode($res);
        exit;
    }

    // Delete gallery card
    if (isset($_GET['action']) && $_GET['action'] === 'delete_gallery' && !empty($_GET['id'])) {
        $targetId = trim((string)$_GET['id']);
        $posts = getGalleryPosts();
        $deletedImage = '';
        $updated = [];
        foreach ($posts as $p) {
            if (($p['id'] ?? '') === $targetId) {
                $deletedImage = (string)($p['image'] ?? '');
                continue;
            }
            $updated[] = $p;
        }
        saveGalleryPosts($updated);

        // Clean up uploaded file if unused
        if ($deletedImage !== '' && str_starts_with($deletedImage, 'uploads/gallery/')) {
            $stillUsed = false;
            foreach ($updated as $up) {
                if (($up['image'] ?? '') === $deletedImage) {
                    $stillUsed = true;
                    break;
                }
            }
            if (!$stillUsed && is_file(__DIR__ . '/' . $deletedImage)) {
                @unlink(__DIR__ . '/' . $deletedImage);
            }
        }
        $_SESSION['gallery_flash'] = ['type' => 'success', 'msg' => 'Gallery card deleted successfully.'];
        header('Location: admin.php#gallery-manager');
        exit;
    }

    // Reorder gallery card (up / down)
    if (isset($_GET['action']) && $_GET['action'] === 'move_gallery' && !empty($_GET['id']) && !empty($_GET['dir'])) {
        $targetId = trim((string)$_GET['id']);
        $dir = $_GET['dir'] === 'up' ? -1 : 1;
        $posts = getGalleryPosts();
        foreach ($posts as $idx => $p) {
            if (($p['id'] ?? '') === $targetId) {
                $swapIdx = $idx + $dir;
                if ($swapIdx >= 0 && $swapIdx < count($posts)) {
                    $tmp = $posts[$swapIdx];
                    $posts[$swapIdx] = $posts[$idx];
                    $posts[$idx] = $tmp;
                    saveGalleryPosts($posts);
                }
                break;
            }
        }
        header('Location: admin.php#gallery-manager');
        exit;
    }

    // Add / Edit gallery card POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['gallery_action'] ?? '') === 'save') {
        $editId        = trim((string)($_POST['edit_id'] ?? ''));
        $title         = trim((string)($_POST['title'] ?? ''));
        $category      = trim((string)($_POST['category'] ?? 'Dholera Ground Development')) ?: 'Dholera Ground Development';
        $content       = trim((string)($_POST['content'] ?? ''));
        $customUrl     = '';
        $existingImage = trim((string)($_POST['existing_image'] ?? ''));

        if ($title === '') {
            $_SESSION['gallery_flash'] = ['type' => 'error', 'msg' => 'Please enter card title / heading text.'];
            header('Location: admin.php#gallery-manager');
            exit;
        }

        $imagePath = $existingImage;
        if (!empty($_FILES['image_file']['name'])) {
            $uploadRes = handleGalleryImageUpload($_FILES['image_file']);
            if (!$uploadRes['ok']) {
                $_SESSION['gallery_flash'] = ['type' => 'error', 'msg' => $uploadRes['error']];
                header('Location: admin.php#gallery-manager');
                exit;
            }
            $imagePath = $uploadRes['path'];
        }

        if ($imagePath === '') {
            $_SESSION['gallery_flash'] = ['type' => 'error', 'msg' => 'Please upload an image for this gallery card.'];
            header('Location: admin.php#gallery-manager');
            exit;
        }

        $posts = getGalleryPosts();
        date_default_timezone_set('Asia/Kolkata');

        // Handle 6 structured Article Sections (Heading + Related Image + Text)
        $sectionsData = [];
        for ($s = 1; $s <= 6; $s++) {
            $secHeading = trim((string)($_POST['section_heading_' . $s] ?? ''));
            $secContent = trim((string)($_POST['section_content_' . $s] ?? ''));
            $keepSecImg = trim((string)($_POST['keep_section_image_' . $s] ?? ''));
            $remSecImg  = !empty($_POST['remove_section_image_' . $s]);
            $secImage   = '';

            $fileKey = 'section_image_' . $s;
            if (!empty($_FILES[$fileKey]['name']) && ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $secRes = handleGalleryImageUpload($_FILES[$fileKey]);
                if (!empty($secRes['ok']) && !empty($secRes['path'])) {
                    $secImage = $secRes['path'];
                }
            } elseif ($keepSecImg !== '' && !$remSecImg) {
                $secImage = $keepSecImg;
            }

            if ($secHeading !== '' || $secImage !== '' || $secContent !== '') {
                $sectionsData[] = [
                    'heading' => $secHeading,
                    'image'   => $secImage,
                    'content' => $secContent,
                ];
            }
        }

        // Preserve any legacy mid_images if present
        $keptMidImages = isset($_POST['keep_mid_images']) && is_array($_POST['keep_mid_images']) ? array_values(array_filter(array_map('trim', $_POST['keep_mid_images']))) : [];

        if ($editId !== '') {
            foreach ($posts as &$p) {
                if (($p['id'] ?? '') === $editId) {
                    $p['title']      = $title;
                    $p['slug']       = slugifyGalleryTitle($title, $posts, $editId);
                    $p['category']   = $category;
                    $p['image']      = $imagePath;
                    if (!empty($_FILES['image_file']['name'])) {
                        $p['fallback_image'] = '';
                    }
                    $p['content']    = $content;
                    $p['sections']   = $sectionsData;
                    $p['mid_images'] = $keptMidImages;
                    $p['custom_url'] = $customUrl;
                    break;
                }
            }
            unset($p);
            saveGalleryPosts($posts);
            $_SESSION['gallery_flash'] = ['type' => 'success', 'msg' => 'Gallery card updated successfully!'];
        } else {
            $newId = 'gal-' . time() . '-' . rand(100, 999);
            $newCard = [
                'id'             => $newId,
                'slug'           => slugifyGalleryTitle($title, $posts),
                'title'          => $title,
                'image'          => $imagePath,
                'fallback_image' => '',
                'category'       => $category,
                'custom_url'     => $customUrl,
                'content'        => $content,
                'sections'       => $sectionsData,
                'mid_images'     => $keptMidImages,
                'created_at'     => date('d-M-Y'),
            ];
            array_unshift($posts, $newCard);
            saveGalleryPosts($posts);
            $_SESSION['gallery_flash'] = ['type' => 'success', 'msg' => 'New gallery card published on website!'];
        }

        header('Location: admin.php#gallery-manager');
        exit;
    }

    $galleryPosts = getGalleryPosts();
    if (!empty($_GET['edit_gallery'])) {
        $editingGalleryPost = findGalleryPost((string)$_GET['edit_gallery']);
    }

    // SMTP Email OTP Settings & Test Email Handler
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['smtp_action'])) {
        $smtpAction = (string)$_POST['smtp_action'];
        if ($smtpAction === 'save' || $smtpAction === 'test') {
            $savedOk = saveDholeraMailConfig([
                'smtp_host'   => $_POST['smtp_host'] ?? '',
                'smtp_port'   => $_POST['smtp_port'] ?? 587,
                'smtp_secure' => $_POST['smtp_secure'] ?? 'tls',
                'smtp_user'   => $_POST['smtp_user'] ?? '',
                'smtp_pass'   => $_POST['smtp_pass'] ?? '',
                'from_email'  => $_POST['from_email'] ?? '',
                'from_name'   => $_POST['from_name'] ?? 'Dholera Smart City',
            ]);
            if ($smtpAction === 'test') {
                $testTo = trim((string)($_POST['test_email'] ?? ''));
                if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
                    $_SESSION['smtp_flash'] = ['type' => 'error', 'msg' => 'Please enter a valid test recipient email address.'];
                } else {
                    $testOtp = (string)random_int(100000, 999999);
                    $res = sendDholeraEmail(
                        $testTo,
                        "Test OTP from Dholera Smart City: {$testOtp}",
                        "<p>Your test Email OTP is: <strong style=\"font-size:20px;\">{$testOtp}</strong></p><p>Sent via " . (getDholeraMailConfig()['smtp_ready'] ? 'Authenticated SMTP' : 'Server PHP mail()') . ".</p>",
                        "Your test Email OTP is: {$testOtp}"
                    );
                    $_SESSION['smtp_flash'] = !empty($res['ok'])
                        ? ['type' => 'success', 'msg' => "Test OTP ({$testOtp}) sent to {$testTo} via " . strtoupper($res['method']) . "! Check Inbox/Spam."]
                        : ['type' => 'error', 'msg' => "Email send failed ({$res['method']}): " . ($res['error'] ?: 'Unknown error')];
                }
            } else {
                $_SESSION['smtp_flash'] = $savedOk
                    ? ['type' => 'success', 'msg' => 'SMTP Email OTP settings saved successfully!']
                    : ['type' => 'error', 'msg' => 'Could not write data/mail_config.json (check folder permissions).'];
            }
            header('Location: admin.php#smtp-settings');
            exit;
        }
    }

    // Hero Banner Upload / Reset / Settings Handler
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['banner_action'])) {
        $bAction = (string)$_POST['banner_action'];
        if ($bAction === 'upload') {
            $showCta = !empty($_POST['show_cta']);
            $altText = trim((string)($_POST['banner_alt'] ?? ''));
            $overlayOpts = [
                'show_text_overlay' => !empty($_POST['show_text_overlay']),
                'title_line1'       => $_POST['title_line1'] ?? '',
                'title_line2'       => $_POST['title_line2'] ?? '',
                'subtitle'          => $_POST['subtitle'] ?? '',
                'res_price'         => $_POST['res_price'] ?? '',
                'ind_price'         => $_POST['ind_price'] ?? '',
            ];
            $upRes = handleHeroBannerUpload($_FILES['hero_banner_file'] ?? [], $showCta, $altText, $overlayOpts);
            $_SESSION['banner_flash'] = !empty($upRes['ok'])
                ? ['type' => 'success', 'msg' => 'New hero banner uploaded & live! Size auto-detected automatically.']
                : ['type' => 'error', 'msg' => (string)($upRes['error'] ?? 'Banner upload failed.')];
        } elseif ($bAction === 'update_opts') {
            $cur = getHeroBannerConfig();
            $cfgPath = getHeroBannerConfigPath();
            $saved = is_file($cfgPath) ? (@json_decode((string)@file_get_contents($cfgPath), true) ?: []) : [];
            $saved['desktop']           = $cur['desktop'];
            $saved['mobile']            = $cur['mobile'];
            $saved['width']             = $cur['width'];
            $saved['height']            = $cur['height'];
            $saved['version']           = date('YmdHis');
            $saved['show_cta']          = !empty($_POST['show_cta']);
            $saved['show_text_overlay'] = !empty($_POST['show_text_overlay']);
            $saved['title_line1']       = trim((string)($_POST['title_line1'] ?? '')) ?: 'Invest in Dholera Smart City –';
            $saved['title_line2']       = trim((string)($_POST['title_line2'] ?? '')) ?: 'Residential & Industrial Plots';
            $saved['subtitle']          = trim((string)($_POST['subtitle'] ?? '')) ?: 'Explore strategically located residential and industrial plots with project details, transparent pricing and site visit assistance.';
            $saved['res_price']         = trim((string)($_POST['res_price'] ?? '')) ?: '₹12,450';
            $saved['ind_price']         = trim((string)($_POST['ind_price'] ?? '')) ?: '₹8,950';
            $saved['alt']               = trim((string)($_POST['banner_alt'] ?? $cur['alt'])) ?: $cur['alt'];
            $saved['updated_at']        = date('d-M-Y h:i A');
            saveHeroBannerConfig($saved);
            $_SESSION['banner_flash'] = ['type' => 'success', 'msg' => 'Banner display & text overlay options updated!'];
        } elseif ($bAction === 'reset') {
            resetHeroBannerToDefault();
            $_SESSION['banner_flash'] = ['type' => 'success', 'msg' => 'Hero banner reset to default banner3.webp (1902×552).'];
        }
        header('Location: admin.php#hero-banner-manager');
        exit;
    }
}

$mailConfig = $isLoggedIn ? getDholeraMailConfig() : [];
$heroBannerCfg = $isLoggedIn ? getHeroBannerConfig() : [];

// Data Loading for Logged-In Admin
$leads = [];
$stats = [];
$recentVisitors = [];

if ($isLoggedIn) {
    $dataDir = __DIR__ . '/data';

    // Load Leads (Dual Storage: DB + JSON combined to guarantee zero data loss)
    $leads = [];
    $leadsById = [];

    // 1. Try DB first if available
    $dbLeads = DholeraDB::getLeads();
    if (!empty($dbLeads)) {
        foreach ($dbLeads as $l) {
            $id = $l['id'] ?? '';
            if ($id) {
                $leadsById[$id] = $l;
            }
        }
    }

    // 2. Always merge from data/leads.json
    $leadsFile = $dataDir . '/leads.json';
    if (file_exists($leadsFile)) {
        $jsonLeads = @json_decode(file_get_contents($leadsFile), true) ?: [];
        foreach ($jsonLeads as $l) {
            $id = $l['id'] ?? '';
            if ($id && !isset($leadsById[$id])) {
                $leadsById[$id] = $l;
            } elseif ($id && isset($leadsById[$id])) {
                foreach (['email', 'email_verified', 'crm_synced', 'crm_lead_id', 'budget', 'enquiry_source'] as $metaKey) {
                    if (empty($leadsById[$id][$metaKey]) && !empty($l[$metaKey])) {
                        $leadsById[$id][$metaKey] = $l[$metaKey];
                    }
                }
            } elseif (!$id) {
                $leadsById[uniqid('ld_')] = $l;
            }
        }
    }

    $leads = array_values($leadsById);

    // Load Traffic Stats
    $statsFile = $dataDir . '/traffic_stats.json';
    if (file_exists($statsFile)) {
        $stats = @json_decode(file_get_contents($statsFile), true) ?: [];
    }

    // Load Recent Visitors
    $visitorsFile = $dataDir . '/recent_visitors.json';
    if (file_exists($visitorsFile)) {
        $recentVisitors = @json_decode(file_get_contents($visitorsFile), true) ?: [];
    }
}

// Aggregate Traffic Metrics
date_default_timezone_set('Asia/Kolkata');
$todayDate = date('Y-m-d');
$todayStats = $stats[$todayDate] ?? [
    'views' => 0,
    'unique_visitors' => 0,
    'sources' => ['Google Ads' => 0, 'Instagram Ads' => 0, 'Facebook / Meta Ads' => 0, 'Google Organic' => 0, 'Direct' => 0, 'Other' => 0],
    'devices' => ['Mobile' => 0, 'Desktop' => 0]
];

$totalViews = 0;
$totalVisitors = 0;
$allSources = ['Google Ads' => 0, 'Instagram Ads' => 0, 'Facebook / Meta Ads' => 0, 'Google Organic' => 0, 'Direct' => 0, 'Other' => 0];
$allDevices = ['Mobile' => 0, 'Desktop' => 0];

foreach ($stats as $day => $d) {
    $totalViews += ($d['views'] ?? 0);
    $totalVisitors += ($d['unique_visitors'] ?? 0);
    if (!empty($d['sources'])) {
        foreach ($d['sources'] as $src => $count) {
            $allSources[$src] = ($allSources[$src] ?? 0) + $count;
        }
    }
    if (!empty($d['devices'])) {
        foreach ($d['devices'] as $dev => $cnt) {
            $allDevices[$dev] = ($allDevices[$dev] ?? 0) + $cnt;
        }
    }
}
$totalLeads = count($leads);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | Dholera Smart City Traffic &amp; Leads</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root {
      --bg: #090e1a;
      --card-bg: #111827;
      --card-border: rgba(255, 255, 255, 0.08);
      --text: #f9fafb;
      --text-muted: #94a3b8;
      --gold: #fbbf24;
      --green: #22c55e;
      --blue: #0284c7;
      --purple: #a855f7;
      --red: #ef4444;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.5;
      min-height: 100vh;
    }
    a { color: inherit; text-decoration: none; }

    /* Login Screen */
    .login-wrapper {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .login-card {
      width: 100%;
      max-width: 420px;
      background: var(--card-bg);
      border: 1px solid var(--card-border);
      border-radius: 20px;
      padding: 32px 28px;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
      text-align: center;
    }
    .login-logo {
      width: 56px;
      height: 56px;
      border-radius: 14px;
      background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%);
      color: #0f172a;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      margin-bottom: 16px;
    }
    .login-title { font-size: 1.4rem; font-weight: 800; font-family: 'Outfit', sans-serif; margin-bottom: 6px; }
    .login-sub { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 24px; }
    .login-group { text-align: left; margin-bottom: 16px; }
    .login-label { display: block; font-size: 0.78rem; font-weight: 700; color: #cbd5e1; margin-bottom: 6px; }
    .login-input {
      width: 100%;
      padding: 12px 14px;
      background: #1e293b;
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 10px;
      color: #ffffff;
      font-size: 0.95rem;
      outline: none;
      transition: border 0.2s;
    }
    .login-input:focus { border-color: var(--gold); }
    .btn-login {
      width: 100%;
      padding: 13px;
      background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
      color: #0f172a;
      font-weight: 800;
      font-size: 0.95rem;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      margin-top: 10px;
      transition: transform 0.15s;
    }
    .btn-login:hover { transform: translateY(-2px); }
    .login-error {
      background: rgba(239, 68, 68, 0.15);
      border: 1px solid rgba(239, 68, 68, 0.35);
      color: #fca5a5;
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 0.82rem;
      font-weight: 600;
      margin-bottom: 16px;
    }

    /* Dashboard Header */
    .dash-nav {
      background: rgba(17, 24, 39, 0.92);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid var(--card-border);
      position: sticky;
      top: 0;
      z-index: 100;
      padding: 14px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .dash-brand { display: flex; align-items: center; gap: 12px; }
    .dash-brand-icon {
      width: 40px;
      height: 40px;
      background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
      border-radius: 10px;
      color: #0f172a;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      font-weight: 900;
    }
    .dash-brand-name { font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 1.15rem; }
    .dash-brand-badge {
      background: rgba(34, 197, 94, 0.15);
      color: #4ade80;
      font-size: 0.68rem;
      font-weight: 800;
      padding: 2px 8px;
      border-radius: 50px;
      border: 1px solid rgba(34, 197, 94, 0.3);
      margin-left: 6px;
    }
    .dash-actions { display: flex; align-items: center; gap: 10px; }
    .btn-nav {
      padding: 8px 14px;
      border-radius: 8px;
      font-size: 0.82rem;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      border: 1px solid var(--card-border);
      background: #1e293b;
      color: #ffffff;
      transition: all 0.2s;
    }
    .btn-nav:hover { background: #334155; }
    .btn-nav-gold {
      background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
      color: #0f172a;
      border: none;
    }
    .btn-nav-gold:hover { transform: translateY(-1px); }

    /* Dashboard Full-Height Docked Sidebar & Workspace Layout */
    .dash-container {
      max-width: 100%;
      margin: 0;
      padding: 0;
    }

    .admin-shell {
      display: grid;
      grid-template-columns: 264px minmax(0, 1fr);
      gap: 0;
      min-height: calc(100vh - 69px);
      align-items: stretch;
    }

    .admin-sidebar {
      position: sticky;
      top: 69px;
      height: calc(100vh - 69px);
      overflow-y: auto;
      background: linear-gradient(180deg, #0e1629 0%, #090f1e 100%);
      border-right: 1px solid rgba(255, 255, 255, 0.08);
      padding: 20px 14px 16px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 16px;
    }

    .sidebar-nav-group {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .sidebar-section-label {
      font-size: 0.66rem;
      font-weight: 800;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: #64748b;
      padding: 12px 12px 6px;
    }

    .sidebar-section-label:first-child {
      padding-top: 2px;
    }

    .sidebar-btn {
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 11px 14px;
      border-radius: 10px;
      border: 1px solid transparent;
      background: transparent;
      color: #94a3b8;
      font-family: inherit;
      font-size: 0.87rem;
      font-weight: 600;
      text-align: left;
      cursor: pointer;
      transition: all 0.18s ease;
    }

    .sidebar-btn-left {
      display: flex;
      align-items: center;
      gap: 11px;
      min-width: 0;
    }

    .sidebar-btn-left i {
      width: 18px;
      text-align: center;
      font-size: 0.96rem;
      color: #64748b;
      transition: color 0.18s ease;
    }

    .sidebar-btn:hover {
      background: rgba(255, 255, 255, 0.05);
      color: #f8fafc;
    }

    .sidebar-btn:hover .sidebar-btn-left i {
      color: #cbd5e1;
    }

    .sidebar-btn.active {
      background: linear-gradient(90deg, rgba(251, 191, 36, 0.16) 0%, rgba(251, 191, 36, 0.04) 100%);
      border-color: rgba(251, 191, 36, 0.35);
      box-shadow: inset 3px 0 0 #fbbf24;
      color: #fbbf24;
      font-weight: 700;
    }

    .sidebar-btn.active .sidebar-btn-left i {
      color: #fbbf24;
    }

    .sidebar-count {
      font-size: 0.7rem;
      font-weight: 800;
      padding: 2px 8px;
      border-radius: 50px;
      background: rgba(148, 163, 184, 0.14);
      color: #cbd5e1;
    }

    .sidebar-btn.active .sidebar-count {
      background: #fbbf24;
      color: #0f172a;
    }

    .sidebar-footer {
      border-top: 1px solid rgba(255, 255, 255, 0.08);
      padding-top: 14px;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .sidebar-footer-link {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 12px;
      border-radius: 9px;
      font-size: 0.82rem;
      font-weight: 600;
      color: #94a3b8;
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.05);
      transition: all 0.18s ease;
    }

    .sidebar-footer-link:hover {
      background: rgba(255, 255, 255, 0.08);
      color: #ffffff;
    }

    .sidebar-footer-link.logout:hover {
      background: rgba(239, 68, 68, 0.14);
      border-color: rgba(239, 68, 68, 0.35);
      color: #fca5a5;
    }

    .admin-main-panels {
      min-width: 0;
      padding: 26px 28px 60px;
      max-width: 1400px;
      width: 100%;
    }

    .admin-tab-panel {
      display: none;
    }

    .admin-tab-panel.active {
      display: block;
      animation: adminPanelFade 0.18s ease-out;
    }

    @keyframes adminPanelFade {
      from { opacity: 0; transform: translateY(4px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 960px) {
      .admin-shell {
        grid-template-columns: 1fr;
        min-height: auto;
      }
      .admin-sidebar {
        position: static;
        height: auto;
        border-right: none;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        flex-direction: row;
        flex-wrap: nowrap;
        overflow-x: auto;
        padding: 10px 14px;
        gap: 8px;
      }
      .sidebar-nav-group {
        flex-direction: row;
        gap: 8px;
      }
      .sidebar-section-label,
      .sidebar-footer {
        display: none;
      }
      .sidebar-btn {
        width: auto;
        white-space: nowrap;
        padding: 9px 13px;
      }
      .admin-main-panels {
        padding: 18px 14px 44px;
      }
    }

    /* Stat Cards Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }
    .stat-card {
      background: var(--card-bg);
      border: 1px solid var(--card-border);
      border-radius: 16px;
      padding: 20px;
      position: relative;
      overflow: hidden;
    }
    .stat-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
    .stat-title { font-size: 0.78rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
    .stat-icon {
      width: 38px;
      height: 38px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
    }
    .stat-val { font-size: 2rem; font-weight: 800; font-family: 'Outfit', sans-serif; }
    .stat-sub { font-size: 0.76rem; color: var(--text-muted); margin-top: 4px; }

    /* Traffic Sources & Device Cards */
    .analytics-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 18px;
      margin-bottom: 24px;
    }
    @media (max-width: 900px) {
      .analytics-grid { grid-template-columns: 1fr; }
    }
    .panel-card {
      background: var(--card-bg);
      border: 1px solid var(--card-border);
      border-radius: 18px;
      padding: 22px;
    }
    .panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 18px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--card-border);
    }
    .panel-title { font-size: 1.05rem; font-weight: 800; font-family: 'Outfit', sans-serif; display: flex; align-items: center; gap: 8px; }
    .panel-badge { font-size: 0.72rem; font-weight: 700; color: var(--gold); }

    /* Source Bars */
    .source-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.04);
    }
    .source-name { font-size: 0.85rem; font-weight: 700; display: flex; align-items: center; gap: 8px; }
    .source-bar-wrap { flex: 1; max-width: 180px; margin: 0 16px; background: #1e293b; height: 8px; border-radius: 50px; overflow: hidden; }
    .source-bar-fill { height: 100%; border-radius: 50px; }
    .source-count { font-size: 0.88rem; font-weight: 800; min-width: 50px; text-align: right; }

    /* Pill Badges */
    .badge-src {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 50px;
      font-size: 0.72rem;
      font-weight: 800;
    }
    .badge-google { background: rgba(2, 132, 199, 0.18); color: #38bdf8; border: 1px solid rgba(2, 132, 199, 0.35); }
    .badge-meta { background: rgba(59, 130, 246, 0.18); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.35); }
    .badge-insta { background: rgba(168, 85, 247, 0.18); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.35); }
    .badge-organic { background: rgba(34, 197, 94, 0.18); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.35); }
    .badge-direct { background: rgba(148, 163, 184, 0.15); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.25); }

    /* Leads Table */
    .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .leads-table { width: 100%; border-collapse: collapse; text-align: left; }
    .leads-table th {
      background: #1e293b;
      padding: 12px 14px;
      font-size: 0.75rem;
      font-weight: 700;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 1px solid var(--card-border);
    }
    .leads-table td {
      padding: 14px;
      font-size: 0.85rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.05);
      vertical-align: middle;
    }
    .leads-table tr:hover td { background: rgba(255, 255, 255, 0.02); }
    .lead-name { font-weight: 700; color: #ffffff; font-size: 0.92rem; }
    .lead-phone { font-family: monospace; font-size: 0.92rem; font-weight: 700; color: #38bdf8; }
    .lead-interest { font-size: 0.78rem; color: #cbd5e1; }
    .lead-actions { display: flex; gap: 6px; }
    .btn-act {
      padding: 6px 10px;
      border-radius: 6px;
      font-size: 0.76rem;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      transition: transform 0.15s;
    }
    .btn-act-call { background: #0284c7; color: #ffffff; }
    .btn-act-wa { background: #22c55e; color: #ffffff; }
    .btn-act:hover { transform: scale(1.05); }

    /* Empty state */
    .empty-state { text-align: center; padding: 48px 20px; color: var(--text-muted); }
    .empty-icon { font-size: 42px; margin-bottom: 12px; color: #475569; }
  </style>
</head>
<body>

<?php if (!$isLoggedIn): ?>
  <!-- ======================================================================
       ADMIN LOGIN SCREEN
       ====================================================================== -->
  <div class="login-wrapper">
    <div class="login-card">
      <div class="login-logo">
        <i class="fa-solid fa-chart-line"></i>
      </div>
      <h2 class="login-title">Dholera Admin Portal</h2>
      <p class="login-sub">Sign in to track real-time ads traffic, callers &amp; customer leads.</p>

      <?php if (!empty($loginError)): ?>
        <div class="login-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($loginError); ?></div>
      <?php endif; ?>

      <form method="POST" action="admin.php" autocomplete="off">
        <div class="login-group">
          <label class="login-label" for="username">Admin Username</label>
          <input type="text" id="username" name="username" class="login-input" placeholder="e.g. admin" autocomplete="username" required autofocus>
        </div>
        <div class="login-group">
          <label class="login-label" for="password">Password</label>
          <input type="password" id="password" name="password" class="login-input" placeholder="Enter Admin Password" autocomplete="current-password" required>
        </div>
        <button type="submit" name="login_btn" class="btn-login">
          <i class="fa-solid fa-lock-open"></i> Login to Dashboard
        </button>
      </form>
    </div>
  </div>

<?php else: ?>
  <!-- ======================================================================
       ADMIN DASHBOARD MAIN INTERFACE
       ====================================================================== -->
  <header class="dash-nav">
    <div class="dash-brand">
      <div class="dash-brand-icon"><i class="fa-solid fa-city"></i></div>
      <div>
        <div class="dash-brand-name">Dholera Smart City <span class="dash-brand-badge"><i class="fa-solid fa-circle fa-2xs"></i> LIVE MONITOR</span></div>
      </div>
    </div>
    <div class="dash-actions">
      <a href="#gallery-manager" onclick="if(window.openAdminTab){window.openAdminTab('gallery');return false;}" class="btn-nav" style="background: rgba(234, 107, 53, 0.16); color: #fdba74; border-color: rgba(234, 107, 53, 0.45);" title="Manage Project Gallery & Read More Cards">
        <i class="fa-solid fa-images"></i> <span>Manage Gallery</span>
      </a>
      <a href="admin.php?action=sync_minecrm" data-admin-internal="1" class="btn-nav" style="background: rgba(34, 197, 94, 0.16); color: #4ade80; border-color: rgba(34, 197, 94, 0.45);" title="Push all leads to MineCRM.in">
        <i class="fa-solid fa-cloud-arrow-up"></i> <span>Sync to MineCRM</span>
      </a>
      <a href="admin.php?action=export_csv" data-admin-internal="1" class="btn-nav btn-nav-gold" title="Download all leads in CSV/Excel">
        <i class="fa-solid fa-file-excel"></i> <span>Export Leads CSV</span>
      </a>
      <a href="./" target="_blank" class="btn-nav" title="View live landing page">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> <span>View Website</span>
      </a>
      <a href="admin.php?action=logout" data-admin-internal="1" class="btn-nav" title="Logout">
        <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
      </a>
    </div>
  </header>

  <main class="dash-container">
    <?php if (!empty($_SESSION['crm_sync_flash'])): ?>
      <div style="background: rgba(34, 197, 94, 0.14); border: 1px solid rgba(34, 197, 94, 0.4); color: #4ade80; padding: 12px 18px; border-radius: 12px; margin-bottom: 18px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; justify-content: space-between; gap: 10px;">
        <span><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($_SESSION['crm_sync_flash']); ?></span>
        <a href="https://minecrm.in/admin/leads.php" target="_blank" class="btn-nav" style="background: #22c55e; color: #052e16; border: none; padding: 5px 12px; font-size: 0.78rem;">Open MineCRM &rarr;</a>
      </div>
      <?php unset($_SESSION['crm_sync_flash']); ?>
    <?php endif; ?>

    <div class="admin-shell">
      <!-- Left Docked Sidebar Navigation -->
      <aside class="admin-sidebar" aria-label="Admin Navigation">
        <div class="sidebar-nav-group">
          <div class="sidebar-section-label">Analytics &amp; CRM</div>
          <button type="button" class="sidebar-btn active" data-tab="overview" onclick="openAdminTab('overview')">
            <span class="sidebar-btn-left"><i class="fa-solid fa-chart-line"></i><span>Dashboard</span></span>
          </button>
          <button type="button" class="sidebar-btn" data-tab="leads" onclick="openAdminTab('leads')">
            <span class="sidebar-btn-left"><i class="fa-solid fa-address-book"></i><span>Customer Leads</span></span>
            <span class="sidebar-count"><?php echo count($leads); ?></span>
          </button>
          <button type="button" class="sidebar-btn" data-tab="visitors" onclick="openAdminTab('visitors')">
            <span class="sidebar-btn-left"><i class="fa-solid fa-satellite-dish"></i><span>Live Visitors</span></span>
            <span class="sidebar-count"><?php echo count($recentVisitors); ?></span>
          </button>

          <div class="sidebar-section-label">Website CMS</div>
          <button type="button" class="sidebar-btn" data-tab="banner" onclick="openAdminTab('banner')">
            <span class="sidebar-btn-left"><i class="fa-solid fa-panorama"></i><span>Hero Banner</span></span>
          </button>
          <button type="button" class="sidebar-btn" data-tab="gallery" onclick="openAdminTab('gallery')">
            <span class="sidebar-btn-left"><i class="fa-solid fa-images"></i><span>Gallery &amp; Updates</span></span>
            <span class="sidebar-count"><?php echo count($galleryPosts); ?></span>
          </button>

          <div class="sidebar-section-label">Settings</div>
          <button type="button" class="sidebar-btn" data-tab="smtp" onclick="openAdminTab('smtp')">
            <span class="sidebar-btn-left"><i class="fa-solid fa-envelope-circle-check"></i><span>Email / SMTP Settings</span></span>
          </button>
        </div>

        <div class="sidebar-footer">
          <a href="./" target="_blank" class="sidebar-footer-link">
            <i class="fa-solid fa-globe"></i><span>Open Live Website</span>
          </a>
          <a href="admin.php?action=logout" data-admin-internal="1" class="sidebar-footer-link logout">
            <i class="fa-solid fa-right-from-bracket"></i><span>Sign Out</span>
          </a>
        </div>
      </aside>

      <!-- Right Tabbed Panels -->
      <div class="admin-main-panels">
        <section class="admin-tab-panel active" data-tab-panel="overview">
          <!-- Stat Metrics -->
    <div class="stats-grid">
      <!-- Card 1: Today Visitors -->
      <div class="stat-card">
        <div class="stat-top">
          <span class="stat-title">Visitors Today</span>
          <div class="stat-icon" style="background: rgba(2, 132, 199, 0.15); color: #38bdf8;"><i class="fa-solid fa-users"></i></div>
        </div>
        <div class="stat-val"><?php echo number_format($todayStats['unique_visitors']); ?></div>
        <div class="stat-sub"><?php echo number_format($todayStats['views']); ?> total pageviews today</div>
      </div>

      <!-- Card 2: Total Leads -->
      <div class="stat-card">
        <div class="stat-top">
          <span class="stat-title">Total Customer Leads</span>
          <div class="stat-icon" style="background: rgba(34, 197, 94, 0.15); color: #4ade80;"><i class="fa-solid fa-phone-volume"></i></div>
        </div>
        <div class="stat-val" style="color: #4ade80;"><?php echo number_format($totalLeads); ?></div>
        <div class="stat-sub">From Ads, Popups &amp; Hero Form</div>
      </div>

      <!-- Card 3: Top Ad Channel -->
      <div class="stat-card">
        <div class="stat-top">
          <span class="stat-title">Google Ads Traffic</span>
          <div class="stat-icon" style="background: rgba(251, 191, 36, 0.15); color: #fbbf24;"><i class="fa-brands fa-google"></i></div>
        </div>
        <div class="stat-val" style="color: #fbbf24;"><?php echo number_format($allSources['Google Ads'] ?? 0); ?></div>
        <div class="stat-sub">Visitors from Google Search &amp; Display</div>
      </div>

      <!-- Card 4: Meta / Instagram Ads -->
      <div class="stat-card">
        <div class="stat-top">
          <span class="stat-title">Meta / Instagram Ads</span>
          <div class="stat-icon" style="background: rgba(168, 85, 247, 0.15); color: #c084fc;"><i class="fa-brands fa-instagram"></i></div>
        </div>
        <div class="stat-val" style="color: #c084fc;"><?php echo number_format(($allSources['Instagram Ads'] ?? 0) + ($allSources['Facebook / Meta Ads'] ?? 0)); ?></div>
        <div class="stat-sub">Visitors from Social Media Ads</div>
      </div>
    </div>

    <!-- Analytics Breakdown -->
    <div class="analytics-grid">
      <!-- Traffic Sources Breakdown -->
      <div class="panel-card">
        <div class="panel-header">
          <h3 class="panel-title"><i class="fa-solid fa-chart-pie" style="color: var(--gold);"></i> Traffic Sources Breakdown (Where visitors come from)</h3>
          <span class="panel-badge">All-Time Statistics</span>
        </div>
        <div class="sources-list">
          <?php
            $maxSrc = max(array_values($allSources) ?: [1]);
            if ($maxSrc == 0) $maxSrc = 1;
            $colors = [
              'Google Ads' => '#38bdf8',
              'Instagram Ads' => '#c084fc',
              'Facebook / Meta Ads' => '#60a5fa',
              'Google Organic' => '#4ade80',
              'Direct' => '#94a3b8',
              'Other' => '#f59e0b'
            ];
            foreach ($allSources as $src => $count):
              $pct = round(($count / $maxSrc) * 100);
              $barColor = $colors[$src] ?? '#94a3b8';
          ?>
            <div class="source-row">
              <div class="source-name">
                <i class="fa-solid fa-circle fa-2xs" style="color: <?php echo $barColor; ?>;"></i>
                <span><?php echo htmlspecialchars($src); ?></span>
              </div>
              <div class="source-bar-wrap">
                <div class="source-bar-fill" style="width: <?php echo $pct; ?>%; background: <?php echo $barColor; ?>;"></div>
              </div>
              <div class="source-count"><?php echo number_format($count); ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Device Breakdown -->
      <div class="panel-card">
        <div class="panel-header">
          <h3 class="panel-title"><i class="fa-solid fa-mobile-screen" style="color: #38bdf8;"></i> Device Breakdown</h3>
          <span class="panel-badge">Platform</span>
        </div>
        <?php
          $mobCount = $allDevices['Mobile'] ?? 0;
          $deskCount = $allDevices['Desktop'] ?? 0;
          $totalDev = $mobCount + $deskCount;
          $mobPct = $totalDev > 0 ? round(($mobCount / $totalDev) * 100) : 0;
          $deskPct = $totalDev > 0 ? round(($deskCount / $totalDev) * 100) : 0;
        ?>
        <div style="padding: 10px 0;">
          <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <span style="font-weight: 700;"><i class="fa-solid fa-mobile-screen-button"></i> Mobile Phones</span>
            <span style="font-weight: 800; color: #38bdf8;"><?php echo $mobPct; ?>% (<?php echo number_format($mobCount); ?>)</span>
          </div>
          <div style="height: 10px; background: #1e293b; border-radius: 50px; overflow: hidden; margin-bottom: 18px;">
            <div style="height: 100%; width: <?php echo $mobPct; ?>%; background: #38bdf8;"></div>
          </div>

          <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <span style="font-weight: 700;"><i class="fa-solid fa-laptop"></i> Desktop / PC</span>
            <span style="font-weight: 800; color: #fbbf24;"><?php echo $deskPct; ?>% (<?php echo number_format($deskCount); ?>)</span>
          </div>
          <div style="height: 10px; background: #1e293b; border-radius: 50px; overflow: hidden;">
            <div style="height: 100%; width: <?php echo $deskPct; ?>%; background: #fbbf24;"></div>
          </div>
        </div>
        <div style="margin-top: 18px; font-size: 0.78rem; color: var(--text-muted); background: rgba(255,255,255,0.03); padding: 10px; border-radius: 8px;">
          <i class="fa-solid fa-circle-info"></i> Mobile traffic indicates visitors arriving from WhatsApp, Facebook &amp; Instagram ads.
        </div>
      </div>
    </div>
        </section>

        <section class="admin-tab-panel" data-tab-panel="leads" id="leads">
          <!-- Customer Leads Table -->
          <div class="panel-card" style="margin-bottom: 0;">
      <div class="panel-header">
        <h3 class="panel-title"><i class="fa-solid fa-address-book" style="color: var(--green);"></i> Customer Leads &amp; Inquiries (<?php echo count($leads); ?>)</h3>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <a href="admin.php?action=sync_minecrm" data-admin-internal="1" class="btn-nav" style="font-size: 0.76rem; padding: 6px 12px; background: rgba(34, 197, 94, 0.16); color: #4ade80; border-color: rgba(34, 197, 94, 0.4);">
            <i class="fa-solid fa-rotate"></i> Sync All to MineCRM
          </a>
          <a href="admin.php?action=export_csv" data-admin-internal="1" class="btn-nav btn-nav-gold" style="font-size: 0.76rem; padding: 6px 12px;">
            <i class="fa-solid fa-download"></i> Download CSV
          </a>
        </div>
      </div>

      <?php if (empty($leads)): ?>
        <div class="empty-state">
          <div class="empty-icon"><i class="fa-solid fa-inbox"></i></div>
          <h4 style="color: #ffffff; margin-bottom: 4px;">No Leads Received Yet</h4>
          <p style="font-size: 0.85rem;">When visitors submit the Hero form or the Mirrikh Popup, their phone numbers and ad source will appear here in real time!</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="leads-table">
            <thead>
              <tr>
                <th>Date &amp; Time (IST)</th>
                <th>Customer Name</th>
                <th>Mobile Number</th>
                <th>Email Address</th>
                <th>Plot Interest</th>
                <th>Traffic Source</th>
                <th>Device</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($leads as $lead):
                $src = $lead['source'] ?? 'Direct';
                $srcType = $lead['source_type'] ?? 'Direct';
                $badgeClass = 'badge-direct';
                if (stripos($src, 'google') !== false) $badgeClass = 'badge-google';
                elseif (stripos($src, 'insta') !== false) $badgeClass = 'badge-insta';
                elseif (stripos($src, 'meta') !== false || stripos($src, 'facebook') !== false) $badgeClass = 'badge-meta';
                elseif (stripos($src, 'organic') !== false) $badgeClass = 'badge-organic';

                // Extract strict 10 digits for dialing & clean display with +91
                $rawPhone = $lead['phone'] ?? '';
                $digitsPhone = preg_replace('/\D/', '', $rawPhone);
                if (strlen($digitsPhone) > 10 && (substr($digitsPhone, 0, 2) === '91' || substr($digitsPhone, 0, 1) === '0')) {
                    $digitsPhone = substr($digitsPhone, -10);
                }
                $displayPhone = '+91 ' . (strlen($digitsPhone) === 10 ? preg_replace('/(\d{5})(\d{5})/', '$1 $2', $digitsPhone) : $rawPhone);
              ?>
                <tr>
                  <td style="color: var(--text-muted); font-size: 0.8rem;"><?php echo htmlspecialchars($lead['time'] ?? 'Recent'); ?></td>
                  <td class="lead-name"><?php echo htmlspecialchars($lead['name'] ?? 'Visitor'); ?></td>
                  <td class="lead-phone">
                    <span style="font-weight: 700; color: #4ade80; font-family: monospace; font-size: 0.92rem;"><?php echo htmlspecialchars($displayPhone); ?></span>
                  </td>
                  <td style="font-size: 0.82rem;">
                    <?php $leadEmail = trim((string)($lead['email'] ?? '')); ?>
                    <?php if ($leadEmail !== ''): ?>
                      <a href="mailto:<?php echo htmlspecialchars($leadEmail); ?>" style="color: #38bdf8; font-weight: 600; word-break: break-all;">
                        <i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($leadEmail); ?>
                      </a>
                      <?php if (!empty($lead['email_verified'])): ?>
                        <div style="font-size: 0.7rem; color: #4ade80; margin-top: 3px; font-weight: 700;">
                          <i class="fa-solid fa-circle-check"></i> OTP Verified
                        </div>
                      <?php endif; ?>
                    <?php else: ?>
                      <span style="color: #64748b;">Not provided</span>
                    <?php endif; ?>
                  </td>
                  <td class="lead-interest">
                    <?php echo htmlspecialchars($lead['interest'] ?? 'Dholera Plots'); ?>
                    <?php if (!empty($lead['budget'])): ?>
                      <div style="font-size:0.75rem; color:#fbbf24; margin-top:3px;"><i class="fa-solid fa-wallet"></i> Budget: <?php echo htmlspecialchars($lead['budget']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($lead['enquiry_source'])): ?>
                      <div style="font-size:0.72rem; color:#94a3b8; margin-top:1px;"><i class="fa-solid fa-bullhorn"></i> Via: <?php echo htmlspecialchars($lead['enquiry_source']); ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="badge-src <?php echo $badgeClass; ?>">
                      <i class="fa-solid fa-bullseye"></i> <?php echo htmlspecialchars($src); ?>
                    </span>
                    <?php if (!empty($lead['crm_synced'])): ?>
                      <div style="font-size:0.7rem; color:#4ade80; margin-top:4px; font-weight:700;"><i class="fa-solid fa-cloud-check"></i> MineCRM Synced<?php echo !empty($lead['crm_lead_id']) ? ' #' . (int)$lead['crm_lead_id'] : ''; ?></div>
                    <?php endif; ?>
                  </td>
                  <td style="font-size: 0.8rem; color: var(--text-muted);"><i class="fa-solid fa-<?php echo ($lead['device'] ?? '') === 'Mobile' ? 'mobile-screen' : 'laptop'; ?>"></i> <?php echo htmlspecialchars($lead['device'] ?? 'Mobile'); ?></td>
                  <td>
                    <div class="lead-actions">
                      <a href="tel:+91<?php echo htmlspecialchars($digitsPhone); ?>" class="btn-act btn-act-call" title="Call Customer">
                        <i class="fa-solid fa-phone"></i> Call
                      </a>
                      <a href="https://api.whatsapp.com/send?phone=91<?php echo htmlspecialchars($digitsPhone); ?>&text=<?php echo urlencode('Hi ' . ($lead['name'] ?? '') . ', thank you for inquiring about Dholera Smart City plots on our website. How can I help you today?'); ?>" target="_blank" class="btn-act btn-act-wa" title="WhatsApp Customer">
                        <i class="fa-brands fa-whatsapp"></i> Chat
                      </a>
                      <a href="admin.php?action=delete_lead&id=<?php echo urlencode($lead['id'] ?? ''); ?>" data-admin-internal="1" onclick="return confirm('Are you sure you want to delete this lead?');" class="btn-act" style="background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); padding: 5px 8px;" title="Delete Lead">
                        <i class="fa-solid fa-trash"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
        </section>

        <section class="admin-tab-panel" data-tab-panel="gallery">
          <!-- Project Gallery & Updates Manager (Admin CMS) -->
          <div class="panel-card" id="gallery-manager" style="margin-bottom: 0;">
      <div class="panel-header">
        <h3 class="panel-title">
          <i class="fa-solid fa-images" style="color: #fdba74;"></i>
          Project Gallery &amp; Read More Updates Manager (<?php echo count($galleryPosts); ?>)
        </h3>
        <a href="./#gallery" target="_blank" class="btn-nav" style="font-size: 0.76rem; padding: 6px 12px;">
          <i class="fa-solid fa-eye"></i> Preview Gallery
        </a>
      </div>

      <?php if (!empty($_SESSION['gallery_flash'])):
        $gf = $_SESSION['gallery_flash'];
        $isErr = ($gf['type'] ?? '') === 'error';
      ?>
        <div style="background: <?php echo $isErr ? 'rgba(239, 68, 68, 0.14)' : 'rgba(34, 197, 94, 0.14)'; ?>; border: 1px solid <?php echo $isErr ? 'rgba(239, 68, 68, 0.4)' : 'rgba(34, 197, 94, 0.4)'; ?>; color: <?php echo $isErr ? '#fca5a5' : '#4ade80'; ?>; padding: 11px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 0.88rem; font-weight: 600;">
          <i class="fa-solid fa-<?php echo $isErr ? 'circle-exclamation' : 'circle-check'; ?>"></i>
          <?php echo htmlspecialchars((string)($gf['msg'] ?? '')); ?>
        </div>
        <?php unset($_SESSION['gallery_flash']); ?>
      <?php endif; ?>

      <!-- Add / Edit Card Form -->
      <form method="POST" action="admin.php#gallery-manager" enctype="multipart/form-data" style="background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 18px; margin-bottom: 22px;">
        <input type="hidden" name="gallery_action" value="save">
        <input type="hidden" name="edit_id" value="<?php echo htmlspecialchars((string)($editingGalleryPost['id'] ?? '')); ?>">
        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars((string)($editingGalleryPost['image'] ?? '')); ?>">

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
          <strong style="color: #fbbf24; font-size: 0.96rem;">
            <i class="fa-solid fa-<?php echo $editingGalleryPost ? 'pen-to-square' : 'circle-plus'; ?>"></i>
            <?php echo $editingGalleryPost ? 'Edit Gallery Card' : 'Add New Gallery Card (Image + Text + Read More Page)'; ?>
          </strong>
          <?php if ($editingGalleryPost): ?>
            <a href="admin.php#gallery-manager" data-admin-internal="1" class="btn-nav" style="font-size: 0.74rem; padding: 4px 10px;">Cancel Edit</a>
          <?php endif; ?>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px;">
          <div>
            <label class="login-label" for="galTitle">Card Title / Heading Text *</label>
            <input type="text" id="galTitle" name="title" class="login-input" required
              placeholder="e.g. Dholera Semiconductor Jobs & Tech Hub"
              value="<?php echo htmlspecialchars((string)($editingGalleryPost['title'] ?? '')); ?>">
          </div>

          <div>
            <label class="login-label" for="galCategory">Category / Tag</label>
            <input type="text" id="galCategory" name="category" class="login-input"
              placeholder="e.g. Infrastructure Update"
              value="<?php echo htmlspecialchars((string)($editingGalleryPost['category'] ?? 'Dholera Ground Development')); ?>">
          </div>

          <div>
            <label class="login-label" for="galImage">Upload Image <?php echo $editingGalleryPost ? '(Optional to change)' : '*'; ?></label>
            <input type="file" id="galImage" name="image_file" accept=".jpg,.jpeg,.png,.webp,.gif" class="login-input" style="padding: 9px 12px;" <?php echo $editingGalleryPost ? '' : 'required'; ?>>
            <?php if (!empty($editingGalleryPost['image'])): ?>
              <div style="margin-top: 6px; display: flex; align-items: center; gap: 8px;">
                <img src="<?php echo htmlspecialchars((string)$editingGalleryPost['image']); ?>" alt="Current" style="width: 56px; height: 36px; object-fit: cover; border-radius: 5px; border: 1px solid rgba(255,255,255,0.2);">
                <span style="font-size: 0.72rem; color: #94a3b8;">Current image preserved if left blank</span>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div style="margin-bottom: 14px;">
          <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px;">
            <label class="login-label" for="galContent" style="margin-bottom: 0;">Full Page Content (Opens when visitor clicks "Read More")</label>
            <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
              <button type="button" onclick="insertGalleryFormat('\n## Section Heading\n')" class="btn-nav" style="font-size: 0.74rem; padding: 5px 10px; background: rgba(232, 107, 53, 0.2); color: #fdba74; border-color: rgba(232, 107, 53, 0.45); cursor: pointer;">
                <i class="fa-solid fa-heading"></i> + Highlight Heading
              </button>
              <button type="button" onclick="insertGalleryFormat(' **Highlight Text** ')" class="btn-nav" style="font-size: 0.74rem; padding: 5px 10px; cursor: pointer;">
                <i class="fa-solid fa-highlighter"></i> + Highlight Word
              </button>
              <button type="button" onclick="insertGalleryFormat('\n- Key highlight point')" class="btn-nav" style="font-size: 0.74rem; padding: 5px 10px; cursor: pointer;">
                <i class="fa-solid fa-list-ul"></i> + Bullet Point
              </button>
              <button type="button" id="btnInsertInlineImg" onclick="document.getElementById('galInlineImgPicker').click();" class="btn-nav" style="font-size: 0.74rem; padding: 5px 12px; background: rgba(251, 191, 36, 0.2); color: #fbbf24; border-color: rgba(251, 191, 36, 0.5); cursor: pointer;">
                <i class="fa-solid fa-image"></i> + Bich Me Image (At Cursor)
              </button>
              <input type="file" id="galInlineImgPicker" accept=".jpg,.jpeg,.png,.webp,.gif" style="display: none;">
            </div>
          </div>
          <textarea id="galContent" name="content" rows="7" class="login-input" placeholder="Yahan article text likhein ya paste karein... Short headings automatically highlight hongi, ya '## Heading' use karein!"><?php echo htmlspecialchars((string)($editingGalleryPost['content'] ?? '')); ?></textarea>
          <div id="inlineUploadStatus" style="font-size: 0.76rem; color: #94a3b8; margin-top: 5px;">
            Tip: Headings automatically orange highlight bar me dikhengi! Bich me images neeche diye 6 slots se ya upar "+ Bich Me Image" button se lagayein.
          </div>
        </div>

        <!-- 6 Structured Article Sections (Heading + Uske Neeche Related Image + Text) -->
        <div style="margin-bottom: 16px; padding: 14px; background: rgba(30, 41, 59, 0.55); border: 1px dashed rgba(251, 191, 36, 0.4); border-radius: 10px;">
          <label class="login-label" style="color: #fbbf24; margin-bottom: 4px;">
            <i class="fa-solid fa-layer-group"></i> Article Sections: Heading + Related Image + Text (Up to 6 Sections - Optional)
          </label>
          <div style="font-size: 0.75rem; color: #94a3b8; margin-bottom: 12px;">
            Har section mein aap <strong>Highlighted Heading</strong> + usse related <strong>Image</strong> + uske neeche <strong>Paragraph</strong> daal sakte hain (bilkul blog layout jaisa).
          </div>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 12px;">
            <?php
              $existingSections = is_array($editingGalleryPost['sections'] ?? null) ? array_values($editingGalleryPost['sections']) : [];
              for ($s = 1; $s <= 6; $s++):
                $secItem = $existingSections[$s - 1] ?? [];
                $sHead   = (string)($secItem['heading'] ?? '');
                $sImg    = (string)($secItem['image'] ?? '');
                $sBody   = (string)($secItem['content'] ?? '');
            ?>
              <div style="background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; padding: 12px;">
                <div style="font-size: 0.78rem; font-weight: 800; color: #fdba74; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                  <span style="background: rgba(232, 107, 53, 0.25); padding: 2px 8px; border-radius: 4px;">Section #<?php echo $s; ?></span>
                  <span style="color: #94a3b8; font-weight: 500;">Heading + Image + Text</span>
                </div>
                <input type="text" name="section_heading_<?php echo $s; ?>" class="login-input" style="padding: 8px 10px; font-size: 0.84rem; margin-bottom: 8px;"
                  placeholder="Section Heading (e.g. Dholera Semiconductor Jobs at Tata Electronics)"
                  value="<?php echo htmlspecialchars($sHead); ?>">
                <div style="margin-bottom: 8px;">
                  <input type="file" name="section_image_<?php echo $s; ?>" accept=".jpg,.jpeg,.png,.webp,.gif" style="width: 100%; font-size: 0.74rem; color: #cbd5e1;">
                  <?php if ($sImg !== ''): ?>
                    <input type="hidden" name="keep_section_image_<?php echo $s; ?>" value="<?php echo htmlspecialchars($sImg); ?>">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 6px;">
                      <img src="<?php echo htmlspecialchars($sImg); ?>" alt="" style="width: 56px; height: 34px; object-fit: cover; border-radius: 4px; border: 1px solid rgba(255,255,255,0.2);">
                      <label style="font-size: 0.72rem; color: #fca5a5; cursor: pointer;">
                        <input type="checkbox" name="remove_section_image_<?php echo $s; ?>" value="1"> Remove Image
                      </label>
                    </div>
                  <?php endif; ?>
                </div>
                <textarea name="section_content_<?php echo $s; ?>" rows="3" class="login-input" style="padding: 8px 10px; font-size: 0.82rem;"
                  placeholder="Is heading se related details / paragraphs yahan likhein..."><?php echo htmlspecialchars($sBody); ?></textarea>
              </div>
            <?php endfor; ?>
          </div>

          <?php if (!empty($editingGalleryPost['mid_images']) && is_array($editingGalleryPost['mid_images'])): ?>
            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px;">
              <?php foreach ($editingGalleryPost['mid_images'] as $mImg): ?>
                <label style="display: flex; align-items: center; gap: 6px; background: rgba(15, 23, 42, 0.8); padding: 5px 9px; border-radius: 7px; border: 1px solid rgba(255,255,255,0.12); font-size: 0.74rem; color: #cbd5e1; cursor: pointer;">
                  <input type="checkbox" name="keep_mid_images[]" value="<?php echo htmlspecialchars((string)$mImg); ?>" checked>
                  <img src="<?php echo htmlspecialchars((string)$mImg); ?>" alt="" style="width: 42px; height: 28px; object-fit: cover; border-radius: 4px;">
                  <span>Keep Legacy Image</span>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div style="display: flex; justify-content: flex-end;">
          <button type="submit" class="btn-login" style="width: auto; padding: 12px 28px; white-space: nowrap;">
            <i class="fa-solid fa-<?php echo $editingGalleryPost ? 'floppy-disk' : 'cloud-arrow-up'; ?>"></i>
            <?php echo $editingGalleryPost ? 'Update Card' : 'Publish Card'; ?>
          </button>
        </div>
      </form>

      <!-- Existing Cards Table -->
      <div class="table-responsive">
        <table class="leads-table">
          <thead>
            <tr>
              <th>Image</th>
              <th>Card Text / Title</th>
              <th>Category</th>
              <th>Read More Page</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($galleryPosts as $gIdx => $gp):
              $gpId  = (string)($gp['id'] ?? '');
              $gpUrl = getGalleryPostUrl($gp, $BASE_URI);
            ?>
              <tr>
                <td>
                  <img src="<?php echo htmlspecialchars((string)($gp['image'] ?? '')); ?>" alt="" style="width: 84px; height: 52px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(255,255,255,0.12);">
                </td>
                <td class="lead-name" style="max-width: 300px;"><?php echo htmlspecialchars((string)($gp['title'] ?? '')); ?></td>
                <td><span class="badge-src badge-direct"><?php echo htmlspecialchars((string)($gp['category'] ?? 'Update')); ?></span></td>
                <td>
                  <a href="<?php echo htmlspecialchars($gpUrl); ?>" target="_blank" style="color: #fbbf24; font-size: 0.78rem; font-weight: 700; text-decoration: underline;">
                    Open Page <i class="fa-solid fa-arrow-up-right-from-square fa-2xs"></i>
                  </a>
                </td>
                <td>
                  <div class="lead-actions">
                    <?php if ($gIdx > 0): ?>
                      <a href="admin.php?action=move_gallery&id=<?php echo urlencode($gpId); ?>&dir=up" data-admin-internal="1" class="btn-act" style="background: rgba(148,163,184,0.2); color: #e2e8f0;" title="Move Up"><i class="fa-solid fa-arrow-up"></i></a>
                    <?php endif; ?>
                    <?php if ($gIdx < count($galleryPosts) - 1): ?>
                      <a href="admin.php?action=move_gallery&id=<?php echo urlencode($gpId); ?>&dir=down" data-admin-internal="1" class="btn-act" style="background: rgba(148,163,184,0.2); color: #e2e8f0;" title="Move Down"><i class="fa-solid fa-arrow-down"></i></a>
                    <?php endif; ?>
                    <a href="admin.php?edit_gallery=<?php echo urlencode($gpId); ?>#gallery-manager" data-admin-internal="1" class="btn-act btn-act-call" title="Edit Card">
                      <i class="fa-solid fa-pen"></i> Edit
                    </a>
                    <a href="admin.php?action=delete_gallery&id=<?php echo urlencode($gpId); ?>" data-admin-internal="1" onclick="return confirm('Delete this gallery card?');" class="btn-act" style="background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4);" title="Delete Card">
                      <i class="fa-solid fa-trash"></i>
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
        </section>

        <section class="admin-tab-panel" data-tab-panel="visitors" id="visitors">
          <!-- Live Visitors Activity Stream -->
          <div class="panel-card">
      <div class="panel-header">
        <h3 class="panel-title"><i class="fa-solid fa-satellite-dish" style="color: #38bdf8;"></i> Recent Live Visitors Log (Last <?php echo count($recentVisitors); ?> visits)</h3>
        <span class="panel-badge">Real-Time Traffic</span>
      </div>

      <?php if (empty($recentVisitors)): ?>
        <div class="empty-state">
          <p>No recent visitor logs yet. Refresh the landing page to generate your first visit entry!</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="leads-table">
            <thead>
              <tr>
                <th>Time (IST)</th>
                <th>Traffic Channel / Source</th>
                <th>Device</th>
                <th>Page Visited</th>
                <th>Referrer</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach (array_slice($recentVisitors, 0, 30) as $vis):
                $src = $vis['source'] ?? 'Direct';
                $badgeClass = 'badge-direct';
                if (stripos($src, 'google') !== false) $badgeClass = 'badge-google';
                elseif (stripos($src, 'insta') !== false) $badgeClass = 'badge-insta';
                elseif (stripos($src, 'meta') !== false || stripos($src, 'facebook') !== false) $badgeClass = 'badge-meta';
                elseif (stripos($src, 'organic') !== false) $badgeClass = 'badge-organic';
              ?>
                <tr>
                  <td style="color: var(--text-muted); font-size: 0.8rem;"><?php echo htmlspecialchars($vis['time']); ?></td>
                  <td>
                    <span class="badge-src <?php echo $badgeClass; ?>">
                      <?php echo htmlspecialchars($src); ?>
                    </span>
                  </td>
                  <td style="font-size: 0.8rem; color: var(--text-muted);"><i class="fa-solid fa-<?php echo ($vis['device'] ?? '') === 'Mobile' ? 'mobile-screen' : 'laptop'; ?>"></i> <?php echo htmlspecialchars($vis['device'] ?? 'Mobile'); ?></td>
                  <td style="font-family: monospace; font-size: 0.8rem; color: #cbd5e1;"><?php echo htmlspecialchars($vis['page']); ?></td>
                  <td style="font-size: 0.8rem; color: var(--text-muted);"><?php echo htmlspecialchars($vis['ref']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
        </section>

        <section class="admin-tab-panel" data-tab-panel="smtp">
          <!-- Email OTP & SMTP Settings Panel -->
          <div class="panel-card" id="smtp-settings" style="margin-top: 0;">
      <div class="panel-header">
        <h3 class="panel-title">
          <i class="fa-solid fa-envelope-circle-check" style="color: #4ade80;"></i>
          Email OTP &amp; SMTP Delivery Settings
        </h3>
        <span class="badge-src <?php echo !empty($mailConfig['smtp_ready']) ? 'src-direct' : 'src-social'; ?>">
          <?php echo !empty($mailConfig['smtp_ready']) ? 'SMTP Active (' . htmlspecialchars($mailConfig['smtp_host']) . ')' : 'Using PHP mail() Fallback'; ?>
        </span>
      </div>

      <?php if (!empty($_SESSION['smtp_flash'])):
        $sf = $_SESSION['smtp_flash'];
        $sErr = ($sf['type'] ?? '') === 'error';
      ?>
        <div style="background: <?php echo $sErr ? 'rgba(239, 68, 68, 0.14)' : 'rgba(34, 197, 94, 0.14)'; ?>; border: 1px solid <?php echo $sErr ? 'rgba(239, 68, 68, 0.4)' : 'rgba(34, 197, 94, 0.4)'; ?>; color: <?php echo $sErr ? '#fca5a5' : '#4ade80'; ?>; padding: 11px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 0.88rem; font-weight: 600;">
          <i class="fa-solid fa-<?php echo $sErr ? 'circle-exclamation' : 'circle-check'; ?>"></i>
          <?php echo htmlspecialchars((string)($sf['msg'] ?? '')); ?>
        </div>
        <?php unset($_SESSION['smtp_flash']); ?>
      <?php endif; ?>

      <p style="font-size: 0.84rem; color: #94a3b8; margin-bottom: 14px;">
        Agar shared hosting par <code>PHP mail()</code> OTP Gmail par deliver na ho, to yahan Gmail App Password (<code>smtp.gmail.com</code>, Port <code>465</code> SSL ya <code>587</code> TLS) ya apna <code>mail.dholera.top</code> email SMTP save karein.
      </p>

      <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px;">
        <button type="button" class="btn-nav" style="font-size:0.75rem; padding:5px 10px;" onclick="document.getElementById('smtpHost').value='smtp.gmail.com';document.getElementById('smtpPort').value='465';document.getElementById('smtpSecure').value='ssl';">Preset: Gmail SMTP (SSL 465)</button>
        <button type="button" class="btn-nav" style="font-size:0.75rem; padding:5px 10px;" onclick="document.getElementById('smtpHost').value='mail.dholera.top';document.getElementById('smtpPort').value='465';document.getElementById('smtpSecure').value='ssl';">Preset: mail.dholera.top (SSL 465)</button>
      </div>

      <form method="POST" action="admin.php#smtp-settings" style="background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 18px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 14px;">
          <div>
            <label class="login-label" for="smtpHost">SMTP Host</label>
            <input type="text" id="smtpHost" name="smtp_host" class="login-input" placeholder="smtp.gmail.com" value="<?php echo htmlspecialchars((string)($mailConfig['smtp_host'] ?? '')); ?>">
          </div>
          <div>
            <label class="login-label" for="smtpPort">SMTP Port</label>
            <input type="number" id="smtpPort" name="smtp_port" class="login-input" value="<?php echo (int)($mailConfig['smtp_port'] ?? 465); ?>">
          </div>
          <div>
            <label class="login-label" for="smtpSecure">Encryption</label>
            <select id="smtpSecure" name="smtp_secure" class="login-input">
              <option value="ssl" <?php echo (($mailConfig['smtp_secure'] ?? '') === 'ssl') ? 'selected' : ''; ?>>SSL (Port 465)</option>
              <option value="tls" <?php echo (($mailConfig['smtp_secure'] ?? '') === 'tls') ? 'selected' : ''; ?>>TLS / STARTTLS (Port 587)</option>
              <option value="none" <?php echo (($mailConfig['smtp_secure'] ?? '') === 'none') ? 'selected' : ''; ?>>None</option>
            </select>
          </div>
          <div>
            <label class="login-label" for="smtpUser">SMTP Username / Email</label>
            <input type="text" id="smtpUser" name="smtp_user" class="login-input" placeholder="yourname@gmail.com" value="<?php echo htmlspecialchars((string)($mailConfig['smtp_user'] ?? '')); ?>">
          </div>
          <div>
            <label class="login-label" for="smtpPass">SMTP Password / Gmail App Password</label>
            <input type="password" id="smtpPass" name="smtp_pass" class="login-input" placeholder="<?php echo !empty($mailConfig['smtp_pass']) ? 'Saved (leave blank to keep)' : '16-char App Password'; ?>">
          </div>
          <div>
            <label class="login-label" for="smtpFrom">From Email Address</label>
            <input type="email" id="smtpFrom" name="from_email" class="login-input" placeholder="leads@dholera.top" value="<?php echo htmlspecialchars((string)($mailConfig['from_email'] ?? '')); ?>">
          </div>
          <div>
            <label class="login-label" for="smtpFromName">Sender Display Name</label>
            <input type="text" id="smtpFromName" name="from_name" class="login-input" value="<?php echo htmlspecialchars((string)($mailConfig['from_name'] ?? 'Dholera Smart City')); ?>">
          </div>
          <div>
            <label class="login-label" for="smtpTestEmail">Test Recipient Email</label>
            <input type="email" id="smtpTestEmail" name="test_email" class="login-input" placeholder="pyugesh66@gmail.com">
          </div>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button type="submit" name="smtp_action" value="save" class="btn-nav" style="background: linear-gradient(135deg, #f59e0b, #fbbf24); color: #0f172a; font-weight: 800; padding: 9px 18px;">
            <i class="fa-solid fa-floppy-disk"></i> Save SMTP Settings
          </button>
          <button type="submit" name="smtp_action" value="test" class="btn-nav" style="background: rgba(34, 197, 94, 0.2); border-color: rgba(34, 197, 94, 0.45); color: #4ade80; font-weight: 700; padding: 9px 18px;">
            <i class="fa-solid fa-paper-plane"></i> Save &amp; Send Test OTP Email
          </button>
        </div>
      </form>
    </div>
        </section>

        <section class="admin-tab-panel" data-tab-panel="banner">
          <!-- Hero Banner Manager Panel -->
          <div class="panel-card" id="hero-banner-manager" style="margin-top: 0;">
      <div class="panel-header">
        <h3 class="panel-title">
          <i class="fa-solid fa-panorama" style="color: #38bdf8;"></i>
          Website Hero Banner Manager (Auto Size)
        </h3>
        <span class="badge-src src-direct">
          Active Size: <?php echo (int)($heroBannerCfg['width'] ?? 1902); ?> &times; <?php echo (int)($heroBannerCfg['height'] ?? 552); ?> px
          (<?php echo !empty($heroBannerCfg['is_custom']) ? 'Custom Uploaded' : 'Default banner3.webp'; ?>)
        </span>
      </div>

      <?php if (!empty($_SESSION['banner_flash'])):
        $bf = $_SESSION['banner_flash'];
        $bErr = ($bf['type'] ?? '') === 'error';
      ?>
        <div style="background: <?php echo $bErr ? 'rgba(239, 68, 68, 0.14)' : 'rgba(34, 197, 94, 0.14)'; ?>; border: 1px solid <?php echo $bErr ? 'rgba(239, 68, 68, 0.4)' : 'rgba(34, 197, 94, 0.4)'; ?>; color: <?php echo $bErr ? '#fca5a5' : '#4ade80'; ?>; padding: 11px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 0.88rem; font-weight: 600;">
          <i class="fa-solid fa-<?php echo $bErr ? 'circle-exclamation' : 'circle-check'; ?>"></i>
          <?php echo htmlspecialchars((string)($bf['msg'] ?? '')); ?>
        </div>
        <?php unset($_SESSION['banner_flash']); ?>
      <?php endif; ?>

      <div style="margin-bottom: 16px; background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 14px;">
        <div style="font-size: 0.8rem; color: #94a3b8; margin-bottom: 8px; font-weight: 600;">
          Current Live Hero Banner Preview (automatically renders at natural ratio without stretching):
        </div>
        <img src="<?php echo htmlspecialchars((string)($heroBannerCfg['desktop_url'] ?? 'assets/images/banner3.webp')); ?>"
             alt="Current Hero Banner"
             style="width: 100%; max-height: 240px; object-fit: contain; border-radius: 8px; border: 1px solid rgba(255,255,255,0.12); background: #071936;">
      </div>

      <form method="POST" action="admin.php#hero-banner-manager" enctype="multipart/form-data" style="background: rgba(15, 23, 42, 0.65); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 18px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 14px; margin-bottom: 14px;">
          <div>
            <label class="login-label" for="heroBannerFile">Upload New Hero Banner (JPG, PNG, or WebP)</label>
            <input type="file" id="heroBannerFile" name="hero_banner_file" accept="image/jpeg,image/png,image/webp" class="login-input" style="padding: 8px;">
            <small style="color:#94a3b8; font-size:0.75rem;">Jo bhi size upload karenge, website automatic uska exact aspect ratio le legi.</small>
          </div>
          <div>
            <label class="login-label" for="heroBannerAlt">Banner Alt / Title Text (SEO)</label>
            <input type="text" id="heroBannerAlt" name="banner_alt" class="login-input" value="<?php echo htmlspecialchars((string)($heroBannerCfg['alt'] ?? 'Invest in Dholera Smart City – Residential & Industrial Plots')); ?>">
          </div>
          <div>
            <label class="login-label" for="bannerTitle1">Banner Heading Line 1 (White)</label>
            <input type="text" id="bannerTitle1" name="title_line1" class="login-input" value="<?php echo htmlspecialchars((string)($heroBannerCfg['title_line1'] ?? 'Invest in Dholera Smart City –')); ?>">
          </div>
          <div>
            <label class="login-label" for="bannerTitle2">Banner Heading Line 2 (Gold)</label>
            <input type="text" id="bannerTitle2" name="title_line2" class="login-input" value="<?php echo htmlspecialchars((string)($heroBannerCfg['title_line2'] ?? 'Residential & Industrial Plots')); ?>">
          </div>
          <div style="grid-column: 1 / -1;">
            <label class="login-label" for="bannerSubtitle">Banner Subtitle Description</label>
            <input type="text" id="bannerSubtitle" name="subtitle" class="login-input" value="<?php echo htmlspecialchars((string)($heroBannerCfg['subtitle'] ?? 'Explore strategically located residential and industrial plots with project details, transparent pricing and site visit assistance.')); ?>">
          </div>
          <div>
            <label class="login-label" for="bannerResPrice">Residential Plots Price</label>
            <input type="text" id="bannerResPrice" name="res_price" class="login-input" value="<?php echo htmlspecialchars((string)($heroBannerCfg['res_price'] ?? '₹12,450')); ?>">
          </div>
          <div>
            <label class="login-label" for="bannerIndPrice">Industrial Plots Price</label>
            <input type="text" id="bannerIndPrice" name="ind_price" class="login-input" value="<?php echo htmlspecialchars((string)($heroBannerCfg['ind_price'] ?? '₹8,950')); ?>">
          </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:14px;">
          <label style="display: inline-flex; align-items: center; gap: 8px; color: #e2e8f0; font-size: 0.85rem; cursor: pointer;">
            <input type="checkbox" name="show_text_overlay" value="1" <?php echo !empty($heroBannerCfg['show_text_overlay']) ? 'checked' : ''; ?>>
            Show Heading, Subtitle &amp; Residential/Industrial Price Cards on Banner (Auto-ON for custom uploaded photos)
          </label>
          <label style="display: inline-flex; align-items: center; gap: 8px; color: #e2e8f0; font-size: 0.85rem; cursor: pointer;">
            <input type="checkbox" name="show_cta" value="1" <?php echo !empty($heroBannerCfg['show_cta']) ? 'checked' : ''; ?>>
            Show &ldquo;Get Latest Price&rdquo; &amp; &ldquo;Book a Site Visit&rdquo; CTA buttons on banner
          </label>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button type="submit" name="banner_action" value="upload" class="btn-nav" style="background: linear-gradient(135deg, #38bdf8, #0284c7); color: #ffffff; font-weight: 800; padding: 9px 18px;">
            <i class="fa-solid fa-cloud-arrow-up"></i> Upload &amp; Activate New Banner
          </button>
          <button type="submit" name="banner_action" value="update_opts" class="btn-nav" style="background: rgba(245, 158, 11, 0.2); border-color: rgba(245, 158, 11, 0.45); color: #fbbf24; font-weight: 700; padding: 9px 16px;">
            <i class="fa-solid fa-sliders"></i> Save Options Only
          </button>
          <?php if (!empty($heroBannerCfg['is_custom'])): ?>
            <button type="submit" name="banner_action" value="reset" class="btn-nav" style="background: rgba(239, 68, 68, 0.16); border-color: rgba(239, 68, 68, 0.4); color: #fca5a5; font-weight: 700; padding: 9px 16px;">
              <i class="fa-solid fa-rotate-left"></i> Reset to Default Banner
            </button>
          <?php endif; ?>
        </div>
      </form>
    </div>
        </section>
      </div>
    </div>
  </main>
  <script>
    window.openAdminTab = function (tabName) {
      var target = tabName || 'overview';
      var btns = document.querySelectorAll('.sidebar-btn[data-tab]');
      var panels = document.querySelectorAll('.admin-tab-panel[data-tab-panel]');
      var found = false;
      panels.forEach(function (p) {
        var match = p.getAttribute('data-tab-panel') === target;
        p.classList.toggle('active', match);
        if (match) found = true;
      });
      if (!found) target = 'overview';
      btns.forEach(function (b) {
        b.classList.toggle('active', b.getAttribute('data-tab') === target);
      });
      try {
        var hashMap = {
          overview: '#overview',
          leads: '#leads',
          banner: '#hero-banner-manager',
          gallery: '#gallery-manager',
          smtp: '#smtp-settings',
          visitors: '#visitors'
        };
        if (window.history && window.history.replaceState && hashMap[target]) {
          window.history.replaceState(null, '', hashMap[target]);
        }
      } catch (err) {}
    };

    (function () {
      var hash = (window.location.hash || '').toLowerCase();
      var search = (window.location.search || '').toLowerCase();
      var initial = 'overview';
      if (hash === '#hero-banner-manager' || hash === '#banner') {
        initial = 'banner';
      } else if (hash === '#gallery-manager' || hash === '#gallery' || search.indexOf('edit_gallery=') !== -1) {
        initial = 'gallery';
      } else if (hash === '#smtp-settings' || hash === '#smtp') {
        initial = 'smtp';
      } else if (hash === '#leads') {
        initial = 'leads';
      } else if (hash === '#visitors') {
        initial = 'visitors';
      }
      window.openAdminTab(initial);
    })();
  </script>
  <script>
    (function () {
      var allowInternalNav = false;
      var logoutSent = false;

      document.addEventListener('click', function (e) {
        if (e.defaultPrevented) return;
        var link = e.target && e.target.closest ? e.target.closest('a[data-admin-internal="1"]') : null;
        if (link) {
          allowInternalNav = true;
          setTimeout(function () { allowInternalNav = false; }, 4000);
        }
      }, false);

      document.addEventListener('submit', function () {
        allowInternalNav = true;
        setTimeout(function () { allowInternalNav = false; }, 8000);
      }, true);

      function triggerAutoLogout() {
        if (allowInternalNav || logoutSent) return;
        logoutSent = true;
        try {
          if (navigator.sendBeacon) {
            navigator.sendBeacon('admin.php?action=auto_logout');
            return;
          }
        } catch (err) {}
        try {
          fetch('admin.php?action=auto_logout', {
            method: 'POST',
            keepalive: true,
            credentials: 'same-origin'
          });
        } catch (err) {}
      }

      window.addEventListener('pagehide', triggerAutoLogout);
      window.addEventListener('beforeunload', triggerAutoLogout);
      window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
          window.location.reload();
        }
      });
    })();

    // Gallery Content Editor Toolbar & Instant Mid-Article Image Uploader
    window.insertGalleryFormat = function (snippet) {
      var ta = document.getElementById('galContent');
      if (!ta) return;
      var start = ta.selectionStart || 0;
      var end = ta.selectionEnd || 0;
      var val = ta.value;
      ta.value = val.substring(0, start) + snippet + val.substring(end);
      ta.focus();
      var pos = start + snippet.length;
      ta.setSelectionRange(pos, pos);
    };

    (function () {
      var picker = document.getElementById('galInlineImgPicker');
      var statusEl = document.getElementById('inlineUploadStatus');
      var btn = document.getElementById('btnInsertInlineImg');
      if (!picker) return;

      picker.addEventListener('change', function () {
        if (!picker.files || !picker.files[0]) return;
        var file = picker.files[0];
        var caption = window.prompt('Image ke neeche koi caption likhna ho to likhein (Optional — khali chhod kar OK dabayein):', '') || '';

        if (statusEl) statusEl.innerHTML = '<span style="color:#fbbf24;"><i class="fa-solid fa-spinner fa-spin"></i> Image upload ho rahi hai...</span>';
        if (btn) btn.disabled = true;

        var fd = new FormData();
        fd.append('inline_image', file);

        fetch('admin.php?action=upload_inline_image', {
          method: 'POST',
          body: fd,
          credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.ok && data.path) {
            var tag = '\n[[img:' + data.path + (caption.trim() ? '|' + caption.trim() : '') + ']]\n';
            window.insertGalleryFormat(tag);
            if (statusEl) statusEl.innerHTML = '<span style="color:#4ade80;"><i class="fa-solid fa-circle-check"></i> Image article ke beech mein insert ho gayi! Ab "Publish / Update Card" par click karein.</span>';
          } else {
            if (statusEl) statusEl.innerHTML = '<span style="color:#fca5a5;">Upload error: ' + ((data && data.error) || 'Failed') + '</span>';
          }
        })
        .catch(function () {
          if (statusEl) statusEl.innerHTML = '<span style="color:#fca5a5;">Network error while uploading image.</span>';
        })
        .finally(function () {
          if (btn) btn.disabled = false;
          picker.value = '';
        });
      });
    })();
  </script>
<?php endif; ?>

</body>
</html>
