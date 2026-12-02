<?php
/**
 * Dynamic Project Gallery & Updates CMS Helper
 * Stores card metadata in data/gallery_posts.json and uploaded images in uploads/gallery/.
 */

if (!defined('GALLERY_DATA_FILE')) {
    define('GALLERY_DATA_FILE', dirname(__DIR__) . '/data/gallery_posts.json');
}
if (!defined('GALLERY_UPLOAD_DIR')) {
    define('GALLERY_UPLOAD_DIR', dirname(__DIR__) . '/uploads/gallery');
}

/**
 * Default seed cards shown on initial load until edited/deleted in Admin.
 */
function getDefaultGalleryPosts(): array {
    return [
        [
            'id'             => 'gal-seed-1',
            'slug'           => 'abcd-building-futuristic-cbd',
            'title'          => 'ABCD Building & Futuristic CBD',
            'image'          => 'assets/images/dholera-hero.webp?v=3.1',
            'fallback_image' => 'assets/images/dholera-hero.jpg?v=3.1',
            'category'       => 'Activation Zone TP1',
            'custom_url'     => '',
            'content'        => "The Administrative and Business Center for Dholera (ABCD Building) stands at the heart of Dholera Special Investment Region (SIR) Activation Zone (TP-1 & TP-2). Designed as the digital nerve center of India's first platinum-rated greenfield smart city, ABCD houses the Integrated Command & Control Center (ICCC) that monitors water supply, power grids, traffic, security, and stormwater management 24x7.\n\n## Key Highlights of ABCD & Central Business District\n- Operational plug-and-play smart city governance and investor facilitation center.\n- Surrounded by 55-meter and 70-meter wide utility-duct expressways with zero overhead wires.\n- Direct proximity to upcoming corporate headquarters, hospitality hubs, and high-value residential townships.\n- High capital appreciation zone for early residential and commercial plot buyers.",
            'created_at'     => '02-Dec-2026',
        ],
        [
            'id'             => 'gal-seed-2',
            'slug'           => 'smart-city-center-boulevard',
            'title'          => 'Smart City Center Boulevard',
            'image'          => 'assets/images/dholera-commercial.jpg',
            'fallback_image' => '',
            'category'       => 'Urban Masterplan',
            'custom_url'     => '',
            'content'        => "Dholera Smart City Center Boulevard features ultra-wide multi-lane arterial corridors engineered by global infrastructure planners Halcrow and Cisco. Every boulevard integrates dedicated cycle tracks, pedestrian walkways, underground smart utility tunnels, and automated LED lighting.\n\n## Why Wide Boulevards Drive Property Value\n- Zero traffic congestion even as residential and commercial density scales over the coming decades.\n- Ready underground fiber-optic, potable water, recycled water, and storm-drain pipelines before construction begins.\n- Strategic connectivity linking residential gated communities directly to the Expressway and Metro corridor.",
            'created_at'     => '02-Dec-2026',
        ],
        [
            'id'             => 'gal-seed-3',
            'slug'           => 'residential-gated-community',
            'title'          => 'Residential Gated Community',
            'image'          => 'assets/images/dholera-residential.jpg',
            'fallback_image' => '',
            'category'       => 'Residential Plots',
            'custom_url'     => '',
            'content'        => "With over 800,000+ direct and indirect jobs projected around Dholera's semiconductor, aviation, and green-energy ecosystem, demand for modern gated residential communities is rising rapidly.\n\n## Featured Residential Plot Opportunities\n- Mayur Signature 2 (Rojka): 638 NA-approved gated community plots from 121 to 724 sq. yds.\n- Mayur Swastik II (Kamiyala Road): 433 NA-approved residential plots with immediate sale deed registry.\n- 100% clear title, immediate 7/12 & Property Card mutation, and 3-year assured return plans available.",
            'created_at'     => '02-Dec-2026',
        ],
        [
            'id'             => 'gal-seed-4',
            'slug'           => 'high-tech-industrial-hub',
            'title'          => 'High-Tech Industrial Hub',
            'image'          => 'assets/images/dholera-industrial.jpg',
            'fallback_image' => '',
            'category'       => 'Industrial Growth',
            'custom_url'     => '',
            'content'        => "Anchored by Tata Electronics and Taiwan's PSMC ₹91,000+ Crore semiconductor fab plant along with Asia's largest renewable solar park, Dholera SIR has emerged as India's premier high-tech manufacturing and industrial logistics hub.\n\n## Industrial Plots & Logistics Advantage\n- Heavy power substations, 24x7 industrial water supply, and plug-and-play effluent treatment.\n- Direct access to the 6-lane Ahmedabad-Dholera Expressway and Western Dedicated Freight Corridor (DFC).\n- Mayur Business Park on Fedra-Dhandhuka State Highway offers 227 NA-approved industrial plots from 327 to 5,912 sq. yds.",
            'created_at'     => '02-Dec-2026',
        ],
        [
            'id'             => 'gal-seed-5',
            'slug'           => 'international-airport-and-metro',
            'title'          => 'International Airport & Metro',
            'image'          => 'assets/images/dholera-airport.jpg',
            'fallback_image' => '',
            'category'       => 'Mega Connectivity',
            'custom_url'     => '',
            'content'        => "Dholera Greenfield International Airport (DIACL) is a mega dual-runway aviation and air-cargo hub designed to serve both central Gujarat and global electronics/semiconductor supply chains.\n\n## Dual Transit Game-Changer\n- Rapidly progressing runway, ATC tower, and cargo terminal infrastructure.\n- Paired with the 109 km 6-lane Ahmedabad-Dholera Expressway (NH 751) and dedicated High-Speed RRTS Metro corridor.\n- Cuts travel time between Ahmedabad and Dholera SIR to just 45 minutes, unlocking rapid residential and industrial land appreciation.",
            'created_at'     => '02-Dec-2026',
        ],
    ];
}

