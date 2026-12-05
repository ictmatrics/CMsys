<?php
$editorMode = ($editor_mode ?? 'summernote') === 'builder' ? 'builder' : 'summernote';
$initialBlocksJson = json_encode($blocks ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';

if (function_exists('add_action')) {
    add_action('admin_head', static function (): void {
        echo '<link href="' . pathto('css/layout-builder.css') . '?v=' . time() . '" rel="stylesheet">';
    });
    add_action('admin_footer', static function (): void {
        echo '<script src="' . pathto('js/layout-builder.js') . '?v=' . time() . '"></script>';
    });
}
?>
{{ $this->view('admin/layout/header', ['title' => $title]) }}

<form id="pageForm" class="wow animate__animated animate__fadeInUp">
    <input type="hidden" name="id" value="{{ $page ? $page->id : '' }}">
    <input type="hidden" name="editor_mode" id="editor_mode" value="{{ $editorMode }}">
    <input type="hidden" name="page_blocks" id="page_blocks_json" value="">

    <div class="row">
        <!-- Main Form Column -->
        <div class="col-md-9 mb-4">
            <!-- Page Title, Slug & Mode Switcher Card -->
            <div class="card card-custom mb-4">
                <div class="card-body card-custom-body">
                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Page Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg" placeholder="Enter a compelling page title..." value="{{ $page ? htmlspecialchars($page->title, ENT_QUOTES, 'UTF-8') : '' }}" required>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="mlb-slug-group">
                            <span class="mlb-slug-prefix">/</span>
                            <input type="text" name="slug" id="slug" class="form-control mlb-slug-input" placeholder="auto-generated-url-slug" value="{{ $page ? htmlspecialchars($page->slug, ENT_QUOTES, 'UTF-8') : '' }}">
                        </div>

                        <div class="mlb-mode-switcher" role="group" aria-label="Editor Mode">
                            <button type="button" class="mlb-mode-btn {{ $editorMode === 'summernote' ? 'active' : '' }}" data-mode="summernote">
                                <i class="fa-regular fa-file-lines"></i> Summernote
                            </button>
                            <button type="button" class="mlb-mode-btn {{ $editorMode === 'builder' ? 'active' : '' }}" data-mode="builder">
                                <i class="fa-solid fa-table-cells-large"></i> Layout Builder
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Editor Card (Summernote OR Modular Layout Builder) -->
            <div class="card card-custom mb-4">
                <div class="card-body card-custom-body">
                    <!-- Mode 1: Existing Summernote Editor -->
                    <div id="mlbSummernotePane" style="{{ $editorMode === 'summernote' ? '' : 'display:none;' }}">
                        <label for="content" class="form-label fw-semibold">Page Content</label>
                        <!-- class="editor" triggers Summernote init in layout/footer.php -->
                        <textarea name="content" id="content" class="editor">{{ $page ? $page->content : '' }}</textarea>
                    </div>

                    <!-- Mode 2: Modular Layout Builder (25 Elements + WOW Animate) -->
                    <div id="mlbBuilderPane" style="{{ $editorMode === 'builder' ? '' : 'display:none;' }}">
                        <div class="mlb-palette-wrapper">
                            <div class="mlb-palette-header">
                                <span class="mlb-palette-title">
                                    <i class="fa-solid fa-table-cells-large text-primary"></i>
                                    Modular Layout Builder (25 Elements + WOW Animate)
                                </span>
                                <span class="mlb-palette-subtitle">
                                    Drag blocks to reorder &bull; Per-block WOW scroll animations
                                </span>
                            </div>
                            <div id="mlbPaletteContainer"></div>
                        </div>

                        <div class="mlb-canvas-area" id="mlbCanvasArea">
                            <div class="mlb-empty-state" id="mlbEmptyState">
                                <div class="mlb-empty-state-icon">
                                    <i class="fa-solid fa-table-columns"></i>
                                </div>
                                <h6>Your Modular Layout Canvas is Empty</h6>
                                <p>Click any element from the palette above to start building your page layout.</p>
                            </div>
                            <div id="mlbCanvasList"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Excerpt & SEO Metadata Card -->
            <div class="card card-custom">
                <div class="card-header card-custom-header">
                    <h6 class="mb-0"><i class="fa-solid fa-magnifying-glass me-2 text-primary"></i> Excerpt &amp; SEO Metadata</h6>
                </div>
                <div class="card-body card-custom-body">
                    <div class="mb-3">
                        <label for="excerpt" class="form-label fw-semibold">Page Excerpt</label>
                        <textarea name="excerpt" id="excerpt" class="form-control" rows="2" placeholder="Short summary of this page (optional)...">{{ $page ? htmlspecialchars($page->excerpt ?? '', ENT_QUOTES, 'UTF-8') : '' }}</textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="seo_title" class="form-label fw-semibold">SEO Meta Title</label>
                            <input type="text" name="seo_title" id="seo_title" class="form-control" placeholder="Defaults to page title" value="{{ isset($meta['seo_title']) ? htmlspecialchars($meta['seo_title'], ENT_QUOTES, 'UTF-8') : '' }}">
                        </div>
                        <div class="col-md-6">
                            <label for="seo_description" class="form-label fw-semibold">SEO Meta Description</label>
                            <input type="text" name="seo_description" id="seo_description" class="form-control" placeholder="Search engine snippet (max 160-320 chars)" value="{{ isset($meta['seo_description']) ? htmlspecialchars($meta['seo_description'], ENT_QUOTES, 'UTF-8') : '' }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Settings Column -->
        <div class="col-md-3 mb-4">
            <!-- Publish Options -->
            <div class="card card-custom mb-4">
                <div class="card-header card-custom-header">
                    <h6 class="mb-0"><i class="fa-solid fa-paper-plane me-2"></i> Publish Settings</h6>
                </div>
                <div class="card-body card-custom-body">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="draft" {{ $page && $page->status === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="published" {{ $page && $page->status === 'published' ? 'selected' : '' }}>Published</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="page_layout" class="form-label">Page Layout</label>
                        <select name="page_layout" id="page_layout" class="form-select">
                            <option value="full_width"    {{ isset($meta['page_layout']) && $meta['page_layout'] === 'full_width'    ? 'selected' : '' }}>Full Width</option>
                            <option value="sidebar_left"  {{ isset($meta['page_layout']) && $meta['page_layout'] === 'sidebar_left'  ? 'selected' : '' }}>Left Sidebar</option>
                            <option value="sidebar_right" {{ isset($meta['page_layout']) && $meta['page_layout'] === 'sidebar_right' ? 'selected' : '' }}>Right Sidebar</option>
                        </select>
                    </div>

                    <button type="submit" id="btnSavePage" class="btn btn-primary w-100 py-2">
                        <i class="fa-solid fa-save me-2"></i> Save Page
                    </button>
                    <a href="{{ pathto('admin/pages') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </div>
            </div>

            <!-- Featured Image -->
            <div class="card card-custom">
                <div class="card-header card-custom-header">
                    <h6 class="mb-0"><i class="fa-solid fa-image me-2"></i> Featured Image</h6>
                </div>
                <div class="card-body card-custom-body">
                    <input type="text" name="featured_image" id="featured_image" class="form-control mb-2" placeholder="Image URL path" value="{{ isset($meta['featured_image']) ? htmlspecialchars($meta['featured_image'], ENT_QUOTES, 'UTF-8') : '' }}">
                    <div class="text-center">
                        <?php if (isset($meta['featured_image']) && !empty($meta['featured_image'])) { ?>
                            <img id="featured_image_preview" src="{{ pathto($meta['featured_image']) }}" class="img-fluid rounded mb-2" style="max-height:150px;">
                        <?php } else { ?>
                            <img id="featured_image_preview" src="" class="img-fluid rounded mb-2" style="display:none; max-height:150px;">
                        <?php } ?>
                        <button type="button" class="btn btn-sm btn-outline-primary w-100 btn-select-media" id="btnSelectMedia" data-target="featured_image">
                            <i class="fa-solid fa-images me-1"></i> Choose from Library
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Initialize Modular Layout Builder
    let builderInstance = null;
    if (window.ModularLayoutBuilder) {
        builderInstance = window.ModularLayoutBuilder.init({
            initialMode: "{{ $editorMode }}",
            initialBlocks: <?php echo $initialBlocksJson; ?>
        });
    }

    // 2. Auto-generate URL slug from Title if user has not manually edited slug
    let slugManuallyEdited = $('#slug').val().trim() !== '';
    $('#slug').on('input', function () {
        slugManuallyEdited = $(this).val().trim() !== '';
    });
    $('#title').on('input', function () {
        if (!slugManuallyEdited) {
            const generated = $(this).val()
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/[\s_]+/g, '-')
                .replace(/-+/g, '-');
            $('#slug').val(generated);
        }
    });

    // 3. Live preview on manual Featured Image URL input
    $('#featured_image').on('input', function () {
        const val = $(this).val();
        if (val) {
            const fullPath = val.startsWith('http') ? val : "{{ pathto('') }}" + val;
            $('#featured_image_preview').attr('src', fullPath).show();
        } else {
            $('#featured_image_preview').hide();
        }
    });

    // 4. AJAX Save — sync Summernote HTML & Modular Layout Builder blocks FIRST
    $('#pageForm').on('submit', function (e) {
        e.preventDefault();

        if ($.fn.summernote) {
            $('#content').val($('#content').summernote('code'));
        }
        if (builderInstance) {
            builderInstance.serialize();
        }

        $.ajax({
            type: 'POST',
            url: "{{ pathto('admin/page/save') }}",
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.status === 'success') {
                    flash('Page saved successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = "{{ pathto('admin/pages') }}";
                    }, 1200);
                } else {
                    flash(res.message || 'Save failed', 'warning');
                }
            },
            error: function () {
                flash('Network / Server error', 'danger');
            }
        });
        return false;
    });
});
</script>

{{ $this->view('admin/layout/footer') }}
