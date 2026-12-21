<?php

declare(strict_types=1);

namespace App\Libraries;

class LayoutBlockRenderer
{
    private const ALLOWED_ANIMATIONS = [
        'fadeIn',
        'fadeInUp',
        'fadeInDown',
        'fadeInLeft',
        'fadeInRight',
        'zoomIn',
        'bounceIn',
        'slideInUp',
        'flipInX',
    ];

    private const ALLOWED_HEADINGS = ['h1', 'h2', 'h3', 'h4'];

    private const ALLOWED_BUTTON_STYLES = [
        'btn-primary',
        'btn-secondary',
        'btn-success',
        'btn-danger',
        'btn-warning',
        'btn-info',
        'btn-dark',
        'btn-light',
        'btn-outline-primary',
        'btn-outline-secondary',
        'btn-outline-dark',
        'btn-outline-light',
    ];

    private int $instanceCounter = 0;

    /**
     * Render an array of modular layout blocks to HTML.
     *
     * @param array<int, array<string, mixed>> $blocks
     */
    public function renderBlocks(array $blocks): string
    {
        if (empty($blocks)) {
            return '';
        }

        $html = '<div class="mlb-canvas">';
        foreach ($blocks as $block) {
            if (!is_array($block) || empty($block['type'])) {
                continue;
            }
            $html .= $this->renderBlock($block);
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * Render a single block wrapped with optional WOW.js scroll animation attributes.
     *
     * @param array<string, mixed> $block
     */
    public function renderBlock(array $block): string
    {
        $this->instanceCounter++;
        $type = (string)($block['type'] ?? '');

        $inner = match ($type) {
            'hero' => $this->renderHero($block),
            'heading' => $this->renderHeading($block),
            'rich_text', 'text' => $this->renderRichText($block),
            'quote' => $this->renderQuote($block),
            'testimonial' => $this->renderTestimonial($block),
            'notice', 'alert' => $this->renderNotice($block),
            'checklist' => $this->renderChecklist($block),
            'spotlight' => $this->renderSpotlight($block),
            'code' => $this->renderCode($block),
            'divider' => $this->renderDivider($block),
            'image' => $this->renderImage($block),
            'split_media' => $this->renderSplitMedia($block),
            'before_after' => $this->renderBeforeAfter($block),
            'columns' => $this->renderColumns($block),
            'feature_grid' => $this->renderFeatureGrid($block),
            'gallery' => $this->renderGallery($block),
            'video' => $this->renderVideo($block),
            'stats' => $this->renderStats($block),
            'process_steps' => $this->renderProcessSteps($block),
            'pricing' => $this->renderPricing($block),
            'faq' => $this->renderFaq($block),
            'tabs' => $this->renderTabs($block),
            'table' => $this->renderTable($block),
            'callout' => $this->renderCallout($block),
            'buttons', 'button' => $this->renderButtons($block),
            'html' => '<div class="mlb-html-block">' . SecuritySanitizer::sanitizeHtml((string)($block['content'] ?? '')) . '</div>',
            'php' => '',
            default => '',
        };

        if ($inner === '') {
            return '';
        }

        $spacingStyles = [];
        $spacingMap = [
            'margin_top' => ['margin-top', true],
            'margin_bottom' => ['margin-bottom', true],
            'margin_left' => ['margin-left', true],
            'margin_right' => ['margin-right', true],
            'padding_top' => ['padding-top', false],
            'padding_bottom' => ['padding-bottom', false],
            'padding_left' => ['padding-left', false],
            'padding_right' => ['padding-right', false],
        ];
        $hasExplicitMarginBottom = false;
        foreach ($spacingMap as $field => [$cssProp, $allowAuto]) {
            $rawVal = isset($block[$field]) ? trim((string)$block[$field]) : '';
            if ($rawVal === '') {
                continue;
            }
            $cssVal = null;
            if ($allowAuto && strcasecmp($rawVal, 'auto') === 0) {
                $cssVal = 'auto';
            } elseif (preg_match('/^-?\d+(?:\.\d+)?$/', $rawVal)) {
                $cssVal = $rawVal . 'px';
            } elseif (preg_match('/^-?\d+(?:\.\d+)?(px|rem|em|%|vh|vw)$/i', $rawVal)) {
                $cssVal = strtolower($rawVal);
            }
            if ($cssVal !== null) {
                $spacingStyles[] = $cssProp . ':' . $cssVal;
                if ($field === 'margin_bottom') {
                    $hasExplicitMarginBottom = true;
                }
            }
        }

        $classes = ['mlb-block', 'mlb-block-' . preg_replace('/[^a-z0-9_-]/i', '', $type)];
        if (!$hasExplicitMarginBottom) {
            $classes[] = 'mb-4';
        }
        $attrs = '';
        if (!empty($spacingStyles)) {
            $attrs .= ' style="' . implode(';', $spacingStyles) . ';"';
        }

        $anim = (string)($block['wow_animation'] ?? '');
        if ($anim !== '' && in_array($anim, self::ALLOWED_ANIMATIONS, true)) {
            $classes[] = 'wow';
            $classes[] = 'animate__animated';
            $classes[] = 'animate__' . $anim;

            $delay = $this->sanitizeDuration((string)($block['wow_delay'] ?? ''));
            if ($delay !== '') {
                $attrs .= ' data-wow-delay="' . $delay . '"';
            }

            $duration = $this->sanitizeDuration((string)($block['wow_duration'] ?? ''));
            if ($duration !== '') {
                $attrs .= ' data-wow-duration="' . $duration . '"';
            }
        }

        $containerMode = (string)($block['container_mode'] ?? '');
        if ($containerMode === 'container') {
            $inner = '<div class="container">' . $inner . '</div>';
        } elseif ($containerMode === 'container-narrow') {
            $inner = '<div class="container mlb-container-narrow">' . $inner . '</div>';
        } elseif ($containerMode === 'container-fluid') {
            $inner = '<div class="container-fluid">' . $inner . '</div>';
        }

        return '<section class="' . implode(' ', $classes) . '"' . $attrs . '>' . $inner . '</section>';
    }

    private function renderHero(array $b): string
    {
        $badge = $this->e($b['badge'] ?? '');
        $title = $this->e($b['title'] ?? '');
        $subtitle = nl2br($this->e($b['subtitle'] ?? ''));
        $image = $this->resolveMediaUrl((string)($b['image'] ?? ''));
        $ctaText = $this->e($b['cta_text'] ?? '');
        $ctaUrl = $this->sanitizeUrl((string)($b['cta_url'] ?? ''));
        $alignRaw = (string)($b['align'] ?? 'center');
        $align = in_array($alignRaw, ['start', 'center', 'end'], true) ? $alignRaw : 'center';
        $overlayRaw = (string)($b['overlay'] ?? 'dark');
        $overlay = in_array($overlayRaw, ['dark', 'gradient', 'light'], true) ? $overlayRaw : 'dark';

        $bgStyle = $image !== '' ? ' style="background-image:url(\'' . $this->e($image) . '\');"' : '';
        $textClass = $overlay === 'light' ? 'text-dark' : 'text-white';

        $out = '<div class="mlb-hero mlb-hero-' . $overlay . ' text-' . $align . ' ' . $textClass . ' rounded-4 overflow-hidden position-relative p-4 p-md-5"' . $bgStyle . '>';
        $out .= '<div class="mlb-hero-overlay"></div>';
        $out .= '<div class="mlb-hero-inner position-relative">';
        if ($badge !== '') {
            $out .= '<span class="badge rounded-pill bg-primary bg-opacity-75 px-3 py-2 mb-3">' . $badge . '</span>';
        }
        if ($title !== '') {
            $out .= '<h2 class="display-6 fw-bold mb-3">' . $title . '</h2>';
        }
        if ($subtitle !== '') {
            $out .= '<p class="lead mb-4 opacity-90">' . $subtitle . '</p>';
        }
        if ($ctaText !== '' && $ctaUrl !== '') {
            $btnClass = $overlay === 'light' ? 'btn-dark' : 'btn-light';
            $out .= '<a href="' . $this->e($ctaUrl) . '" class="btn ' . $btnClass . ' btn-lg px-4 rounded-pill fw-semibold shadow-sm">' . $ctaText . '</a>';
        }
        $out .= '</div></div>';

        return $out;
    }

    private function renderHeading(array $b): string
    {
        $tagRaw = (string)($b['size'] ?? 'h2');
        $tag = in_array($tagRaw, self::ALLOWED_HEADINGS, true) ? $tagRaw : 'h2';
        $alignRaw = (string)($b['align'] ?? 'start');
        $align = in_array($alignRaw, ['start', 'center', 'end'], true) ? $alignRaw : 'start';
        $title = $this->e($b['title'] ?? '');
        $subtitle = $this->e($b['subtitle'] ?? '');

        if ($title === '' && $subtitle === '') {
            return '';
        }

        $out = '<div class="mlb-heading text-' . $align . ' mt-2 mb-2">';
        if ($title !== '') {
            $out .= '<' . $tag . ' class="fw-bold text-dark mb-1">' . $title . '</' . $tag . '>';
        }
        if ($subtitle !== '') {
            $out .= '<p class="text-muted mb-0">' . $subtitle . '</p>';
        }
        $out .= '</div>';

        return $out;
    }

    private function renderRichText(array $b): string
    {
        $content = SecuritySanitizer::sanitizeHtml((string)($b['content'] ?? ''));
        if (trim($content) === '') {
            return '';
        }

        return '<div class="mlb-rich-text" style="line-height: 1.8;">' . $content . '</div>';
    }

    private function renderQuote(array $b): string
    {
        $quote = nl2br($this->e($b['quote'] ?? ''));
        $author = $this->e($b['author'] ?? '');
        $role = $this->e($b['role'] ?? '');
        $styleRaw = (string)($b['style'] ?? 'accent');
        $style = in_array($styleRaw, ['accent', 'card', 'minimal'], true) ? $styleRaw : 'accent';

        if ($quote === '') {
            return '';
        }

        $out = '<figure class="mlb-quote mlb-quote-' . $style . ' my-3">';
        $out .= '<blockquote class="blockquote mb-2"><p class="mb-0">' . $quote . '</p></blockquote>';
        if ($author !== '' || $role !== '') {
            $out .= '<figcaption class="blockquote-footer mb-0 mt-2">' . $author;
            if ($role !== '') {
                $out .= ' <cite title="' . $role . '">&mdash; ' . $role . '</cite>';
            }
            $out .= '</figcaption>';
        }
        $out .= '</figure>';

        return $out;
    }

    private function renderTestimonial(array $b): string
    {
        $quote = nl2br($this->e($b['quote'] ?? ''));
        $author = $this->e($b['author'] ?? '');
        $role = $this->e($b['role'] ?? '');
        $avatar = $this->resolveMediaUrl((string)($b['avatar'] ?? ''));
        $rating = max(1, min(5, (int)($b['rating'] ?? 5)));

        if ($quote === '' && $author === '') {
            return '';
        }

        $stars = str_repeat('<i class="fa-solid fa-star text-warning me-1"></i>', $rating)
            . str_repeat('<i class="fa-regular fa-star text-muted me-1"></i>', 5 - $rating);

        $out = '<div class="mlb-testimonial card border-0 shadow-sm rounded-4 p-4">';
        $out .= '<div class="mb-3">' . $stars . '</div>';
        $out .= '<p class="fs-5 text-dark mb-4">&ldquo;' . $quote . '&rdquo;</p>';
        $out .= '<div class="d-flex align-items-center gap-3">';
        if ($avatar !== '') {
            $out .= '<img src="' . $this->e($avatar) . '" alt="' . $author . '" class="rounded-circle object-fit-cover" style="width:52px;height:52px;">';
        } else {
            $initial = $author !== '' ? strtoupper(substr($author, 0, 1)) : 'U';
            $out .= '<div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:48px;height:48px;">' . $initial . '</div>';
        }
        $out .= '<div><div class="fw-bold text-dark">' . $author . '</div>';
        if ($role !== '') {
            $out .= '<div class="small text-muted">' . $role . '</div>';
        }
        $out .= '</div></div></div>';

        return $out;
    }

    private function renderNotice(array $b): string
    {
        $variant = (string)($b['variant'] ?? $b['alert_type'] ?? 'info');
        $map = [
            'info' => ['class' => 'alert-info', 'icon' => 'fa-circle-info'],
            'tip' => ['class' => 'alert-primary', 'icon' => 'fa-lightbulb'],
            'success' => ['class' => 'alert-success', 'icon' => 'fa-circle-check'],
            'warning' => ['class' => 'alert-warning', 'icon' => 'fa-triangle-exclamation'],
            'danger' => ['class' => 'alert-danger', 'icon' => 'fa-circle-exclamation'],
        ];
        $cfg = $map[$variant] ?? $map['info'];

        $title = $this->e($b['title'] ?? '');
        $content = nl2br($this->e($b['content'] ?? ''));
        if ($title === '' && $content === '') {
            return '';
        }

        $out = '<div class="alert ' . $cfg['class'] . ' mlb-notice d-flex align-items-start gap-3 border-0 shadow-sm rounded-3 p-3" role="alert">';
        $out .= '<i class="fa-solid ' . $cfg['icon'] . ' fs-5 mt-1"></i>';
        $out .= '<div>';
        if ($title !== '') {
            $out .= '<div class="fw-bold mb-1">' . $title . '</div>';
        }
        $out .= '<div>' . $content . '</div>';
        $out .= '</div></div>';

        return $out;
    }

    private function renderChecklist(array $b): string
    {
        $title = $this->e($b['title'] ?? '');
        $cols = ((int)($b['columns'] ?? 1)) === 2 ? 'row-cols-1 row-cols-md-2' : 'row-cols-1';
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];

        if (empty($items)) {
            return '';
        }

        $out = '<div class="mlb-checklist">';
        if ($title !== '') {
            $out .= '<h4 class="fw-bold mb-3">' . $title . '</h4>';
        }
        $out .= '<div class="row ' . $cols . ' g-2">';
        foreach ($items as $item) {
            $text = is_array($item) ? $this->e($item['text'] ?? '') : $this->e((string)$item);
            if ($text === '') {
                continue;
            }
            $checked = is_array($item) ? !empty($item['checked']) : true;
            $icon = $checked
                ? '<i class="fa-solid fa-circle-check text-success me-2 mt-1"></i>'
                : '<i class="fa-regular fa-circle text-muted me-2 mt-1"></i>';
            $out .= '<div class="col"><div class="d-flex align-items-start p-2 rounded bg-light">' . $icon . '<span>' . $text . '</span></div></div>';
        }
        $out .= '</div></div>';

        return $out;
    }

    private function renderSpotlight(array $b): string
    {
        $eyebrow = $this->e($b['eyebrow'] ?? '');
        $title = $this->e($b['title'] ?? '');
        $content = nl2br($this->e($b['content'] ?? ''));
        $image = $this->resolveMediaUrl((string)($b['image'] ?? ''));
        $ctaText = $this->e($b['cta_text'] ?? '');
        $ctaUrl = $this->sanitizeUrl((string)($b['cta_url'] ?? ''));
        $themeRaw = (string)($b['theme'] ?? 'light');
        $theme = in_array($themeRaw, ['light', 'dark', 'primary'], true) ? $themeRaw : 'light';

        $themeClasses = match ($theme) {
            'dark' => 'bg-dark text-white',
            'primary' => 'bg-primary text-white',
            default => 'bg-light text-dark border',
        };
        $btnClass = $theme === 'light' ? 'btn-primary' : 'btn-light';

        $out = '<div class="mlb-spotlight ' . $themeClasses . ' rounded-4 p-4 p-md-5 shadow-sm">';
        $out .= '<div class="row align-items-center g-4">';
        $out .= '<div class="' . ($image !== '' ? 'col-md-7' : 'col-12') . '">';
        if ($eyebrow !== '') {
            $out .= '<div class="text-uppercase small fw-bold opacity-75 mb-2">' . $eyebrow . '</div>';
        }
        if ($title !== '') {
            $out .= '<h3 class="fw-bold mb-3">' . $title . '</h3>';
        }
        if ($content !== '') {
            $out .= '<p class="mb-4 opacity-90">' . $content . '</p>';
        }
        if ($ctaText !== '' && $ctaUrl !== '') {
            $out .= '<a href="' . $this->e($ctaUrl) . '" class="btn ' . $btnClass . ' rounded-pill px-4">' . $ctaText . '</a>';
        }
        $out .= '</div>';
        if ($image !== '') {
            $out .= '<div class="col-md-5 text-center"><img src="' . $this->e($image) . '" alt="' . $title . '" class="img-fluid rounded-3 shadow-sm"></div>';
        }
        $out .= '</div></div>';

        return $out;
    }

    private function renderCode(array $b): string
    {
        $filename = $this->e($b['filename'] ?? '');
        $lang = $this->e($b['language'] ?? 'plaintext');
        $code = $this->e($b['code'] ?? '');

        if ($code === '') {
            return '';
        }

        $out = '<div class="mlb-code rounded-3 overflow-hidden shadow-sm border border-secondary border-opacity-25">';
        $out .= '<div class="d-flex justify-content-between align-items-center px-3 py-2 bg-dark text-light small">';
        $out .= '<span class="font-monospace">' . ($filename !== '' ? $filename : 'snippet') . '</span>';
        $out .= '<span class="badge bg-secondary text-uppercase">' . $lang . '</span>';
        $out .= '</div>';
        $out .= '<pre class="m-0 p-3 bg-dark text-light overflow-auto"><code class="language-' . $lang . '">' . $code . '</code></pre>';
        $out .= '</div>';

        return $out;
    }

    private function renderDivider(array $b): string
    {
        $styleRaw = (string)($b['style'] ?? 'solid');
        $style = in_array($styleRaw, ['solid', 'dashed', 'dotted', 'gradient'], true) ? $styleRaw : 'solid';
        $spacing = match ($b['spacing'] ?? 'md') {
            'sm' => 'my-2',
            'lg' => 'my-5',
            default => 'my-4',
        };
        $label = $this->e($b['label'] ?? '');

        if ($label !== '') {
            return '<div class="mlb-divider-labeled d-flex align-items-center ' . $spacing . '">'
                . '<span class="flex-grow-1 border-top" style="border-top-style:' . ($style === 'gradient' ? 'solid' : $style) . ' !important;"></span>'
                . '<span class="px-3 small text-muted text-uppercase fw-semibold">' . $label . '</span>'
                . '<span class="flex-grow-1 border-top" style="border-top-style:' . ($style === 'gradient' ? 'solid' : $style) . ' !important;"></span>'
                . '</div>';
        }

        if ($style === 'gradient') {
            return '<div class="mlb-divider-gradient ' . $spacing . '"></div>';
        }

        return '<hr class="' . $spacing . '" style="border-top: 2px ' . $style . ' #dee2e6; opacity: 1;">';
    }

    private function renderImage(array $b): string
    {
        $url = $this->resolveMediaUrl((string)($b['url'] ?? ''));
        if ($url === '') {
            return '';
        }

        $alt = $this->e($b['alt'] ?? '');
        $caption = $this->e($b['caption'] ?? '');
        $widthClass = match ($b['width'] ?? 'full') {
            'medium' => 'w-75',
            'small' => 'w-50',
            default => 'w-100',
        };
        $rounded = (($b['rounded'] ?? '1') !== '0') ? 'rounded-3 shadow-sm' : '';

        $out = '<figure class="mlb-image text-center my-3">';
        $out .= '<img src="' . $this->e($url) . '" alt="' . $alt . '" class="img-fluid ' . $widthClass . ' ' . $rounded . '" loading="lazy">';
        if ($caption !== '') {
            $out .= '<figcaption class="figure-caption mt-2">' . $caption . '</figcaption>';
        }
        $out .= '</figure>';

        return $out;
    }

    private function renderSplitMedia(array $b): string
    {
        $pos = ($b['media_position'] ?? 'left') === 'right' ? 'right' : 'left';
        $image = $this->resolveMediaUrl((string)($b['image'] ?? ''));
        $alt = $this->e($b['alt'] ?? '');
        $eyebrow = $this->e($b['eyebrow'] ?? '');
        $title = $this->e($b['title'] ?? '');
        $content = nl2br($this->e($b['content'] ?? ''));
        $ctaText = $this->e($b['cta_text'] ?? '');
        $ctaUrl = $this->sanitizeUrl((string)($b['cta_url'] ?? ''));

        $mediaCol = '<div class="col-md-6">'
            . ($image !== '' ? '<img src="' . $this->e($image) . '" alt="' . $alt . '" class="img-fluid rounded-4 shadow-sm w-100" loading="lazy">' : '<div class="bg-light rounded-4 p-5 text-center text-muted">No image selected</div>')
            . '</div>';

        $textCol = '<div class="col-md-6">';
        if ($eyebrow !== '') {
            $textCol .= '<div class="text-primary text-uppercase small fw-bold mb-2">' . $eyebrow . '</div>';
        }
        if ($title !== '') {
            $textCol .= '<h3 class="fw-bold mb-3">' . $title . '</h3>';
        }
        if ($content !== '') {
            $textCol .= '<p class="text-muted mb-4" style="line-height:1.75;">' . $content . '</p>';
        }
        if ($ctaText !== '' && $ctaUrl !== '') {
            $textCol .= '<a href="' . $this->e($ctaUrl) . '" class="btn btn-primary rounded-pill px-4">' . $ctaText . '</a>';
        }
        $textCol .= '</div>';

        return '<div class="mlb-split-media row align-items-center g-4">'
            . ($pos === 'left' ? $mediaCol . $textCol : $textCol . $mediaCol)
            . '</div>';
    }

    private function renderBeforeAfter(array $b): string
    {
        $beforeImg = $this->resolveMediaUrl((string)($b['before_image'] ?? ''));
        $afterImg = $this->resolveMediaUrl((string)($b['after_image'] ?? ''));
        if ($beforeImg === '' && $afterImg === '') {
            return '';
        }

        $beforeLabel = $this->e($b['before_label'] ?? 'Before');
        $afterLabel = $this->e($b['after_label'] ?? 'After');
        $caption = $this->e($b['caption'] ?? '');
        $pos = max(5, min(95, (int)($b['initial_position'] ?? 50)));

        $out = '<figure class="mlb-before-after my-3">';
        $out .= '<div class="mlb-ba-container rounded-4 overflow-hidden shadow-sm position-relative" data-initial="' . $pos . '">';
        $out .= '<img src="' . $this->e($afterImg !== '' ? $afterImg : $beforeImg) . '" alt="' . $afterLabel . '" class="mlb-ba-img w-100 d-block">';
        $out .= '<div class="mlb-ba-overlay" style="width:' . $pos . '%;">';
        $out .= '<img src="' . $this->e($beforeImg !== '' ? $beforeImg : $afterImg) . '" alt="' . $beforeLabel . '" class="mlb-ba-img">';
        $out .= '</div>';
        $out .= '<span class="mlb-ba-badge mlb-ba-badge-before">' . $beforeLabel . '</span>';
        $out .= '<span class="mlb-ba-badge mlb-ba-badge-after">' . $afterLabel . '</span>';
        $out .= '<div class="mlb-ba-divider" style="left:' . $pos . '%;"><span class="mlb-ba-handle"><i class="fa-solid fa-arrows-left-right"></i></span></div>';
        $out .= '<input type="range" class="mlb-ba-range" min="0" max="100" value="' . $pos . '" aria-label="Before and after comparison slider">';
        $out .= '</div>';
        if ($caption !== '') {
            $out .= '<figcaption class="figure-caption text-center mt-2">' . $caption . '</figcaption>';
        }
        $out .= '</figure>';

        return $out;
    }

    private function renderColumns(array $b): string
    {
        $count = ((int)($b['col_count'] ?? 2)) === 3 ? 3 : 2;
        $colClass = $count === 3 ? 'col-md-4' : 'col-md-6';

        $cols = [
            (string)($b['col1'] ?? ''),
            (string)($b['col2'] ?? ''),
        ];
        if ($count === 3) {
            $cols[] = (string)($b['col3'] ?? '');
        }

        $out = '<div class="mlb-columns row g-4 my-2">';
        foreach ($cols as $colHtml) {
            $safeCol = SecuritySanitizer::sanitizeHtml($colHtml);
            $out .= '<div class="' . $colClass . '"><div class="p-3 bg-light rounded-3 h-100" style="line-height:1.75;">' . $safeCol . '</div></div>';
        }
        $out .= '</div>';

        return $out;
    }

    private function renderFeatureGrid(array $b): string
    {
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];
        if (empty($items)) {
            return '';
        }

        $colsRaw = (int)($b['columns'] ?? 3);
        $cols = in_array($colsRaw, [2, 3, 4], true) ? $colsRaw : 3;
        $out = '<div class="mlb-feature-grid row row-cols-1 row-cols-md-' . $cols . ' g-4">';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $icon = preg_replace('/[^a-z0-9\s-]/i', '', (string)($item['icon'] ?? 'fa-solid fa-bolt'));
            $title = $this->e($item['title'] ?? '');
            $desc = nl2br($this->e($item['description'] ?? ''));

            $out .= '<div class="col"><div class="card h-100 border-0 shadow-sm rounded-4 p-4">';
            $out .= '<div class="mlb-feature-icon bg-primary bg-opacity-10 text-primary rounded-3 d-inline-flex align-items-center justify-content-center mb-3" style="width:46px;height:46px;">';
            $out .= '<i class="' . ($icon !== '' ? $icon : 'fa-solid fa-bolt') . ' fs-5"></i></div>';
            if ($title !== '') {
                $out .= '<h5 class="fw-bold mb-2">' . $title . '</h5>';
            }
            if ($desc !== '') {
                $out .= '<p class="text-muted small mb-0">' . $desc . '</p>';
            }
            $out .= '</div></div>';
        }
        $out .= '</div>';

