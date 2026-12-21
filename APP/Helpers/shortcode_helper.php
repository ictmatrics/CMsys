<?php

declare(strict_types=1);

use App\Libraries\ShortcodeRegistry;

if (!function_exists('add_shortcode')) {
    function add_shortcode(string $tag, callable $callback, string $description = '', string $example = ''): void
    {
        ShortcodeRegistry::getInstance()->register($tag, $callback, $description, $example);
    }
}

if (!function_exists('do_shortcode')) {
    function do_shortcode(string $content): string
    {
        return ShortcodeRegistry::getInstance()->expand($content);
    }
}

if (!function_exists('get_registered_shortcodes')) {
    /**
     * @return array<string, array{tag: string, description: string, example: string}>
     */
    function get_registered_shortcodes(): array
    {
        return ShortcodeRegistry::getInstance()->all();
    }
}

if (!function_exists('register_page_template')) {
    function register_page_template(string $slug, string $label): void
    {
        ShortcodeRegistry::getInstance()->registerTemplate($slug, $label);
    }
}

if (!function_exists('get_page_templates')) {
    /**
     * @return array<string, string>
     */
    function get_page_templates(string $themeName = 'classic'): array
    {
        return ShortcodeRegistry::getInstance()->discoverPageTemplates($themeName);
    }
}

if (function_exists('add_filter')) {
    add_filter('the_content', static function (mixed $content): string {
        return ShortcodeRegistry::getInstance()->expand((string)$content);
    }, 20);
}
