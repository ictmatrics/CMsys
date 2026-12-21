<?php
declare(strict_types=1);

namespace App\Controllers;

use System\Config\Controller;
use App\Models\OptionModel;
use App\Models\PostModel;
use App\Models\TaxonomyModel;
use App\Models\MenuModel;
use App\Models\ExtensionModel;

class HomeController extends Controller
{
    private OptionModel $optionModel;
    private PostModel $postModel;
    private TaxonomyModel $taxonomyModel;
    private MenuModel $menuModel;

    public function __construct()
    {
        if (!file_exists(APPPATH . '.env')) {
            redirect('install');
            exit();
        }

        $this->optionModel = new OptionModel();
        $this->postModel = new PostModel();
        $this->taxonomyModel = new TaxonomyModel();
        $this->menuModel = new MenuModel();
        
        $this->checkMaintenance();
        if (file_exists(APPPATH . 'Helpers/shortcode_helper.php')) {
            require_once APPPATH . 'Helpers/shortcode_helper.php';
        }
        boot_active_modules();
        (new ExtensionModel())->bootActiveModules();
    }

    public function view(string $view, array $data = []): string
    {
        $vendorsDir = is_dir(APPPATH . 'Vendors') ? APPPATH . 'Vendors/' : APPPATH . 'vendors/';

        if (str_starts_with($view, 'Themes/')) {
            $parts = explode('/', substr($view, 7), 2);
            $themeName = $parts[0] ?? '';
            $subView = $parts[1] ?? '';
            $candidates = [
                $vendorsDir . 'Themes/' . $themeName . '/' . $subView . '.php',
                $vendorsDir . 'themes/' . $themeName . '/' . $subView . '.php',
            ];

            foreach ($candidates as $vendorThemeFile) {
                if (file_exists($vendorThemeFile)) {
                    return $this->renderDirectViewFile($vendorThemeFile, $data);
                }
            }
        }

        return parent::view($view, $data);
    }

    private function renderDirectViewFile(string $viewFile, array $data = []): string
    {
        return \App\Libraries\VendorViewRenderer::render($this, $viewFile, $data);
    }

    private function getLayoutData(): array
    {
        $theme = $this->optionModel->getOption('frontend_theme', 'classic');

        // Main Navigation Menu
        $mainMenu = $this->menuModel->getMenuByLocation('main');
        $mainMenuItems = $mainMenu ? $this->menuModel->getMenuItems((int)$mainMenu->id) : [];

        // Footer Navigation Menu
        $footerMenu = $this->menuModel->getMenuByLocation('footer');
        $footerMenuItems = $footerMenu ? $this->menuModel->getMenuItems((int)$footerMenu->id) : [];

        // Widgets
        $widgetJson = $this->optionModel->getOption('widget_settings', '{"sidebar_widgets":[],"sidebar_layout":"right"}');
        $widgetSettings = json_decode($widgetJson, true) ?: [];
        $recentLimit = (int)($widgetSettings['recent_posts_limit'] ?? 5);
        $trendingLimit = (int)($widgetSettings['trending_posts_limit'] ?? 5);

        $categories = $this->taxonomyModel->getAllTaxonomies('category');
        $tags = $this->taxonomyModel->getAllTaxonomies('tag');
        $recentPosts = $this->postModel->getRecentPublishedPosts($recentLimit > 0 ? $recentLimit : 5);
        $trendingPosts = $this->postModel->getTrendingPosts($trendingLimit > 0 ? $trendingLimit : 5);
        $pages = $this->postModel->getPublishedPages();

        $themeConfigJson = $this->optionModel->getOption("theme_{$theme}_config", '{}');
        $themeConfig = json_decode($themeConfigJson, true) ?: [];


        $layoutData = [
            'theme_name' => $theme,
            'theme_config' => $themeConfig,
            'site_title' => $this->optionModel->getOption('site_title', 'CMsys Website'),
            'site_tagline' => $this->optionModel->getOption('site_tagline', ''),
            'site_description' => $this->optionModel->getOption('site_description'),
            'site_logo' => $this->optionModel->getOption('site_logo'),
            'site_favicon' => $this->optionModel->getOption('site_favicon'),
            'site_loader' => $this->optionModel->getOption('site_loader'),
            'custom_css' => $this->optionModel->getOption('custom_css'),
            'custom_js_header' => $this->optionModel->getOption('custom_js_header'),
            'custom_js_footer' => $this->optionModel->getOption('custom_js_footer'),
            'main_menu_items' => $mainMenuItems,
            'footer_menu_items' => $footerMenuItems,
            'site_email' => $this->optionModel->getOption('site_email', ''),
            'widget_settings' => $widgetSettings,
            'widget_categories' => $categories,
            'widget_tags' => $tags,
            'widget_recent_posts' => $recentPosts,
            'widget_trending_posts' => $trendingPosts,
            'widget_pages' => $pages
        ];

        if (function_exists('apply_filters')) {
            $layoutData = apply_filters('ictech_layout_data', $layoutData);
        }

        return $layoutData;
    }

