<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * WordPress-inspired shortcode and page-template registry for CMsys modules & themes.
 */
class ShortcodeRegistry
{
    private static ?self $instance = null;

    /** @var array<string, array{callback: callable, description: string, example: string}> */
    private array $shortcodes = [];

    /** @var array<string, string> */
    private array $registeredTemplates = [];

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register(string $tag, callable $callback, string $description = '', string $example = ''): void
    {
        $normalized = strtolower(trim($tag));
        if ($normalized === '' || !preg_match('/^[a-z0-9_-]+$/', $normalized)) {
            return;
        }
        $this->shortcodes[$normalized] = [
            'callback' => $callback,
            'description' => $description,
            'example' => $example !== '' ? $example : '[' . $normalized . ']',
        ];
    }

    public function exists(string $tag): bool
    {
        return isset($this->shortcodes[strtolower(trim($tag))]);
    }

    /**
     * @return array<string, array{tag: string, description: string, example: string}>
     */
    public function all(): array
    {
        $list = [];
        foreach ($this->shortcodes as $tag => $entry) {
            $list[$tag] = [
                'tag' => $tag,
                'description' => $entry['description'],
                'example' => $entry['example'],
            ];
        }
        ksort($list);
        return $list;
    }

    public function registerTemplate(string $slug, string $label): void
    {
        $cleanSlug = preg_replace('/[^a-z0-9_-]/i', '', trim($slug)) ?? '';
        if ($cleanSlug === '') {
            return;
        }
        $this->registeredTemplates[$cleanSlug] = trim($label) !== '' ? trim($label) : $cleanSlug;
    }

    /**
     * @return array<string, string>
     */
    public function discoverPageTemplates(string $themeName): array
    {
        $templates = ['' => 'Default Theme Page'];

        $vendorsDir = is_dir(APPPATH . 'Vendors') ? APPPATH . 'Vendors/' : APPPATH . 'vendors/';
        $candidateDirs = [
            $vendorsDir . 'Themes/' . $themeName . '/templates/',
            $vendorsDir . 'themes/' . $themeName . '/templates/',
            APPPATH . 'Views/Themes/' . $themeName . '/templates/',
        ];

        foreach ($candidateDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            foreach (glob($dir . '*.php') ?: [] as $filePath) {
                $slug = basename($filePath, '.php');
                $label = ucwords(str_replace(['-', '_'], ' ', $slug));
                $head = (string)file_get_contents($filePath, false, null, 0, 1024);
                if (preg_match('/Template\s+Name\s*:\s*([^\r\n*]+)/i', $head, $m)) {
                    $label = trim($m[1]);
                }
                $templates[$slug] = $label;
            }
        }

        foreach ($this->registeredTemplates as $slug => $label) {
            $templates[$slug] = $label;
        }

        if (function_exists('apply_filters')) {
            $filtered = apply_filters('cmsys_page_templates', $templates, $themeName);
            if (is_array($filtered)) {
                $templates = $filtered;
            }
        }

        return $templates;
    }

    public function expand(string $content): string
    {
        if ($content === '' || !str_contains($content, '[')) {
            return $content;
        }

        if (!empty($this->shortcodes)) {
            $tags = array_map(static fn (string $t): string => preg_quote($t, '/'), array_keys($this->shortcodes));
            $tagPattern = implode('|', $tags);

            // Strip WYSIWYG <p>[shortcode]</p> wrappers cleanly before replacement
            $content = preg_replace(
                '/<p[^>]*>\s*(\[(?:' . $tagPattern . ')\b[^\]]*\](?:.*?\[\/(?:' . $tagPattern . ')\])?)\s*<\/p>/is',
                '$1',
                $content
            ) ?? $content;

            $pattern = '/\[(' . $tagPattern . ')(?:\s+([^\]]*?))?(?:\s*\/)?\](?:(.*?)\[\/\1\])?/is';

            $content = preg_replace_callback($pattern, function (array $matches): string {
                $tag = strtolower((string)$matches[1]);
                if (!isset($this->shortcodes[$tag])) {
                    return '';
                }

                $rawAttrs = (string)($matches[2] ?? '');
                $inner = isset($matches[3]) ? (string)$matches[3] : null;
                $attrs = $this->parseAttributes($rawAttrs);

                try {
                    return (string)call_user_func($this->shortcodes[$tag]['callback'], $attrs, $inner, $tag);
                } catch (\Throwable $e) {
                    return '';
                }
            }, $content) ?? $content;
        }

        // Strip any remaining unregistered system shortcodes ([ictm_*] / [cmsys_*])
        // so inactive modules never leak raw shortcode tokens onto public pages.
        $content = preg_replace(
            '/<p[^>]*>\s*\[(?:ictm|cmsys)_[a-z0-9_-]+(?:\s+[^\]]*)?(?:\s*\/)?\](?:.*?\[\/(?:ictm|cmsys)_[a-z0-9_-]+\])?\s*<\/p>/is',
            '',
            $content
        ) ?? $content;

        $content = preg_replace(
            '/\[((?:ictm|cmsys)_[a-z0-9_-]+)(?:\s+[^\]]*)?(?:\s*\/)?\](?:.*?\[\/\1\])?/is',
            '',
            $content
        ) ?? $content;

        return $content;
    }

    /**
     * @return array<string, string>
     */
    private function parseAttributes(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '' || str_ends_with($raw, '/')) {
            $raw = rtrim($raw, '/ ');
        }
        if ($raw === '') {
            return [];
        }

        $attrs = [];
        $pattern = '/([a-zA-Z0-9_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))/';
        if (preg_match_all($pattern, $raw, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $g2 = (string)($m[2] ?? '');
                $g3 = (string)($m[3] ?? '');
                $g4 = (string)($m[4] ?? '');
                $val = $g2 !== '' ? $g2 : ($g3 !== '' ? $g3 : $g4);
                $attrs[strtolower((string)$m[1])] = html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        return $attrs;
    }
}
