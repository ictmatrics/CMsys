/**
 * Modular Layout Builder (25 Elements + WOW Animate)
 * Integrates alongside Summernote on Page creation & editing screens.
 */
(function (window, $) {
    'use strict';

    const WOW_ANIMATIONS = [
        { value: '', label: 'No Animation' },
        { value: 'fadeIn', label: 'Fade In' },
        { value: 'fadeInUp', label: 'Fade In Up' },
        { value: 'fadeInDown', label: 'Fade In Down' },
        { value: 'fadeInLeft', label: 'Fade In Left' },
        { value: 'fadeInRight', label: 'Fade In Right' },
        { value: 'zoomIn', label: 'Zoom In' },
        { value: 'bounceIn', label: 'Bounce In' },
        { value: 'slideInUp', label: 'Slide In Up' },
        { value: 'flipInX', label: 'Flip In X' }
    ];

    const WOW_DELAYS = [
        { value: '', label: '0s' },
        { value: '0.1s', label: '0.1s' },
        { value: '0.2s', label: '0.2s' },
        { value: '0.3s', label: '0.3s' },
        { value: '0.5s', label: '0.5s' },
        { value: '0.8s', label: '0.8s' }
    ];

    const CONTAINER_MODES = [
        { value: '', label: 'Width: Default' },
        { value: 'container', label: 'Container' },
        { value: 'container-narrow', label: 'Narrow Container' },
        { value: 'container-fluid', label: 'Fluid Container' }
    ];

    const PALETTE_GROUPS = [
        {
            label: 'Content & Editorial',
            items: [
                { type: 'hero', label: 'Hero', icon: 'fa-regular fa-image' },
                { type: 'heading', label: 'H2 Heading', icon: 'fa-solid fa-heading' },
                { type: 'rich_text', label: 'Rich Text', icon: 'fa-solid fa-align-left' },
                { type: 'quote', label: 'Quote', icon: 'fa-solid fa-quote-left' },
                { type: 'testimonial', label: 'Testimonial', icon: 'fa-regular fa-comment-dots' },
                { type: 'notice', label: 'Notice / Tip', icon: 'fa-solid fa-circle-info' },
                { type: 'checklist', label: 'Checklist', icon: 'fa-regular fa-square-check' },
                { type: 'spotlight', label: 'Spotlight', icon: 'fa-regular fa-id-card' },
                { type: 'code', label: 'Code', icon: 'fa-solid fa-code' },
                { type: 'divider', label: 'Divider', icon: 'fa-solid fa-minus' }
            ]
        },
        {
            label: 'Media & Layout',
            items: [
                { type: 'image', label: 'Image', icon: 'fa-regular fa-image' },
                { type: 'split_media', label: 'Split Media + Text', icon: 'fa-solid fa-table-columns' },
                { type: 'before_after', label: 'Before / After', icon: 'fa-solid fa-sliders' },
                { type: 'columns', label: 'Columns', icon: 'fa-solid fa-columns' },
                { type: 'feature_grid', label: 'Feature Grid', icon: 'fa-solid fa-wand-magic-sparkles' },
                { type: 'gallery', label: 'Gallery', icon: 'fa-solid fa-grip' },
                { type: 'video', label: 'Video', icon: 'fa-regular fa-circle-play' }
            ]
        },
        {
            label: 'Interactive, Data & Conversion',
            items: [
                { type: 'stats', label: 'Stats / KPI', icon: 'fa-solid fa-chart-column' },
                { type: 'process_steps', label: 'Process Steps', icon: 'fa-solid fa-list-ol' },
                { type: 'pricing', label: 'Pricing Tiers', icon: 'fa-solid fa-tags' },
                { type: 'faq', label: 'FAQ Accordion', icon: 'fa-regular fa-circle-question' },
                { type: 'tabs', label: 'Tabs', icon: 'fa-regular fa-folder' },
                { type: 'table', label: 'Table', icon: 'fa-solid fa-table' },
                { type: 'callout', label: 'Callout / CTA', icon: 'fa-solid fa-bullhorn' },
                { type: 'buttons', label: 'Buttons', icon: 'fa-regular fa-hand-pointer' }
            ]
        }
    ];

    const ELEMENT_META = {};
    PALETTE_GROUPS.forEach(group => {
        group.items.forEach(item => {
            ELEMENT_META[item.type] = item;
        });
    });

    let uidCounter = 0;
    function uid(prefix) {
        uidCounter += 1;
        return (prefix || 'mlb') + '_' + Date.now().toString(36) + '_' + uidCounter;
    }

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function mediaInputHtml(fieldAttr, value, placeholder, label) {
        const inputId = uid('mlb_media');
        return (
            '<div class="mb-2">' +
                (label ? '<label class="form-label">' + esc(label) + '</label>' : '') +
                '<div class="input-group input-group-sm">' +
                    '<input type="text" id="' + inputId + '" class="form-control" data-field="' + esc(fieldAttr) + '" placeholder="' + esc(placeholder || 'Image URL or path') + '" value="' + esc(value || '') + '">' +
                    '<button type="button" class="btn btn-outline-secondary btn-select-media" data-target="' + inputId + '" title="Choose from Media Library"><i class="fa-solid fa-images"></i></button>' +
                '</div>' +
            '</div>'
        );
    }

    function selectOptions(options, selectedValue) {
        return options.map(opt => {
            const val = typeof opt === 'string' ? opt : opt.value;
            const lbl = typeof opt === 'string' ? opt : opt.label;
            const sel = String(val) === String(selectedValue == null ? '' : selectedValue) ? ' selected' : '';
            return '<option value="' + esc(val) + '"' + sel + '>' + esc(lbl) + '</option>';
        }).join('');
    }

    function normalizeLegacyBlock(block) {
        if (!block || typeof block !== 'object') {
            return null;
        }
        const b = Object.assign({}, block);
        if (b.type === 'text') {
            b.type = 'rich_text';
        } else if (b.type === 'alert') {
            b.type = 'notice';
            if (!b.variant && b.alert_type) {
                b.variant = b.alert_type;
            }
        } else if (b.type === 'button') {
            b.type = 'buttons';
            b.items = [{
                label: b.title || 'Learn More',
                url: b.url || '#',
                style: b.btn_style || 'btn-primary',
                new_tab: false
            }];
        }
        return b;
    }

    function defaultBlockData(type) {
        switch (type) {
            case 'hero':
                return { type, badge: '', title: '', subtitle: '', image: '', cta_text: 'Get Started', cta_url: '#', align: 'center', overlay: 'dark' };
            case 'heading':
                return { type, title: '', size: 'h2', subtitle: '', align: 'start' };
            case 'rich_text':
                return { type, content: '' };
            case 'quote':
                return { type, quote: '', author: '', role: '', style: 'accent' };
            case 'testimonial':
                return { type, quote: '', author: '', role: '', avatar: '', rating: '5' };
            case 'notice':
                return { type, title: 'Note', content: '', variant: 'info' };
            case 'checklist':
                return { type, title: '', columns: '1', items: [{ text: '', checked: true }] };
            case 'spotlight':
                return { type, eyebrow: 'Featured', title: '', content: '', image: '', cta_text: 'Learn More', cta_url: '#', theme: 'light' };
            case 'code':
                return { type, filename: 'example.php', language: 'php', code: '' };
            case 'divider':
                return { type, style: 'solid', spacing: 'md', label: '' };
            case 'image':
                return { type, url: '', alt: '', caption: '', width: 'full', rounded: '1' };
            case 'split_media':
                return { type, media_position: 'left', image: '', alt: '', eyebrow: '', title: '', content: '', cta_text: '', cta_url: '' };
            case 'before_after':
                return { type, before_image: '', before_label: 'Before', after_image: '', after_label: 'After', caption: '', initial_position: '50' };
            case 'columns':
                return { type, col_count: '2', col1: '', col2: '', col3: '' };
            case 'feature_grid':
                return { type, columns: '3', items: [{ icon: 'fa-solid fa-bolt', title: '', description: '' }] };
            case 'gallery':
                return { type, columns: '3', items: [{ url: '', caption: '' }] };
            case 'video':
                return { type, url: '', title: '', caption: '', aspect: '16x9' };
            case 'stats':
                return { type, columns: '3', items: [{ value: '99%', label: 'Uptime', prefix: '', suffix: '' }] };
            case 'process_steps':
                return { type, title: '', layout: 'horizontal', items: [{ step: '1', title: '', description: '' }] };
            case 'pricing':
                return { type, items: [{ name: 'Starter', price: '$29', period: '/month', description: '', features: 'Feature one\nFeature two', cta_text: 'Choose Plan', cta_url: '#', featured: false }] };
            case 'faq':
                return { type, title: 'Frequently Asked Questions', items: [{ question: '', answer: '' }] };
            case 'tabs':
                return { type, style: 'tabs', items: [{ label: 'Overview', content: '' }, { label: 'Details', content: '' }] };
            case 'table':
                return { type, caption: '', headers: 'Column 1 | Column 2 | Column 3', rows: 'Row 1A | Row 1B | Row 1C\nRow 2A | Row 2B | Row 2C', striped: '1' };
            case 'callout':
                return { type, eyebrow: '', title: '', description: '', cta_text: 'Get Started', cta_url: '#', secondary_text: '', secondary_url: '', theme: 'dark' };
            case 'buttons':
                return { type, align: 'start', items: [{ label: 'Primary Action', url: '#', style: 'btn-primary', new_tab: false }] };
            default:
                return { type, content: '' };
        }
    }

    function renderRepeaterRow(type, item) {
        item = item || {};
        const removeBtn = '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 mlb-repeater-remove" title="Remove item"><i class="fa-solid fa-xmark"></i></button>';

        switch (type) {
            case 'checklist':
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<div class="d-flex align-items-center gap-2">' +
                            '<input type="checkbox" class="form-check-input mt-0" data-rfield="checked"' + (item.checked !== false ? ' checked' : '') + ' title="Checked">' +
                            '<input type="text" class="form-control form-control-sm" data-rfield="text" placeholder="Checklist item text..." value="' + esc(item.text || '') + '">' +
                        '</div>' +
                    '</div>'
                );
            case 'feature_grid':
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<div class="row g-2">' +
                            '<div class="col-md-3"><input type="text" class="form-control form-control-sm" data-rfield="icon" placeholder="fa-solid fa-bolt" value="' + esc(item.icon || 'fa-solid fa-bolt') + '"></div>' +
                            '<div class="col-md-4"><input type="text" class="form-control form-control-sm" data-rfield="title" placeholder="Feature title" value="' + esc(item.title || '') + '"></div>' +
                            '<div class="col-md-5"><input type="text" class="form-control form-control-sm" data-rfield="description" placeholder="Short description" value="' + esc(item.description || '') + '"></div>' +
                        '</div>' +
                    '</div>'
                );
            case 'gallery': {
                const inputId = uid('mlb_gal');
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<div class="row g-2">' +
                            '<div class="col-md-7">' +
                                '<div class="input-group input-group-sm">' +
                                    '<input type="text" id="' + inputId + '" class="form-control" data-rfield="url" placeholder="Image URL or path" value="' + esc(item.url || '') + '">' +
                                    '<button type="button" class="btn btn-outline-secondary btn-select-media" data-target="' + inputId + '" title="Media Library"><i class="fa-solid fa-images"></i></button>' +
                                '</div>' +
                            '</div>' +
                            '<div class="col-md-5"><input type="text" class="form-control form-control-sm" data-rfield="caption" placeholder="Caption (optional)" value="' + esc(item.caption || '') + '"></div>' +
                        '</div>' +
                    '</div>'
                );
            }
            case 'stats':
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<div class="row g-2">' +
                            '<div class="col-md-2"><input type="text" class="form-control form-control-sm" data-rfield="prefix" placeholder="Prefix" value="' + esc(item.prefix || '') + '"></div>' +
                            '<div class="col-md-3"><input type="text" class="form-control form-control-sm" data-rfield="value" placeholder="Value (e.g. 99)" value="' + esc(item.value || '') + '"></div>' +
                            '<div class="col-md-2"><input type="text" class="form-control form-control-sm" data-rfield="suffix" placeholder="Suffix (%)" value="' + esc(item.suffix || '') + '"></div>' +
                            '<div class="col-md-5"><input type="text" class="form-control form-control-sm" data-rfield="label" placeholder="KPI Label" value="' + esc(item.label || '') + '"></div>' +
                        '</div>' +
                    '</div>'
                );
            case 'process_steps':
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<div class="row g-2">' +
                            '<div class="col-md-2"><input type="text" class="form-control form-control-sm" data-rfield="step" placeholder="1" value="' + esc(item.step || '') + '"></div>' +
                            '<div class="col-md-4"><input type="text" class="form-control form-control-sm" data-rfield="title" placeholder="Step title" value="' + esc(item.title || '') + '"></div>' +
                            '<div class="col-md-6"><input type="text" class="form-control form-control-sm" data-rfield="description" placeholder="Step description" value="' + esc(item.description || '') + '"></div>' +
                        '</div>' +
                    '</div>'
                );
            case 'pricing':
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<div class="row g-2 mb-2">' +
                            '<div class="col-md-3"><input type="text" class="form-control form-control-sm" data-rfield="name" placeholder="Plan Name" value="' + esc(item.name || '') + '"></div>' +
                            '<div class="col-md-2"><input type="text" class="form-control form-control-sm" data-rfield="price" placeholder="$29" value="' + esc(item.price || '') + '"></div>' +
                            '<div class="col-md-2"><input type="text" class="form-control form-control-sm" data-rfield="period" placeholder="/mo" value="' + esc(item.period || '') + '"></div>' +
                            '<div class="col-md-3"><input type="text" class="form-control form-control-sm" data-rfield="description" placeholder="Short tagline" value="' + esc(item.description || '') + '"></div>' +
                            '<div class="col-md-2 d-flex align-items-center"><div class="form-check mb-0"><input class="form-check-input" type="checkbox" data-rfield="featured"' + (item.featured ? ' checked' : '') + '><label class="form-check-label small">Featured</label></div></div>' +
                        '</div>' +
                        '<div class="row g-2">' +
                            '<div class="col-md-6"><textarea class="form-control form-control-sm" rows="2" data-rfield="features" placeholder="One feature per line...">' + esc(item.features || '') + '</textarea></div>' +
                            '<div class="col-md-3"><input type="text" class="form-control form-control-sm" data-rfield="cta_text" placeholder="Button Label" value="' + esc(item.cta_text || '') + '"></div>' +
                            '<div class="col-md-3"><input type="text" class="form-control form-control-sm" data-rfield="cta_url" placeholder="Button URL" value="' + esc(item.cta_url || '') + '"></div>' +
                        '</div>' +
                    '</div>'
                );
            case 'faq':
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<input type="text" class="form-control form-control-sm mb-2" data-rfield="question" placeholder="Question" value="' + esc(item.question || '') + '">' +
                        '<textarea class="form-control form-control-sm" rows="2" data-rfield="answer" placeholder="Answer...">' + esc(item.answer || '') + '</textarea>' +
                    '</div>'
                );
            case 'tabs':
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<input type="text" class="form-control form-control-sm mb-2" data-rfield="label" placeholder="Tab Label" value="' + esc(item.label || '') + '">' +
                        '<textarea class="form-control form-control-sm" rows="2" data-rfield="content" placeholder="Tab content...">' + esc(item.content || '') + '</textarea>' +
                    '</div>'
                );
            case 'buttons': {
                const styles = [
                    { value: 'btn-primary', label: 'Primary' },
                    { value: 'btn-dark', label: 'Dark' },
                    { value: 'btn-success', label: 'Success' },
                    { value: 'btn-outline-primary', label: 'Outline Primary' },
                    { value: 'btn-outline-secondary', label: 'Outline Secondary' },
                    { value: 'btn-outline-dark', label: 'Outline Dark' }
                ];
                return (
                    '<div class="mlb-repeater-item pe-5">' + removeBtn +
                        '<div class="row g-2 align-items-center">' +
                            '<div class="col-md-3"><input type="text" class="form-control form-control-sm" data-rfield="label" placeholder="Button Text" value="' + esc(item.label || '') + '"></div>' +
                            '<div class="col-md-4"><input type="text" class="form-control form-control-sm" data-rfield="url" placeholder="https://..." value="' + esc(item.url || '') + '"></div>' +
                            '<div class="col-md-3"><select class="form-select form-select-sm" data-rfield="style">' + selectOptions(styles, item.style || 'btn-primary') + '</select></div>' +
                            '<div class="col-md-2"><div class="form-check mb-0"><input class="form-check-input" type="checkbox" data-rfield="new_tab"' + (item.new_tab ? ' checked' : '') + '><label class="form-check-label small">New Tab</label></div></div>' +
                        '</div>' +
                    '</div>'
                );
            }
            default:
                return '';
        }
    }

    function renderBlockFields(b) {
        const type = b.type;
        switch (type) {
            case 'hero':
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-4"><label class="form-label">Badge / Eyebrow</label><input type="text" class="form-control form-control-sm" data-field="badge" placeholder="e.g. New Release" value="' + esc(b.badge) + '"></div>' +
                        '<div class="col-md-8"><label class="form-label">Hero Headline</label><input type="text" class="form-control form-control-sm" data-field="title" placeholder="Main hero headline..." value="' + esc(b.title) + '"></div>' +
                    '</div>' +
                    '<div class="mb-2"><label class="form-label">Subtitle</label><textarea class="form-control form-control-sm" rows="2" data-field="subtitle" placeholder="Supporting subtitle text...">' + esc(b.subtitle) + '</textarea></div>' +
                    mediaInputHtml('image', b.image, 'Background image URL / path', 'Background Image') +
                    '<div class="row g-2">' +
                        '<div class="col-md-3"><label class="form-label">CTA Label</label><input type="text" class="form-control form-control-sm" data-field="cta_text" value="' + esc(b.cta_text) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">CTA URL</label><input type="text" class="form-control form-control-sm" data-field="cta_url" value="' + esc(b.cta_url) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Alignment</label><select class="form-select form-select-sm" data-field="align">' + selectOptions([{ value: 'start', label: 'Left' }, { value: 'center', label: 'Center' }, { value: 'end', label: 'Right' }], b.align || 'center') + '</select></div>' +
                        '<div class="col-md-3"><label class="form-label">Overlay Style</label><select class="form-select form-select-sm" data-field="overlay">' + selectOptions([{ value: 'dark', label: 'Dark' }, { value: 'gradient', label: 'Gradient' }, { value: 'light', label: 'Light' }], b.overlay || 'dark') + '</select></div>' +
                    '</div>'
                );

            case 'heading':
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-6"><label class="form-label">Heading Text</label><input type="text" class="form-control form-control-sm" data-field="title" placeholder="Section heading..." value="' + esc(b.title) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Tag</label><select class="form-select form-select-sm" data-field="size">' + selectOptions([{ value: 'h1', label: 'H1' }, { value: 'h2', label: 'H2' }, { value: 'h3', label: 'H3' }, { value: 'h4', label: 'H4' }], b.size || 'h2') + '</select></div>' +
                        '<div class="col-md-3"><label class="form-label">Align</label><select class="form-select form-select-sm" data-field="align">' + selectOptions([{ value: 'start', label: 'Left' }, { value: 'center', label: 'Center' }, { value: 'end', label: 'Right' }], b.align || 'start') + '</select></div>' +
                    '</div>' +
                    '<div><label class="form-label">Subtitle (optional)</label><input type="text" class="form-control form-control-sm" data-field="subtitle" placeholder="Optional supporting line..." value="' + esc(b.subtitle) + '"></div>'
                );

            case 'rich_text':
                return (
                    '<div><label class="form-label">Rich Text / HTML Content</label><textarea class="form-control form-control-sm" rows="4" data-field="content" placeholder="Enter paragraph or HTML content...">' + esc(b.content) + '</textarea></div>'
                );

            case 'quote':
                return (
                    '<div class="mb-2"><label class="form-label">Quote Text</label><textarea class="form-control form-control-sm" rows="2" data-field="quote" placeholder="Enter quote...">' + esc(b.quote) + '</textarea></div>' +
                    '<div class="row g-2">' +
                        '<div class="col-md-4"><label class="form-label">Author</label><input type="text" class="form-control form-control-sm" data-field="author" value="' + esc(b.author) + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Role / Source</label><input type="text" class="form-control form-control-sm" data-field="role" value="' + esc(b.role) + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Style</label><select class="form-select form-select-sm" data-field="style">' + selectOptions([{ value: 'accent', label: 'Accent Bar' }, { value: 'card', label: 'Elevated Card' }, { value: 'minimal', label: 'Minimal' }], b.style || 'accent') + '</select></div>' +
                    '</div>'
                );

            case 'testimonial':
                return (
                    '<div class="mb-2"><label class="form-label">Testimonial Quote</label><textarea class="form-control form-control-sm" rows="2" data-field="quote" placeholder="Customer feedback...">' + esc(b.quote) + '</textarea></div>' +
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-4"><label class="form-label">Author Name</label><input type="text" class="form-control form-control-sm" data-field="author" value="' + esc(b.author) + '"></div>' +
                        '<div class="col-md-5"><label class="form-label">Role / Company</label><input type="text" class="form-control form-control-sm" data-field="role" value="' + esc(b.role) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Rating</label><select class="form-select form-select-sm" data-field="rating">' + selectOptions(['5', '4', '3', '2', '1'], b.rating || '5') + '</select></div>' +
                    '</div>' +
                    mediaInputHtml('avatar', b.avatar, 'Avatar image URL (optional)', 'Author Avatar')
                );

            case 'notice':
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-8"><label class="form-label">Notice Title</label><input type="text" class="form-control form-control-sm" data-field="title" value="' + esc(b.title) + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Type</label><select class="form-select form-select-sm" data-field="variant">' + selectOptions([{ value: 'info', label: 'Info' }, { value: 'tip', label: 'Tip' }, { value: 'success', label: 'Success' }, { value: 'warning', label: 'Warning' }, { value: 'danger', label: 'Danger' }], b.variant || 'info') + '</select></div>' +
                    '</div>' +
                    '<div><label class="form-label">Message</label><textarea class="form-control form-control-sm" rows="2" data-field="content" placeholder="Notice content...">' + esc(b.content) + '</textarea></div>'
                );

            case 'checklist': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [{ text: '', checked: true }])
                    .map(it => renderRepeaterRow('checklist', it)).join('');
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-8"><label class="form-label">Heading (optional)</label><input type="text" class="form-control form-control-sm" data-field="title" value="' + esc(b.title) + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Columns</label><select class="form-select form-select-sm" data-field="columns">' + selectOptions([{ value: '1', label: '1 Column' }, { value: '2', label: '2 Columns' }], b.columns || '1') + '</select></div>' +
                    '</div>' +
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="checklist"><i class="fa-solid fa-plus me-1"></i> Add Item</button>'
                );
            }

            case 'spotlight':
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-4"><label class="form-label">Eyebrow</label><input type="text" class="form-control form-control-sm" data-field="eyebrow" value="' + esc(b.eyebrow) + '"></div>' +
                        '<div class="col-md-5"><label class="form-label">Title</label><input type="text" class="form-control form-control-sm" data-field="title" value="' + esc(b.title) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Theme</label><select class="form-select form-select-sm" data-field="theme">' + selectOptions([{ value: 'light', label: 'Light' }, { value: 'dark', label: 'Dark' }, { value: 'primary', label: 'Primary' }], b.theme || 'light') + '</select></div>' +
                    '</div>' +
                    '<div class="mb-2"><label class="form-label">Content</label><textarea class="form-control form-control-sm" rows="2" data-field="content">' + esc(b.content) + '</textarea></div>' +
                    mediaInputHtml('image', b.image, 'Spotlight image URL (optional)', 'Spotlight Image') +
                    '<div class="row g-2">' +
                        '<div class="col-md-6"><label class="form-label">CTA Label</label><input type="text" class="form-control form-control-sm" data-field="cta_text" value="' + esc(b.cta_text) + '"></div>' +
                        '<div class="col-md-6"><label class="form-label">CTA URL</label><input type="text" class="form-control form-control-sm" data-field="cta_url" value="' + esc(b.cta_url) + '"></div>' +
                    '</div>'
                );

            case 'code':
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-6"><label class="form-label">Filename</label><input type="text" class="form-control form-control-sm" data-field="filename" value="' + esc(b.filename) + '"></div>' +
                        '<div class="col-md-6"><label class="form-label">Language</label><input type="text" class="form-control form-control-sm" data-field="language" placeholder="php, js, html, css, sql..." value="' + esc(b.language) + '"></div>' +
                    '</div>' +
                    '<div><label class="form-label">Code Snippet</label><textarea class="form-control form-control-sm font-monospace" rows="4" data-field="code" placeholder="Paste code here...">' + esc(b.code) + '</textarea></div>'
                );

            case 'divider':
                return (
                    '<div class="row g-2">' +
                        '<div class="col-md-4"><label class="form-label">Line Style</label><select class="form-select form-select-sm" data-field="style">' + selectOptions([{ value: 'solid', label: 'Solid' }, { value: 'dashed', label: 'Dashed' }, { value: 'dotted', label: 'Dotted' }, { value: 'gradient', label: 'Gradient' }], b.style || 'solid') + '</select></div>' +
                        '<div class="col-md-4"><label class="form-label">Spacing</label><select class="form-select form-select-sm" data-field="spacing">' + selectOptions([{ value: 'sm', label: 'Compact' }, { value: 'md', label: 'Normal' }, { value: 'lg', label: 'Large' }], b.spacing || 'md') + '</select></div>' +
                        '<div class="col-md-4"><label class="form-label">Center Label (optional)</label><input type="text" class="form-control form-control-sm" data-field="label" placeholder="e.g. Section 2" value="' + esc(b.label) + '"></div>' +
                    '</div>'
                );

            case 'image':
                return (
                    mediaInputHtml('url', b.url, 'Image URL or path', 'Image Asset') +
                    '<div class="row g-2">' +
                        '<div class="col-md-4"><label class="form-label">Alt Text</label><input type="text" class="form-control form-control-sm" data-field="alt" value="' + esc(b.alt) + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Caption</label><input type="text" class="form-control form-control-sm" data-field="caption" value="' + esc(b.caption) + '"></div>' +
                        '<div class="col-md-2"><label class="form-label">Width</label><select class="form-select form-select-sm" data-field="width">' + selectOptions([{ value: 'full', label: 'Full' }, { value: 'medium', label: '75%' }, { value: 'small', label: '50%' }], b.width || 'full') + '</select></div>' +
                        '<div class="col-md-2"><label class="form-label">Rounded</label><select class="form-select form-select-sm" data-field="rounded">' + selectOptions([{ value: '1', label: 'Yes' }, { value: '0', label: 'No' }], b.rounded || '1') + '</select></div>' +
                    '</div>'
                );

            case 'split_media':
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-4"><label class="form-label">Media Position</label><select class="form-select form-select-sm" data-field="media_position">' + selectOptions([{ value: 'left', label: 'Image Left' }, { value: 'right', label: 'Image Right' }], b.media_position || 'left') + '</select></div>' +
                        '<div class="col-md-4"><label class="form-label">Eyebrow</label><input type="text" class="form-control form-control-sm" data-field="eyebrow" value="' + esc(b.eyebrow) + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Alt Text</label><input type="text" class="form-control form-control-sm" data-field="alt" value="' + esc(b.alt) + '"></div>' +
                    '</div>' +
                    mediaInputHtml('image', b.image, 'Image URL / path', 'Media Image') +
                    '<div class="mb-2"><label class="form-label">Heading</label><input type="text" class="form-control form-control-sm" data-field="title" value="' + esc(b.title) + '"></div>' +
                    '<div class="mb-2"><label class="form-label">Body Copy</label><textarea class="form-control form-control-sm" rows="2" data-field="content">' + esc(b.content) + '</textarea></div>' +
                    '<div class="row g-2">' +
                        '<div class="col-md-6"><label class="form-label">CTA Label</label><input type="text" class="form-control form-control-sm" data-field="cta_text" value="' + esc(b.cta_text) + '"></div>' +
                        '<div class="col-md-6"><label class="form-label">CTA URL</label><input type="text" class="form-control form-control-sm" data-field="cta_url" value="' + esc(b.cta_url) + '"></div>' +
                    '</div>'
                );

            case 'before_after':
                return (
                    '<div class="row g-2">' +
                        '<div class="col-md-6">' + mediaInputHtml('before_image', b.before_image, 'Before image path', 'Before Image') + '</div>' +
                        '<div class="col-md-6">' + mediaInputHtml('after_image', b.after_image, 'After image path', 'After Image') + '</div>' +
                    '</div>' +
                    '<div class="row g-2">' +
                        '<div class="col-md-3"><label class="form-label">Before Label</label><input type="text" class="form-control form-control-sm" data-field="before_label" value="' + esc(b.before_label || 'Before') + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">After Label</label><input type="text" class="form-control form-control-sm" data-field="after_label" value="' + esc(b.after_label || 'After') + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Caption</label><input type="text" class="form-control form-control-sm" data-field="caption" value="' + esc(b.caption) + '"></div>' +
                        '<div class="col-md-2"><label class="form-label">Start %</label><input type="number" min="5" max="95" class="form-control form-control-sm" data-field="initial_position" value="' + esc(b.initial_position || '50') + '"></div>' +
                    '</div>'
                );

            case 'columns':
                return (
                    '<div class="mb-2"><label class="form-label">Column Count</label><select class="form-select form-select-sm w-auto mlb-col-count" data-field="col_count">' + selectOptions([{ value: '2', label: '2 Columns' }, { value: '3', label: '3 Columns' }], b.col_count || '2') + '</select></div>' +
                    '<div class="row g-2">' +
                        '<div class="col-md-6"><label class="form-label">Column 1</label><textarea class="form-control form-control-sm" rows="3" data-field="col1">' + esc(b.col1) + '</textarea></div>' +
                        '<div class="col-md-6"><label class="form-label">Column 2</label><textarea class="form-control form-control-sm" rows="3" data-field="col2">' + esc(b.col2) + '</textarea></div>' +
                        '<div class="col-md-12 mlb-col3-wrap" style="' + (String(b.col_count) === '3' ? '' : 'display:none;') + '"><label class="form-label">Column 3</label><textarea class="form-control form-control-sm" rows="3" data-field="col3">' + esc(b.col3) + '</textarea></div>' +
                    '</div>'
                );

            case 'feature_grid': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [{ icon: 'fa-solid fa-bolt', title: '', description: '' }])
                    .map(it => renderRepeaterRow('feature_grid', it)).join('');
                return (
                    '<div class="mb-2"><label class="form-label">Grid Columns</label><select class="form-select form-select-sm w-auto" data-field="columns">' + selectOptions(['2', '3', '4'], b.columns || '3') + '</select></div>' +
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="feature_grid"><i class="fa-solid fa-plus me-1"></i> Add Feature</button>'
                );
            }

            case 'gallery': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [{ url: '', caption: '' }])
                    .map(it => renderRepeaterRow('gallery', it)).join('');
                return (
                    '<div class="mb-2"><label class="form-label">Gallery Columns</label><select class="form-select form-select-sm w-auto" data-field="columns">' + selectOptions(['2', '3', '4'], b.columns || '3') + '</select></div>' +
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="gallery"><i class="fa-solid fa-plus me-1"></i> Add Image</button>'
                );
            }

            case 'video':
                return (
                    mediaInputHtml('url', b.url, 'YouTube, Vimeo, or MP4 video URL', 'Video URL / Asset') +
                    '<div class="row g-2">' +
                        '<div class="col-md-4"><label class="form-label">Title</label><input type="text" class="form-control form-control-sm" data-field="title" value="' + esc(b.title) + '"></div>' +
                        '<div class="col-md-5"><label class="form-label">Caption</label><input type="text" class="form-control form-control-sm" data-field="caption" value="' + esc(b.caption) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Aspect Ratio</label><select class="form-select form-select-sm" data-field="aspect">' + selectOptions([{ value: '16x9', label: '16:9' }, { value: '4x3', label: '4:3' }, { value: '1x1', label: '1:1' }], b.aspect || '16x9') + '</select></div>' +
                    '</div>'
                );

            case 'stats': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [{ value: '', label: '', prefix: '', suffix: '' }])
                    .map(it => renderRepeaterRow('stats', it)).join('');
                return (
                    '<div class="mb-2"><label class="form-label">Columns</label><select class="form-select form-select-sm w-auto" data-field="columns">' + selectOptions(['2', '3', '4'], b.columns || '3') + '</select></div>' +
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="stats"><i class="fa-solid fa-plus me-1"></i> Add KPI Stat</button>'
                );
            }

            case 'process_steps': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [{ step: '1', title: '', description: '' }])
                    .map(it => renderRepeaterRow('process_steps', it)).join('');
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-8"><label class="form-label">Section Title</label><input type="text" class="form-control form-control-sm" data-field="title" value="' + esc(b.title) + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Layout</label><select class="form-select form-select-sm" data-field="layout">' + selectOptions([{ value: 'horizontal', label: 'Horizontal Cards' }, { value: 'vertical', label: 'Vertical Steps' }], b.layout || 'horizontal') + '</select></div>' +
                    '</div>' +
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="process_steps"><i class="fa-solid fa-plus me-1"></i> Add Step</button>'
                );
            }

            case 'pricing': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [defaultBlockData('pricing').items[0]])
                    .map(it => renderRepeaterRow('pricing', it)).join('');
                return (
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="pricing"><i class="fa-solid fa-plus me-1"></i> Add Pricing Tier</button>'
                );
            }

            case 'faq': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [{ question: '', answer: '' }])
                    .map(it => renderRepeaterRow('faq', it)).join('');
                return (
                    '<div class="mb-2"><label class="form-label">FAQ Heading</label><input type="text" class="form-control form-control-sm" data-field="title" value="' + esc(b.title) + '"></div>' +
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="faq"><i class="fa-solid fa-plus me-1"></i> Add Question</button>'
                );
            }

            case 'tabs': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [{ label: 'Tab 1', content: '' }])
                    .map(it => renderRepeaterRow('tabs', it)).join('');
                return (
                    '<div class="mb-2"><label class="form-label">Tab Style</label><select class="form-select form-select-sm w-auto" data-field="style">' + selectOptions([{ value: 'tabs', label: 'Standard Tabs' }, { value: 'pills', label: 'Pills' }], b.style || 'tabs') + '</select></div>' +
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="tabs"><i class="fa-solid fa-plus me-1"></i> Add Tab</button>'
                );
            }

            case 'table':
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-8"><label class="form-label">Table Caption (optional)</label><input type="text" class="form-control form-control-sm" data-field="caption" value="' + esc(b.caption) + '"></div>' +
                        '<div class="col-md-4"><label class="form-label">Striped Rows</label><select class="form-select form-select-sm" data-field="striped">' + selectOptions([{ value: '1', label: 'Yes' }, { value: '0', label: 'No' }], b.striped || '1') + '</select></div>' +
                    '</div>' +
                    '<div class="mb-2"><label class="form-label">Headers (separate with | )</label><input type="text" class="form-control form-control-sm" data-field="headers" placeholder="Col 1 | Col 2 | Col 3" value="' + esc(b.headers) + '"></div>' +
                    '<div><label class="form-label">Rows (one row per line, cells separated by | )</label><textarea class="form-control form-control-sm font-monospace" rows="3" data-field="rows" placeholder="A1 | B1 | C1">' + esc(b.rows) + '</textarea></div>'
                );

            case 'callout':
                return (
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-md-4"><label class="form-label">Eyebrow</label><input type="text" class="form-control form-control-sm" data-field="eyebrow" value="' + esc(b.eyebrow) + '"></div>' +
                        '<div class="col-md-5"><label class="form-label">Headline</label><input type="text" class="form-control form-control-sm" data-field="title" value="' + esc(b.title) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Theme</label><select class="form-select form-select-sm" data-field="theme">' + selectOptions([{ value: 'dark', label: 'Dark' }, { value: 'primary', label: 'Primary' }, { value: 'soft', label: 'Soft Light' }], b.theme || 'dark') + '</select></div>' +
                    '</div>' +
                    '<div class="mb-2"><label class="form-label">Description</label><textarea class="form-control form-control-sm" rows="2" data-field="description">' + esc(b.description) + '</textarea></div>' +
                    '<div class="row g-2">' +
                        '<div class="col-md-3"><label class="form-label">Primary CTA</label><input type="text" class="form-control form-control-sm" data-field="cta_text" value="' + esc(b.cta_text) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Primary URL</label><input type="text" class="form-control form-control-sm" data-field="cta_url" value="' + esc(b.cta_url) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Secondary CTA</label><input type="text" class="form-control form-control-sm" data-field="secondary_text" value="' + esc(b.secondary_text) + '"></div>' +
                        '<div class="col-md-3"><label class="form-label">Secondary URL</label><input type="text" class="form-control form-control-sm" data-field="secondary_url" value="' + esc(b.secondary_url) + '"></div>' +
                    '</div>'
                );

            case 'buttons': {
                const rows = (Array.isArray(b.items) && b.items.length ? b.items : [{ label: '', url: '#', style: 'btn-primary', new_tab: false }])
                    .map(it => renderRepeaterRow('buttons', it)).join('');
                return (
                    '<div class="mb-2"><label class="form-label">Alignment</label><select class="form-select form-select-sm w-auto" data-field="align">' + selectOptions([{ value: 'start', label: 'Left' }, { value: 'center', label: 'Center' }, { value: 'end', label: 'Right' }], b.align || 'start') + '</select></div>' +
                    '<div class="mlb-repeater-list" data-repeater="items">' + rows + '</div>' +
                    '<button type="button" class="btn btn-sm btn-outline-primary mlb-add-repeater" data-type="buttons"><i class="fa-solid fa-plus me-1"></i> Add Button</button>'
                );
            }

            default:
                return '<div><label class="form-label">Raw Content</label><textarea class="form-control form-control-sm font-monospace" rows="4" data-field="content">' + esc(b.content || b.code || '') + '</textarea></div>';
        }
    }

    function renderSpacingPanel(b) {
        const val = function (k) {
            return (b[k] !== undefined && b[k] !== null && String(b[k]).trim() !== '') ? esc(String(b[k]).trim()) : '';
        };
        return '' +
            '<div class="mlb-spacing-panel d-none mb-3">' +
                '<div class="row g-2 align-items-end">' +
                    '<div class="col-12 col-lg-6">' +
                        '<div class="mlb-spacing-group-label"><i class="fa-solid fa-up-down-left-right me-1"></i> Margin (px, rem, %, auto)</div>' +
                        '<div class="row g-2">' +
                            '<div class="col-3"><label class="form-label mb-0">Top</label><input type="text" class="form-control form-control-sm mlb-spacing-input" data-field="margin_top" placeholder="auto" value="' + val('margin_top') + '"></div>' +
                            '<div class="col-3"><label class="form-label mb-0">Bottom</label><input type="text" class="form-control form-control-sm mlb-spacing-input" data-field="margin_bottom" placeholder="auto" value="' + val('margin_bottom') + '"></div>' +
                            '<div class="col-3"><label class="form-label mb-0">Left</label><input type="text" class="form-control form-control-sm mlb-spacing-input" data-field="margin_left" placeholder="auto" value="' + val('margin_left') + '"></div>' +
                            '<div class="col-3"><label class="form-label mb-0">Right</label><input type="text" class="form-control form-control-sm mlb-spacing-input" data-field="margin_right" placeholder="auto" value="' + val('margin_right') + '"></div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="col-12 col-lg-6">' +
                        '<div class="mlb-spacing-group-label"><i class="fa-regular fa-square me-1"></i> Padding (px, rem, %)</div>' +
                        '<div class="row g-2">' +
                            '<div class="col-3"><label class="form-label mb-0">Top</label><input type="text" class="form-control form-control-sm mlb-spacing-input" data-field="padding_top" placeholder="0" value="' + val('padding_top') + '"></div>' +
                            '<div class="col-3"><label class="form-label mb-0">Bottom</label><input type="text" class="form-control form-control-sm mlb-spacing-input" data-field="padding_bottom" placeholder="0" value="' + val('padding_bottom') + '"></div>' +
                            '<div class="col-3"><label class="form-label mb-0">Left</label><input type="text" class="form-control form-control-sm mlb-spacing-input" data-field="padding_left" placeholder="0" value="' + val('padding_left') + '"></div>' +
                            '<div class="col-3"><label class="form-label mb-0">Right</label><input type="text" class="form-control form-control-sm mlb-spacing-input" data-field="padding_right" placeholder="0" value="' + val('padding_right') + '"></div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
    }

    function createBlockCard(blockData) {
        const b = normalizeLegacyBlock(blockData) || defaultBlockData('rich_text');
        const meta = ELEMENT_META[b.type] || { label: b.type, icon: 'fa-solid fa-cube' };
        const hasSpacing = ['margin_top', 'margin_bottom', 'margin_left', 'margin_right', 'padding_top', 'padding_bottom', 'padding_left', 'padding_right'].some(function (k) {
            return b[k] !== undefined && b[k] !== null && String(b[k]).trim() !== '';
        });

        const html =
            '<div class="mlb-block-card" draggable="true" data-type="' + esc(b.type) + '">' +
                '<div class="mlb-block-header">' +
                    '<div class="d-flex align-items-center gap-2">' +
                        '<span class="mlb-drag-handle" title="Drag to reorder"><i class="fa-solid fa-grip-vertical"></i></span>' +
                        '<span class="mlb-block-badge"><i class="' + esc(meta.icon) + '"></i> ' + esc(meta.label) + '</span>' +
                    '</div>' +
                    '<div class="mlb-block-controls">' +
                        '<select class="form-select form-select-sm mlb-wow-select" data-field="container_mode" title="Container Width">' +
                            selectOptions(CONTAINER_MODES, b.container_mode || '') +
                        '</select>' +
                        '<button type="button" class="btn btn-sm ' + (hasSpacing ? 'btn-outline-primary' : 'btn-light') + ' border mlb-toggle-spacing" title="Margin &amp; Padding"><i class="fa-solid fa-arrows-up-down-left-right"></i></button>' +
                        '<select class="form-select form-select-sm mlb-wow-select" data-field="wow_animation" title="WOW Scroll Animation">' +
                            selectOptions(WOW_ANIMATIONS, b.wow_animation || '') +
                        '</select>' +
                        '<select class="form-select form-select-sm mlb-wow-select" data-field="wow_delay" title="Animation Delay">' +
                            selectOptions(WOW_DELAYS, b.wow_delay || '') +
                        '</select>' +
                        '<button type="button" class="btn btn-sm btn-light border mlb-move-up" title="Move Up"><i class="fa-solid fa-arrow-up"></i></button>' +
                        '<button type="button" class="btn btn-sm btn-light border mlb-move-down" title="Move Down"><i class="fa-solid fa-arrow-down"></i></button>' +
                        '<button type="button" class="btn btn-sm btn-light border mlb-duplicate" title="Duplicate Block"><i class="fa-regular fa-copy"></i></button>' +
                        '<button type="button" class="btn btn-sm btn-light border mlb-toggle-collapse" title="Collapse / Expand"><i class="fa-solid fa-chevron-up"></i></button>' +
                        '<button type="button" class="btn btn-sm btn-outline-danger mlb-remove-block" title="Remove Block"><i class="fa-solid fa-trash-can"></i></button>' +
                    '</div>' +
                '</div>' +
                '<div class="mlb-block-body">' +
                    renderSpacingPanel(b) +
                    renderBlockFields(b) +
                '</div>' +
            '</div>';

        return $(html);
    }

    function serializeCard($card) {
        const data = { type: $card.attr('data-type') };

        $card.find('[data-field]').each(function () {
            const $el = $(this);
            const key = $el.attr('data-field');
            if ($el.is(':checkbox')) {
                data[key] = $el.is(':checked');
            } else {
                data[key] = $el.val();
            }
        });

        $card.find('[data-repeater]').each(function () {
            const $list = $(this);
            const key = $list.attr('data-repeater');
            const items = [];
            $list.children('.mlb-repeater-item').each(function () {
                const itemObj = {};
                $(this).find('[data-rfield]').each(function () {
                    const $f = $(this);
                    const rk = $f.attr('data-rfield');
                    itemObj[rk] = $f.is(':checkbox') ? $f.is(':checked') : $f.val();
                });
                items.push(itemObj);
            });
            data[key] = items;
        });

        return data;
    }

    window.ModularLayoutBuilder = {
        init: function (options) {
            const opts = Object.assign({
                modeInput: '#editor_mode',
                blocksInput: '#page_blocks_json',
                summernotePane: '#mlbSummernotePane',
                builderPane: '#mlbBuilderPane',
                paletteContainer: '#mlbPaletteContainer',
                canvasList: '#mlbCanvasList',
                canvasArea: '#mlbCanvasArea',
                emptyState: '#mlbEmptyState',
                initialMode: 'summernote',
                initialBlocks: []
            }, options || {});

            const $modeInput = $(opts.modeInput);
            const $blocksInput = $(opts.blocksInput);
            const $summernotePane = $(opts.summernotePane);
            const $builderPane = $(opts.builderPane);
            const $palette = $(opts.paletteContainer);
            const $canvasList = $(opts.canvasList);
            const $canvasArea = $(opts.canvasArea);
            const $emptyState = $(opts.emptyState);

            function syncEmptyState() {
                const count = $canvasList.children('.mlb-block-card').length;
                if (count > 0) {
                    $emptyState.hide();
                    $canvasArea.addClass('has-blocks');
                } else {
                    $emptyState.show();
                    $canvasArea.removeClass('has-blocks');
                }
            }

            function setMode(mode) {
                const normalized = mode === 'builder' ? 'builder' : 'summernote';
                $modeInput.val(normalized);
                $('.mlb-mode-btn').removeClass('active');
                $('.mlb-mode-btn[data-mode="' + normalized + '"]').addClass('active');

                if (normalized === 'builder') {
                    $summernotePane.hide();
                    $builderPane.show();
                } else {
                    $builderPane.hide();
                    $summernotePane.show();
                }
            }

            // Render categorized 25-element palette
            let paletteHtml = '';
            PALETTE_GROUPS.forEach(group => {
                paletteHtml += '<div class="mlb-palette-group">';
                paletteHtml += '<div class="mlb-palette-group-label">' + esc(group.label) + '</div>';
                paletteHtml += '<div class="mlb-palette-chips">';
                group.items.forEach(item => {
                    paletteHtml +=
                        '<button type="button" class="mlb-palette-chip" data-add-block="' + esc(item.type) + '">' +
                            '<i class="' + esc(item.icon) + '"></i>' +
                            '<span>' + esc(item.label) + '</span>' +
                        '</button>';
                });
                paletteHtml += '</div></div>';
            });
            $palette.html(paletteHtml);

            // Load initial blocks
            if (Array.isArray(opts.initialBlocks) && opts.initialBlocks.length > 0) {
                opts.initialBlocks.forEach(block => {
                    $canvasList.append(createBlockCard(block));
                });
            }
            syncEmptyState();
            setMode(opts.initialMode);

            // Mode switcher events
            $(document).on('click', '.mlb-mode-btn', function () {
                setMode($(this).attr('data-mode'));
            });

            // Add block from palette
            $palette.on('click', '.mlb-palette-chip', function () {
                const type = $(this).attr('data-add-block');
                const $card = createBlockCard(defaultBlockData(type));
                $canvasList.append($card);
                syncEmptyState();
                $card[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });

            // Block actions
            $canvasList.on('click', '.mlb-remove-block', function () {
                $(this).closest('.mlb-block-card').remove();
                syncEmptyState();
            });

            $canvasList.on('click', '.mlb-move-up', function () {
                const $card = $(this).closest('.mlb-block-card');
                const $prev = $card.prev('.mlb-block-card');
                if ($prev.length) {
                    $card.insertBefore($prev);
                }
            });

            $canvasList.on('click', '.mlb-move-down', function () {
                const $card = $(this).closest('.mlb-block-card');
                const $next = $card.next('.mlb-block-card');
                if ($next.length) {
                    $card.insertAfter($next);
                }
            });

            $canvasList.on('click', '.mlb-duplicate', function () {
                const $card = $(this).closest('.mlb-block-card');
                const clonedData = serializeCard($card);
                const $clone = createBlockCard(clonedData);
                $clone.insertAfter($card);
                syncEmptyState();
            });

            $canvasList.on('click', '.mlb-toggle-collapse', function () {
                const $card = $(this).closest('.mlb-block-card');
                $card.toggleClass('collapsed');
                const $icon = $(this).find('i');
                $icon.toggleClass('fa-chevron-up fa-chevron-down');
            });

            $canvasList.on('click', '.mlb-toggle-spacing', function () {
                const $card = $(this).closest('.mlb-block-card');
                if ($card.hasClass('collapsed')) {
                    $card.removeClass('collapsed');
                    $card.find('.mlb-toggle-collapse i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
                }
                $card.find('.mlb-spacing-panel').toggleClass('d-none');
            });

            $canvasList.on('input change', '.mlb-spacing-input', function () {
                const $card = $(this).closest('.mlb-block-card');
                let anyVal = false;
                $card.find('.mlb-spacing-input').each(function () {
                    if (String($(this).val() || '').trim() !== '') {
                        anyVal = true;
                    }
                });
                $card.find('.mlb-toggle-spacing')
                    .toggleClass('btn-outline-primary', anyVal)
                    .toggleClass('btn-light', !anyVal);
            });

            // Columns 2 vs 3 toggle
            $canvasList.on('change', '.mlb-col-count', function () {
                const $body = $(this).closest('.mlb-block-body');
                if ($(this).val() === '3') {
                    $body.find('.mlb-col3-wrap').show();
                } else {
                    $body.find('.mlb-col3-wrap').hide();
                }
            });

            // Repeater add/remove
            $canvasList.on('click', '.mlb-add-repeater', function () {
                const type = $(this).attr('data-type');
                const $list = $(this).prev('.mlb-repeater-list');
                const nextStep = $list.children().length + 1;
                const seed = type === 'process_steps' ? { step: String(nextStep) } : {};
                $list.append(renderRepeaterRow(type, seed));
            });

            $canvasList.on('click', '.mlb-repeater-remove', function () {
                const $list = $(this).closest('.mlb-repeater-list');
                if ($list.children().length > 1) {
                    $(this).closest('.mlb-repeater-item').remove();
                }
            });

            // HTML5 Drag & Drop reordering
            let draggedEl = null;
            $canvasList.on('dragstart', '.mlb-block-card', function (e) {
                if ($(e.target).is('input, textarea, select, button')) {
                    e.preventDefault();
                    return;
                }
                draggedEl = this;
                $(this).addClass('dragging');
                if (e.originalEvent && e.originalEvent.dataTransfer) {
                    e.originalEvent.dataTransfer.effectAllowed = 'move';
                    e.originalEvent.dataTransfer.setData('text/plain', '');
                }
            });

            $canvasList.on('dragend', '.mlb-block-card', function () {
                $(this).removeClass('dragging');
                $canvasList.find('.mlb-block-card').removeClass('drag-over');
                draggedEl = null;
            });

            $canvasList.on('dragover', '.mlb-block-card', function (e) {
                e.preventDefault();
                if (!draggedEl || draggedEl === this) {
                    return;
                }
                $canvasList.find('.mlb-block-card').removeClass('drag-over');
                $(this).addClass('drag-over');
            });

            $canvasList.on('drop', '.mlb-block-card', function (e) {
                e.preventDefault();
                $(this).removeClass('drag-over');
                if (!draggedEl || draggedEl === this) {
                    return;
                }
                const rect = this.getBoundingClientRect();
                const offsetY = e.originalEvent.clientY - rect.top;
                if (offsetY < rect.height / 2) {
                    $(draggedEl).insertBefore(this);
                } else {
                    $(draggedEl).insertAfter(this);
                }
            });

            return {
                serialize: function () {
                    const blocks = [];
                    $canvasList.children('.mlb-block-card').each(function () {
                        blocks.push(serializeCard($(this)));
                    });
                    const json = JSON.stringify(blocks);
                    $blocksInput.val(json);
                    return blocks;
                },
                getMode: function () {
                    return $modeInput.val();
                },
                setMode: setMode
            };
        }
    };
})(window, window.jQuery);
