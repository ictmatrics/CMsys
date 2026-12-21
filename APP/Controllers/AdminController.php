<?php

declare(strict_types=1);

namespace App\Controllers;

use System\Config\Controller;
use App\Models\OptionModel;
use App\Models\UserModel;
use App\Models\PostModel;
use App\Models\TaxonomyModel;
use App\Models\CommentModel;
use App\Models\MediaModel;
use App\Models\MenuModel;
use App\Models\ExtensionModel;
use App\Filters\ICTM_Auth;
use App\Libraries\SecuritySanitizer;

class AdminController extends Controller
{
    private OptionModel $optionModel;
    private UserModel $userModel;
    private PostModel $postModel;
    private TaxonomyModel $taxonomyModel;
    private CommentModel $commentModel;
    private MediaModel $mediaModel;
    private MenuModel $menuModel;
    private ExtensionModel $extensionModel;

    public function __construct()
    {
        if (!file_exists(APPPATH . '.env')) {
            redirect('install');
            exit();
        }

        ICTM_Auth::guard();

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !csrf_validate()) {
            $isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
            if ($isAjax) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'Security token expired. Please refresh and try again.']);
            } else {
                flash('error_msg', 'Security token expired. Please try again.', 'alert alert-danger');
                redirect('admin/dashboard');
            }
            exit();
        }

        // Initialize Models
        $this->optionModel = new OptionModel();
        $this->userModel = new UserModel();
        $this->postModel = new PostModel();
        $this->taxonomyModel = new TaxonomyModel();
        $this->commentModel = new CommentModel();
        $this->mediaModel = new MediaModel();
        $this->menuModel = new MenuModel();
        $this->extensionModel = new ExtensionModel();
        boot_active_modules();
        $this->extensionModel->bootActiveModules();
    }

    private function checkAdminOnly(): void
    {
        ICTM_Auth::guard('admin');
    }

    public function view(string $view, array $data = []): string
    {
        $vendorsDir = is_dir(APPPATH . 'Vendors') ? APPPATH . 'Vendors/' : APPPATH . 'vendors/';

        if (strpos($view, 'admin/') === 0) {
            $backendTheme = $this->optionModel->getOption('backend_theme', 'admin');
            if ($backendTheme !== 'admin') {
                $subView = substr($view, 6);
                $candidates = [
                    $vendorsDir . 'Themes/' . $backendTheme . '/' . $subView . '.php',
                    $vendorsDir . 'themes/' . $backendTheme . '/' . $subView . '.php',
                ];
                foreach ($candidates as $customVendorThemeView) {
                    if (file_exists($customVendorThemeView)) {
                        return $this->renderDirectViewFile($customVendorThemeView, $data);
                    }
                }
                $customCoreThemeView = APPPATH . 'Views/Themes/' . $backendTheme . '/' . $subView . '.php';
                if (file_exists($customCoreThemeView)) {
                    $view = 'Themes/' . $backendTheme . '/' . $subView;
                }
            }
        }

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

        if (str_starts_with($view, 'Modules/') || str_contains($view, 'Modules/') || str_starts_with($view, 'Vendors/modules/') || str_starts_with($view, 'vendors/modules/') || str_starts_with($view, 'Vendors/Modules/')) {
            $cleanModPath = preg_replace('#^(Vendors/Modules/|Vendors/modules/|vendors/modules/|Modules/)#', '', $view);
            $candidates = [
                $vendorsDir . 'Modules/' . $cleanModPath . '.php',
                $vendorsDir . 'modules/' . $cleanModPath . '.php',
                APPPATH . 'Modules/' . $cleanModPath . '.php',
            ];
            foreach ($candidates as $modFile) {
                if (file_exists($modFile)) {
                    return $this->renderDirectViewFile($modFile, $data);
                }
            }
        }

        return parent::view($view, $data);
    }

    private function renderDirectViewFile(string $viewFile, array $data = []): string
    {
        return \App\Libraries\VendorViewRenderer::render($this, $viewFile, $data);
    }

    public function index()
    {
        redirect('admin/dashboard');
        exit();
    }

    // 1. Dashboard View
    public function dashboard()
    {
        $postCount = $this->postModel->num_rows('posts', '', [['type', '=', 'post']]);
        $pageCount = $this->postModel->num_rows('posts', '', [['type', '=', 'page']]);
        $commentCount = $this->commentModel->num_rows('comments');
        $userCount = $this->userModel->num_rows('users');

        $recentPosts = $this->postModel->getRecentPosts(5);

        $data = [
            'title' => 'Dashboard',
            'post_count' => $postCount,
            'page_count' => $pageCount,
            'comment_count' => $commentCount,
            'user_count' => $userCount,
            'recent_posts' => $recentPosts
        ];

        echo $this->view('admin/dashboard', $data);
    }

    // 2. Options and Settings
    public function settings()
    {
        $this->checkAdminOnly();

        $data = [
            'title' => 'System Settings',
            'site_title' => $this->optionModel->getOption('site_title'),
            'site_description' => $this->optionModel->getOption('site_description'),
            'site_email' => $this->optionModel->getOption('site_email'),
            'maintenance_mode' => $this->optionModel->getOption('maintenance_mode', '0'),
            'posts_per_page' => $this->optionModel->getOption('posts_per_page', '10'),
            'logo' => $this->optionModel->getOption('site_logo'),
            'favicon' => $this->optionModel->getOption('site_favicon'),
            'loader' => $this->optionModel->getOption('site_loader'),
            // New options as per screen specifications
            'site_tagline' => $this->optionModel->getOption('site_tagline'),
            'site_timezone' => $this->optionModel->getOption('site_timezone', 'Asia/Kathmandu'),
            'date_format' => $this->optionModel->getOption('date_format', 'Y-m-d'),
            'time_format' => $this->optionModel->getOption('time_format', 'h:i A'),
            'show_on_front' => $this->optionModel->getOption('show_on_front', 'posts'),
            'page_on_front' => $this->optionModel->getOption('page_on_front', '0'),
            'page_for_posts' => $this->optionModel->getOption('page_for_posts', '0'),
            'meta_keywords' => $this->optionModel->getOption('meta_keywords'),
            'pages' => $this->postModel->getPublishedPages()
        ];

        echo $this->view('admin/settings', $data);
    }

    public function saveSettings()
    {
        $this->checkAdminOnly();

        $this->optionModel->updateOption('site_title', input('site_title'));
        $this->optionModel->updateOption('site_description', input('site_description'));
        $this->optionModel->updateOption('site_email', input_email('site_email'));
        $this->optionModel->updateOption('maintenance_mode', input('maintenance_mode', '0'));
        $this->optionModel->updateOption('posts_per_page', input('posts_per_page', '10'));

        // New options saved here
        $this->optionModel->updateOption('site_tagline', input('site_tagline'));
        $this->optionModel->updateOption('site_timezone', input('site_timezone', 'Asia/Kathmandu'));
        $this->optionModel->updateOption('date_format', input('date_format', 'Y-m-d'));
        $this->optionModel->updateOption('time_format', input('time_format', 'h:i A'));
        $this->optionModel->updateOption('show_on_front', input('show_on_front', 'posts'));
        $this->optionModel->updateOption('page_on_front', input('page_on_front', '0'));
        $this->optionModel->updateOption('page_for_posts', input('page_for_posts', '0'));
        $this->optionModel->updateOption('meta_keywords', input('meta_keywords'));
        $this->optionModel->updateOption('analytics_code', '');

        // Logo Uploads (strict MIME/extension/payload validation)
        $uploadDir = ROOTPATH . 'public_html/Writables/images/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        foreach (['site_logo', 'site_favicon', 'site_loader'] as $key) {
            if (isset($_FILES[$key]) && $_FILES[$key]['error'] !== UPLOAD_ERR_NO_FILE) {
                $validation = SecuritySanitizer::validateUploadedMedia(
                    $_FILES[$key],
                    ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico'],
                    5 * 1024 * 1024
                );
                if (!$validation['ok']) {
                    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                        header('Content-Type: application/json');
                        echo json_encode(['status' => 'error', 'message' => $validation['error'] ?? 'Invalid image upload.']);
                        exit();
                    }
                    flash('error_msg', $validation['error'] ?? 'Invalid image upload.', 'alert alert-danger');
                    redirect('admin/settings');
                    exit();
                }

                $filename = $key . '_' . bin2hex(random_bytes(8)) . '.' . $validation['ext'];
                $targetFile = $uploadDir . $filename;

                if (move_uploaded_file($_FILES[$key]['tmp_name'], $targetFile)) {
                    $webPath = 'Writables/images/' . $filename;
                    $this->optionModel->updateOption($key, $webPath);
                    $this->mediaModel->logMedia(
                        (string)$_FILES[$key]['name'],
                        $webPath,
                        (string)$validation['mime'],
                        '',
                        $_SESSION['ICTM_Auth']['user_id']
                    );
                }
            } else {
                if (isset($_POST[$key])) {
                    $this->optionModel->updateOption($key, input($key));
                }
            }
        }

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Settings saved successfully!']);
            exit();
        }

        flash('success_msg', 'Settings updated successfully!', 'alert alert-success');
        redirect('admin/settings');
        exit();
    }

    // 3. Posts Management
    public function posts()
    {
        $posts = $this->postModel->getAllPosts('post');
        echo $this->view('admin/posts_list', ['title' => 'Manage Posts', 'posts' => $posts]);
    }

    public function postForm(?string $id = null)
    {
        $post = null;
        $meta = [];
        $postCategories = [];
        $postTags = [];
        $blocks = [];
        $editorMode = 'summernote';

        if ($id !== null) {
            $post = $this->postModel->getPostById((int)$id);
            if (!$post || $post->type !== 'post') {
                redirect('admin/posts');
                exit();
            }
            $meta = $post->meta;
            $postCategories = array_map(fn($c) => (int)$c['id'], $this->taxonomyModel->getPostTaxonomies((int)$id, 'category'));
            $postTags = array_map(fn($t) => $t['name'], $this->taxonomyModel->getPostTaxonomies((int)$id, 'tag'));

            $decodedBlocks = json_decode((string)($meta['page_blocks'] ?? '[]'), true);
            $blocks = is_array($decodedBlocks) ? $decodedBlocks : [];

            if (isset($meta['editor_mode']) && in_array($meta['editor_mode'], ['summernote', 'builder'], true)) {
                $editorMode = (string)$meta['editor_mode'];
            } elseif (!empty($blocks)) {
                $editorMode = 'builder';
            }
        }

        if (file_exists(APPPATH . 'Helpers/shortcode_helper.php')) {
            require_once APPPATH . 'Helpers/shortcode_helper.php';
        }
        $requestedMode = input('mode', '', 'get');
        if (in_array($requestedMode, ['summernote', 'builder'], true)) {
            $editorMode = $requestedMode;
        }

        $categories = $this->taxonomyModel->getAllTaxonomies('category');

        $data = [
            'title' => $post ? 'Edit Post' : 'Add New Post',
            'post' => $post,
            'meta' => $meta,
            'post_categories' => $postCategories,
            'post_tags' => implode(',', $postTags),
            'categories' => $categories,
            'blocks' => $blocks,
            'editor_mode' => $editorMode,
            'shortcodes' => function_exists('get_registered_shortcodes') ? get_registered_shortcodes() : [],
        ];

        echo $this->view('admin/post_form', $data);
    }

    public function savePost()
    {
        header('Content-Type: application/json; charset=UTF-8');
        if (!csrf_validate()) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Security token expired. Please refresh and try again.']);
            exit();
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : 0;

        $editorMode = ($_POST['editor_mode'] ?? 'summernote') === 'builder' ? 'builder' : 'summernote';
        $rawBlocks = (string)($_POST['page_blocks'] ?? '[]');
        $decodedBlocks = json_decode($rawBlocks, true);
        $sanitizedBlocks = is_array($decodedBlocks) ? SecuritySanitizer::sanitizeBlocks($decodedBlocks) : [];
        $blocksJson = json_encode($sanitizedBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';

        $status = input('status', 'draft');
        if (!in_array($status, ['draft', 'published', 'scheduled', 'expired'], true)) {
            $status = 'draft';
        }
        $publishDate = $this->normalizePublishDate(input('publish_date', ''));
        if ($status === 'scheduled') {
            if ($publishDate === null) {
                echo json_encode(['status' => 'error', 'message' => 'Please select a publish date and time for a scheduled post.']);
                exit();
            }
            if (strtotime($publishDate) <= time()) {
                $status = 'published';
            }
        }

        $postData = [
            'title' => input('title'),
            'slug' => input('slug'),
            'content' => SecuritySanitizer::sanitizeHtml((string)($_POST['content'] ?? '')),
            'excerpt' => input('excerpt'),
            'type' => 'post',
            'status' => $status,
            'publish_date' => $publishDate,
            'author_id' => $_SESSION['ICTM_Auth']['user_id']
        ];

        if ($id > 0) {
            $postData['id'] = $id;
        }

        $metaData = [
            'seo_title' => input('seo_title'),
            'seo_description' => input('seo_description'),
            'featured_image' => input('featured_image'),
            'editor_mode' => $editorMode,
            'page_blocks' => $blocksJson,
        ];

        $postId = $this->postModel->savePost($postData, $metaData);

        if ($postId) {
            // Save Categories
            $catIds = array_map('intval', $_POST['categories'] ?? []);
            $this->taxonomyModel->setPostTaxonomies((int)$postId, $catIds, 'category');

            // Save Tags
            $tagsInput = $_POST['tags'] ?? '';
            $tagNames = array_filter(array_map('trim', explode(',', $tagsInput)));
            $tagIds = [];
            foreach ($tagNames as $name) {
                $slug = strtolower($name);
                $slug = preg_replace('/[^a-z0-9-]/', '', str_replace(' ', '-', $slug));
                $tag = $this->taxonomyModel->getTaxonomyBySlug($slug, 'tag');
                if ($tag) {
                    $tagIds[] = (int)$tag->id;
                } else {
                    $newTagId = $this->taxonomyModel->saveTaxonomy([
                        'name' => $name,
                        'slug' => $slug,
                        'type' => 'tag'
                    ]);
                    if ($newTagId) {
                        $tagIds[] = (int)$newTagId;
                    }
                }
            }
            $this->taxonomyModel->setPostTaxonomies((int)$postId, $tagIds, 'tag');

            flash('success_msg', 'Post saved successfully!', 'alert alert-success');
            echo json_encode(['status' => 'success', 'id' => (int)$postId, 'message' => 'Post saved successfully']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save post']);
        }
        exit();
    }

    public function deletePost()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $this->postModel->deletePost($id)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete post']);
        }
        exit();
    }

    // 4. Pages Management
    public function pages()
    {
        $pages = $this->postModel->getAllPosts('page');
        echo $this->view('admin/pages_list', ['title' => 'Manage Pages', 'pages' => $pages]);
    }

    public function pageForm(?string $id = null)
    {
        $page = null;
        $meta = [];
        $blocks = [];
        $editorMode = 'summernote';

        if ($id !== null) {
            $page = $this->postModel->getPostById((int)$id);
            if (!$page || $page->type !== 'page') {
                redirect('admin/pages');
                exit();
            }
            $meta = $page->meta;
            $decodedBlocks = json_decode((string)($meta['page_blocks'] ?? '[]'), true);
            $blocks = is_array($decodedBlocks) ? $decodedBlocks : [];

            if (isset($meta['editor_mode']) && in_array($meta['editor_mode'], ['summernote', 'builder'], true)) {
                $editorMode = (string)$meta['editor_mode'];
            } elseif (!empty($blocks)) {
                $editorMode = 'builder';
            }
        }

        if (file_exists(APPPATH . 'Helpers/shortcode_helper.php')) {
            require_once APPPATH . 'Helpers/shortcode_helper.php';
        }
        $requestedMode = input('mode', '', 'get');
        if (in_array($requestedMode, ['summernote', 'builder'], true)) {
            $editorMode = $requestedMode;
        }
        $activeTheme = (string)$this->optionModel->getOption('frontend_theme', 'classic');

        $data = [
            'title' => $page ? 'Edit Page' : 'Add New Page',
            'page' => $page,
            'meta' => $meta,
            'blocks' => $blocks,
            'editor_mode' => $editorMode,
            'templates' => function_exists('get_page_templates') ? get_page_templates($activeTheme) : ['' => 'Default Theme Page'],
            'shortcodes' => function_exists('get_registered_shortcodes') ? get_registered_shortcodes() : [],
        ];

        echo $this->view('admin/page_form', $data);
    }

    public function savePage()
    {
        header('Content-Type: application/json; charset=UTF-8');
        if (!csrf_validate()) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Security token expired. Please refresh and try again.']);
            exit();
        }

        $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : 0;

        $editorMode = ($_POST['editor_mode'] ?? 'summernote') === 'builder' ? 'builder' : 'summernote';
        $rawBlocks = (string)($_POST['page_blocks'] ?? '[]');
        $decodedBlocks = json_decode($rawBlocks, true);
        $sanitizedBlocks = is_array($decodedBlocks) ? SecuritySanitizer::sanitizeBlocks($decodedBlocks) : [];
        $blocksJson = json_encode($sanitizedBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';

        $templateSlug = preg_replace('/[^a-z0-9_-]/i', '', (string)($_POST['template'] ?? '')) ?? '';

        $status = input('status', 'draft');
        if (!in_array($status, ['draft', 'published', 'scheduled'], true)) {
            $status = 'draft';
        }
        $publishDate = $this->normalizePublishDate(input('publish_date', ''));
        if ($status === 'scheduled') {
            if ($publishDate === null) {
                echo json_encode(['status' => 'error', 'message' => 'Please select a publish date and time for a scheduled page.']);
                exit();
            }
            if (strtotime($publishDate) <= time()) {
                $status = 'published';
            }
        }

        $pageData = [
            'title' => input('title'),
            'slug' => input('slug'),
            'content' => SecuritySanitizer::sanitizeHtml((string)($_POST['content'] ?? '')),
            'excerpt' => input('excerpt'),
            'type' => 'page',
            'status' => $status,
            'publish_date' => $publishDate,
            'template' => $templateSlug,
            'author_id' => $_SESSION['ICTM_Auth']['user_id'] ?? 1,
        ];

        if ($id > 0) {
            $pageData['id'] = $id;
        }

        $metaData = [
            'seo_title' => input('seo_title'),
            'seo_description' => input('seo_description'),
            'featured_image' => input('featured_image'),
            'page_layout' => input('page_layout', 'full_width'),
            'editor_mode' => $editorMode,
            'page_blocks' => $blocksJson,
        ];

        $pageId = $this->postModel->savePost($pageData, $metaData);

        if ($pageId) {
            flash('success_msg', 'Page saved successfully!', 'alert alert-success');
            echo json_encode(['status' => 'success', 'id' => (int)$pageId, 'message' => 'Page saved successfully']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save page']);
        }
        exit();
    }

    public function deletePage()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $this->postModel->deletePost($id)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete page']);
        }
        exit();
    }

    // 5. Taxonomy Management: Categories & Tags
    public function categories()
    {
        $categories = $this->taxonomyModel->getAllTaxonomies('category');
        echo $this->view('admin/categories', ['title' => 'Categories', 'categories' => $categories]);
    }

    public function saveCategory()
    {
        $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = input('name');
        $slug = input('slug');

        $data = [
            'name' => $name,
            'slug' => $slug,
            'type' => 'category'
        ];

        if ($id > 0) {
            $data['id'] = $id;
        }

        $res = $this->taxonomyModel->saveTaxonomy($data);
        if ($res) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'duplicate', 'message' => 'Duplicate slug found!']);
        }
        exit();
    }

    public function deleteCategory()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $this->taxonomyModel->deleteTaxonomy($id)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete category']);
        }
        exit();
    }

    public function tags()
    {
        $tags = $this->taxonomyModel->getAllTaxonomies('tag');
        echo $this->view('admin/tags', ['title' => 'Tags', 'tags' => $tags]);
    }

    public function saveTag()
    {
        $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = input('name');
        $slug = input('slug');

        $data = [
            'name' => $name,
            'slug' => $slug,
            'type' => 'tag'
        ];

        if ($id > 0) {
            $data['id'] = $id;
        }

        $res = $this->taxonomyModel->saveTaxonomy($data);
        if ($res) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'duplicate', 'message' => 'Duplicate slug found!']);
        }
        exit();
    }

    public function deleteTag()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $this->taxonomyModel->deleteTaxonomy($id)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete tag']);
        }
        exit();
    }

    // 6. Media Library
    public function media()
    {
        $media = $this->mediaModel->getAllMedia();

        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            $formattedMedia = [];
            foreach ($media as $item) {
                $formattedMedia[] = [
                    'id' => $item['id'],
                    'original_name' => $item['original_name'],
                    'path' => pathto($item['path']),
                    'mime_type' => $item['mime_type']
                ];
            }
            echo json_encode($formattedMedia);
            exit();
        }

        echo $this->view('admin/media', ['title' => 'Media Library', 'media' => $media]);
    }

    public function uploadMedia()
    {
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $validation = SecuritySanitizer::validateUploadedMedia(
                $_FILES['file'],
                ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4'],
                10 * 1024 * 1024
            );
            if (!$validation['ok']) {
                echo json_encode(['status' => 'error', 'message' => $validation['error'] ?? 'Unsupported or unsafe file.']);
                exit();
            }

            // YYYY/MM/DD directory structure under public_html/Writables/images/
            $subPath = 'Writables/images/' . date('Y/m/d') . '/';
            $uploadDir = ROOTPATH . 'public_html/' . $subPath;

            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }

            $originalName = (string)$_FILES['file']['name'];
            $ext = (string)$validation['ext'];
            $mimeType = (string)$validation['mime'];

            $cleanName = preg_replace('/[^a-zA-Z0-9]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
            $filename = $cleanName . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $targetFile = $uploadDir . $filename;

            if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
                $webPath = $subPath . $filename;

                // Get dimensions if it's an image
                $dimensions = '';
                if (str_starts_with($mimeType, 'image/')) {
                    $sizes = @getimagesize($targetFile);
                    if ($sizes) {
                        $dimensions = $sizes[0] . 'x' . $sizes[1];
                    }
                }

                $mediaId = $this->mediaModel->logMedia(
                    $originalName,
                    $webPath,
                    $mimeType,
                    $dimensions,
                    $_SESSION['ICTM_Auth']['user_id']
                );

                if ($mediaId) {
                    flash('success_msg', 'File uploaded successfully!', 'alert alert-success');
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'File uploaded successfully',
                        'url' => pathto($webPath)
                    ]);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Failed to save to database']);
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to move uploaded file']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'No file uploaded or file upload error']);
        }
        exit();
    }

    public function deleteMedia()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $this->mediaModel->deleteMedia($id)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete media record']);
        }
        exit();
    }

    // 7. Menus
    public function menus()
    {
        $menus = $this->menuModel->getMenus();
        $activeMenuId = (int)($_GET['menu'] ?? (isset($menus[0]['id']) ? $menus[0]['id'] : 0));

        $menuItems = [];
        $pages = [];
        $categories = [];

        if ($activeMenuId > 0) {
            $menuItems = $this->menuModel->getMenuItems($activeMenuId);
            $pages = $this->postModel->getAllPosts('page', 'published');
            $categories = $this->taxonomyModel->getAllTaxonomies('category');
        }

        $data = [
            'title' => 'Menu Manager',
            'menus' => $menus,
            'active_menu_id' => $activeMenuId,
            'menu_items' => $menuItems,
            'pages' => $pages,
            'categories' => $categories
        ];

        echo $this->view('admin/menus', $data);
    }

    public function saveMenu()
    {
        $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = input('name');
        $location = isset($_POST['location']) ? input('location') : null;

        $data = [
            'name' => $name,
            'location' => !empty($location) ? $location : null
        ];

        if ($id > 0) {
            $data['id'] = $id;
        }

        $res = $this->menuModel->saveMenu($data);
        if ($res) {
            flash('success_msg', 'Menu saved successfully!', 'alert alert-success');
        } else {
            flash('error_msg', 'Failed to save menu.', 'alert alert-danger');
        }

        redirect('admin/menus?menu=' . ($id > 0 ? $id : $res));
        exit();
    }

    public function deleteMenu()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $this->menuModel->deleteMenu($id)) {
            flash('success_msg', 'Menu deleted successfully!', 'alert alert-success');
        } else {
            flash('error_msg', 'Failed to delete menu.', 'alert alert-danger');
        }
        redirect('admin/menus');
        exit();
    }

    public function saveMenuItems()
    {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        $itemsJson = $_POST['menu_items_data'] ?? '[]';
        $items = json_decode($itemsJson, true);

        if ($menuId > 0 && $this->menuModel->saveMenuItems($menuId, $items)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save menu items']);
        }
        exit();
    }

    // 8. Widgets & Sidebars
    public function widgets()
    {
        $this->checkAdminOnly();
        $settingsJson = $this->optionModel->getOption('widget_settings', '{"sidebar_widgets":[],"sidebar_layout":"right"}');
        $settings = json_decode($settingsJson, true);

        $pages = $this->postModel->getAllPosts('page', 'published');

        echo $this->view('admin/widgets', [
            'title' => 'Widgets & Sidebars',
            'settings' => $settings,
            'pages' => $pages
        ]);
    }

    public function saveWidgets()
    {
        $this->checkAdminOnly();

        $layout = validate_data($_POST['sidebar_layout'] ?? 'right');
        $widgets = $_POST['widgets'] ?? [];
        $order = $_POST['widgets_order'] ?? [];

        $orderedActiveWidgets = [];
        foreach ($order as $key) {
            $key = validate_data($key);
            if (in_array($key, $widgets, true)) {
                $orderedActiveWidgets[] = $key;
            }
        }
        if (empty($orderedActiveWidgets)) {
            $orderedActiveWidgets = $widgets;
        }

        $recent_limit = (int)($_POST['recent_posts_limit'] ?? 5);
        $trending_limit = (int)($_POST['trending_posts_limit'] ?? 5);

        $settings = [
            'sidebar_layout' => $layout,
            'sidebar_widgets' => $orderedActiveWidgets,
            'recent_posts_limit' => $recent_limit,
            'trending_posts_limit' => $trending_limit
        ];

        $this->optionModel->updateOption('widget_settings', json_encode($settings));
        flash('success_msg', 'Widgets and sidebars updated successfully!', 'alert alert-success');
        redirect('admin/widgets');
        exit();
    }

    // 9. Themes Management
    public function themes()
    {
        $this->checkAdminOnly();
        $themes = $this->extensionModel->find_all('themes');

        // Scan core templates in /app/views/themes and vendor extensions in /app/vendors/themes
        $vendorsDir = is_dir(APPPATH . 'Vendors') ? APPPATH . 'Vendors/' : APPPATH . 'vendors/';
        $themesVendorDir = is_dir($vendorsDir . 'Themes') ? $vendorsDir . 'Themes/' : $vendorsDir . 'themes/';
        $themesCoreDir = APPPATH . 'Views/Themes/';
        $localThemes = [];
        $discoveredThemes = [];

        // 1. Scan core system templates in /app/views/themes
        if (is_dir($themesCoreDir)) {
            $dirs = array_diff(scandir($themesCoreDir), ['.', '..']);
            foreach ($dirs as $dir) {
                if (is_dir($themesCoreDir . $dir) && file_exists($themesCoreDir . $dir . '/manifest.json')) {
                    $discoveredThemes[$dir] = [
                        'path' => $themesCoreDir . $dir,
                        'is_system' => true
                    ];
                }
            }
        }

        $adminThemeDir = APPPATH . 'Views/admin';
        if (is_dir($adminThemeDir) && file_exists($adminThemeDir . '/manifest.json')) {
            $discoveredThemes['admin'] = [
                'path' => $adminThemeDir,
                'is_system' => true
            ];
        }

        // 2. Scan vendor extension themes in /app/vendors/themes
        if (is_dir($themesVendorDir)) {
            $dirs = array_diff(scandir($themesVendorDir), ['.', '..']);
            foreach ($dirs as $dir) {
                if (is_dir($themesVendorDir . $dir) && file_exists($themesVendorDir . $dir . '/manifest.json')) {
                    $discoveredThemes[$dir] = [
                        'path' => $themesVendorDir . $dir,
                        'is_system' => false
                    ];
                }
            }
        }

        foreach ($discoveredThemes as $themeKey => $info) {
            $manifest = json_decode(file_get_contents($info['path'] . '/manifest.json'), true);
            if ($manifest) {
                $scope = $manifest['scope'] ?? 'frontend';
                $localThemes[] = [
                    'name' => $manifest['name'],
                    'version' => $manifest['version'],
                    'author' => $manifest['author'] ?? 'Unknown',
                    'scope' => $scope,
                    'is_system' => $info['is_system'],
                    'is_active' => ($scope === 'frontend')
                        ? ($this->optionModel->getOption('frontend_theme') === $manifest['name'] ? 1 : 0)
                        : ($this->optionModel->getOption('backend_theme') === $manifest['name'] ? 1 : 0)
                ];
            }
        }

        echo $this->view('admin/themes', [
            'title' => 'Theme Manager',
            'themes' => $localThemes
        ]);
    }

    public function uploadTheme()
    {
        $this->checkAdminOnly();

        if (isset($_FILES['theme_zip']) && $_FILES['theme_zip']['error'] === UPLOAD_ERR_OK) {
            $zipPath = $_FILES['theme_zip']['tmp_name'];
            $res = $this->extensionModel->installExtension($zipPath, 'theme');

            if ($res['status'] === 'success') {
                flash('success_msg', $res['message'], 'alert alert-success');
            } else {
                flash('error_msg', $res['message'], 'alert alert-danger');
            }
        } else {
            flash('error_msg', 'File upload error.', 'alert alert-danger');
        }

        redirect('admin/themes');
        exit();
    }

    public function activateTheme(string $name, string $scope)
    {
        $this->checkAdminOnly();
        if (!csrf_validate($_GET['token'] ?? null)) {
            flash('error_msg', 'Security token expired. Please try again.', 'alert alert-danger');
            redirect('admin/themes');
            exit();
        }
        $name = validate_data($name);
        $scope = validate_data($scope);

        if ($this->extensionModel->activateTheme($name, $scope)) {
            flash('success_msg', 'Theme activated successfully!', 'alert alert-success');
        } else {
            flash('error_msg', 'Failed to activate theme.', 'alert alert-danger');
        }

        redirect('admin/themes');
        exit();
    }

    public function deleteTheme()
    {
        $this->checkAdminOnly();
        if (!csrf_validate()) {
            flash('error_msg', 'Security token expired. Please try again.', 'alert alert-danger');
            redirect('admin/themes');
            exit();
        }
        $name = input('name');

        // Core system templates are strictly restricted to /app/views/themes and protected from deletion
        if ($name === 'classic' || $name === 'admin' || file_exists(APPPATH . 'Views/Themes/' . $name . '/manifest.json')) {
            flash('error_msg', 'The ' . $name . ' theme is a core system template and cannot be deleted.', 'alert alert-warning');
            redirect('admin/themes');
            exit();
        }

        if (!empty($name) && $this->extensionModel->deleteExtension($name, 'theme')) {
            flash('success_msg', 'Theme deleted successfully!', 'alert alert-success');
        } else {
            flash('error_msg', 'Failed to delete theme.', 'alert alert-danger');
        }

        redirect('admin/themes');
        exit();
    }

    // 10. Modules Management
    public function modules()
    {
        $this->checkAdminOnly();

        $vendorsDir = is_dir(APPPATH . 'Vendors') ? APPPATH . 'Vendors/' : APPPATH . 'vendors/';
        $modulesVendorDir = is_dir($vendorsDir . 'Modules') ? $vendorsDir . 'Modules/' : $vendorsDir . 'modules/';
        $modulesLegacyDir = APPPATH . 'Modules/';
        $localModules = [];
        $scannedModules = [];

        // 1. Scan /app/vendors/modules for custom modules
        if (is_dir($modulesVendorDir)) {
            $dirs = array_diff(scandir($modulesVendorDir), ['.', '..']);
            foreach ($dirs as $dir) {
                if (is_dir($modulesVendorDir . $dir) && file_exists($modulesVendorDir . $dir . '/manifest.json')) {
                    $scannedModules[$dir] = [
                        'path' => $modulesVendorDir . $dir,
                        'source' => 'vendor'
                    ];
                }
            }
        }

        // 2. Scan legacy modules path if present
        if (is_dir($modulesLegacyDir)) {
            $dirs = array_diff(scandir($modulesLegacyDir), ['.', '..']);
            foreach ($dirs as $dir) {
                if (is_dir($modulesLegacyDir . $dir) && !isset($scannedModules[$dir]) && file_exists($modulesLegacyDir . $dir . '/manifest.json')) {
                    $scannedModules[$dir] = [
                        'path' => $modulesLegacyDir . $dir,
                        'source' => 'legacy'
                    ];
                }
            }
        }

        foreach ($scannedModules as $modKey => $info) {
            $manifest = json_decode(file_get_contents($info['path'] . '/manifest.json'), true);
            if ($manifest) {
                $dbReg = $this->extensionModel->find_single('modules', null, '', [['name', '=', $manifest['name']]]);
                $isActive = $dbReg ? (int)$dbReg->is_active : 0;

                $localModules[] = [
                    'name' => $manifest['name'],
                    'version' => $manifest['version'],
                    'author' => $manifest['author'] ?? 'Unknown',
                    'description' => $manifest['description'] ?? '',
                    'is_active' => $isActive,
                    'source' => $info['source']
                ];
            }
        }

        echo $this->view('admin/modules', [
            'title' => 'Module Manager',
            'modules' => $localModules
        ]);
    }

    public function uploadModule()
    {
        $this->checkAdminOnly();

        if (isset($_FILES['module_zip']) && $_FILES['module_zip']['error'] === UPLOAD_ERR_OK) {
            $zipPath = $_FILES['module_zip']['tmp_name'];
            $res = $this->extensionModel->installExtension($zipPath, 'module');

            if ($res['status'] === 'success') {
                flash('success_msg', $res['message'], 'alert alert-success');
            } else {
                flash('error_msg', $res['message'], 'alert alert-danger');
            }
        } else {
            flash('error_msg', 'File upload error.', 'alert alert-danger');
        }

        redirect('admin/modules');
        exit();
    }

    public function toggleModule(string $name)
    {
        $this->checkAdminOnly();
        if (!csrf_validate($_GET['token'] ?? null)) {
            flash('error_msg', 'Security token expired. Please try again.', 'alert alert-danger');
            redirect('admin/modules');
            exit();
        }
        $name = validate_data($name);

        if ($this->extensionModel->toggleModule($name)) {
            flash('success_msg', 'Module toggled successfully!', 'alert alert-success');
        } else {
            flash('error_msg', 'Failed to toggle module.', 'alert alert-danger');
        }

        redirect('admin/modules');
        exit();
    }

    public function deleteModule()
    {
        $this->checkAdminOnly();
        if (!csrf_validate()) {
            flash('error_msg', 'Security token expired. Please try again.', 'alert alert-danger');
            redirect('admin/modules');
            exit();
        }
        $name = input('name');

        if (!empty($name) && $this->extensionModel->deleteExtension($name, 'module')) {
            flash('success_msg', 'Module deleted successfully!', 'alert alert-success');
        } else {
            flash('error_msg', 'Failed to delete module.', 'alert alert-danger');
        }

        redirect('admin/modules');
        exit();
    }

    // 11. Users Management
    public function users()
    {
        $this->checkAdminOnly();
        $users = $this->userModel->getAllUsers();
        echo $this->view('admin/users', ['title' => 'User Management', 'users' => $users]);
    }

    public function saveUser()
    {
        $this->checkAdminOnly();

        $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : 0;
        $username = validate_data($_POST['username'] ?? '');
        $email = validate_data($_POST['email'] ?? '');
        $role = validate_data($_POST['role'] ?? 'subscriber');
        $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
        $password = $_POST['password'] ?? '';

        $data = [
            'username' => $username,
            'email' => $email,
            'role' => $role,
            'status' => $status
        ];

        if (!empty($password)) {
            $data['password'] = $password;
        }

        if ($id > 0) {
            // Prevent self-deactivation or self-role change for current logged-in admin
            if ($id === $_SESSION['ICTM_Auth']['user_id']) {
                $data['role'] = 'admin';
                $data['status'] = 1;
            }
            $this->userModel->updateUser($id, $data);
            flash('success_msg', 'User updated successfully!', 'alert alert-success');
        } else {
            if (empty($password)) {
                flash('error_msg', 'Password is required for new users.', 'alert alert-danger');
                redirect('admin/users');
                exit();
            }
            $this->userModel->createUser($data);
            flash('success_msg', 'User created successfully!', 'alert alert-success');
        }

        redirect('admin/users');
        exit();
    }

    public function deleteUser()
    {
        $this->checkAdminOnly();
        $id = (int)($_POST['id'] ?? 0);

        if ($id === $_SESSION['ICTM_Auth']['user_id']) {
            echo json_encode(['status' => 'error', 'message' => 'You cannot delete yourself!']);
            exit();
        }

        if ($id > 0 && $this->userModel->deleteUser($id)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete user']);
        }
        exit();
    }

    // 12. CPT Configurations (Metadata fields builder)
    public function cpts()
    {
        $this->checkAdminOnly();
        $cptsJson = $this->optionModel->getOption('custom_post_types', '[]');
        $cpts = json_decode($cptsJson, true);

        echo $this->view('admin/cpts', [
            'title' => 'Custom Post Types',
            'cpts' => $cpts
        ]);
    }

    public function saveCpt()
    {
        $this->checkAdminOnly();

        $name = input('name');
        $label = input('label');
        $description = input('description');
        $fieldsJson = $_POST['fields_data'] ?? '[]';
        $fields = json_decode($fieldsJson, true);

        $cptsJson = $this->optionModel->getOption('custom_post_types', '[]');
        $cpts = json_decode($cptsJson, true);

        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9-]/', '', str_replace(' ', '-', $slug));

        $cpts[$slug] = [
            'name' => $slug,
            'label' => $label,
            'description' => $description,
            'fields' => $fields
        ];

        $this->optionModel->updateOption('custom_post_types', json_encode($cpts));
        flash('success_msg', 'Custom Post Type saved successfully!', 'alert alert-success');
        redirect('admin/cpts');
        exit();
    }

    public function deleteCpt()
    {
        $this->checkAdminOnly();
        $slug = validate_data($_POST['slug'] ?? '');

        if (!empty($slug)) {
            $cptsJson = $this->optionModel->getOption('custom_post_types', '[]');
            $cpts = json_decode($cptsJson, true);
            if (isset($cpts[$slug])) {
                unset($cpts[$slug]);
                $this->optionModel->updateOption('custom_post_types', json_encode($cpts));
                // Delete all entries of this type
                $this->postModel->deletePostsByType($slug);
                echo json_encode(['status' => 'success']);
                exit();
            }
        }
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete CPT']);
        exit();
    }

    // Dynamic CPT Entry Controllers
    public function cptEntries(string $type)
    {
        $type = validate_data($type);
        $cptsJson = $this->optionModel->getOption('custom_post_types', '[]');
        $cpts = json_decode($cptsJson, true);

        if (!isset($cpts[$type])) {
            redirect('admin/dashboard');
            exit();
        }

        $entries = $this->postModel->getAllPosts($type);

        echo $this->view('admin/cpt_entries', [
            'title' => $cpts[$type]['label'],
            'cpt' => $cpts[$type],
            'entries' => $entries
        ]);
    }

    public function cptEntryForm(string $type, ?string $id = null)
    {
        $type = validate_data($type);
        $cptsJson = $this->optionModel->getOption('custom_post_types', '[]');
        $cpts = json_decode($cptsJson, true);

        if (!isset($cpts[$type])) {
            redirect('admin/dashboard');
            exit();
        }

        $entry = null;
        $meta = [];
        if ($id !== null) {
            $entry = $this->postModel->getPostById((int)$id);
            if (!$entry || $entry->type !== $type) {
                redirect('admin/cpt/entries/' . $type);
                exit();
            }
            $meta = $entry->meta;
        }

        echo $this->view('admin/cpt_entry_form', [
            'title' => $entry ? 'Edit ' . $cpts[$type]['label'] : 'Add ' . $cpts[$type]['label'],
            'cpt' => $cpts[$type],
            'entry' => $entry,
            'meta' => $meta
        ]);
    }

    public function saveCptEntry()
    {
        $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : 0;
        $type = validate_data($_POST['type'] ?? '');

        $cptsJson = $this->optionModel->getOption('custom_post_types', '[]');
        $cpts = json_decode($cptsJson, true);

        if (!isset($cpts[$type])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Custom Post Type']);
            exit();
        }

        $entryData = [
            'title' => input('title'),
            'slug' => input('slug'),
            'content' => SecuritySanitizer::sanitizeHtml((string)($_POST['content'] ?? '')),
            'type' => $type,
            'status' => input('status', 'draft'),
            'author_id' => $_SESSION['ICTM_Auth']['user_id']
        ];

        if ($id > 0) {
            $entryData['id'] = $id;
        }

        // Gather CPT fields meta
        $metaData = [];
        foreach ($cpts[$type]['fields'] as $field) {
            $fKey = $field['name'];
            $metaData[$fKey] = $_POST[$fKey] ?? '';
        }

        $entryId = $this->postModel->savePost($entryData, $metaData);

        if ($entryId) {
            flash('success_msg', $cpts[$type]['label'] . ' entry saved successfully!', 'alert alert-success');
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save CPT entry']);
        }
        exit();
    }

    public function deleteCptEntry()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $this->postModel->deletePost($id)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete CPT entry']);
        }
        exit();
    }

    // 13. System Notifications
    public function notifications()
    {
        $this->checkAdminOnly();

        $data = [
            'title' => 'Email SMTP Configurations',
            'smtp_host' => $this->optionModel->getOption('smtp_host'),
            'smtp_user' => $this->optionModel->getOption('smtp_user'),
            'smtp_pass' => $this->optionModel->getOption('smtp_pass'),
            'smtp_port' => $this->optionModel->getOption('smtp_port', '587'),
            'smtp_encryption' => $this->optionModel->getOption('smtp_encryption', 'tls'),
            'notify_triggers' => json_decode($this->optionModel->getOption('notify_triggers', '[]'), true)
        ];

        echo $this->view('admin/notifications', $data);
    }

    public function saveNotifications()
    {
        $this->checkAdminOnly();

        $this->optionModel->updateOption('smtp_host', validate_data($_POST['smtp_host'] ?? ''));
        $this->optionModel->updateOption('smtp_user', validate_data($_POST['smtp_user'] ?? ''));
        $this->optionModel->updateOption('smtp_pass', $_POST['smtp_pass'] ?? '');
        $this->optionModel->updateOption('smtp_port', validate_data($_POST['smtp_port'] ?? '587'));
        $this->optionModel->updateOption('smtp_encryption', validate_data($_POST['smtp_encryption'] ?? 'tls'));

        $triggers = $_POST['notify_triggers'] ?? [];
        $this->optionModel->updateOption('notify_triggers', json_encode($triggers));

        flash('success_msg', 'Email configurations updated successfully!', 'alert alert-success');
        redirect('admin/notifications');
        exit();
    }

    // 14. Import / Export
    public function importExport()
    {
        $this->checkAdminOnly();
        echo $this->view('admin/import_export', ['title' => 'Import & Export']);
    }

    public function exportDatabase()
    {
        $this->checkAdminOnly();

        $tables = ['site_options', 'users', 'posts', 'post_meta', 'taxonomies', 'post_taxonomies', 'comments', 'media_library', 'menus', 'menu_items', 'modules', 'themes'];
        $sqlDump = "-- CMsys Database Export\n-- Generated on: " . now() . "\n\nSET FOREIGN_KEY_CHECKS=0;\n";

        $db = db();

        // Use PHP Reflection to access the private connection property of the QueryBuilder/SqliteBuilder class
        $reflection = new \ReflectionClass($db);
        $connProp = $reflection->getProperty('conn');
        $connProp->setAccessible(true);
        $conn = $connProp->getValue($db);

        foreach ($tables as $rawTable) {
            $table = db_prefix($rawTable);
            $sqlDump .= "DROP TABLE IF EXISTS `$table`;\n";

            // Get structure
            if (defined('DATABASE_TYPE') && DATABASE_TYPE === 'sqlite') {
                $showCreate = $db->query("SELECT sql FROM sqlite_master WHERE type='table' AND name=?", [$table]);
                if (is_array($showCreate) && !empty($showCreate[0]['sql'])) {
                    $sqlDump .= $showCreate[0]['sql'] . ";\n\n";
                }
            } else {
                $showCreate = $db->query("SHOW CREATE TABLE `$table`");
                if (is_array($showCreate) && !empty($showCreate)) {
                    $sqlDump .= $showCreate[0]['Create Table'] . ";\n\n";
                }
            }

            // Get data
            $db->table($table)->select('*');
            $data = $db->get();
            foreach ($data as $row) {
                $cols = implode("`, `", array_keys($row));
                $vals = array_map(function ($v) use ($conn) {
                    if ($v === null) {
                        return 'NULL';
                    }
                    if (is_int($v) || is_float($v)) {
                        return $v;
                    }
                    if ($conn instanceof \PDO) {
                        return $conn->quote((string)$v);
                    }
                    return "'" . $conn->real_escape_string((string)$v) . "'";
                }, array_values($row));
                $valsStr = implode(", ", $vals);
                $sqlDump .= "INSERT INTO `$table` (`$cols`) VALUES ($valsStr);\n";
            }
            $sqlDump .= "\n";
        }
        $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="cmsys_backup_' . time() . '.sql"');
        echo $sqlDump;
        exit();
    }

    public function importDatabase()
    {
        $this->checkAdminOnly();

        if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string)($_FILES['import_file']['name'] ?? ''), PATHINFO_EXTENSION));
            if ($ext !== 'sql') {
                flash('error_msg', 'Only .sql backup files are allowed.', 'alert alert-danger');
                redirect('admin/import-export');
                exit();
            }

            $sql = (string)file_get_contents($_FILES['import_file']['tmp_name']);
            $sqlViolation = SecuritySanitizer::validateSqlImport($sql);
            if ($sqlViolation !== null) {
                flash('error_msg', 'Blocked unsafe SQL import: ' . $sqlViolation, 'alert alert-danger');
                redirect('admin/import-export');
                exit();
            }

            // Strip SQL comments and empty lines
            $lines = explode("\n", $sql);
            $cleanLines = [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '#') === 0) {
                    continue;
                }
                $cleanLines[] = $line;
            }
            $sql = implode("\n", $cleanLines);

            // Parse and split queries safely by semicolon, honoring quoted strings and escapes
            $queries = [];
            $query = '';
            $inString = false;
            $stringChar = '';
            $escaped = false;
            $length = strlen($sql);

            for ($i = 0; $i < $length; $i++) {
                $char = $sql[$i];

                if ($escaped) {
                    $query .= $char;
                    $escaped = false;
                    continue;
                }

                if ($char === '\\') {
                    $query .= $char;
                    $escaped = true;
                    continue;
                }

                if ($inString) {
                    $query .= $char;
                    if ($char === $stringChar) {
                        $inString = false;
                    }
                } else {
                    if ($char === "'" || $char === '"') {
                        $inString = true;
                        $stringChar = $char;
                        $query .= $char;
                    } elseif ($char === ';') {
                        $queries[] = $query;
                        $query = '';
                    } else {
                        $query .= $char;
                    }
                }
            }
            if (trim($query) !== '') {
                $queries[] = $query;
            }

            $db = db();
            $db->query("SET FOREIGN_KEY_CHECKS=0");
            $success = 0;
            $failed = 0;

            foreach ($queries as $q) {
                $q = trim($q);
                if (!empty($q)) {
                    if ($db->query($q)) {
                        $success++;
                    } else {
                        $failed++;
                    }
                }
            }
            $db->query("SET FOREIGN_KEY_CHECKS=1");

            flash('success_msg', "Import completed! Successfully executed queries: $success. Errors: $failed", 'alert alert-success');
        } else {
            flash('error_msg', 'Please upload a valid SQL file.', 'alert alert-danger');
        }

        redirect('admin/import-export');
        exit();
    }

    private function normalizePublishDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $normalized = str_replace('T', ' ', $raw);
        $ts = strtotime($normalized);
        if ($ts === false) {
            return null;
        }
        return date('Y-m-d H:i:s', $ts);
    }

    // 15. Ajax updateStatusApi for quick toggles
    public function updateStatusApi()
    {
        $id = (int)($_POST['id'] ?? 0);
        $action = validate_data($_POST['action'] ?? '');
        $status = validate_data($_POST['status'] ?? '');

        if ($id <= 0 || empty($action)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
            exit();
        }

        $success = false;
        if ($action === 'post_status') {
            if (!in_array($status, ['draft', 'published', 'scheduled', 'expired'], true)) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid status value']);
                exit();
            }
            $success = $this->postModel->update(db_prefix('posts'), ['status' => $status], $id);
        } elseif ($action === 'comment_status') {
            $success = $this->commentModel->updateCommentStatus($id, $status);
        } elseif ($action === 'user_status') {
            // Protect current logged-in user
            if ($id === $_SESSION['ICTM_Auth']['user_id']) {
                echo json_encode(['status' => 'error', 'message' => 'You cannot change your own status']);
                exit();
            }
            $success = $this->userModel->updateUser($id, ['status' => (int)$status]);
        }

        if ($success) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Update failed']);
        }
        exit();
    }

    // 16. Redirect legacy block-builder URL to unified Modular Layout Builder
    public function pageEditor(string $id)
    {
        redirect('admin/page/edit/' . (int)$id . '?mode=builder');
        exit();
    }

    public function savePageEditor()
    {
        $id = (int)($_POST['page_id'] ?? 0);
        $rawBlocks = (string)($_POST['blocks_data'] ?? '[]');
        $decodedBlocks = json_decode($rawBlocks, true);
        $sanitizedBlocks = is_array($decodedBlocks) ? SecuritySanitizer::sanitizeBlocks($decodedBlocks) : [];
        $blocksJson = json_encode($sanitizedBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';

        if ($id > 0) {
            $this->postModel->savePostMeta($id, ['page_blocks' => $blocksJson]);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid page ID']);
        }
        exit();
    }
    public function customizeTheme(string $name)
    {
        $this->checkAdminOnly();
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $name) ?? '';

        $configKey = "theme_{$name}_config";
        $configJson = $this->optionModel->getOption($configKey, '{}');
        $config = json_decode($configJson, true);

        $data = [
            'title' => 'Customize Theme: ' . ucfirst($name),
            'theme_name' => $name,
            'config' => is_array($config) ? $config : []
        ];

        $data = apply_filters('admin_theme_customize_data', $data, $name);
        $viewFile = apply_filters('admin_theme_customize_view', 'admin/theme_customize', $name);

        echo $this->view($viewFile, $data);
    }

    public function saveThemeCustomization(string $name)
    {
        $this->checkAdminOnly();
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $name) ?? '';

        if (!csrf_validate()) {
            flash('error_msg', 'Security token expired. Please try again.', 'alert alert-danger');
            redirect('admin/theme/customize/' . $name);
            exit();
        }

        $sanitizeHex = static function (string $key, string $fallback): string {
            $val = trim(input($key, $fallback));
            return preg_match('/^#[0-9a-fA-F]{3,8}$/', $val) ? $val : $fallback;
        };

        $allowedHeadingFonts = ['Saira', 'Inter', 'Poppins', 'Montserrat', 'Plus Jakarta Sans', 'Outfit', 'Oswald', 'Roboto', 'Merriweather', 'Playfair Display'];
        $allowedBodyFonts = ['Lato', 'Inter', 'Open Sans', 'Roboto', 'Plus Jakarta Sans', 'Nunito', 'Source Sans 3', 'Work Sans'];
        $allowedShadows = ['none', 'soft', 'medium', 'elevated'];
        $allowedBgSizes = ['cover', 'contain', 'auto'];
        $allowedBgRepeats = ['no-repeat', 'repeat', 'repeat-x', 'repeat-y'];
        $allowedMapStyles = ['standard', 'grayscale', 'dark', 'muted'];

        $headingFont = input('heading_font', 'Saira');
        if (!in_array($headingFont, $allowedHeadingFonts, true)) {
            $headingFont = 'Saira';
        }
        $bodyFont = input('body_font', 'Lato');
        if (!in_array($bodyFont, $allowedBodyFonts, true)) {
            $bodyFont = 'Lato';
        }
        $cardShadow = input('card_shadow', 'soft');
        if (!in_array($cardShadow, $allowedShadows, true)) {
            $cardShadow = 'soft';
        }
        $bodyBgSize = input('body_bg_size', 'cover');
        if (!in_array($bodyBgSize, $allowedBgSizes, true)) {
            $bodyBgSize = 'cover';
        }
        $bodyBgRepeat = input('body_bg_repeat', 'no-repeat');
        if (!in_array($bodyBgRepeat, $allowedBgRepeats, true)) {
            $bodyBgRepeat = 'no-repeat';
        }
        $mapStyle = input('map_style', 'standard');
        if (!in_array($mapStyle, $allowedMapStyles, true)) {
            $mapStyle = 'standard';
        }

        $cardRadius = max(0, min(32, input_int('card_radius', 16) ?? 16));
        $baseFontSize = max(13, min(20, input_int('base_font_size', 16) ?? 16));
        $lineHeightRaw = input_float('line_height', 1.65) ?? 1.65;
        $lineHeight = number_format(max(1.2, min(2.2, $lineHeightRaw)), 2, '.', '');
        $mapZoom = max(1, min(20, input_int('map_zoom', 16) ?? 16));
        $mapHeight = max(200, min(700, input_int('map_height', 420) ?? 420));

        $mapEmbedUrl = trim(input('map_embed_url', ''));
        if ($mapEmbedUrl !== '' && !preg_match('#^https://(www\.google\.com/maps|maps\.google\.com/)#i', $mapEmbedUrl)) {
            $mapEmbedUrl = '';
        }

        $postData = function_exists('request_data') ? request_data('post') : [];

        $config = [
            // Brand & General
            'primary_color'    => $sanitizeHex('primary_color', '#1842b6'),
            'secondary_color'  => $sanitizeHex('secondary_color', '#031445'),
            'sticky_header'    => isset($postData['sticky_header']) ? '1' : '0',

            // Navigation Color Scheme
            'topbar_bg'        => $sanitizeHex('topbar_bg', '#031445'),
            'nav_bg_start'     => $sanitizeHex('nav_bg_start', '#031445'),
            'nav_bg_end'       => $sanitizeHex('nav_bg_end', '#1842b6'),
            'nav_text_color'   => $sanitizeHex('nav_text_color', '#ffffff'),
            'nav_hover_color'  => $sanitizeHex('nav_hover_color', '#26d48c'),
            'nav_cta_bg'       => $sanitizeHex('nav_cta_bg', '#26d48c'),
            'nav_cta_text'     => $sanitizeHex('nav_cta_text', '#031445'),

            // Card Styling
            'card_bg'          => $sanitizeHex('card_bg', '#ffffff'),
            'card_border_color' => $sanitizeHex('card_border_color', '#e4eaf3'),
            'card_radius'      => (string)$cardRadius,
            'card_shadow'      => $cardShadow,
            'card_hover_lift'  => isset($postData['card_hover_lift']) ? '1' : '0',

            // Background Properties
            'body_bg'          => $sanitizeHex('body_bg', '#ffffff'),
            'surface_bg'       => $sanitizeHex('surface_bg', '#f5f8fd'),
            'footer_bg'        => $sanitizeHex('footer_bg', '#020c2b'),
            'body_bg_image'    => trim(input('body_bg_image', '')),
            'body_bg_size'     => $bodyBgSize,
            'body_bg_repeat'   => $bodyBgRepeat,

            // Typography Settings
            'heading_font'     => $headingFont,
            'body_font'        => $bodyFont,
            'base_font_size'   => (string)$baseFontSize,
            'line_height'      => $lineHeight,
            'body_text_color'  => $sanitizeHex('body_text_color', '#0f172a'),
            'muted_text_color' => $sanitizeHex('muted_text_color', '#5b657a'),

            // Google Map Settings
            'map_enabled'      => isset($postData['map_enabled']) ? '1' : '0',
            'map_query'        => trim(input('map_query', '')),
            'map_embed_url'    => $mapEmbedUrl,
            'map_zoom'         => (string)$mapZoom,
            'map_height'       => (string)$mapHeight,
            'map_style'        => $mapStyle,

            // Advanced Custom Code (sanitized CSS only; arbitrary tracking/scripts disabled)
            'custom_css'       => SecuritySanitizer::sanitizeCss((string)($postData['custom_css'] ?? '')),
            'custom_css_code'  => SecuritySanitizer::sanitizeCss((string)($postData['custom_css_code'] ?? '')),
            'header_scripts'   => '',
            'footer_scripts'   => '',
        ];

        $config = apply_filters('admin_theme_customize_save_config', $config, $name);

        $configKey = "theme_{$name}_config";
        $this->optionModel->updateOption($configKey, json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');

        do_action('admin_theme_customize_saved', $name, $config);

        flash('success_msg', 'Theme customization saved successfully!', 'alert alert-success');
        redirect('admin/theme/customize/' . $name);
        exit();
    }
}