        return $out;
    }

    private function renderGallery(array $b): string
    {
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];
        if (empty($items)) {
            return '';
        }

        $colsRaw = (int)($b['columns'] ?? 3);
        $cols = in_array($colsRaw, [2, 3, 4], true) ? $colsRaw : 3;
        $out = '<div class="mlb-gallery row row-cols-1 row-cols-sm-2 row-cols-md-' . $cols . ' g-3">';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $url = $this->resolveMediaUrl((string)($item['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $caption = $this->e($item['caption'] ?? '');
            $out .= '<div class="col"><figure class="m-0 h-100">';
            $out .= '<img src="' . $this->e($url) . '" alt="' . $caption . '" class="img-fluid rounded-3 shadow-sm w-100 object-fit-cover" style="height:220px;" loading="lazy">';
            if ($caption !== '') {
                $out .= '<figcaption class="small text-muted mt-1 text-center">' . $caption . '</figcaption>';
            }
            $out .= '</figure></div>';
        }
        $out .= '</div>';

        return $out;
    }

    private function renderVideo(array $b): string
    {
        $rawUrl = trim((string)($b['url'] ?? ''));
        if ($rawUrl === '') {
            return '';
        }

        $title = $this->e($b['title'] ?? 'Embedded Video');
        $caption = $this->e($b['caption'] ?? '');
        $aspectRaw = (string)($b['aspect'] ?? '16x9');
        $aspect = in_array($aspectRaw, ['16x9', '4x3', '1x1'], true) ? $aspectRaw : '16x9';

        $embedUrl = $this->toVideoEmbedUrl($rawUrl);

        $out = '<figure class="mlb-video my-3">';
        if ($embedUrl !== null) {
            $out .= '<div class="ratio ratio-' . $aspect . ' rounded-4 overflow-hidden shadow-sm">';
            $out .= '<iframe src="' . $this->e($embedUrl) . '" title="' . $title . '" allowfullscreen loading="lazy"></iframe>';
            $out .= '</div>';
        } else {
            $resolved = $this->resolveMediaUrl($rawUrl);
            $out .= '<video src="' . $this->e($resolved) . '" controls class="w-100 rounded-4 shadow-sm"></video>';
        }
        if ($caption !== '') {
            $out .= '<figcaption class="figure-caption text-center mt-2">' . $caption . '</figcaption>';
        }
        $out .= '</figure>';

        return $out;
    }

    private function renderStats(array $b): string
    {
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];
        if (empty($items)) {
            return '';
        }

        $colsRaw = (int)($b['columns'] ?? 3);
        $cols = in_array($colsRaw, [2, 3, 4], true) ? $colsRaw : 3;
        $out = '<div class="mlb-stats row row-cols-1 row-cols-sm-2 row-cols-md-' . $cols . ' g-3">';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $value = $this->e($item['value'] ?? '');
            $label = $this->e($item['label'] ?? '');
            $prefix = $this->e($item['prefix'] ?? '');
            $suffix = $this->e($item['suffix'] ?? '');

            $out .= '<div class="col"><div class="card border-0 shadow-sm rounded-4 text-center p-4 h-100 bg-light">';
            $out .= '<div class="display-6 fw-bold text-primary mb-1">' . $prefix . $value . $suffix . '</div>';
            $out .= '<div class="small text-muted fw-semibold text-uppercase">' . $label . '</div>';
            $out .= '</div></div>';
        }
        $out .= '</div>';

        return $out;
    }

    private function renderProcessSteps(array $b): string
    {
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];
        if (empty($items)) {
            return '';
        }

        $title = $this->e($b['title'] ?? '');
        $layout = ($b['layout'] ?? 'horizontal') === 'vertical' ? 'vertical' : 'horizontal';

        $out = '<div class="mlb-process-steps">';
        if ($title !== '') {
            $out .= '<h3 class="fw-bold mb-4">' . $title . '</h3>';
        }

        if ($layout === 'horizontal') {
            $out .= '<div class="row row-cols-1 row-cols-md-' . min(4, max(1, count($items))) . ' g-4">';
            foreach ($items as $idx => $item) {
                if (!is_array($item)) {
                    continue;
                }
                $stepNum = $this->e($item['step'] ?? (string)($idx + 1));
                $stepTitle = $this->e($item['title'] ?? '');
                $desc = nl2br($this->e($item['description'] ?? ''));

                $out .= '<div class="col"><div class="card border-0 shadow-sm rounded-4 p-4 h-100">';
                $out .= '<div class="rounded-circle bg-primary text-white fw-bold d-inline-flex align-items-center justify-content-center mb-3" style="width:38px;height:38px;">' . $stepNum . '</div>';
                $out .= '<h5 class="fw-bold mb-2">' . $stepTitle . '</h5>';
                $out .= '<p class="text-muted small mb-0">' . $desc . '</p>';
                $out .= '</div></div>';
            }
            $out .= '</div>';
        } else {
            $out .= '<div class="d-flex flex-column gap-3">';
            foreach ($items as $idx => $item) {
                if (!is_array($item)) {
                    continue;
                }
                $stepNum = $this->e($item['step'] ?? (string)($idx + 1));
                $stepTitle = $this->e($item['title'] ?? '');
                $desc = nl2br($this->e($item['description'] ?? ''));

                $out .= '<div class="d-flex align-items-start gap-3 p-3 bg-light rounded-4">';
                $out .= '<div class="rounded-circle bg-primary text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;">' . $stepNum . '</div>';
                $out .= '<div><h5 class="fw-bold mb-1">' . $stepTitle . '</h5><p class="text-muted small mb-0">' . $desc . '</p></div>';
                $out .= '</div>';
            }
            $out .= '</div>';
        }

        $out .= '</div>';
        return $out;
    }

    private function renderPricing(array $b): string
    {
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];
        if (empty($items)) {
            return '';
        }

        $cols = min(4, max(1, count($items)));
        $out = '<div class="mlb-pricing row row-cols-1 row-cols-md-' . $cols . ' g-4">';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = $this->e($item['name'] ?? '');
            $price = $this->e($item['price'] ?? '');
            $period = $this->e($item['period'] ?? '');
            $desc = $this->e($item['description'] ?? '');
            $ctaText = $this->e($item['cta_text'] ?? 'Get Started');
            $ctaUrl = $this->sanitizeUrl((string)($item['cta_url'] ?? '#'));
            $featured = !empty($item['featured']);
            $featuresRaw = (string)($item['features'] ?? '');
            $features = array_filter(array_map('trim', preg_split('/\r?\n/', $featuresRaw) ?: []));

            $cardClass = $featured ? 'border-primary border-2 shadow' : 'border-0 shadow-sm';
            $out .= '<div class="col"><div class="card h-100 rounded-4 p-4 ' . $cardClass . '">';
            if ($featured) {
                $out .= '<span class="badge bg-primary align-self-start mb-2">Recommended</span>';
            }
            $out .= '<h5 class="fw-bold mb-1">' . $name . '</h5>';
            if ($desc !== '') {
                $out .= '<p class="small text-muted mb-3">' . $desc . '</p>';
            }
            $out .= '<div class="mb-3"><span class="display-6 fw-bold text-dark">' . $price . '</span>';
            if ($period !== '') {
                $out .= '<span class="text-muted small"> ' . $period . '</span>';
            }
            $out .= '</div>';
            if (!empty($features)) {
                $out .= '<ul class="list-unstyled mb-4 flex-grow-1">';
                foreach ($features as $feat) {
                    $out .= '<li class="mb-2 small"><i class="fa-solid fa-check text-success me-2"></i>' . $this->e($feat) . '</li>';
                }
                $out .= '</ul>';
            }
            if ($ctaText !== '') {
                $btnClass = $featured ? 'btn-primary' : 'btn-outline-primary';
                $out .= '<a href="' . $this->e($ctaUrl !== '' ? $ctaUrl : '#') . '" class="btn ' . $btnClass . ' w-100 rounded-pill mt-auto">' . $ctaText . '</a>';
            }
            $out .= '</div></div>';
        }
        $out .= '</div>';

        return $out;
    }

    private function renderFaq(array $b): string
    {
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];
        if (empty($items)) {
            return '';
        }

        $title = $this->e($b['title'] ?? '');
        $accId = 'mlbFaq_' . $this->instanceCounter;

        $out = '<div class="mlb-faq">';
        if ($title !== '') {
            $out .= '<h3 class="fw-bold mb-3">' . $title . '</h3>';
        }
        $out .= '<div class="accordion" id="' . $accId . '">';
        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $q = $this->e($item['question'] ?? '');
            $a = nl2br($this->e($item['answer'] ?? ''));
            if ($q === '' && $a === '') {
                continue;
            }
            $itemId = $accId . '_item_' . $idx;
            $expanded = $idx === 0 ? 'true' : 'false';
            $btnCollapsed = $idx === 0 ? '' : ' collapsed';
            $showClass = $idx === 0 ? ' show' : '';

            $out .= '<div class="accordion-item">';
            $out .= '<h2 class="accordion-header"><button class="accordion-button fw-semibold' . $btnCollapsed . '" type="button" data-bs-toggle="collapse" data-bs-target="#' . $itemId . '" aria-expanded="' . $expanded . '">' . $q . '</button></h2>';
            $out .= '<div id="' . $itemId . '" class="accordion-collapse collapse' . $showClass . '" data-bs-parent="#' . $accId . '">';
            $out .= '<div class="accordion-body text-muted">' . $a . '</div>';
            $out .= '</div></div>';
        }
        $out .= '</div></div>';

        return $out;
    }

    private function renderTabs(array $b): string
    {
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];
        if (empty($items)) {
            return '';
        }

        $style = ($b['style'] ?? 'tabs') === 'pills' ? 'nav-pills' : 'nav-tabs';
        $tabsId = 'mlbTabs_' . $this->instanceCounter;

        $out = '<div class="mlb-tabs">';
        $out .= '<ul class="nav ' . $style . ' mb-3" role="tablist">';
        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $label = $this->e($item['label'] ?? ('Tab ' . ($idx + 1)));
            $paneId = $tabsId . '_pane_' . $idx;
            $active = $idx === 0 ? ' active' : '';
            $out .= '<li class="nav-item" role="presentation"><button class="nav-link' . $active . '" data-bs-toggle="tab" data-bs-target="#' . $paneId . '" type="button" role="tab">' . $label . '</button></li>';
        }
        $out .= '</ul>';

        $out .= '<div class="tab-content p-3 bg-light rounded-3">';
        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $content = nl2br($this->e($item['content'] ?? ''));
            $paneId = $tabsId . '_pane_' . $idx;
            $active = $idx === 0 ? ' show active' : '';
            $out .= '<div class="tab-pane fade' . $active . '" id="' . $paneId . '" role="tabpanel">' . $content . '</div>';
        }
        $out .= '</div></div>';

        return $out;
    }

    private function renderTable(array $b): string
    {
        $headersRaw = (string)($b['headers'] ?? '');
        $rowsRaw = (string)($b['rows'] ?? '');
        $caption = $this->e($b['caption'] ?? '');
        $striped = (($b['striped'] ?? '1') !== '0') ? ' table-striped' : '';

        $headers = array_values(array_filter(array_map('trim', explode('|', $headersRaw)), static fn(string $v): bool => $v !== ''));
        $rowLines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $rowsRaw) ?: []), static fn(string $v): bool => $v !== ''));

        if (empty($headers) && empty($rowLines)) {
            return '';
        }

        $out = '<div class="mlb-table table-responsive">';
        $out .= '<table class="table table-bordered align-middle' . $striped . '">';
        if ($caption !== '') {
            $out .= '<caption class="caption-top fw-semibold text-dark">' . $caption . '</caption>';
        }
        if (!empty($headers)) {
            $out .= '<thead class="table-light"><tr>';
            foreach ($headers as $h) {
                $out .= '<th>' . $this->e($h) . '</th>';
            }
            $out .= '</tr></thead>';
        }
        if (!empty($rowLines)) {
            $out .= '<tbody>';
            foreach ($rowLines as $line) {
                $cells = array_map('trim', explode('|', $line));
                $out .= '<tr>';
                foreach ($cells as $cell) {
                    $out .= '<td>' . $this->e($cell) . '</td>';
                }
                $out .= '</tr>';
            }
            $out .= '</tbody>';
        }
        $out .= '</table></div>';

        return $out;
    }

    private function renderCallout(array $b): string
    {
        $eyebrow = $this->e($b['eyebrow'] ?? '');
        $title = $this->e($b['title'] ?? '');
        $desc = nl2br($this->e($b['description'] ?? ''));
        $ctaText = $this->e($b['cta_text'] ?? '');
        $ctaUrl = $this->sanitizeUrl((string)($b['cta_url'] ?? ''));
        $secText = $this->e($b['secondary_text'] ?? '');
        $secUrl = $this->sanitizeUrl((string)($b['secondary_url'] ?? ''));
        $themeRaw = (string)($b['theme'] ?? 'dark');
        $theme = in_array($themeRaw, ['dark', 'primary', 'soft'], true) ? $themeRaw : 'dark';

        $wrapClass = match ($theme) {
            'primary' => 'bg-primary text-white',
            'soft' => 'bg-light text-dark border',
            default => 'bg-dark text-white',
        };
        $primaryBtn = $theme === 'soft' ? 'btn-primary' : 'btn-light';
        $secondaryBtn = $theme === 'soft' ? 'btn-outline-dark' : 'btn-outline-light';

        $out = '<div class="mlb-callout ' . $wrapClass . ' rounded-4 p-4 p-md-5 text-center shadow-sm">';
        if ($eyebrow !== '') {
            $out .= '<div class="small text-uppercase fw-bold opacity-75 mb-2">' . $eyebrow . '</div>';
        }
        if ($title !== '') {
            $out .= '<h3 class="fw-bold mb-2">' . $title . '</h3>';
        }
        if ($desc !== '') {
            $out .= '<p class="mb-4 opacity-90 mx-auto" style="max-width:680px;">' . $desc . '</p>';
        }
        if (($ctaText !== '' && $ctaUrl !== '') || ($secText !== '' && $secUrl !== '')) {
            $out .= '<div class="d-flex flex-wrap justify-content-center gap-2">';
            if ($ctaText !== '' && $ctaUrl !== '') {
                $out .= '<a href="' . $this->e($ctaUrl) . '" class="btn ' . $primaryBtn . ' rounded-pill px-4 fw-semibold">' . $ctaText . '</a>';
            }
            if ($secText !== '' && $secUrl !== '') {
                $out .= '<a href="' . $this->e($secUrl) . '" class="btn ' . $secondaryBtn . ' rounded-pill px-4">' . $secText . '</a>';
            }
            $out .= '</div>';
        }
        $out .= '</div>';

        return $out;
    }

    private function renderButtons(array $b): string
    {
        $alignRaw = (string)($b['align'] ?? 'start');
        $align = in_array($alignRaw, ['start', 'center', 'end'], true) ? $alignRaw : 'start';
        $items = is_array($b['items'] ?? null) ? $b['items'] : [];

        // Legacy single-button compatibility
        if (empty($items) && (!empty($b['title']) || !empty($b['url']))) {
            $items = [[
                'label' => (string)($b['title'] ?? 'Click Here'),
                'url' => (string)($b['url'] ?? '#'),
                'style' => (string)($b['btn_style'] ?? 'btn-primary'),
                'new_tab' => false,
            ]];
        }

        if (empty($items)) {
            return '';
        }

        $out = '<div class="mlb-buttons d-flex flex-wrap gap-2 justify-content-' . $align . ' my-2">';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $label = $this->e($item['label'] ?? '');
            $url = $this->sanitizeUrl((string)($item['url'] ?? '#'));
            $styleRaw = (string)($item['style'] ?? 'btn-primary');
            $style = in_array($styleRaw, self::ALLOWED_BUTTON_STYLES, true)
                ? $styleRaw
                : 'btn-primary';
            $target = !empty($item['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';

            if ($label === '') {
                continue;
            }
            $out .= '<a href="' . $this->e($url !== '' ? $url : '#') . '" class="btn ' . $style . ' px-4 py-2 rounded-pill fw-semibold shadow-sm"' . $target . '>' . $label . '</a>';
        }
        $out .= '</div>';

        return $out;
    }

    private function toVideoEmbedUrl(string $url): ?string
    {
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([a-zA-Z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }
        return null;
    }

    private function resolveMediaUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        if (preg_match('~^(https?://|/)~i', $path)) {
            return $this->sanitizeUrl($path);
        }
        return function_exists('pathto') ? pathto($path) : $path;
    }

    private function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('~^\s*(javascript|vbscript|data):~i', $url)) {
            return '#';
        }
        return $url;
    }

    private function sanitizeDuration(string $val): string
    {
        $val = trim($val);
        if ($val === '' || !preg_match('/^\d+(\.\d+)?s$/', $val)) {
            return '';
        }
        return $val;
    }

    private function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
