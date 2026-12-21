<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Safely compiles and renders CMsys vendor theme and module view files
 * inside an isolated closure scope bound to the caller controller.
 */
class VendorViewRenderer
{
    public static function render(object $controller, string $viewFile, array $data = []): string
    {
        $__ictmCode = (string)file_get_contents($viewFile);
        $__ictmCode = preg_replace('/\bdeclare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;/i', '', $__ictmCode) ?? $__ictmCode;
        $__ictmCode = preg_replace('/\{\{([^}]+)\}\}/', '<?php echo $1; ?>', $__ictmCode) ?? $__ictmCode;

        $renderFn = static function (string $__ictmEvalCode, array $data): void {
            extract($data, EXTR_SKIP);
            eval('?>' . $__ictmEvalCode);
        };

        $bound = \Closure::bind(
            function () use ($__ictmCode, $data): void {
                extract($data, EXTR_SKIP);
                eval('?>' . $__ictmCode);
            },
            $controller,
            $controller::class
        );

        ob_start();
        if ($bound !== null) {
            $bound();
        } else {
            $renderFn($__ictmCode, $data);
        }

        return ob_get_clean() ?: '';
    }

    public static function renderFragment(string $viewFile, array $data = []): string
    {
        if (!file_exists($viewFile)) {
            return '';
        }

        $__ictmCode = (string)file_get_contents($viewFile);
        $__ictmCode = preg_replace('/\bdeclare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;/i', '', $__ictmCode) ?? $__ictmCode;
        $__ictmCode = preg_replace('/\{\{([^}]+)\}\}/', '<?php echo $1; ?>', $__ictmCode) ?? $__ictmCode;

        ob_start();
        (static function () use ($__ictmCode, $data): void {
            extract($data, EXTR_SKIP);
            eval('?>' . $__ictmCode);
        })();

        return ob_get_clean() ?: '';
    }
}