/**
 * Load all gallery posts (auto-seeds on first run if JSON file doesn't exist).
 */
function getGalleryPosts(): array {
    $dataDir = dirname(GALLERY_DATA_FILE);
    if (!is_dir($dataDir)) {
        @mkdir($dataDir, 0755, true);
    }

    if (!file_exists(GALLERY_DATA_FILE)) {
        $defaults = getDefaultGalleryPosts();
        saveGalleryPosts($defaults);
        return $defaults;
    }

    $decoded = @json_decode((string)@file_get_contents(GALLERY_DATA_FILE), true);
    if (!is_array($decoded)) {
        return getDefaultGalleryPosts();
    }
    return array_values($decoded);
}

/**
 * Save gallery posts array safely to JSON.
 */
function saveGalleryPosts(array $posts): bool {
    $dataDir = dirname(GALLERY_DATA_FILE);
    if (!is_dir($dataDir)) {
        @mkdir($dataDir, 0755, true);
    }
    $ok = @file_put_contents(GALLERY_DATA_FILE, json_encode(array_values($posts), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
    if ($ok) {
        @chmod(GALLERY_DATA_FILE, 0666);
    }
    return $ok;
}

/**
 * Find a single gallery post by slug or id.
 */
function findGalleryPost(string $slugOrId): ?array {
    $target = trim($slugOrId);
    if ($target === '') {
        return null;
    }
    foreach (getGalleryPosts() as $post) {
        if (($post['slug'] ?? '') === $target || ($post['id'] ?? '') === $target) {
            return $post;
        }
    }
    return null;
}

/**
 * Generate a unique URL-friendly slug from a title.
 */
function slugifyGalleryTitle(string $title, array $existingPosts = [], string $excludeId = ''): string {
    $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
    if ($base === '') {
        $base = 'dholera-update';
    }
    $slug = $base;
    $counter = 2;
    $used = [];
    foreach ($existingPosts as $p) {
        if ($excludeId !== '' && ($p['id'] ?? '') === $excludeId) {
            continue;
        }
        if (!empty($p['slug'])) {
            $used[$p['slug']] = true;
        }
    }
    while (isset($used[$slug])) {
        $slug = $base . '-' . $counter;
        $counter++;
    }
    return $slug;
}

/**
 * Build public Read More URL for a gallery post.
 * Always opens gallery-detail.php?slug=... unless custom_url is a valid explicit URL.
 */
function getGalleryPostUrl(array $post, string $baseUri = '/'): string {
    $custom = trim((string)($post['custom_url'] ?? ''));
    if ($custom !== '' && filter_var($custom, FILTER_VALIDATE_URL)) {
        return $custom;
    }
    $slug = trim((string)($post['slug'] ?? $post['id'] ?? ''));
    $prefix = rtrim($baseUri, '/');
    return ($prefix !== '' ? $prefix : '') . '/gallery-detail.php?slug=' . rawurlencode($slug);
}

/**
 * Validate and store an uploaded gallery image under uploads/gallery/.
 */
function handleGalleryImageUpload(array $file): array {
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'error' => 'Please select a valid image file to upload.'];
    }

    if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
        return ['ok' => false, 'path' => '', 'error' => 'Image size must be under 8 MB.'];
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'path' => '', 'error' => 'Only JPG, JPEG, PNG, WEBP, or GIF images are allowed.'];
    }

    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        return ['ok' => false, 'path' => '', 'error' => 'Uploaded file is not a valid image.'];
    }

    if (!is_dir(GALLERY_UPLOAD_DIR)) {
        @mkdir(GALLERY_UPLOAD_DIR, 0755, true);
    }

    // Ensure uploads/.htaccess blocks PHP execution
    $uploadsRoot = dirname(GALLERY_UPLOAD_DIR);
    $htPath = $uploadsRoot . '/.htaccess';
    if (!file_exists($htPath)) {
        @file_put_contents($htPath, "Options -Indexes\n<FilesMatch \"\\.php$\">\n    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n    <IfModule !mod_authz_core.c>\n        Order deny,allow\n        Deny from all\n    </IfModule>\n</FilesMatch>\n");
    }

    $safeName = 'gal-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    $destPath = GALLERY_UPLOAD_DIR . '/' . $safeName;

    if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'path' => '', 'error' => 'Failed to save uploaded image on server.'];
    }
    @chmod($destPath, 0644);

    return ['ok' => true, 'path' => 'uploads/gallery/' . $safeName, 'error' => null];
}

