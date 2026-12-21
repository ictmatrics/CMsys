{{ $this->view('Themes/classic/header', $data) }}

<div class="container my-5">
    <div class="row">
        <?php 
        $layoutSetting = $widget_settings['sidebar_layout'] ?? 'right';
        
        // Override with page meta layout settings if defined
        $layout = isset($page->meta['page_layout']) ? $page->meta['page_layout'] : 'full_width';
        if ($layout === 'full_width') {
            $mainCols = 'col-lg-12';
        } else {
            $mainCols = 'col-lg-8';
        }
        $img = isset($page->meta['featured_image']) && !empty($page->meta['featured_image']) ? pathto($page->meta['featured_image']) : '';
        ?>

        <!-- Left Sidebar layout check -->
        <?php if ($layout === 'sidebar_left' && $layoutSetting !== 'none') { ?>
            <div class="col-lg-4 mb-4">
                {{ $this->view('Themes/classic/sidebar', $data) }}
            </div>
        <?php } ?>

        <!-- Page Content Column -->
        <div class="{{ $mainCols }}">
            <article class="bg-white p-4 p-md-5 rounded-4 shadow-sm border border-light">
                <header class="mb-4">
                    <h1 class="display-5 font-weight-bold text-dark">{{ htmlspecialchars($page->title, ENT_QUOTES, 'UTF-8') }}</h1>
                </header>

                <?php if (!empty($img)) { ?>
                    <div class="mb-4 text-center">
                        <img src="{{ $img }}" class="img-fluid rounded-3" style="max-height: 350px; width: 100%; object-fit: cover;">
                    </div>
                <?php } ?>

                <div class="entry-content mb-4">
                    <?php
                    $pageEditorMode = $page->meta['editor_mode'] ?? null;
                    $useBuilder = ($pageEditorMode === 'builder') || ($pageEditorMode === null && !empty($blocks));
                    ?>
                    <?php if ($useBuilder && !empty($blocks) && is_array($blocks)) { ?>
                        <?php
                        $blockRenderer = new \App\Libraries\LayoutBlockRenderer();
                        echo $blockRenderer->renderBlocks($blocks);
                        ?>
                    <?php } else { ?>
                        <!-- Standard Summernote rich-text content -->
                        <div class="normal-page-content" style="line-height: 1.8; font-size: 1.1rem;">
                            <?php echo \App\Libraries\SecuritySanitizer::sanitizeHtml((string)$page->content); ?>
                        </div>
                    <?php } ?>
                </div>
            </article>
        </div>

        <!-- Right Sidebar layout check -->
        <?php if ($layout === 'sidebar_right' && $layoutSetting !== 'none') { ?>
            <div class="col-lg-4 mb-4">
                {{ $this->view('Themes/classic/sidebar', $data) }}
            </div>
        <?php } ?>
    </div>
</div>

{{ $this->view('Themes/classic/footer', $data) }}
