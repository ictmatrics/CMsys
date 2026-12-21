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
    {{ csrf_field() }}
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
                        <input type="text" name="title" id="title" class="form-control form-control-lg" placeholder="Enter a compelling page title..." value="{{ $page ? esc_attr((string)$page->title) : '' }}" required>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="mlb-slug-group">
                            <span class="mlb-slug-prefix">/</span>
                            <input type="text" name="slug" id="slug" class="form-control mlb-slug-input" placeholder="auto-generated-url-slug" value="{{ $page ? esc_attr((string)$page->slug) : '' }}">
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
                        <textarea name="excerpt" id="excerpt" class="form-control" rows="2" placeholder="Short summary of this page (optional)...">{{ $page ? esc((string)($page->excerpt ?? '')) : '' }}</textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="seo_title" class="form-label fw-semibold">SEO Meta Title</label>
                            <input type="text" name="seo_title" id="seo_title" class="form-control" placeholder="Defaults to page title" value="{{ isset($meta['seo_title']) ? esc_attr((string)$meta['seo_title']) : '' }}">
                        </div>
                        <div class="col-md-6">
                            <label for="seo_description" class="form-label fw-semibold">SEO Meta Description</label>
                            <input type="text" name="seo_description" id="seo_description" class="form-control" placeholder="Search engine snippet (max 160-320 chars)" value="{{ isset($meta['seo_description']) ? esc_attr((string)$meta['seo_description']) : '' }}">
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
                            <option value="scheduled" {{ $page && $page->status === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                        </select>
                    </div>

                    <div class="mb-3" id="scheduled_date_wrapper" style="{{ $page && $page->status === 'scheduled' ? '' : 'display:none;' }}">
                        <label for="publish_date" class="form-label">Publish Date &amp; Time</label>
                        <input type="datetime-local" name="publish_date" id="publish_date" class="form-control" value="{{ $page && !empty($page->publish_date) ? date('Y-m-d\TH:i', strtotime((string)$page->publish_date)) : '' }}">
                        <div class="form-text small">Automatically publishes when this date &amp; time is reached.</div>
                    </div>

                    <div class="mb-3">
                        <label for="page_layout" class="form-label">Page Layout</label>
                        <select name="page_layout" id="page_layout" class="form-select">
                            <option value="full_width"    {{ isset($meta['page_layout']) && $meta['page_layout'] === 'full_width'    ? 'selected' : '' }}>Full Width</option>
                            <option value="sidebar_left"  {{ isset($meta['page_layout']) && $meta['page_layout'] === 'sidebar_left'  ? 'selected' : '' }}>Left Sidebar</option>
                            <option value="sidebar_right" {{ isset($meta['page_layout']) && $meta['page_layout'] === 'sidebar_right' ? 'selected' : '' }}>Right Sidebar</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="template" class="form-label">Page Template</label>
                        <select name="template" id="template" class="form-select">
                            <?php
                            $selectedTemplate = $page ? (string)($page->template ?? '') : '';
                            $tplList = $templates ?? ['' => 'Default Theme Page'];
                            foreach ($tplList as $tplSlug => $tplLabel) {
                                ?>
                                <option value="{{ esc_attr((string)$tplSlug) }}" {{ $selectedTemplate === (string)$tplSlug ? 'selected' : '' }}>
                                    {{ esc((string)$tplLabel) }}
                                </option>
                            <?php } ?>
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
                    <input type="text" name="featured_image" id="featured_image" class="form-control mb-2" placeholder="Image URL path" value="{{ isset($meta['featured_image']) ? esc_attr((string)$meta['featured_image']) : '' }}">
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

            <!-- Module Shortcodes Palette -->
            <?php if (!empty($shortcodes)) { ?>
            <div class="card card-custom mt-4">
                <div class="card-header card-custom-header">
                    <h6 class="mb-0"><i class="fa-solid fa-plug me-2 text-primary"></i> Module Shortcodes</h6>
                </div>
                <div class="card-body card-custom-body">
                    <p class="small text-muted mb-2">Click to insert a module feature directly into this page:</p>
                    <div class="d-grid gap-2">
                        <?php foreach ($shortcodes as $sc) { ?>
                            <button type="button"
                                class="btn btn-outline-secondary btn-sm text-start js-insert-shortcode"
                                data-shortcode="{{ esc_attr((string)($sc['example'] ?? '[' . $sc['tag'] . ']')) }}"
                                title="{{ esc_attr((string)($sc['description'] ?? '')) }}">
                                <code class="d-block text-primary">{{ esc((string)($sc['example'] ?? '[' . $sc['tag'] . ']')) }}</code>
                                <small class="text-muted d-block" style="font-size: 0.72rem;">{{ esc((string)($sc['description'] ?? '')) }}</small>
                            </button>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</form>

<script>
document.addEventListener("DOMContentLoaded", function() {
    $(document).on('click', '.js-insert-shortcode', function () {
        var code = $(this).data('shortcode');
        if (!code) {
            return;
        }
        if ($('#editor_mode').val() === 'summernote' && $.fn.summernote) {
            $('#content').summernote('pasteHTML', '<p>' + code + '</p>');
            flash('Inserted shortcode: ' + code, 'success');
        } else if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code);
            flash('Copied shortcode to clipboard: ' + code, 'info');
        }
    });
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

    // 3. Toggle Schedule date input
    $('#status').on('change', function () {
        if ($(this).val() === 'scheduled') {
            $('#scheduled_date_wrapper').slideDown(220);
        } else {
            $('#scheduled_date_wrapper').slideUp(220);
        }
    });

    // 4. Live preview on manual Featured Image URL input
    $('#featured_image').on('input', function () {
        const val = $(this).val();
        if (val) {
            const fullPath = val.startsWith('http') ? val : "{{ pathto('') }}" + val;
            $('#featured_image_preview').attr('src', fullPath).show();
        } else {
            $('#featured_image_preview').hide();
        }
    });

    // 5. AJAX Save — sync Summernote HTML & Modular Layout Builder blocks FIRST
    $('#pageForm').on('submit', function (e) {
        e.preventDefault();

        if ($('#status').val() === 'scheduled' && !$('#publish_date').val()) {
            flash('Please select a publish date and time for a scheduled page.', 'warning');
            $('#publish_date').focus();
            return false;
        }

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