/**
 * Handle multiple mid-article image uploads from $_FILES['mid_images'].
 */
function handleGalleryMultiUpload(array $files): array {
    $uploaded = [];
    if (empty($files['name']) || !is_array($files['name'])) {
        return $uploaded;
    }
    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        if (empty($files['name'][$i]) || ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        $single = [
            'name'     => $files['name'][$i],
            'type'     => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $files['size'][$i] ?? 0,
        ];
        $res = handleGalleryImageUpload($single);
        if (!empty($res['ok']) && !empty($res['path'])) {
            $uploaded[] = $res['path'];
        }
    }
    return $uploaded;
}

/**
 * Detect whether a standalone short line is an editorial heading (## Heading or plain standalone title line).
 */
function isArticleHeadingLine(string $trim, string $nextTrim = '', bool $hasNextLine = false): ?string {
    if (str_starts_with($trim, '## ')) {
        $label = trim(substr($trim, 3));
        return $label !== '' ? $label : null;
    }
    // Auto-detect plain heading line pasted from Word/Docs (short, no ending sentence punctuation, followed by body text)
    if (
        $hasNextLine &&
        $nextTrim !== '' &&
        !str_starts_with($trim, '- ') &&
        !str_starts_with($trim, '* ') &&
        !str_starts_with($trim, '### ') &&
        !str_starts_with($trim, '[[img:') &&
        strlen($trim) >= 6 &&
        strlen($trim) <= 95 &&
        str_word_count($trim) <= 14 &&
        !preg_match('/[.!?]$/', $trim) &&
        (str_starts_with($nextTrim, '- ') || str_starts_with($nextTrim, '* ') || strlen($nextTrim) >= 35 || preg_match('/[.!?]$/', $nextTrim))
    ) {
        return $trim;
    }
    return null;
}

/**
 * Extract Table of Contents headings from article text and structured sections.
 */
