<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Central defensive sanitizer and scanner for preventing malicious,
 * tracking, and hacking scripts across HTML, CSS, uploads, and extensions.
 */
class SecuritySanitizer
{
    private const BLOCKED_HTML_TAGS = [
        'script',
        'noscript',
        'iframe',
        'frame',
        'frameset',
        'object',
        'embed',
        'applet',
        'meta',
        'link',
        'base',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'option',
        'svg',
        'math',
        'style',
        'template',
        'portal',
    ];

    private const TRACKER_DOMAINS = [
        'google-analytics.com',
        'googletagmanager.com',
        'doubleclick.net',
        'adservice.google.com',
        'connect.facebook.net',
        'facebook.com/tr',
        'clarity.ms',
        'hotjar.com',
        'mc.yandex.ru',
        'analytics.tiktok.com',
        'px.ads.linkedin.com',
        'bat.bing.com',
        'mixpanel.com',
        'segment.com',
        'segment.io',
        'matomo',
        'piwik',
        'statcounter.com',
        'scorecardresearch.com',
        'quantserve.com',
    ];

    private const DANGEROUS_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'bat', 'cmd', 'com',
        'exe', 'dll', 'so', 'msi', 'vbs', 'vbe', 'wsf', 'wsh', 'ps1',
        'htaccess', 'htpasswd', 'ini', 'jsp', 'asp', 'aspx', 'cfm', 'svg',
    ];

    private const MEDIA_MIME_MAP = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'ico'  => ['image/x-icon', 'image/vnd.microsoft.icon', 'image/png', 'image/jpeg'],
        'pdf'  => ['application/pdf'],
        'mp4'  => ['video/mp4'],
    ];

    /**
     * Send defensive HTTP security headers including Content-Security-Policy.
     */
    public static function sendSecurityHeaders(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=(), interest-cohort=()');
        header('X-XSS-Protection: 1; mode=block');

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://cdn.datatables.net https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
            "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.datatables.net https://cdn.jsdelivr.net https://fonts.googleapis.com",
            "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com data:",
            "img-src 'self' data: blob: https: http:",
            "media-src 'self' blob: https: http:",
            "frame-src 'self' https://www.youtube.com https://player.vimeo.com https://www.google.com https://maps.google.com",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);

        header('Content-Security-Policy: ' . $csp);
    }

    /**
     * Strip dangerous, tracking, and hacking HTML/JS constructs from rich-text HTML.
     */
    public static function sanitizeHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        // Remove PHP tags and null bytes before DOM parsing
        $html = str_replace("\0", '', $html);
        $html = preg_replace('/<\?(?:php|=)?[\s\S]*?\?>/i', '', $html) ?? $html;

        if (!class_exists(\DOMDocument::class)) {
            return strip_tags($html, '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><h5><h6><a><img><table><thead><tbody><tr><th><td><blockquote><pre><code><hr><div><span>');
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="ictm-sanitize-root">' . $html . '</div></body></html>';
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $root = $doc->getElementById('ictm-sanitize-root');
        if (!$root) {
            return '';
        }

        self::sanitizeDomNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $doc->saveHTML($child);
        }

        return $output;
    }

    private static function sanitizeDomNode(\DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }

            if (!$child instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, self::BLOCKED_HTML_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }

            // Strip tracking pixels (tiny hidden images or known tracker domains)
            if ($tag === 'img' && self::isTrackingPixel($child)) {
                $node->removeChild($child);
                continue;
            }

            // Clean attributes
            $attrsToRemove = [];
            if ($child->hasAttributes()) {
                foreach ($child->attributes as $attr) {
                    $attrName = strtolower($attr->name);
                    $attrVal = (string)$attr->value;

                    if (str_starts_with($attrName, 'on') || $attrName === 'srcdoc' || $attrName === 'formaction') {
                        $attrsToRemove[] = $attr->name;
                        continue;
                    }

                    if (in_array($attrName, ['href', 'src', 'action', 'poster', 'xlink:href'], true)) {
                        if (self::isDangerousUrl($attrVal) || self::containsTrackerUrl($attrVal)) {
                            $attrsToRemove[] = $attr->name;
                            continue;
                        }
                    }

                    if ($attrName === 'style') {
                        $cleanStyle = self::sanitizeInlineStyle($attrVal);
                        if ($cleanStyle === '') {
                            $attrsToRemove[] = $attr->name;
                        } else {
                            $child->setAttribute($attr->name, $cleanStyle);
                        }
                    }
                }
            }

            foreach ($attrsToRemove as $attrName) {
                $child->removeAttribute($attrName);
            }

            if ($tag === 'a' && strtolower($child->getAttribute('target')) === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            self::sanitizeDomNode($child);
        }
    }

    private static function isTrackingPixel(\DOMElement $img): bool
    {
        $src = strtolower(trim($img->getAttribute('src')));
        if ($src !== '' && self::containsTrackerUrl($src)) {
            return true;
        }

        $w = trim($img->getAttribute('width'));
        $h = trim($img->getAttribute('height'));
        $isTiny = ($w !== '' && is_numeric($w) && (int)$w <= 2)
            || ($h !== '' && is_numeric($h) && (int)$h <= 2);

        $style = strtolower($img->getAttribute('style'));
        $isHidden = str_contains($style, 'display:none')
            || str_contains($style, 'display: none')
            || str_contains($style, 'visibility:hidden')
            || str_contains($style, 'visibility: hidden');

        return $isTiny || $isHidden;
    }

    private static function containsTrackerUrl(string $url): bool
    {
        $lower = strtolower($url);
        foreach (self::TRACKER_DOMAINS as $domain) {
            if (str_contains($lower, $domain)) {
                return true;
            }
        }
        return false;
    }

    private static function isDangerousUrl(string $url): bool
    {
        $check = preg_replace('/[\x00-\x20\x7F]+/', '', $url) ?? '';
        if ($check === '') {
            return false;
        }
        return (bool)preg_match('/^(?:javascript|vbscript|data):/i', $check);
    }

    private static function sanitizeInlineStyle(string $style): string
    {
        $clean = preg_replace('/\/\*[\s\S]*?\*\//', '', $style) ?? '';
        if (preg_match('/(expression\s*\(|javascript:|vbscript:|-moz-binding|@import|behavior\s*:|url\s*\()/i', $clean)) {
            return '';
        }
        return trim($clean);
    }

    /**
     * Sanitize custom CSS blocks to prevent script/tracking injection.
     */
    public static function sanitizeCss(string $css): string
    {
        $css = str_replace("\0", '', $css);
        $css = preg_replace('/<\/?\s*(?:style|script)[^>]*>/i', '', $css) ?? '';
        $css = preg_replace('/@import\b[^;]*;?/i', '', $css) ?? '';
        $css = preg_replace('/expression\s*\([^)]*\)/i', '', $css) ?? '';
        $css = preg_replace('/-moz-binding\s*:[^;]*;?/i', '', $css) ?? '';
        $css = preg_replace('/behavior\s*:[^;]*;?/i', '', $css) ?? '';
        $css = preg_replace('/url\s*\(\s*["\']?\s*(?:javascript:|vbscript:|data:|https?:|\/\/)[^)]*\)/i', 'none', $css) ?? '';

        return trim($css);
    }

    /**
     * Sanitize modular layout blocks array and strip any PHP execution blocks.
     *
     * @param array<int, mixed> $blocks
     * @return array<int, array<string, mixed>>
     */
    public static function sanitizeBlocks(array $blocks): array
    {
        $sanitized = [];
        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $type = strtolower(trim((string)($block['type'] ?? '')));
            if ($type === '' || $type === 'php') {
                continue;
            }

            $block['type'] = $type;

            if (in_array($type, ['rich_text', 'text', 'html'], true) && isset($block['content'])) {
                $block['content'] = self::sanitizeHtml((string)$block['content']);
            }
            if ($type === 'columns') {
                foreach (['col1', 'col2', 'col3'] as $colKey) {
                    if (isset($block[$colKey])) {
                        $block[$colKey] = self::sanitizeHtml((string)$block[$colKey]);
                    }
                }
            }

            $sanitized[] = $block;
        }

        return $sanitized;
    }

    /**
     * Detect malicious PHP webshells, obfuscated payloads, or tracking scripts in code/text.
     */
    public static function detectMaliciousOrTrackingCode(string $content, string $context = 'code'): ?string
    {
        $phpPatterns = [
            '/\beval\s*\(/i' => 'Forbidden eval() execution',
            '/\bassert\s*\(/i' => 'Forbidden assert() execution',
            '/\bcreate_function\s*\(/i' => 'Forbidden create_function()',
            '/\bpreg_replace\s*\(\s*[\'"][^\'"]*\/[a-z]*e[a-z]*[\'"]/i' => 'Forbidden preg_replace /e modifier',
            '/\b(?:shell_exec|passthru|proc_open|popen|pcntl_exec)\s*\(/i' => 'Forbidden OS command execution function',
            '/\b(?:exec|system)\s*\(/i' => 'Forbidden system/exec call',
            '/\b(?:gzinflate|gzuncompress|gzdecode|str_rot13)\s*\(/i' => 'Suspicious obfuscated payload decoder',
            '/\bbase64_decode\s*\(\s*[\'"][A-Za-z0-9+\/=]{40,}[\'"]\s*\)/i' => 'Suspicious long base64_decode payload',
            '/\$\{\s*[\'"]?_(?:GET|POST|REQUEST|COOKIE|SERVER)/i' => 'Suspicious variable-variable superglobal access',
            '/\bcall_user_func(?:_array)?\s*\(\s*\$_(?:GET|POST|REQUEST|COOKIE)/i' => 'Direct superglobal callback execution',
            '/chr\s*\(\s*\d+\s*\)\s*\.\s*chr\s*\(\s*\d+\s*\)\s*\.\s*chr\s*\(/i' => 'Obfuscated chr() string construction',
        ];

        $trackingPatterns = [
            '/google-analytics\.com|googletagmanager\.com|\bgtag\s*\(/i' => 'Third-party Google Analytics/GTM tracking script',
            '/connect\.facebook\.net|fbevents\.js|\bfbq\s*\(/i' => 'Third-party Facebook Pixel tracking script',
            '/clarity\.ms|hotjar\.com|mc\.yandex\.ru|mixpanel\.com|segment\.com|matomo|piwik/i' => 'Third-party analytics/tracking script',
            '/navigator\.sendBeacon\s*\(/i' => 'Background tracking beacon',
        ];

        if ($context === 'php' || $context === 'code') {
            foreach ($phpPatterns as $regex => $reason) {
                if (preg_match($regex, $content)) {
                    return $reason;
                }
            }
        }

        foreach ($trackingPatterns as $regex => $reason) {
            if (preg_match($regex, $content)) {
                return $reason;
            }
        }

        if ($context === 'js') {
            if (preg_match('/\b(?:eval|Function)\s*\(|document\.write\s*\(|fromCharCode\s*\(.*fromCharCode|atob\s*\(/i', $content)) {
                return 'Suspicious dynamic/obfuscated JavaScript pattern';
            }
        }

        return null;
    }

    /**
     * Strictly validate an uploaded media file (size, extension, finfo MIME, and polyglot payload scan).
     *
     * @param array<string, mixed> $file
     * @param array<int, string> $allowedExtensions
     * @return array{ok: bool, error?: string, ext?: string, mime?: string}
     */
    public static function validateUploadedMedia(
        array $file,
        array $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4'],
        int $maxBytes = 10485760
    ): array {
        if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'No file uploaded or file upload error.'];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid upload source.'];
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'File size exceeds allowed limit.'];
        }

        $originalName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === '' || in_array($ext, self::DANGEROUS_EXTENSIONS, true) || !in_array($ext, $allowedExtensions, true)) {
            return ['ok' => false, 'error' => 'Unsupported or unsafe file extension.'];
        }

        // Prevent double extensions such as shell.php.jpg containing executable hints
        $base = strtolower(pathinfo($originalName, PATHINFO_FILENAME));
        if (preg_match('/\.(php\d*|phtml|phar|cgi|pl|py|sh|exe|htaccess)$/i', $base)) {
            return ['ok' => false, 'error' => 'Suspicious multi-extension filename blocked.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string)$finfo->file($tmpPath);
        $expectedMimes = self::MEDIA_MIME_MAP[$ext] ?? [];
        if (empty($expectedMimes) || !in_array($detectedMime, $expectedMimes, true)) {
            return ['ok' => false, 'error' => 'File MIME type (' . $detectedMime . ') does not match .' . $ext . ' extension.'];
        }

        if (str_starts_with($detectedMime, 'image/') && $ext !== 'ico') {
            if (@getimagesize($tmpPath) === false) {
                return ['ok' => false, 'error' => 'Invalid or corrupted image file.'];
            }
        }

        // Scan binary/header contents for embedded PHP webshells or HTML/script polyglots
        $head = (string)file_get_contents($tmpPath, false, null, 0, 65536);
        if (preg_match('/<\?php|<\?=|<script\b|<svg\b[^>]*onload/i', $head)) {
            return ['ok' => false, 'error' => 'Embedded script or PHP payload detected inside uploaded file.'];
        }

        return [
            'ok' => true,
            'ext' => $ext,
            'mime' => $detectedMime,
        ];
    }

    /**
     * Scan a theme or module ZIP archive before extraction to block webshells,
     * backdoors, dangerous extensions, path traversal, and tracking scripts.
     *
     * @return array{ok: bool, error?: string}
     */
    public static function scanExtensionZip(string $zipPath): array
    {
        if (!class_exists(\ZipArchive::class)) {
            return ['ok' => false, 'error' => 'ZipArchive class not found in PHP.'];
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return ['ok' => false, 'error' => 'Failed to open ZIP file.'];
        }

        $blockedZipExts = array_diff(self::DANGEROUS_EXTENSIONS, ['php']);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string)$zip->getNameIndex($i);
            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }

            $normalized = str_replace('\\', '/', $name);
            if (str_contains($normalized, '../') || str_starts_with($normalized, '/') || str_contains($normalized, "\0")) {
                $zip->close();
                return ['ok' => false, 'error' => 'Archive contains unsafe directory traversal paths.'];
            }

            $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
            $base = strtolower(basename($normalized));

            if (in_array($base, ['.htaccess', '.htpasswd', '.user.ini'], true) || in_array($ext, $blockedZipExts, true)) {
                $zip->close();
                return ['ok' => false, 'error' => 'Archive contains forbidden file type: ' . basename($normalized)];
            }

            if (in_array($ext, ['php', 'js', 'html', 'htm'], true)) {
                $content = (string)$zip->getFromIndex($i);
                $context = $ext === 'php' ? 'php' : ($ext === 'js' ? 'js' : 'html');
                $violation = self::detectMaliciousOrTrackingCode($content, $context);
                if ($violation !== null) {
                    $zip->close();
                    return ['ok' => false, 'error' => 'Blocked unsafe extension (' . basename($normalized) . '): ' . $violation];
                }
            }
        }

        $zip->close();
        return ['ok' => true];
    }

    /**
     * Validate SQL import file content before execution.
     */
    public static function validateSqlImport(string $sql): ?string
    {
        if (preg_match('/\bINTO\s+(?:OUTFILE|DUMPFILE)\b|\bLOAD_FILE\s*\(/i', $sql)) {
            return 'Forbidden filesystem SQL directive (OUTFILE / DUMPFILE / LOAD_FILE) detected.';
        }
        if (preg_match('/<\?php|<\?=/i', $sql)) {
            return 'Embedded PHP tags detected in SQL import.';
        }
        if (preg_match('/<script\b/i', $sql)) {
            return 'Embedded <script> tags detected in SQL import.';
        }
        return null;
    }
}
