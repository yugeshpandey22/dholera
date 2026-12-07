<?php
/**
 * Hero Banner Manager Helper
 * Allows admin to upload/reset the hero banner while automatically preserving natural dimensions.
 */

if (!function_exists('getHeroBannerConfigPath')) {
    function getHeroBannerConfigPath(): string {
        return dirname(__DIR__) . '/data/hero_banner.json';
    }
}

if (!function_exists('getHeroBannerConfig')) {
    /**
     * Return active hero banner URLs, dimensions, and overlay options.
     * Falls back safely to default banner3.webp if no custom banner is active.
     */
    function getHeroBannerConfig(): array {
        $rootDir = dirname(__DIR__);
        $defaultDesktop = 'assets/images/banner3.webp';
        $defaultMobile  = 'assets/images/banner3-mobile.webp';
        $defaultWidth   = 1902;
        $defaultHeight  = 552;

        $cfgPath = getHeroBannerConfigPath();
        $saved = [];
        if (is_file($cfgPath)) {
            $decoded = @json_decode((string)@file_get_contents($cfgPath), true);
            if (is_array($decoded)) {
                $saved = $decoded;
            }
        }

        $desktopRel = ltrim((string)($saved['desktop'] ?? ''), '/');
        $mobileRel  = ltrim((string)($saved['mobile'] ?? ''), '/');
        $version    = (string)($saved['version'] ?? '3.3');
        $isCustom   = ($desktopRel !== '' && is_file($rootDir . '/' . $desktopRel));
        $showCta    = array_key_exists('show_cta', $saved) ? (bool)$saved['show_cta'] : true;
        $showText   = array_key_exists('show_text_overlay', $saved) ? (bool)$saved['show_text_overlay'] : $isCustom;
        $altText    = trim((string)($saved['alt'] ?? 'Invest in Dholera Smart City – Residential & Industrial Plots'));

        if (!$isCustom) {
            $desktopRel = $defaultDesktop;
            $mobileRel  = is_file($rootDir . '/' . $defaultMobile) ? $defaultMobile : $defaultDesktop;
        } elseif ($mobileRel === '' || !is_file($rootDir . '/' . $mobileRel)) {
            $mobileRel = $desktopRel;
        }

        $width  = (int)($saved['width'] ?? 0);
        $height = (int)($saved['height'] ?? 0);

        if (!$isCustom || $width <= 0 || $height <= 0) {
            $absFile = $rootDir . '/' . $desktopRel;
            $info = is_file($absFile) ? @getimagesize($absFile) : false;
            if (is_array($info) && !empty($info[0]) && !empty($info[1])) {
                $width  = (int)$info[0];
                $height = (int)$info[1];
            } else {
                $width  = $defaultWidth;
                $height = $defaultHeight;
            }
        }

        $mime = 'image/webp';
        $ext = strtolower(pathinfo($desktopRel, PATHINFO_EXTENSION));
        if ($ext === 'jpg' || $ext === 'jpeg') {
            $mime = 'image/jpeg';
        } elseif ($ext === 'png') {
            $mime = 'image/png';
        }

        $mobileMime = 'image/webp';
        $mExt = strtolower(pathinfo($mobileRel, PATHINFO_EXTENSION));
        if ($mExt === 'jpg' || $mExt === 'jpeg') {
            $mobileMime = 'image/jpeg';
        } elseif ($mExt === 'png') {
            $mobileMime = 'image/png';
        }

        return [
            'is_custom'         => $isCustom,
            'desktop'           => $desktopRel,
            'mobile'            => $mobileRel,
            'desktop_url'       => $desktopRel . '?v=' . rawurlencode($version),
            'mobile_url'        => $mobileRel . '?v=' . rawurlencode($version),
            'desktop_mime'      => $mime,
            'mobile_mime'       => $mobileMime,
            'width'             => $width,
            'height'            => $height,
            'aspect_ratio'      => $width . ' / ' . $height,
            'show_cta'          => $showCta,
            'show_text_overlay' => $showText,
            'title_line1'       => trim((string)($saved['title_line1'] ?? '')) ?: 'Invest in Dholera Smart City –',
            'title_line2'       => trim((string)($saved['title_line2'] ?? '')) ?: 'Residential & Industrial Plots',
            'subtitle'          => trim((string)($saved['subtitle'] ?? '')) ?: 'Explore strategically located residential and industrial plots with project details, transparent pricing and site visit assistance.',
            'res_price'         => trim((string)($saved['res_price'] ?? '')) ?: '₹12,450',
            'ind_price'         => trim((string)($saved['ind_price'] ?? '')) ?: '₹8,950',
            'alt'               => $altText !== '' ? $altText : 'Invest in Dholera Smart City Plots',
            'updated_at'        => (string)($saved['updated_at'] ?? ''),
        ];
    }
}

