<?php
declare(strict_types=1);

use App\Libraries\HookManager;

if (!function_exists('add_action')) {
    function add_action(string $hook, callable $callback, int $priority = 10): void
    {
        HookManager::getInstance()->addAction($hook, $callback, $priority);
    }
}

if (!function_exists('do_action')) {
    function do_action(string $hook, ...$args): void
    {
        HookManager::getInstance()->doAction($hook, ...$args);
    }
}

if (!function_exists('add_filter')) {
    function add_filter(string $hook, callable $callback, int $priority = 10): void
    {
        HookManager::getInstance()->addFilter($hook, $callback, $priority);
    }
}

if (!function_exists('apply_filters')) {
    function apply_filters(string $hook, mixed $value, ...$args): mixed
    {
        return HookManager::getInstance()->applyFilters($hook, $value, ...$args);
    }
}

if (!function_exists('boot_active_modules')) {
    function boot_active_modules(): void
    {
        static $booted = false;
        if ($booted) {
            return;
        }
        $booted = true;
        if (file_exists(APPPATH . 'Helpers/shortcode_helper.php')) {
            require_once APPPATH . 'Helpers/shortcode_helper.php';
        }
        try {
            $extensionModel = new \App\Models\ExtensionModel();
            $activeModules = $extensionModel->find_all(db_prefix('modules'), '', [['is_active', '=', 1]]);
            if ($activeModules) {
                $vendorsDir = is_dir(APPPATH . 'Vendors') ? APPPATH . 'Vendors/' : APPPATH . 'vendors/';
                $modulesSub = is_dir($vendorsDir . 'Modules') ? 'Modules/' : 'modules/';
                foreach ($activeModules as $module) {
                    $moduleName = is_array($module) ? ($module['name'] ?? '') : ($module->name ?? '');
                    if (!empty($moduleName)) {
                        $vendorInit = $vendorsDir . $modulesSub . $moduleName . '/init.php';
                        $appInit = APPPATH . 'Modules/' . $moduleName . '/init.php';
                        if (file_exists($vendorInit)) {
                            require_once $vendorInit;
                        } elseif (file_exists($appInit)) {
                            require_once $appInit;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ignore during installation or if table missing
        }
    }
}

