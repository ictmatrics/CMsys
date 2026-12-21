<?php

declare(strict_types=1);

namespace App\Libraries;

use App\Models\PostModel;

/**
 * Prepares CMsys CMS page payloads (meta, blocks, shortcodes, SEO, and resolved view template).
 */
class CmsPageRenderer
{
    /**
     * @return array{view: string, data: array<string, mixed>}
     */
    public static function prepare(object $page, array $layoutData, PostModel $postModel): array
    {
        if (file_exists(APPPATH . 'Helpers/shortcode_helper.php')) {
            require_once APPPATH . 'Helpers/shortcode_helper.php';
        }

        $meta = $page->meta ?? $postModel->getPostMeta((int)$page->id);
        $page->meta = is_array($meta) ? $meta : [];

        $blocksJson = (string)($page->meta['page_blocks'] ?? '');
        if ($blocksJson === '') {
            $blocksJson = $postModel->getSingleMeta((int)$page->id, 'page_blocks', '[]');
        }
        $blocks = json_decode($blocksJson, true);
        $blocks = is_array($blocks) ? $blocks : [];

        $rawContent = SecuritySanitizer::sanitizeHtml((string)($page->content ?? ''));
        if (function_exists('apply_filters')) {
            $page->content = apply_filters('the_content', $rawContent);
        } elseif (function_exists('do_shortcode')) {
            $page->content = do_shortcode($rawContent);
        }

        $renderedBlocksHtml = '';
        if (!empty($blocks)) {
            $renderedBlocksHtml = (new LayoutBlockRenderer())->renderBlocks($blocks);
            if (function_exists('do_shortcode')) {
                $renderedBlocksHtml = do_shortcode($renderedBlocksHtml);
            }
        }

        $seoTitle = trim((string)($page->meta['seo_title'] ?? ''));
        $seoDesc = trim((string)($page->meta['seo_description'] ?? ''));
        if ($seoDesc === '') {
            $seoDesc = trim((string)($page->excerpt ?? ''));
        }

        $data = array_merge($layoutData, [
            'page' => $page,
            'blocks' => $blocks,
            'rendered_blocks_html' => $renderedBlocksHtml,
            'title' => $seoTitle !== '' ? $seoTitle : (string)$page->title,
            'meta_description' => $seoDesc,
        ]);

        if (function_exists('apply_filters')) {
            $data = apply_filters('ictech_layout_data', $data);
        }

        $themeName = (string)($data['theme_name'] ?? 'classic');
        $resolvedView = 'Themes/' . $themeName . '/page';

        if (function_exists('apply_filters')) {
            $customView = apply_filters('cmsys_resolve_page_view', null, $page, $data);
            if (is_string($customView) && $customView !== '') {
                return ['view' => $customView, 'data' => $data];
            }
        }

        $tpl = preg_replace('/[^a-z0-9_-]/i', '', (string)($page->template ?? '')) ?? '';
        if ($tpl !== '' && $tpl !== 'default') {
            $vendorsDir = is_dir(APPPATH . 'Vendors') ? APPPATH . 'Vendors/' : APPPATH . 'vendors/';
            $candidates = [
                $vendorsDir . 'Themes/' . $themeName . '/templates/' . $tpl . '.php',
                $vendorsDir . 'themes/' . $themeName . '/templates/' . $tpl . '.php',
                APPPATH . 'Views/Themes/' . $themeName . '/templates/' . $tpl . '.php',
            ];
            foreach ($candidates as $file) {
                if (file_exists($file)) {
                    $resolvedView = 'Themes/' . $themeName . '/templates/' . $tpl;
                    break;
                }
            }
        }

        return ['view' => $resolvedView, 'data' => $data];
    }
}
