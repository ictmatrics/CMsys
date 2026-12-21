<?php

declare(strict_types=1);

/**
 * ICTM Framework 4.5.1 — Escape & Input Helper
 * File: APP/Helpers/escape_helper.php
 *
 * Rule: clean on INPUT (no HTML encoding), escape on OUTPUT (once).
 *  - input()/input_int()/input_float()/input_bool() read request data, trim it,
 *    strip control characters and tags — but do NOT HTML-encode, so stored data stays raw.
 *  - esc()/esc_attr()/esc_js()/esc_url()/esc_nl2br() encode only at render time.
 *
 * esc() does not re-encode existing entities by default ($doubleEncode = false),
 * so legacy records already saved through validate_data() still display correctly
 * (no "&amp;amp;").
 *
 * Loading: add one line to APP/Config/Route.php (editable file), before route definitions:
 *     require_once APPPATH . 'Helpers/escape_helper.php';
 */

if (!function_exists('esc')) {
    /**
     * Escape a value for HTML body or attribute output.
     * View usage: {{ esc($product->name) }}
     */
    function esc(mixed $value, bool $doubleEncode = false): string
    {
        if ($value === null || is_array($value) || (is_object($value) && !method_exists($value, '__toString'))) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', $doubleEncode);
    }
}

if (!function_exists('esc_attr')) {
    /**
     * Escape a value placed inside an HTML attribute.
     * View usage: <input value="{{ esc_attr($product->name) }}">
     */
    function esc_attr(mixed $value): string
    {
        return esc($value);
    }
}

if (!function_exists('esc_nl2br')) {
    /**
     * Escape multi-line text and keep its line breaks.
     * View usage: {{ esc_nl2br($product->description) }}
     */
    function esc_nl2br(mixed $value): string
    {
        return nl2br(esc($value), false);
    }
}

if (!function_exists('esc_js')) {
    /**
     * Encode a PHP value for safe use inside a <script> block or JS event.
     * View usage: <script>const product = {{ esc_js($product) }};</script>
     */
    function esc_js(mixed $value): string
    {
        $json = json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return $json === false ? 'null' : $json;
    }
}

if (!function_exists('esc_url')) {
    /**
     * Escape a URL for href/src output. Blocks javascript:, data:, vbscript: and other unsafe schemes.
     * View usage: <img src="{{ esc_url($user->avatar_url) }}">
     */
    function esc_url(mixed $value): string
    {
        $url = trim((string) ($value ?? ''));
        if ($url === '') {
            return '';
        }

        // Remove control characters and whitespace used to hide schemes (e.g. "java\nscript:").
        $check  = preg_replace('/[\x00-\x20\x7F]+/u', '', $url) ?? '';
        $scheme = strtolower((string) parse_url($check, PHP_URL_SCHEME));

        if ($scheme !== '' && !in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return '';
        }

        return esc($url);
    }
}

if (!function_exists('clean_text')) {
    /**
     * Clean a string for storage: trim, strip tags, remove control characters (keeps \n and \t).
     * Does NOT HTML-encode — escaping happens on output with esc().
     */
    function clean_text(string $value, bool $allowNewLines = true): string
    {
        $value = strip_tags($value);
        $pattern = $allowNewLines ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u';
        $value = preg_replace($pattern, '', $value) ?? '';

        return trim($value);
    }
}

if (!function_exists('input')) {
    /**
     * Read and clean a string from the request.
     * $source: 'post' (default), 'get', or 'json' (application/json body).
     *
     * Controller usage: $name = input('name');
     *                   $search = input('q', '', 'get');
     */
    function input(string $key, string $default = '', string $source = 'post', bool $allowNewLines = true): string
    {
        $data  = request_data($source);
        $value = $data[$key] ?? null;

        if ($value === null || is_array($value)) {
            return $default;
        }

        return clean_text((string) $value, $allowNewLines);
    }
}

if (!function_exists('input_int')) {
    /**
     * Read an integer from the request; returns $default if missing or not a valid integer.
     * Controller usage: $id = input_int('product_id');
     */
    function input_int(string $key, ?int $default = null, string $source = 'post'): ?int
    {
        $value = request_data($source)[$key] ?? null;
        $int   = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? $default : $int;
    }
}

if (!function_exists('input_float')) {
    /**
     * Read a decimal number from the request; returns $default if missing or invalid.
     * Controller usage: $price = input_float('price', 0.0);
     */
    function input_float(string $key, ?float $default = null, string $source = 'post'): ?float
    {
        $value = request_data($source)[$key] ?? null;
        $float = filter_var($value, FILTER_VALIDATE_FLOAT);

        return $float === false ? $default : $float;
    }
}

if (!function_exists('input_bool')) {
    /**
     * Read a checkbox/boolean from the request ("1", "true", "on", "yes" => true).
     * Controller usage: $isFeatured = input_bool('is_featured');
     */
    function input_bool(string $key, string $source = 'post'): bool
    {
        $value = request_data($source)[$key] ?? null;

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}

if (!function_exists('input_email')) {
    /**
     * Read and validate an email address; returns '' if invalid.
     * Controller usage: $email = input_email('email');
     */
    function input_email(string $key, string $source = 'post'): string
    {
        $value = trim((string) (request_data($source)[$key] ?? ''));
        $email = filter_var($value, FILTER_VALIDATE_EMAIL);

        return $email === false ? '' : $email;
    }
}

if (!function_exists('request_data')) {
    /**
     * Internal: return the raw array for a request source.
     * The JSON body is decoded once per request and cached.
     */
    function request_data(string $source = 'post'): array
    {
        static $json = null;

        return match (strtolower($source)) {
            'get'  => $_GET,
            'json' => $json ??= (static function (): array {
                $decoded = json_decode((string) file_get_contents('php://input'), true);
                return is_array($decoded) ? $decoded : [];
            })(),
            default => $_POST,
        };
    }
}