    public function index()
    {
        // Check if database is installed — query() returns array|bool directly
        try {
            $optionsTable = db_prefix('site_options');
            if (defined('DATABASE_TYPE') && DATABASE_TYPE === 'sqlite') {
                $rows = db()->query("SELECT name FROM sqlite_master WHERE type='table' AND name='{$optionsTable}'");
            } else {
                $rows = db()->query("SHOW TABLES LIKE '{$optionsTable}'");
            }
            if (empty($rows)) {
                redirect('install');
                exit();
            }
        } catch (\Throwable $e) {
            redirect('install');
            exit();
        }

        $data = $this->getLayoutData();
        
        $showOnFront = $this->optionModel->getOption('show_on_front', 'posts');
        if ($showOnFront === 'page') {
            $pageId = (int)$this->optionModel->getOption('page_on_front', '0');
            if ($pageId > 0) {
                $page = $this->postModel->getPostById($pageId);
                if ($page && $page->status === 'published') {
                    $resolved = \App\Libraries\CmsPageRenderer::prepare($page, $data, $this->postModel);
                    echo $this->view($resolved['view'], $resolved['data']);
                    return;
                }
            }
        }

        // Fetch posts for the homepage loop
        $postsPerPage = (int)$this->optionModel->getOption('posts_per_page', '10');
        $posts = $this->postModel->getPublishedPosts($postsPerPage);
        $data['posts'] = $posts;
        $data['title'] = 'Home';

        // Check if theme home exists
        $themeHome = 'Themes/' . $data['theme_name'] . '/home';
        
        echo $this->view($themeHome, $data);
    }

    private function checkMaintenance(): void
    {
        try {
            $optionsTable = db_prefix('site_options');
            if (defined('DATABASE_TYPE') && DATABASE_TYPE === 'sqlite') {
                $rows = db()->query("SELECT name FROM sqlite_master WHERE type='table' AND name=?", [$optionsTable]);
            } else {
                $rows = db()->query("SHOW TABLES LIKE ?", [$optionsTable]);
            }
            if (empty($rows)) {
                return;
            }
            
            $maintenanceMode = $this->optionModel->getOption('maintenance_mode', '0');
            if ($maintenanceMode === '1') {
                $isAdminOrEditor = isset($_SESSION['ICTM_Auth']) && in_array($_SESSION['ICTM_Auth']['role'], ['admin', 'editor'], true);
                if (!$isAdminOrEditor) {
                    header('HTTP/1.1 503 Service Temporarily Unavailable', true, 503);
                    header('Retry-After: 3600');
                    
                    $theme = $this->optionModel->getOption('frontend_theme', 'classic');
                    $data = [
                        'site_title' => $this->optionModel->getOption('site_title', 'CMsys Website'),
                        'site_description' => $this->optionModel->getOption('site_description', 'Under Maintenance'),
                        'theme_name' => $theme,
                        'site_logo' => $this->optionModel->getOption('site_logo'),
                        'site_favicon' => $this->optionModel->getOption('site_favicon'),
                    ];
                    
                    echo $this->view('maintenance', $data);
                    exit();
                }
            }
        } catch (\Throwable $e) {
            // Ignore database issues so the installer/bootstrap can handle them normally
        }
    }
}
