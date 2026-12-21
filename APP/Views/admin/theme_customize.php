{{ $this->view('admin/layout/header', ['title' => $title]) }}
<?php
$cfg = is_array($config ?? null) ? $config : [];
$cVal = static fn(string $key, string $default): string => (isset($cfg[$key]) && $cfg[$key] !== '') ? (string)$cfg[$key] : $default;
$cBool = static fn(string $key, bool $default = true): bool => array_key_exists($key, $cfg) ? !empty($cfg[$key]) : $default;

$headingFonts = ['Saira', 'Inter', 'Poppins', 'Montserrat', 'Plus Jakarta Sans', 'Outfit', 'Oswald', 'Roboto', 'Merriweather', 'Playfair Display'];
$bodyFonts = ['Lato', 'Inter', 'Open Sans', 'Roboto', 'Plus Jakarta Sans', 'Nunito', 'Source Sans 3', 'Work Sans'];
?>

<div class="container-fluid px-3 py-2 wow animate__animated animate__fadeInUp">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-1">{{ esc((string)$title) }}</h4>
            <p class="text-muted mb-0 small">Configure navigation color schemes, card styling, background properties, typography, Google Map settings, and custom code.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="btnResetThemeDefaults" class="btn btn-outline-warning btn-sm px-3">
                <i class="fa-solid fa-rotate-left me-1"></i> Reset Defaults
            </button>
            <?php redirectto('admin/themes', 'Back to Themes', 'btn btn-outline-secondary btn-sm px-3'); ?>
        </div>
    </div>

    <form action="{{ pathto('admin/theme/customize/' . $theme_name) }}" method="POST" id="themeCustomizeForm">
        {{ csrf_field() }}
        <div class="row g-4">
            <!-- Left Configuration Tabs -->
            <div class="col-lg-8">
                <div class="card card-custom border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom px-4 pt-3 pb-0">
                        <ul class="nav nav-tabs card-header-tabs" id="themeCustomizeTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-semibold" id="tab-nav-btn" data-bs-toggle="tab" data-bs-target="#tab-nav" type="button" role="tab">
                                    <i class="fa-solid fa-bars me-1 text-primary"></i> Navigation
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-semibold" id="tab-cards-btn" data-bs-toggle="tab" data-bs-target="#tab-cards" type="button" role="tab">
                                    <i class="fa-regular fa-square me-1 text-primary"></i> Cards
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-semibold" id="tab-bg-btn" data-bs-toggle="tab" data-bs-target="#tab-bg" type="button" role="tab">
                                    <i class="fa-solid fa-fill-drip me-1 text-primary"></i> Backgrounds
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-semibold" id="tab-typo-btn" data-bs-toggle="tab" data-bs-target="#tab-typo" type="button" role="tab">
                                    <i class="fa-solid fa-font me-1 text-primary"></i> Typography
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-semibold" id="tab-map-btn" data-bs-toggle="tab" data-bs-target="#tab-map" type="button" role="tab">
                                    <i class="fa-solid fa-map-location-dot me-1 text-primary"></i> Google Map
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-semibold" id="tab-code-btn" data-bs-toggle="tab" data-bs-target="#tab-code" type="button" role="tab">
                                    <i class="fa-solid fa-code me-1 text-primary"></i> Custom Code
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="card-body p-4">
                        <div class="tab-content" id="themeCustomizeTabContent">
                            <!-- 1. Navigation & Brand Colors -->
                            <div class="tab-pane fade show active" id="tab-nav" role="tabpanel">
                                <h6 class="fw-bold text-primary mb-3">Brand Accent &amp; Navigation Color Scheme</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="primary_color" class="form-label fw-semibold small">Primary Brand Color</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="primary_color" name="primary_color" value="{{ esc_attr($cVal('primary_color', '#1842b6')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="secondary_color" class="form-label fw-semibold small">Secondary / Deep Color</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="secondary_color" name="secondary_color" value="{{ esc_attr($cVal('secondary_color', '#031445')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="topbar_bg" class="form-label fw-semibold small">Top Utility Bar BG</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="topbar_bg" name="topbar_bg" value="{{ esc_attr($cVal('topbar_bg', '#031445')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="nav_bg_start" class="form-label fw-semibold small">Navbar Gradient Start</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="nav_bg_start" name="nav_bg_start" value="{{ esc_attr($cVal('nav_bg_start', '#031445')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="nav_bg_end" class="form-label fw-semibold small">Navbar Gradient End</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="nav_bg_end" name="nav_bg_end" value="{{ esc_attr($cVal('nav_bg_end', '#1842b6')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nav_text_color" class="form-label fw-semibold small">Navbar Menu Text Color</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="nav_text_color" name="nav_text_color" value="{{ esc_attr($cVal('nav_text_color', '#ffffff')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nav_hover_color" class="form-label fw-semibold small">Navbar Hover / Active Color</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="nav_hover_color" name="nav_hover_color" value="{{ esc_attr($cVal('nav_hover_color', '#26d48c')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nav_cta_bg" class="form-label fw-semibold small">Navbar CTA Button BG</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="nav_cta_bg" name="nav_cta_bg" value="{{ esc_attr($cVal('nav_cta_bg', '#26d48c')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nav_cta_text" class="form-label fw-semibold small">Navbar CTA Button Text</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="nav_cta_text" name="nav_cta_text" value="{{ esc_attr($cVal('nav_cta_text', '#031445')) }}">
                                    </div>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="sticky_header" name="sticky_header" value="1" {{ $cBool('sticky_header', true) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="sticky_header">Enable Sticky Header</label>
                                </div>
                            </div>

                            <!-- 2. Card Styling -->
                            <div class="tab-pane fade" id="tab-cards" role="tabpanel">
                                <h6 class="fw-bold text-primary mb-3">Card Surface, Borders &amp; Elevation</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="card_bg" class="form-label fw-semibold small">Card Background Color</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="card_bg" name="card_bg" value="{{ esc_attr($cVal('card_bg', '#ffffff')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="card_border_color" class="form-label fw-semibold small">Card Border Color</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="card_border_color" name="card_border_color" value="{{ esc_attr($cVal('card_border_color', '#e4eaf3')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="card_radius" class="form-label fw-semibold small">Card Border Radius (<span id="cardRadiusLabel">{{ esc($cVal('card_radius', '16')) }}</span>px)</label>
                                        <input type="range" class="form-range js-live-preview" id="card_radius" name="card_radius" min="0" max="32" step="2" value="{{ esc_attr($cVal('card_radius', '16')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="card_shadow" class="form-label fw-semibold small">Card Shadow Elevation</label>
                                        <?php $curShadow = $cVal('card_shadow', 'soft'); ?>
                                        <select class="form-select js-live-preview" id="card_shadow" name="card_shadow">
                                            <option value="none" {{ $curShadow === 'none' ? 'selected' : '' }}>None (Flat)</option>
                                            <option value="soft" {{ $curShadow === 'soft' ? 'selected' : '' }}>Soft Elevation</option>
                                            <option value="medium" {{ $curShadow === 'medium' ? 'selected' : '' }}>Medium Depth</option>
                                            <option value="elevated" {{ $curShadow === 'elevated' ? 'selected' : '' }}>Strong / Floating</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="card_hover_lift" name="card_hover_lift" value="1" {{ $cBool('card_hover_lift', true) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="card_hover_lift">Enable Card Hover Lift Animation</label>
                                </div>
                            </div>

                            <!-- 3. Background Properties -->
                            <div class="tab-pane fade" id="tab-bg" role="tabpanel">
                                <h6 class="fw-bold text-primary mb-3">Page, Section &amp; Footer Backgrounds</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <label for="body_bg" class="form-label fw-semibold small">Page Body Background</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="body_bg" name="body_bg" value="{{ esc_attr($cVal('body_bg', '#ffffff')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="surface_bg" class="form-label fw-semibold small">Alternate Section Surface</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="surface_bg" name="surface_bg" value="{{ esc_attr($cVal('surface_bg', '#f5f8fd')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="footer_bg" class="form-label fw-semibold small">Footer Background</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="footer_bg" name="footer_bg" value="{{ esc_attr($cVal('footer_bg', '#020c2b')) }}">
                                    </div>
                                    <div class="col-12">
                                        <label for="body_bg_image" class="form-label fw-semibold small">Optional Body Background Image URL / Path</label>
                                        <input type="text" class="form-control" id="body_bg_image" name="body_bg_image" placeholder="Writables/images/... or https://..." value="{{ esc_attr($cVal('body_bg_image', '')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="body_bg_size" class="form-label fw-semibold small">Background Size</label>
                                        <?php $curBgSize = $cVal('body_bg_size', 'cover'); ?>
                                        <select class="form-select" id="body_bg_size" name="body_bg_size">
                                            <option value="cover" {{ $curBgSize === 'cover' ? 'selected' : '' }}>Cover</option>
                                            <option value="contain" {{ $curBgSize === 'contain' ? 'selected' : '' }}>Contain</option>
                                            <option value="auto" {{ $curBgSize === 'auto' ? 'selected' : '' }}>Auto (Original)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="body_bg_repeat" class="form-label fw-semibold small">Background Repeat</label>
                                        <?php $curBgRepeat = $cVal('body_bg_repeat', 'no-repeat'); ?>
                                        <select class="form-select" id="body_bg_repeat" name="body_bg_repeat">
                                            <option value="no-repeat" {{ $curBgRepeat === 'no-repeat' ? 'selected' : '' }}>No Repeat</option>
                                            <option value="repeat" {{ $curBgRepeat === 'repeat' ? 'selected' : '' }}>Tile (Repeat)</option>
                                            <option value="repeat-x" {{ $curBgRepeat === 'repeat-x' ? 'selected' : '' }}>Repeat Horizontally</option>
                                            <option value="repeat-y" {{ $curBgRepeat === 'repeat-y' ? 'selected' : '' }}>Repeat Vertically</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Typography Settings -->
                            <div class="tab-pane fade" id="tab-typo" role="tabpanel">
                                <h6 class="fw-bold text-primary mb-3">Font Families, Sizing &amp; Text Colors</h6>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="heading_font" class="form-label fw-semibold small">Heading Font Family</label>
                                        <?php $curHeadFont = $cVal('heading_font', 'Saira'); ?>
                                        <select class="form-select js-live-preview" id="heading_font" name="heading_font">
                                            <?php foreach ($headingFonts as $font) { ?>
                                                <option value="{{ esc_attr($font) }}" {{ $curHeadFont === $font ? 'selected' : '' }}>{{ esc($font) }}</option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="body_font" class="form-label fw-semibold small">Body Font Family</label>
                                        <?php $curBodyFont = $cVal('body_font', 'Lato'); ?>
                                        <select class="form-select js-live-preview" id="body_font" name="body_font">
                                            <?php foreach ($bodyFonts as $font) { ?>
                                                <option value="{{ esc_attr($font) }}" {{ $curBodyFont === $font ? 'selected' : '' }}>{{ esc($font) }}</option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="base_font_size" class="form-label fw-semibold small">Base Font Size (<span id="fontSizeLabel">{{ esc($cVal('base_font_size', '16')) }}</span>px)</label>
                                        <input type="range" class="form-range js-live-preview" id="base_font_size" name="base_font_size" min="13" max="20" step="1" value="{{ esc_attr($cVal('base_font_size', '16')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="line_height" class="form-label fw-semibold small">Body Line Height</label>
                                        <?php $curLineHeight = $cVal('line_height', '1.65'); ?>
                                        <select class="form-select js-live-preview" id="line_height" name="line_height">
                                            <option value="1.45" {{ $curLineHeight === '1.45' ? 'selected' : '' }}>1.45 (Compact)</option>
                                            <option value="1.65" {{ $curLineHeight === '1.65' ? 'selected' : '' }}>1.65 (Standard)</option>
                                            <option value="1.75" {{ $curLineHeight === '1.75' ? 'selected' : '' }}>1.75 (Relaxed)</option>
                                            <option value="1.85" {{ $curLineHeight === '1.85' ? 'selected' : '' }}>1.85 (Spacious)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="body_text_color" class="form-label fw-semibold small">Primary Body Text Color</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="body_text_color" name="body_text_color" value="{{ esc_attr($cVal('body_text_color', '#0f172a')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="muted_text_color" class="form-label fw-semibold small">Muted / Secondary Text Color</label>
                                        <input type="color" class="form-control form-control-color w-100 js-live-preview" id="muted_text_color" name="muted_text_color" value="{{ esc_attr($cVal('muted_text_color', '#5b657a')) }}">
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Google Map Settings -->
                            <div class="tab-pane fade" id="tab-map" role="tabpanel">
                                <h6 class="fw-bold text-primary mb-3">Google Map Embed Configuration</h6>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="map_enabled" name="map_enabled" value="1" {{ $cBool('map_enabled', true) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="map_enabled">Display Google Map on Contact Page</label>
                                </div>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="map_query" class="form-label fw-semibold small">Location Query / Address</label>
                                        <input type="text" class="form-control" id="map_query" name="map_query" placeholder="e.g., 123 Tech Avenue, Suite 400" value="{{ esc_attr($cVal('map_query', '')) }}">
                                        <div class="form-text">Used automatically when no custom Google Maps Embed URL is provided.</div>
                                    </div>
                                    <div class="col-12">
                                        <label for="map_embed_url" class="form-label fw-semibold small">Custom Google Maps Embed URL (Optional)</label>
                                        <input type="url" class="form-control" id="map_embed_url" name="map_embed_url" placeholder="https://www.google.com/maps/embed?pb=..." value="{{ esc_attr($cVal('map_embed_url', '')) }}">
                                        <div class="form-text">Paste the <code>src</code> URL from Google Maps &rarr; Share &rarr; Embed a map (<code>https://www.google.com/maps/...</code>).</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="map_zoom" class="form-label fw-semibold small">Zoom Level (1–20)</label>
                                        <input type="number" class="form-control" id="map_zoom" name="map_zoom" min="1" max="20" value="{{ esc_attr($cVal('map_zoom', '16')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="map_height" class="form-label fw-semibold small">Map Height (px)</label>
                                        <input type="number" class="form-control" id="map_height" name="map_height" min="200" max="700" step="10" value="{{ esc_attr($cVal('map_height', '420')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="map_style" class="form-label fw-semibold small">Map Visual Filter</label>
                                        <?php $curMapStyle = $cVal('map_style', 'standard'); ?>
                                        <select class="form-select" id="map_style" name="map_style">
                                            <option value="standard" {{ $curMapStyle === 'standard' ? 'selected' : '' }}>Standard Color</option>
                                            <option value="grayscale" {{ $curMapStyle === 'grayscale' ? 'selected' : '' }}>Grayscale Clean</option>
                                            <option value="muted" {{ $curMapStyle === 'muted' ? 'selected' : '' }}>Soft Muted</option>
                                            <option value="dark" {{ $curMapStyle === 'dark' ? 'selected' : '' }}>Dark Mode</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Advanced Custom Code -->
                            <div class="tab-pane fade" id="tab-code" role="tabpanel">
                                <h6 class="fw-bold text-primary mb-3">Custom CSS</h6>
                                <div class="mb-3">
                                    <label for="custom_css" class="form-label fw-semibold small">Custom CSS (Theme Specific)</label>
                                    <textarea class="form-control font-monospace" id="custom_css" name="custom_css" rows="4" placeholder="/* Theme-specific CSS rules */">{{ esc($cVal('custom_css', '')) }}</textarea>
                                </div>
                                <div class="mb-2">
                                    <label for="custom_css_code" class="form-label fw-semibold small">Additional Header CSS Code</label>
                                    <textarea class="form-control font-monospace" id="custom_css_code" name="custom_css_code" rows="4" placeholder="/* Injected directly into page <head> */">{{ esc($cVal('custom_css_code', '')) }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid mt-4 pt-3 border-top">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold shadow-sm">
                                <i class="fa-solid fa-save me-2"></i> Save Theme Customizations
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Live Preview Column -->
            <div class="col-lg-4">
                <div class="card card-custom border-0 shadow-sm position-sticky" style="top: 24px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold"><i class="fa-solid fa-eye me-2 text-primary"></i> Live Style Preview</h6>
                    </div>
                    <div class="card-body p-3">
                        <div id="themePreviewBox" class="rounded-3 overflow-hidden border">
                            <div id="pvTopbar" class="px-3 py-1 small d-flex justify-content-between" style="color: rgba(255,255,255,0.85); font-size: 0.72rem;">
                                <span>Location</span>
                                <span>contact@example.com</span>
                            </div>
                            <div id="pvNavbar" class="px-3 py-2 d-flex justify-content-between align-items-center">
                                <strong id="pvBrand" style="font-size: 0.9rem;">Brand</strong>
                                <div class="d-flex align-items-center gap-2" style="font-size: 0.78rem;">
                                    <span id="pvLinkActive" class="fw-semibold">Home</span>
                                    <span id="pvLink">Services</span>
                                    <span id="pvCta" class="px-2 py-1 rounded-pill fw-bold" style="font-size: 0.7rem;">Action</span>
                                </div>
                            </div>
                            <div id="pvBody" class="p-3">
                                <div id="pvCard" class="p-3 border">
                                    <h6 id="pvHeading" class="fw-bold mb-1">Card Heading Preview</h6>
                                    <p id="pvText" class="mb-2" style="font-size: 0.85rem;">Sample body copy demonstrating font family, color contrast, and spacing.</p>
                                    <small id="pvMuted">Secondary muted caption text.</small>
                                </div>
                            </div>
                            <div id="pvFooter" class="px-3 py-2 text-white-50" style="font-size: 0.72rem;">
                                &copy; Footer Preview Strip
                            </div>
                        </div>
                        <p class="small text-muted mt-3 mb-0">Changes apply immediately across the active <code>{{ esc((string)$theme_name) }}</code> storefront after saving.</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const shadowMap = {
        none: 'none',
        soft: '0 8px 24px rgba(3, 20, 69, 0.08)',
        medium: '0 14px 36px rgba(3, 20, 69, 0.14)',
        elevated: '0 22px 48px rgba(3, 20, 69, 0.22)'
    };

    function updatePreview() {
        const val = (id, fb) => (document.getElementById(id)?.value || fb);
        document.getElementById('cardRadiusLabel').textContent = val('card_radius', '16');
        document.getElementById('fontSizeLabel').textContent = val('base_font_size', '16');

        document.getElementById('pvTopbar').style.background = val('topbar_bg', '#031445');
        document.getElementById('pvNavbar').style.background = 'linear-gradient(95deg, ' + val('nav_bg_start', '#031445') + ' 0%, ' + val('nav_bg_end', '#1842b6') + ' 100%)';
        document.getElementById('pvBrand').style.color = val('nav_text_color', '#ffffff');
        document.getElementById('pvLink').style.color = val('nav_text_color', '#ffffff');
        document.getElementById('pvLinkActive').style.color = val('nav_hover_color', '#26d48c');
        document.getElementById('pvCta').style.background = val('nav_cta_bg', '#26d48c');
        document.getElementById('pvCta').style.color = val('nav_cta_text', '#031445');

        const pvBody = document.getElementById('pvBody');
        pvBody.style.background = val('surface_bg', '#f5f8fd');
        pvBody.style.fontFamily = val('body_font', 'Lato') + ', sans-serif';

        const pvCard = document.getElementById('pvCard');
        pvCard.style.background = val('card_bg', '#ffffff');
        pvCard.style.borderColor = val('card_border_color', '#e4eaf3');
        pvCard.style.borderRadius = val('card_radius', '16') + 'px';
        pvCard.style.boxShadow = shadowMap[val('card_shadow', 'soft')] || shadowMap.soft;

        const pvHeading = document.getElementById('pvHeading');
        pvHeading.style.fontFamily = val('heading_font', 'Saira') + ', sans-serif';
        pvHeading.style.color = val('body_text_color', '#0f172a');

        const pvText = document.getElementById('pvText');
        pvText.style.color = val('body_text_color', '#0f172a');
        pvText.style.lineHeight = val('line_height', '1.65');

        document.getElementById('pvMuted').style.color = val('muted_text_color', '#5b657a');
        document.getElementById('pvFooter').style.background = val('footer_bg', '#020c2b');
    }

    document.querySelectorAll('.js-live-preview').forEach(function (el) {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });

    const resetBtn = document.getElementById('btnResetThemeDefaults');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            const defaults = {
                primary_color: '#1842b6',
                secondary_color: '#031445',
                topbar_bg: '#031445',
                nav_bg_start: '#031445',
                nav_bg_end: '#1842b6',
                nav_text_color: '#ffffff',
                nav_hover_color: '#26d48c',
                nav_cta_bg: '#26d48c',
                nav_cta_text: '#031445',
                card_bg: '#ffffff',
                card_border_color: '#e4eaf3',
                card_radius: '16',
                card_shadow: 'soft',
                body_bg: '#ffffff',
                surface_bg: '#f5f8fd',
                footer_bg: '#020c2b',
                heading_font: 'Saira',
                body_font: 'Lato',
                base_font_size: '16',
                line_height: '1.65',
                body_text_color: '#0f172a',
                muted_text_color: '#5b657a',
                map_zoom: '16',
                map_height: '420',
                map_style: 'standard'
            };
            Object.keys(defaults).forEach(function (k) {
                const input = document.getElementById(k);
                if (input) {
                    input.value = defaults[k];
                }
            });
            updatePreview();
        });
    }

    updatePreview();
});
</script>

{{ $this->view('admin/layout/footer') }}