if (!function_exists('saveHeroBannerConfig')) {
    function saveHeroBannerConfig(array $cfg): bool {
        $dataDir = dirname(getHeroBannerConfigPath());
        if (!is_dir($dataDir)) {
            @mkdir($dataDir, 0755, true);
        }
        $ok = @file_put_contents(
            getHeroBannerConfigPath(),
            json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
        return $ok !== false;
    }
}

if (!function_exists('handleHeroBannerUpload')) {
    /**
     * Validate and save uploaded hero banner (preserving natural aspect ratio & dimensions).
     * Also creates a lightweight responsive mobile copy if GD is available.
     *
     * @return array{ok:bool, error?:string}
     */
    function handleHeroBannerUpload(array $file, bool $showCta = true, string $altText = '', array $overlayOpts = []): array {
        if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Please select a valid banner image file (JPG, PNG, or WebP).'];
        }

        if (($file['size'] ?? 0) > 15 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Banner file too large (maximum 15 MB allowed).'];
        }

        $info = @getimagesize($file['tmp_name']);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return ['ok' => false, 'error' => 'Invalid image file uploaded.'];
        }

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $srcMime = strtolower((string)($info['mime'] ?? ''));
        if (!isset($mimeMap[$srcMime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, and WebP banner images are supported.'];
        }

        $origWidth  = (int)$info[0];
        $origHeight = (int)$info[1];

        $rootDir   = dirname(__DIR__);
        $uploadDir = $rootDir . '/uploads/banners';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $stamp = date('Ymd-His') . '-' . bin2hex(random_bytes(3));
        $ext = $mimeMap[$srcMime];
        $desktopRel = "uploads/banners/hero-{$stamp}.{$ext}";
        $desktopAbs = $rootDir . '/' . $desktopRel;

        if (!@move_uploaded_file($file['tmp_name'], $desktopAbs)) {
            if (!@copy($file['tmp_name'], $desktopAbs)) {
                return ['ok' => false, 'error' => 'Failed to save banner file on server. Check uploads/banners permissions.'];
            }
        }
        @chmod($desktopAbs, 0644);

        // Generate responsive mobile version preserving exact natural aspect ratio
        $mobileRel = $desktopRel;
        if (function_exists('imagewebp') && $origWidth > 1000) {
            $srcImg = null;
            if ($srcMime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
                $srcImg = @imagecreatefromjpeg($desktopAbs);
            } elseif ($srcMime === 'image/png' && function_exists('imagecreatefrompng')) {
                $srcImg = @imagecreatefrompng($desktopAbs);
            } elseif ($srcMime === 'image/webp' && function_exists('imagecreatefromwebp')) {
                $srcImg = @imagecreatefromwebp($desktopAbs);
            }

            if ($srcImg) {
                $mobW = 960;
                $mobH = max(1, (int)round($origHeight * ($mobW / $origWidth)));
                $dstImg = @imagecreatetruecolor($mobW, $mobH);
                if ($dstImg) {
                    @imagealphablending($dstImg, false);
                    @imagesavealpha($dstImg, true);
                    @imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $mobW, $mobH, $origWidth, $origHeight);
                    $candidateMobRel = "uploads/banners/hero-{$stamp}-mobile.webp";
                    if (@imagewebp($dstImg, $rootDir . '/' . $candidateMobRel, 88)) {
                        @chmod($rootDir . '/' . $candidateMobRel, 0644);
                        $mobileRel = $candidateMobRel;
                    }
                    @imagedestroy($dstImg);
                }
                @imagedestroy($srcImg);
            }
        }

        $savedOk = saveHeroBannerConfig([
            'desktop'           => $desktopRel,
            'mobile'            => $mobileRel,
            'width'             => $origWidth,
            'height'            => $origHeight,
            'version'           => $stamp,
            'show_cta'          => $showCta,
            'show_text_overlay' => array_key_exists('show_text_overlay', $overlayOpts) ? (bool)$overlayOpts['show_text_overlay'] : true,
            'title_line1'       => trim((string)($overlayOpts['title_line1'] ?? '')) ?: 'Invest in Dholera Smart City –',
            'title_line2'       => trim((string)($overlayOpts['title_line2'] ?? '')) ?: 'Residential & Industrial Plots',
            'subtitle'          => trim((string)($overlayOpts['subtitle'] ?? '')) ?: 'Explore strategically located residential and industrial plots with project details, transparent pricing and site visit assistance.',
            'res_price'         => trim((string)($overlayOpts['res_price'] ?? '')) ?: '₹12,450',
            'ind_price'         => trim((string)($overlayOpts['ind_price'] ?? '')) ?: '₹8,950',
            'alt'               => trim($altText) !== '' ? trim($altText) : 'Invest in Dholera Smart City – Residential & Industrial Plots',
            'updated_at'        => date('d-M-Y h:i A'),
        ]);

        if (!$savedOk) {
            return ['ok' => false, 'error' => 'Banner saved, but failed to write data/hero_banner.json.'];
        }

        return ['ok' => true];
    }
}

if (!function_exists('resetHeroBannerToDefault')) {
    function resetHeroBannerToDefault(): bool {
        $cfgPath = getHeroBannerConfigPath();
        if (is_file($cfgPath)) {
            return @unlink($cfgPath);
        }
        return true;
    }
}