function extractGalleryToc(string $content, array $sections = []): array {
    $toc = [];
    $lines = preg_split('/\r\n|\r|\n/', trim($content));
    if (!is_array($lines)) {
        $lines = [];
    }
    $total = count($lines);
    $idx = 1;
    foreach ($lines as $i => $line) {
        $trim = trim($line);
        if ($trim === '') continue;
        $nextTrim = '';
        for ($j = $i + 1; $j < $total; $j++) {
            $t = trim($lines[$j]);
            if ($t !== '') {
                $nextTrim = $t;
                break;
            }
        }
        $headingLabel = isArticleHeadingLine($trim, $nextTrim, $nextTrim !== '');
        if ($headingLabel !== null) {
            $toc[] = [
                'id'    => 'sec-' . $idx,
                'label' => $headingLabel,
            ];
            $idx++;
        }
    }

    foreach ($sections as $sec) {
        $h = trim((string)($sec['heading'] ?? ''));
        if ($h !== '') {
            $toc[] = [
                'id'    => 'sec-' . $idx,
                'label' => $h,
            ];
            $idx++;
        }
    }
    return $toc;
}

/**
 * Format inline **bold** highlight syntax safely after htmlspecialchars.
 */
function formatInlineArticleText(string $rawText): string {
    $escaped = htmlspecialchars($rawText, ENT_QUOTES, 'UTF-8');
    return preg_replace('/\*\*([^*]+)\*\*/', '<mark class="article-text-highlight">$1</mark>', $escaped) ?? $escaped;
}

/**
 * Validate safe local image path for inline article images.
 */
function isSafeGalleryImgPath(string $path): bool {
    $clean = trim(str_replace('\\', '/', $path));
    if ($clean === '' || str_contains($clean, '..')) {
        return false;
    }
    $basePath = explode('?', $clean)[0];
    return str_starts_with($basePath, 'uploads/gallery/') || str_starts_with($basePath, 'assets/images/');
}

/**
 * Format plain text / markdown + mid-article images + structured sections into clean editorial HTML.
 */
