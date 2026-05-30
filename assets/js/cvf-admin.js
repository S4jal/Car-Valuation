(function ($) {
    'use strict';

    $(document).ready(function () {

        // ---- Color Pickers with live preview ----
        $('.cvf-color-picker').each(function () {
            $(this).wpColorPicker({
                change: function () {
                    setTimeout(updatePreview, 50);
                },
                clear: function () {
                    setTimeout(updatePreview, 50);
                }
            });
        });

        // ---- Range / Number inputs ----
        $('.cvf-range-live').on('input', function () {
            var name = this.name;
            $('.cvf-range-value[data-for="' + name + '"]').text(this.value + 'px');
            updatePreview();
        });

        $('.cvf-number-input').on('input change', updatePreview);
        $('textarea[name="cvf_form_title"], textarea[name="cvf_form_subtitle"], input[name="cvf_button_label"]').on('input change', updatePreview);

        // ---- Collapsible group panels ----
        $('.cvf-design-group-header').on('click', function () {
            var group = $(this).closest('.cvf-design-group');
            var open = group.toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', open ? 'true' : 'false');
        });

        // ---- Expand / Collapse all ----
        $('.cvf-group-toggle-all').on('click', function () {
            var action = $(this).data('action');
            $('.cvf-design-group').each(function () {
                if (action === 'expand') {
                    $(this).addClass('is-open');
                    $(this).find('.cvf-design-group-header').attr('aria-expanded', 'true');
                } else {
                    $(this).removeClass('is-open');
                    $(this).find('.cvf-design-group-header').attr('aria-expanded', 'false');
                }
            });
        });

        // ---- Per-group reset ----
        $('.cvf-group-reset').on('click', function (e) {
            e.preventDefault();
            var groupKey = $(this).data('group');
            var group = $('.cvf-design-group[data-group="' + groupKey + '"]');

            group.find('.cvf-color-picker').each(function () {
                var $input = $(this);
                var def = $input.data('default');
                if (def) {
                    $input.val(def);
                    if ($input.wpColorPicker) {
                        try {
                            $input.wpColorPicker('color', def);
                        } catch (e) {}
                    }
                }
            });

            group.find('.cvf-range-live, .cvf-number-input').each(function () {
                var $input = $(this);
                var def = $input.data('default');
                if (typeof def !== 'undefined' && def !== '') {
                    $input.val(def);
                    if ($input.hasClass('cvf-range-live')) {
                        $('.cvf-range-value[data-for="' + this.name + '"]').text(def + 'px');
                    }
                }
            });

            setTimeout(updatePreview, 30);
        });

        // ---- Live Preview Update ----
        function val(name, fallback) {
            var input = $('input[name="' + name + '"], select[name="' + name + '"], textarea[name="' + name + '"]');
            if (!input.length) return fallback;
            var v = input.val();
            return v === '' || typeof v === 'undefined' ? fallback : v;
        }

        function intVal(name, fallback) {
            var v = parseInt(val(name, fallback), 10);
            return isNaN(v) ? fallback : v;
        }

        function updatePreview() {
            var preview = $('#cvf-live-preview');
            if (!preview.length) return;

            // ---- Pull every color/size ----
            var c = {
                primary:        val('cvf_primary_color', '#2d7a58'),
                accent:         val('cvf_accent_color', '#14302a'),
                bg:             val('cvf_bg_color', '#0b1f1a'),
                formBorder:     val('cvf_form_border_color', '#c2a672'),

                heroBg:         val('cvf_hero_bg_color', '#0a1f1a'),
                heading:        val('cvf_heading_color', '#f3ecd9'),
                subheading:     val('cvf_subheading_color', '#94a89e'),
                divider:        val('cvf_divider_color', '#c2a672'),

                sectionBg:      val('cvf_section_bg_color', '#102a23'),
                sectionBorder:  val('cvf_section_border_color', '#264c41'),
                sectionTitle:   val('cvf_section_title_color', '#f3ecd9'),
                sectionIdxBg:   val('cvf_section_index_bg', '#1a3a32'),
                sectionIdx:     val('cvf_section_index_color', '#c2a672'),

                label:          val('cvf_label_color', '#94a89e'),
                text:           val('cvf_text_color', '#ebe5d3'),
                hint:           val('cvf_hint_color', '#94a89e'),
                required:       val('cvf_required_color', '#c2a672'),

                fieldBg:        val('cvf_field_bg_color', '#163a31'),
                fieldText:      val('cvf_field_text_color', '#ebe5d3'),
                border:         val('cvf_border_color', '#264c41'),
                focus:          val('cvf_field_focus_color', '#3a9c75'),
                placeholder:    val('cvf_field_placeholder_color', '#7a8e85'),

                ddBg:           val('cvf_dropdown_bg_color', '#163a31'),
                ddText:         val('cvf_dropdown_text_color', '#ebe5d3'),
                ddOptBg:        val('cvf_dropdown_option_bg', '#14201b'),
                ddOptHover:     val('cvf_dropdown_option_hover_bg', '#1f6b4a'),
                ddArrow:        val('cvf_dropdown_arrow_color', '#949aa2'),

                cbBg:           val('cvf_checkbox_bg_color', '#163a31'),
                cbBorder:       val('cvf_checkbox_border_color', '#264c41'),
                cbCheckedBg:    val('cvf_checkbox_checked_bg', '#2d7a58'),
                cbCheck:        val('cvf_checkbox_check_color', '#ffffff'),
                toggleBg:       val('cvf_toggle_bg_color', '#163a31'),
                toggleText:     val('cvf_toggle_text_color', '#ebe5d3'),
                toggleActiveBg: val('cvf_toggle_active_bg', '#2d7a58'),
                toggleActiveTx: val('cvf_toggle_active_text', '#ffffff'),
                starInactive:   val('cvf_star_inactive_color', '#71827b'),
                starActive:     val('cvf_star_active_color', '#c2a672'),

                uploadBg:       val('cvf_upload_bg_color', '#14302a'),
                uploadBorder:   val('cvf_upload_border_color', '#3a9c75'),
                uploadText:     val('cvf_upload_text_color', '#ebe5d3'),
                uploadIcon:     val('cvf_upload_icon_color', '#c2a672'),
                uploadHint:     val('cvf_upload_hint_color', '#94a89e'),
                fileBtnBg:      val('cvf_file_btn_bg_color', '#2d7a58'),
                fileBtnText:    val('cvf_file_btn_text_color', '#ffffff'),

                btnBg:          val('cvf_button_color', '#2d7a58'),
                btnText:        val('cvf_button_text', '#ffffff'),
                btnHover:       val('cvf_button_hover_bg', '#235e44'),
                btnBorder:      val('cvf_button_border_color', '#3a9c75'),

                radius:         intVal('cvf_border_radius', 8),
                headingSize:    intVal('cvf_heading_font_size', 32),
                subheadSize:    intVal('cvf_subheading_font_size', 14),
                labelSize:      intVal('cvf_label_font_size', 12)
            };

            var title = ($('textarea[name="cvf_form_title"]').val() || 'WALISER AUTOMOBILE').replace(/<[^>]*>/g, '').trim();
            var subtitle = ($('textarea[name="cvf_form_subtitle"]').val() || 'Fahrzeug verkaufen').replace(/<[^>]*>/g, '').trim();
            var buttonLabel = $('input[name="cvf_button_label"]').val() || 'Anfrage absenden';

            // Container
            preview.css({
                'background': c.bg,
                'border': '1px solid ' + c.formBorder,
                'border-radius': c.radius + 'px'
            });

            // Hero
            preview.find('.cvf-lp-hero').css('background', c.heroBg);
            preview.find('.cvf-lp-title').css({
                'color': c.heading,
                'font-size': c.headingSize + 'px'
            }).text(title);
            preview.find('.cvf-lp-subtitle').css({
                'color': c.subheading,
                'font-size': c.subheadSize + 'px'
            }).text(subtitle);
            preview.find('.cvf-lp-divider').css('background', c.divider);
            preview.find('.cvf-lp-line').css('background', c.sectionBorder);

            // Section card
            preview.find('.cvf-lp-fieldset').css({
                'background': c.sectionBg,
                'border-color': c.sectionBorder,
                'border-radius': c.radius + 'px'
            });
            preview.find('.cvf-lp-step').css('color', c.sectionTitle).css('font-size', c.labelSize + 'px');
            preview.find('.cvf-lp-index').css({
                'background': c.sectionIdxBg,
                'color': c.sectionIdx,
                'border': '1px solid ' + c.sectionIdx
            });

            // Labels & required
            preview.find('.cvf-lp-label').css({
                'color': c.label,
                'font-size': c.labelSize + 'px'
            });
            preview.find('.cvf-lp-req, .cvf-lp-consent .cvf-lp-req').css('color', c.required);

            // Input fields
            preview.find('.cvf-lp-input').css({
                'background': c.fieldBg,
                'color': c.fieldText,
                'border': '1px solid ' + c.border,
                'border-radius': Math.max(4, c.radius - 4) + 'px'
            });
            preview.find('.cvf-lp-input.cvf-lp-input-active').css({
                'border-color': c.focus,
                'box-shadow': '0 0 0 3px ' + hexAlpha(c.focus, 0.22)
            });
            preview.find('.cvf-lp-placeholder').css('color', c.placeholder);

            // Dropdown trigger
            preview.find('.cvf-lp-select').css({
                'background': c.ddBg,
                'color': c.ddText,
                'border': '1px solid ' + c.border,
                'border-radius': Math.max(4, c.radius - 4) + 'px'
            });
            preview.find('.cvf-lp-select.cvf-lp-input-active').css({
                'border-color': c.focus,
                'box-shadow': '0 0 0 3px ' + hexAlpha(c.focus, 0.22)
            });
            preview.find('.cvf-lp-select-arrow').css('color', c.ddArrow);

            // Open dropdown list
            preview.find('.cvf-lp-dropdown-list').css({
                'background': c.ddOptBg,
                'border': '1px solid ' + c.border
            });
            preview.find('.cvf-lp-option').css({
                'background': c.ddOptBg,
                'color': c.ddText
            });
            preview.find('.cvf-lp-option-hover').css('background', c.ddOptHover);

            // Toggle pills
            preview.find('.cvf-lp-pill').css({
                'background': c.toggleBg,
                'color': c.toggleText,
                'border': '1px solid ' + c.border
            });
            preview.find('.cvf-lp-pill-active').css({
                'background': c.toggleActiveBg,
                'color': c.toggleActiveTx,
                'border-color': c.toggleActiveBg
            });

            // Stars
            preview.find('.cvf-lp-star').css('color', c.starInactive);
            preview.find('.cvf-lp-star-active').css('color', c.starActive);

            // Upload
            preview.find('.cvf-lp-upload').css({
                'background': c.uploadBg,
                'border': '1px dashed ' + c.uploadBorder,
                'border-radius': c.radius + 'px',
                'padding': '14px 12px',
                'text-align': 'center'
            });
            preview.find('.cvf-lp-upload-icon').css('color', c.uploadIcon);
            preview.find('.cvf-lp-upload-text').css('color', c.uploadText);
            preview.find('.cvf-lp-upload-hint').css('color', c.uploadHint);

            // File button
            preview.find('.cvf-lp-file-btn-wrap').css({
                'background': c.fieldBg,
                'border': '1px solid ' + c.border,
                'border-radius': Math.max(4, c.radius - 4) + 'px'
            });
            preview.find('.cvf-lp-file-btn').css({
                'background': c.fileBtnBg,
                'color': c.fileBtnText,
                'border-radius': Math.max(2, c.radius - 6) + 'px'
            });
            preview.find('.cvf-lp-file-name').css('color', c.hint);

            // Checkbox
            preview.find('.cvf-lp-checkbox').css({
                'background': c.cbBg,
                'border': '1px solid ' + c.cbBorder
            });
            preview.find('.cvf-lp-checkbox-checked').css({
                'background': c.cbCheckedBg,
                'border-color': c.cbCheckedBg
            });
            preview.find('.cvf-lp-check').css('color', c.cbCheck);

            // Hint / note
            preview.find('.cvf-lp-note, .cvf-lp-consent-text, .cvf-lp-consent').css('color', c.hint);

            // Submit button
            preview.find('.cvf-lp-btn').css({
                'background': 'linear-gradient(180deg, ' + c.btnBg + ' 0%, ' + c.btnHover + ' 100%)',
                'color': c.btnText,
                'border': '1px solid ' + c.btnBorder,
                'border-radius': c.radius + 'px',
                'padding': '12px 20px',
                'font-weight': '700',
                'text-transform': 'uppercase',
                'letter-spacing': '0.08em',
                'font-size': '12px'
            }).text(buttonLabel);
        }

        function hexAlpha(hex, alpha) {
            hex = (hex || '').replace('#', '');
            if (hex.length === 3) hex = hex.split('').map(function (x) { return x + x; }).join('');
            if (hex.length !== 6) return 'rgba(58,156,117,' + alpha + ')';
            var r = parseInt(hex.substr(0, 2), 16);
            var g = parseInt(hex.substr(2, 2), 16);
            var b = parseInt(hex.substr(4, 2), 16);
            return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
        }

        // Initial render
        updatePreview();

        // ---- Media Library Uploader (Logo) ----
        var mediaFrame = null;
        $('.cvf-media-upload').on('click', function (e) {
            e.preventDefault();
            var wrap = $(this).closest('.cvf-media-uploader');
            var target = wrap.find('input[type="hidden"]');

            if (mediaFrame) {
                mediaFrame.open();
                return;
            }

            mediaFrame = wp.media({
                title: 'Choose Logo Image',
                button: { text: 'Use this image' },
                library: { type: 'image' },
                multiple: false
            });

            mediaFrame.on('select', function () {
                var attachment = mediaFrame.state().get('selection').first().toJSON();
                target.val(attachment.url);

                var preview = wrap.find('.cvf-media-preview');
                preview.removeClass('is-empty').html('<img src="' + attachment.url + '" alt="" />');

                wrap.find('.cvf-media-upload').html('<span class="dashicons dashicons-upload"></span> Change Logo');
                wrap.find('.cvf-media-remove').show();
            });

            mediaFrame.open();
        });

        $('.cvf-media-remove').on('click', function (e) {
            e.preventDefault();
            var wrap = $(this).closest('.cvf-media-uploader');
            wrap.find('input[type="hidden"]').val('');
            wrap.find('.cvf-media-preview').addClass('is-empty').html(
                '<span class="dashicons dashicons-format-image"></span>' +
                '<span class="cvf-media-empty-text">No logo selected</span>'
            );
            wrap.find('.cvf-media-upload').html('<span class="dashicons dashicons-upload"></span> Upload / Choose Logo');
            $(this).hide();
        });

        // ---- Copy Shortcode ----
        $('#cvf-copy-shortcode').on('click', function () {
            var code = $('#cvf-shortcode-code').text();
            var btn = $(this);

            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(function () {
                    showCopied(btn);
                });
            } else {
                var textarea = document.createElement('textarea');
                textarea.value = code;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                showCopied(btn);
            }
        });

        function showCopied(btn) {
            var icon = btn.find('.dashicons');
            icon.removeClass('dashicons-clipboard').addClass('dashicons-yes');
            setTimeout(function () {
                icon.removeClass('dashicons-yes').addClass('dashicons-clipboard');
            }, 1500);
        }

        // ---- Settings saved notice ----
        if (window.location.search.indexOf('settings-updated=true') > -1) {
            var notice = $('<div class="notice notice-success is-dismissible" style="margin:0 0 15px;border-radius:8px;"><p><strong>Settings saved successfully.</strong></p></div>');
            $('.cvf-status-cards').before(notice);
            setTimeout(function () {
                notice.fadeOut(300, function () { notice.remove(); });
            }, 3000);
        }
    });
})(jQuery);
