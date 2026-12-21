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

<form id="postForm" class="wow animate__animated animate__fadeInUp">
    {{ csrf_field() }}
    <input type="hidden" name="id" value="{{ $post ? $post->id : '' }}">
    <input type="hidden" name="editor_mode" id="editor_mode" value="{{ $editorMode }}">
    <input type="hidden" name="page_blocks" id="page_blocks_json" value="">

    <div class="row">
        <!-- Main Form Column -->
        <div class="col-md-9 mb-4">
            <!-- Post Title, Slug & Mode Switcher Card -->
            <div class="card card-custom mb-4">
                <div class="card-body card-custom-body">
                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Post Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg" placeholder="Enter a compelling article headline..." value="{{ $post ? esc_attr((string)$post->title) : '' }}" required>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="mlb-slug-group">
                            <span class="mlb-slug-prefix">/</span>
                            <input type="text" name="slug" id="slug" class="form-control mlb-slug-input" placeholder="auto-generated-url-slug" value="{{ $post ? esc_attr((string)$post->slug) : '' }}">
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
                        <label for="content" class="form-label fw-semibold">Post Content</label>
                        <textarea name="content" id="content" class="editor">{{ $post ? $post->content : '' }}</textarea>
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
                                <p>Click any element from the palette above to start building your post layout.</p>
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
                        <label for="excerpt" class="form-label fw-semibold">Post Excerpt</label>
                        <textarea name="excerpt" id="excerpt" class="form-control" rows="2" placeholder="Short summary displayed on the blog grid (optional)...">{{ $post ? esc((string)($post->excerpt ?? '')) : '' }}</textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="seo_title" class="form-label fw-semibold">SEO Meta Title</label>
                            <input type="text" name="seo_title" id="seo_title" class="form-control" placeholder="Defaults to post title" value="{{ isset($meta['seo_title']) ? esc_attr((string)$meta['seo_title']) : '' }}">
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
                            <option value="draft" {{ $post && $post->status === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="published" {{ $post && $post->status === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="expired" {{ $post && $post->status === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="scheduled" {{ $post && $post->status === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                        </select>
                    </div>

                    <div class="mb-4" id="scheduled_date_wrapper" style="{{ $post && $post->status === 'scheduled' ? '' : 'display:none;' }}">
                        <label for="publish_date" class="form-label">Publish Date &amp; Time</label>
                        <input type="datetime-local" name="publish_date" id="publish_date" class="form-control" value="{{ $post && !empty($post->publish_date) ? date('Y-m-d\TH:i', strtotime((string)$post->publish_date)) : '' }}">
                        <div class="form-text small">Automatically publishes when this date &amp; time is reached.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-save me-2"></i> Save Post</button>
                    <a href="{{ pathto('admin/posts') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </div>
            </div>

            <!-- Categories -->
            <div class="card card-custom mb-4">
                <div class="card-header card-custom-header">
                    <h6 class="mb-0"><i class="fa-solid fa-folder me-2"></i> Categories</h6>
                </div>
                <div class="card-body card-custom-body" style="max-height: 200px; overflow-y: auto;">
                    <?php if (empty($categories)) { ?>
                        <p class="text-muted small mb-0">No categories found. <a href="{{ pathto('admin/categories') }}">Add one here</a>.</p>
                    <?php } else { ?>
                        <?php foreach ($categories as $cat) { ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="categories[]" value="{{ $cat['id'] }}" id="cat_{{ $cat['id'] }}" {{ in_array((int)$cat['id'], $post_categories, true) ? 'checked' : '' }}>
                                <label class="form-check-input-label" for="cat_{{ $cat['id'] }}">{{ esc((string)$cat['name']) }}</label>
                            </div>
                        <?php } ?>
                    <?php } ?>
                </div>
            </div>

            <!-- Tags -->
            <div class="card card-custom mb-4">
                <div class="card-header card-custom-header">
                    <h6 class="mb-0"><i class="fa-solid fa-tags me-2"></i> Tags</h6>
                </div>
                <div class="card-body card-custom-body">
                    <input type="text" name="tags" id="tags_input" class="form-control" placeholder="Add tag, hit Enter" value="{{ $post_tags }}">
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
                            <img id="featured_image_preview" src="{{ pathto($meta['featured_image']) }}" class="img-fluid rounded mb-2" style="max-height: 150px;">
                        <?php } else { ?>
                            <img id="featured_image_preview" src="" class="img-fluid rounded mb-2" style="display:none; max-height: 150px;">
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
                    <p class="small text-muted mb-2">Click to insert a module feature directly into this post:</p>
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
    $('#status').on('change', function() {
        if ($(this).val() === 'scheduled') {
            $('#scheduled_date_wrapper').slideDown(250);
        } else {
            $('#scheduled_date_wrapper').slideUp(250);
        }
    });

    // 4. Initialize Tagify for post keywords
    const tagsInputEl = document.getElementById('tags_input');
    if (tagsInputEl && typeof Tagify !== 'undefined') {
        new Tagify(tagsInputEl, {
            originalInputValueFormat: valuesArr => valuesArr.map(item => item.value).join(',')
        });
    }

    // 5. Live preview on Featured Image input change
    $('#featured_image').on('input', function() {
        const val = $(this).val();
        if (val) {
            const fullPath = val.startsWith('http') ? val : "{{ pathto('') }}" + val;
            $('#featured_image_preview').attr('src', fullPath).show();
        } else {
            $('#featured_image_preview').hide();
        }
    });

    // 6. AJAX Save — sync Summernote HTML & Modular Layout Builder blocks FIRST
    $('#postForm').on('submit', function(e) {
        e.preventDefault();

        if ($('#status').val() === 'scheduled' && !$('#publish_date').val()) {
            flash('Please select a publish date and time for a scheduled post.', 'warning');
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
            url: "{{ pathto('admin/post/save') }}",
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    flash('Post saved successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = "{{ pathto('admin/posts') }}";
                    }, 1200);
                } else {
                    flash(res.message || 'Save failed', 'warning');
                }
            },
            error: function() {
                flash('Network / Server error', 'danger');
            }
        });
        return false;
    });
});
</script>

{{ $this->view('admin/layout/footer') }}