function renderGalleryArticleHtml(string $content, array $midImages = [], array $sections = [], int $startSecIdx = 1): string {
    $lines = preg_split('/\r\n|\r|\n/', trim($content));
    if (!is_array($lines)) {
        $lines = [];
    }

    $blocks = [];
    $inList = false;
    $paraLines = [];
    $secIdx = $startSecIdx;
    $placedImages = [];

    $renderFigure = function (string $imgPath, string $caption = '') use (&$placedImages): string {
        $imgPath = trim($imgPath);
        if (!isSafeGalleryImgPath($imgPath)) {
            return '';
        }
        $placedImages[$imgPath] = true;
        $srcSafe = htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8');
        $capHtml = $caption !== ''
            ? '<figcaption class="article-figcap">' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>'
            : '';
        return '<figure class="article-inline-figure"><img src="' . $srcSafe . '" alt="' . htmlspecialchars($caption ?: 'Dholera Smart City Update', ENT_QUOTES, 'UTF-8') . '" loading="lazy">' . $capHtml . '</figure>';
    };

    $flushPara = function () use (&$paraLines, &$blocks) {
        if (!empty($paraLines)) {
            $text = formatInlineArticleText(implode(' ', $paraLines));
            $blocks[] = '<p class="article-body-p">' . $text . '</p>';
            $paraLines = [];
        }
    };

    $closeList = function () use (&$inList, &$blocks) {
        if ($inList) {
            $blocks[] = '</ul>';
            $inList = false;
        }
    };

    $totalLines = count($lines);
    foreach ($lines as $i => $line) {
        $trim = trim($line);
        if ($trim === '') {
            $flushPara();
            $closeList();
            continue;
        }

        // Inline image syntax: [[img:uploads/gallery/file.jpg]] or [[img:uploads/gallery/file.jpg|Caption]]
        if (preg_match('/^\[\[img:([^\]|]+)(?:\|([^\]]+))?\]\]$/i', $trim, $m)) {
            $flushPara();
            $closeList();
            $figHtml = $renderFigure($m[1], trim((string)($m[2] ?? '')));
            if ($figHtml !== '') {
                $blocks[] = $figHtml;
            }
            continue;
        }

        // Peek next non-empty line for auto-heading detection
        $nextTrim = '';
        for ($j = $i + 1; $j < $totalLines; $j++) {
            $t = trim($lines[$j]);
            if ($t !== '') {
                $nextTrim = $t;
                break;
            }
        }
        $headingLabel = isArticleHeadingLine($trim, $nextTrim, $nextTrim !== '');
        if ($headingLabel !== null) {
            $flushPara();
            $closeList();
            $heading = htmlspecialchars($headingLabel, ENT_QUOTES, 'UTF-8');
            $blocks[] = '<h2 class="article-body-h2" id="sec-' . $secIdx . '">' . $heading . '</h2>';
            $secIdx++;
            continue;
        }

        if (str_starts_with($trim, '### ')) {
            $flushPara();
            $closeList();
            $subHeading = htmlspecialchars(trim(substr($trim, 4)), ENT_QUOTES, 'UTF-8');
            $blocks[] = '<h3 class="article-body-h3">' . $subHeading . '</h3>';
            continue;
        }

        if (str_starts_with($trim, '- ') || str_starts_with($trim, '* ')) {
            $flushPara();
            if (!$inList) {
                $blocks[] = '<ul class="article-body-ul">';
                $inList = true;
            }
            $item = formatInlineArticleText(trim(substr($trim, 2)));
            $blocks[] = '<li><i class="fa-solid fa-circle-check"></i> <span>' . $item . '</span></li>';
            continue;
        }

        $closeList();
        $paraLines[] = $trim;
    }

    $flushPara();
    $closeList();

    // Auto-distribute any remaining mid-article images not manually tagged with [[img:...]]
    $unplaced = [];
    foreach ($midImages as $mi) {
        $miPath = is_array($mi) ? trim((string)($mi['path'] ?? '')) : trim((string)$mi);
        $miCap  = is_array($mi) ? trim((string)($mi['caption'] ?? '')) : '';
        if ($miPath !== '' && empty($placedImages[$miPath]) && isSafeGalleryImgPath($miPath)) {
            $unplaced[] = $renderFigure($miPath, $miCap);
        }
    }

    $mainHtml = '';
    if (!empty($unplaced)) {
        if (empty($blocks)) {
            $mainHtml = implode("\n", $unplaced);
        } else {
            $total = count($blocks);
            $step  = max(1, (int)floor($total / (count($unplaced) + 1)));
            $finalBlocks = [];
            $uIdx = 0;
            foreach ($blocks as $bIdx => $blk) {
                $finalBlocks[] = $blk;
                if ($uIdx < count($unplaced) && (($bIdx + 1) % $step === 0)) {
                    $finalBlocks[] = $unplaced[$uIdx++];
                }
            }
            while ($uIdx < count($unplaced)) {
                $finalBlocks[] = $unplaced[$uIdx++];
            }
            $mainHtml = implode("\n", $finalBlocks);
        }
    } else {
        $mainHtml = implode("\n", $blocks);
    }

    // Render structured sections (each with Highlighted Heading -> Related Image -> Section Paragraphs)
    $secHtmlParts = [];
    foreach ($sections as $sec) {
        $sHeading = trim((string)($sec['heading'] ?? ''));
        $sImage   = trim((string)($sec['image'] ?? ''));
        $sContent = trim((string)($sec['content'] ?? ''));
        if ($sHeading === '' && $sImage === '' && $sContent === '') {
            continue;
        }
        if ($sHeading !== '') {
            $secHtmlParts[] = '<h2 class="article-body-h2" id="sec-' . $secIdx . '">' . htmlspecialchars($sHeading, ENT_QUOTES, 'UTF-8') . '</h2>';
            $secIdx++;
        }
        if ($sImage !== '' && isSafeGalleryImgPath($sImage)) {
            $secHtmlParts[] = '<figure class="article-inline-figure"><img src="' . htmlspecialchars($sImage, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($sHeading ?: 'Dholera Smart City Update', ENT_QUOTES, 'UTF-8') . '" loading="lazy"></figure>';
        }
        if ($sContent !== '') {
            $secHtmlParts[] = renderGalleryArticleHtml($sContent, [], [], $secIdx);
        }
    }

    if (!empty($secHtmlParts)) {
        return trim($mainHtml . "\n" . implode("\n", $secHtmlParts));
    }
    return $mainHtml;
}
