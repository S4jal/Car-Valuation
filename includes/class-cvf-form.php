<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CVF_Form {

    public function __construct() {
        add_shortcode( 'car_valuation_form', [ $this, 'render' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    public function enqueue_assets() {
        global $post;
        if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'car_valuation_form' ) ) {
            return;
        }
        wp_enqueue_style( 'cvf-frontend', CVF_PLUGIN_URL . 'assets/css/cvf-frontend.css', [], CVF_VERSION );
        wp_enqueue_script( 'cvf-frontend', CVF_PLUGIN_URL . 'assets/js/cvf-frontend.js', [], CVF_VERSION, true );

        $max_size  = absint( get_option( 'cvf_max_file_size', 5 ) ) * 1024 * 1024;
        $max_files = absint( get_option( 'cvf_max_files', 10 ) );
        $post_max  = wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) );
        $upload_max = wp_convert_hr_to_bytes( ini_get( 'upload_max_filesize' ) );
        wp_localize_script( 'cvf-frontend', 'cvfData', [
            'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
            'ajaxAction'   => 'cvf_submit',
            'maxFileSize'  => $max_size,
            'maxFiles'     => $max_files,
            'postMaxBytes' => $post_max,
            'uploadMaxBytes' => $upload_max,
            'i18n'         => [
                'fileTooLarge' => sprintf(
                    __( 'File exceeds maximum size of %d MB.', 'car-valuation-form' ),
                    get_option( 'cvf_max_file_size', 5 )
                ),
                'tooManyFiles' => sprintf(
                    __( 'Maximum %d files allowed.', 'car-valuation-form' ),
                    $max_files
                ),
                'invalidDocument' => __( 'Nur PDF-, DOC- oder DOCX-Dateien sind erlaubt.', 'car-valuation-form' ),
                'invalidImage'    => __( 'Nur Bilddateien (JPG, PNG, WEBP, GIF) sind erlaubt.', 'car-valuation-form' ),
                'submitting'   => __( 'Wird gesendet...', 'car-valuation-form' ),
                'submit'       => get_option( 'cvf_button_label', 'Anfrage absenden' ),
                'next'         => __( 'Weiter', 'car-valuation-form' ),
                'back'         => __( 'Zurück', 'car-valuation-form' ),
                'required'     => __( 'Bitte füllen Sie dieses Feld aus.', 'car-valuation-form' ),
                'totalTooLarge' => __( 'Total upload size is too large for server limit. Please upload fewer/smaller files.', 'car-valuation-form' ),
                'submitTimeout' => __( 'Upload is taking too long. Please reduce file size and try again.', 'car-valuation-form' ),
            ],
        ] );

        $defaults = CVF_Admin::color_defaults();
        $get = function ( $key ) use ( $defaults ) {
            $val = get_option( $key, $defaults[ $key ] );
            return $val !== '' ? $val : $defaults[ $key ];
        };

        $vars = [
            // Global / container
            '--cvf-primary'         => esc_attr( $get( 'cvf_primary_color' ) ),
            '--cvf-accent'          => esc_attr( $get( 'cvf_accent_color' ) ),
            '--cvf-bg'              => esc_attr( $get( 'cvf_bg_color' ) ),
            '--cvf-form-border'     => esc_attr( $get( 'cvf_form_border_color' ) ),
            '--cvf-radius'          => absint( $get( 'cvf_border_radius' ) ) . 'px',

            // Hero
            '--cvf-hero-bg'         => esc_attr( $get( 'cvf_hero_bg_color' ) ),
            '--cvf-heading-color'   => esc_attr( $get( 'cvf_heading_color' ) ),
            '--cvf-subheading-color'=> esc_attr( $get( 'cvf_subheading_color' ) ),
            '--cvf-divider'         => esc_attr( $get( 'cvf_divider_color' ) ),
            '--cvf-heading-size'    => absint( $get( 'cvf_heading_font_size' ) ) . 'px',
            '--cvf-subheading-size' => absint( $get( 'cvf_subheading_font_size' ) ) . 'px',

            // Section
            '--cvf-section-bg'      => esc_attr( $get( 'cvf_section_bg_color' ) ),
            '--cvf-section-border'  => esc_attr( $get( 'cvf_section_border_color' ) ),
            '--cvf-section-title'   => esc_attr( $get( 'cvf_section_title_color' ) ),
            '--cvf-section-index-bg'=> esc_attr( $get( 'cvf_section_index_bg' ) ),
            '--cvf-section-index'   => esc_attr( $get( 'cvf_section_index_color' ) ),

            // Labels & text
            '--cvf-label-color'     => esc_attr( $get( 'cvf_label_color' ) ),
            '--cvf-text'            => esc_attr( $get( 'cvf_text_color' ) ),
            '--cvf-hint'            => esc_attr( $get( 'cvf_hint_color' ) ),
            '--cvf-required'        => esc_attr( $get( 'cvf_required_color' ) ),
            '--cvf-label-size'      => absint( $get( 'cvf_label_font_size' ) ) . 'px',

            // Inputs
            '--cvf-field-bg'        => esc_attr( $get( 'cvf_field_bg_color' ) ),
            '--cvf-field-text'      => esc_attr( $get( 'cvf_field_text_color' ) ),
            '--cvf-border'          => esc_attr( $get( 'cvf_border_color' ) ),
            '--cvf-field-focus'     => esc_attr( $get( 'cvf_field_focus_color' ) ),
            '--cvf-placeholder'     => esc_attr( $get( 'cvf_field_placeholder_color' ) ),

            // Dropdown
            '--cvf-dd-bg'           => esc_attr( $get( 'cvf_dropdown_bg_color' ) ),
            '--cvf-dd-text'         => esc_attr( $get( 'cvf_dropdown_text_color' ) ),
            '--cvf-dd-option-bg'    => esc_attr( $get( 'cvf_dropdown_option_bg' ) ),
            '--cvf-dd-option-hover' => esc_attr( $get( 'cvf_dropdown_option_hover_bg' ) ),
            '--cvf-dd-arrow'        => esc_attr( $get( 'cvf_dropdown_arrow_color' ) ),

            // Choice
            '--cvf-cb-bg'           => esc_attr( $get( 'cvf_checkbox_bg_color' ) ),
            '--cvf-cb-border'       => esc_attr( $get( 'cvf_checkbox_border_color' ) ),
            '--cvf-cb-checked-bg'   => esc_attr( $get( 'cvf_checkbox_checked_bg' ) ),
            '--cvf-cb-check'        => esc_attr( $get( 'cvf_checkbox_check_color' ) ),
            '--cvf-toggle-bg'       => esc_attr( $get( 'cvf_toggle_bg_color' ) ),
            '--cvf-toggle-text'     => esc_attr( $get( 'cvf_toggle_text_color' ) ),
            '--cvf-toggle-active-bg'=> esc_attr( $get( 'cvf_toggle_active_bg' ) ),
            '--cvf-toggle-active-text' => esc_attr( $get( 'cvf_toggle_active_text' ) ),
            '--cvf-star-inactive'   => esc_attr( $get( 'cvf_star_inactive_color' ) ),
            '--cvf-star-active'     => esc_attr( $get( 'cvf_star_active_color' ) ),

            // Upload
            '--cvf-upload-bg'       => esc_attr( $get( 'cvf_upload_bg_color' ) ),
            '--cvf-upload-border'   => esc_attr( $get( 'cvf_upload_border_color' ) ),
            '--cvf-upload-text'     => esc_attr( $get( 'cvf_upload_text_color' ) ),
            '--cvf-upload-icon'     => esc_attr( $get( 'cvf_upload_icon_color' ) ),
            '--cvf-upload-hint'     => esc_attr( $get( 'cvf_upload_hint_color' ) ),
            '--cvf-file-btn-bg'     => esc_attr( $get( 'cvf_file_btn_bg_color' ) ),
            '--cvf-file-btn-text'   => esc_attr( $get( 'cvf_file_btn_text_color' ) ),

            // Submit button
            '--cvf-btn'             => esc_attr( $get( 'cvf_button_color' ) ),
            '--cvf-btn-text'        => esc_attr( $get( 'cvf_button_text' ) ),
            '--cvf-btn-hover'       => esc_attr( $get( 'cvf_button_hover_bg' ) ),
            '--cvf-btn-border'      => esc_attr( $get( 'cvf_button_border_color' ) ),
        ];

        $css = ':root,.cvf-form-wrap{';
        foreach ( $vars as $k => $v ) {
            $css .= $k . ':' . $v . ';';
        }
        $css .= '}';

        // Dynamic dropdown arrow SVG using configured arrow color (data-URI can't read CSS vars).
        $arrow_color = $get( 'cvf_dropdown_arrow_color' );
        $arrow_hex   = ltrim( $arrow_color, '#' );
        $arrow_svg   = "%3Csvg xmlns='http%3A//www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23" . esc_attr( $arrow_hex ) . "' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E";
        $css .= ".cvf-select{background-image:url(\"data:image/svg+xml," . $arrow_svg . "\");}";

        $custom_css = get_option( 'cvf_custom_css', '' );
        if ( $custom_css ) {
            $css .= "\n" . $custom_css;
        }
        wp_add_inline_style( 'cvf-frontend', $css );
    }

    public function render() {
        ob_start();

        if ( isset( $_GET['cvf_status'] ) ) {
            $status = sanitize_text_field( wp_unslash( $_GET['cvf_status'] ) );
            if ( 'success' === $status ) {
                $msg = get_option( 'cvf_success_message', '' );
                if ( empty( $msg ) ) {
                    $msg = __( 'Request successfully submitted. We will contact you within 24 hours.', 'car-valuation-form' );
                }
                $new_request_url = esc_url( remove_query_arg( [ 'cvf_status', 'cvf_ts' ] ) );
                ?>
                <div class="cvf-form-wrap">
                    <div class="cvf-success-card" id="cvf-success-card" tabindex="-1">
                        <div class="cvf-success-check">
                            <svg viewBox="0 0 52 52" width="64" height="64" aria-hidden="true">
                                <circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="2"/>
                                <path fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" d="M14 27l8 8 16-18"/>
                            </svg>
                        </div>
                        <h3 class="cvf-success-title"><?php esc_html_e( 'Vielen Dank!', 'car-valuation-form' ); ?></h3>
                        <p class="cvf-success-text"><?php echo esc_html( $msg ); ?></p>
                        <a href="<?php echo $new_request_url; ?>" class="cvf-btn-outline">
                            <?php esc_html_e( 'Neue Anfrage senden', 'car-valuation-form' ); ?>
                        </a>
                    </div>
                </div>
                <script>(function(){var el=document.getElementById('cvf-success-card');if(el){el.scrollIntoView({behavior:'smooth',block:'center'});}})();</script>
                <?php
                return ob_get_clean();
            } elseif ( 'error' === $status ) {
                $msg = get_option( 'cvf_error_message', '' );
                if ( empty( $msg ) ) {
                    $msg = __( 'Failed to submit. Please check the form and try again.', 'car-valuation-form' );
                }

                echo '<div class="cvf-notice cvf-notice-error">' . esc_html( $msg ) . '</div>';
            }
        }

        $this->render_form();
        return ob_get_clean();
    }

    private function render_form() {
        $privacy_url = esc_url( get_option( 'cvf_privacy_url', '' ) );
        $form_title  = get_option( 'cvf_form_title', '' );
        if ( empty( $form_title ) ) {
            $form_title = __( 'WALISER AUTOMOBILE', 'car-valuation-form' );
        }
        $form_subtitle = get_option( 'cvf_form_subtitle', '' );
        if ( empty( $form_subtitle ) ) {
            $form_subtitle = __( 'Fahrzeug verkaufen · Kostenlose & unverbindliche Bewertung · Antwort in 24 Stunden', 'car-valuation-form' );
        }

        $form_title_markup = html_entity_decode( (string) $form_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $form_subtitle_markup = html_entity_decode( (string) $form_subtitle, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

        $heading_color = esc_attr( get_option( 'cvf_heading_color', '#f3ecd9' ) );
        $subheading_color = esc_attr( get_option( 'cvf_subheading_color', '#94a89e' ) );
        $heading_size = absint( get_option( 'cvf_heading_font_size', 32 ) );
        $subheading_size = absint( get_option( 'cvf_subheading_font_size', 14 ) );
        $allowed_heading_html = $this->get_allowed_heading_html();
        $logo_url = esc_url( get_option( 'cvf_logo_url', '' ) );
        ?>
        <div class="cvf-form-wrap">
            <div class="cvf-hero">
                <div class="cvf-brand-lockup">
                    <?php if ( $logo_url ) : ?>
                        <img src="<?php echo $logo_url; ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $form_title_markup ) ); ?>" class="cvf-logo" />
                    <?php endif; ?>
                    <h2 class="cvf-form-title" style="color: <?php echo $heading_color; ?>; font-size: <?php echo $heading_size; ?>px;">
                        <?php echo wp_kses( $form_title_markup, $allowed_heading_html ); ?>
                    </h2>
                    <p class="cvf-hero-text" style="color: <?php echo $subheading_color; ?>; font-size: <?php echo $subheading_size; ?>px;"><?php echo wp_kses( $form_subtitle_markup, $allowed_heading_html ); ?></p>
                </div>
            </div>

            <form id="cvf-form" method="post" enctype="multipart/form-data" novalidate>
                <?php wp_nonce_field( 'cvf_form_submit', 'cvf_nonce' ); ?>
                <input type="hidden" name="cvf_action" value="submit_valuation" />

                <div class="cvf-layout">
                    <div class="cvf-main">
                        <section class="cvf-section">
                            <div class="cvf-section-head">
                                <span class="cvf-section-index">01</span>
                                <div>
                                    <h3><?php esc_html_e( 'Fahrzeugdaten', 'car-valuation-form' ); ?></h3>
                                </div>
                            </div>

                            <div class="cvf-grid">
                                <div class="cvf-field">
                                    <label for="cvf_make" class="cvf-label"><?php esc_html_e( 'Marke', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <select id="cvf_make" name="cvf_make" required class="cvf-select">
                                        <option value=""><?php esc_html_e( 'Bitte wählen...', 'car-valuation-form' ); ?></option>
                                        <?php $this->render_options( $this->get_makes() ); ?>
                                    </select>
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_model" class="cvf-label"><?php esc_html_e( 'Modell', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <input type="text" id="cvf_model" name="cvf_model" required class="cvf-input" placeholder="<?php esc_attr_e( 'z.B. A4 Limousine 2.0 TDI, Golf VII 1.5 TSI, 218d Active Tourer', 'car-valuation-form' ); ?>" />
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_power" class="cvf-label"><?php esc_html_e( 'Leistung (PS)', 'car-valuation-form' ); ?></label>
                                    <input type="text" id="cvf_power" name="cvf_power" class="cvf-input" placeholder="<?php esc_attr_e( 'z.B. 150', 'car-valuation-form' ); ?>" />
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_mileage" class="cvf-label"><?php esc_html_e( 'Kilometerstand', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <div class="cvf-input-icon">
                                        <input type="number" id="cvf_mileage" name="cvf_mileage" required class="cvf-input" placeholder="<?php esc_attr_e( 'z.B. 85000', 'car-valuation-form' ); ?>" min="0" />
                                        <span class="cvf-input-suffix">km</span>
                                    </div>
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_fuel" class="cvf-label"><?php esc_html_e( 'Kraftstoff', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <select id="cvf_fuel" name="cvf_fuel" required class="cvf-select">
                                        <option value=""><?php esc_html_e( 'Bitte wählen...', 'car-valuation-form' ); ?></option>
                                        <?php $this->render_options( $this->get_fuel_options() ); ?>
                                    </select>
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_transmission" class="cvf-label"><?php esc_html_e( 'Getriebe', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <select id="cvf_transmission" name="cvf_transmission" required class="cvf-select">
                                        <option value=""><?php esc_html_e( 'Bitte wählen...', 'car-valuation-form' ); ?></option>
                                        <?php $this->render_options( $this->get_transmission_options() ); ?>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section class="cvf-section">
                            <div class="cvf-section-head">
                                <span class="cvf-section-index">02</span>
                                <div>
                                    <h3><?php esc_html_e( 'Weitere Fahrzeugangaben', 'car-valuation-form' ); ?></h3>
                                </div>
                            </div>

                            <div class="cvf-grid">
                                <div class="cvf-field">
                                    <span class="cvf-label"><?php esc_html_e( 'Erstzulassung', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></span>
                                    <div class="cvf-date-group">
                                        <select id="cvf_year_month" name="cvf_year_month" required class="cvf-select" aria-label="<?php esc_attr_e( 'Monat', 'car-valuation-form' ); ?>">
                                            <option value=""><?php esc_html_e( 'Monat', 'car-valuation-form' ); ?></option>
                                            <?php foreach ( $this->get_month_options() as $month_value => $month_label ) : ?>
                                                <option value="<?php echo esc_attr( $month_value ); ?>"><?php echo esc_html( $month_label ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select id="cvf_year_year" name="cvf_year_year" required class="cvf-select" aria-label="<?php esc_attr_e( 'Jahr', 'car-valuation-form' ); ?>">
                                            <option value=""><?php esc_html_e( 'Jahr', 'car-valuation-form' ); ?></option>
                                            <?php foreach ( $this->get_year_options() as $year_value ) : ?>
                                                <option value="<?php echo esc_attr( $year_value ); ?>"><?php echo esc_html( $year_value ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_doors" class="cvf-label"><?php esc_html_e( 'Anzahl Türen', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <select id="cvf_doors" name="cvf_doors" required class="cvf-select">
                                        <option value=""><?php esc_html_e( 'Bitte wählen...', 'car-valuation-form' ); ?></option>
                                        <?php $this->render_options( $this->get_door_options() ); ?>
                                    </select>
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_service_history" class="cvf-label"><?php esc_html_e( 'Scheckheft', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <select id="cvf_service_history" name="cvf_service_history" required class="cvf-select">
                                        <option value=""><?php esc_html_e( 'Bitte wählen...', 'car-valuation-form' ); ?></option>
                                        <?php $this->render_options( $this->get_service_history_options() ); ?>
                                    </select>
                                </div>
                                <div class="cvf-field cvf-field-full">
                                    <span class="cvf-label"><?php esc_html_e( 'Unfallschaden', 'car-valuation-form' ); ?></span>
                                    <div class="cvf-toggle-group" data-required-group="cvf_accident">
                                        <?php foreach ( $this->get_accident_options() as $index => $option ) : ?>
                                            <label class="cvf-toggle-pill" for="cvf_accident_<?php echo esc_attr( $index ); ?>">
                                                <input type="radio" id="cvf_accident_<?php echo esc_attr( $index ); ?>" name="cvf_accident" value="<?php echo esc_attr( $option ); ?>" <?php echo 0 === $index ? ' required' : ''; ?> />
                                                <span><?php echo esc_html( $option ); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="cvf-field cvf-field-full">
                                    <span class="cvf-label"><?php esc_html_e( 'ALLGEMEINER ZUSTAND', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></span>
                                    <div class="cvf-rating-group" data-required-group="cvf_condition">
                                        <?php for ( $star = 1; $star <= 5; $star++ ) : ?>
                                            <label class="cvf-rating-star" data-rating-value="<?php echo esc_attr( $star ); ?>">
                                                <input type="radio" name="cvf_condition" value="<?php echo esc_attr( $star ); ?>" <?php echo 1 === $star ? ' required' : ''; ?> />
                                                <span aria-hidden="true">★</span>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="cvf-hint"><?php esc_html_e( 'Bitte Zustand auswählen', 'car-valuation-form' ); ?></p>
                                </div>
                                <div class="cvf-field">
                                    <span class="cvf-label"><?php esc_html_e( 'HU / TÜV Status', 'car-valuation-form' ); ?></span>
                                    <div class="cvf-date-group">
                                        <select id="cvf_tuv_month" name="cvf_tuv_month" class="cvf-select" aria-label="<?php esc_attr_e( 'Monat', 'car-valuation-form' ); ?>">
                                            <option value=""><?php esc_html_e( 'Monat', 'car-valuation-form' ); ?></option>
                                            <?php foreach ( $this->get_month_options() as $month_value => $month_label ) : ?>
                                                <option value="<?php echo esc_attr( $month_value ); ?>"><?php echo esc_html( $month_label ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select id="cvf_tuv_year" name="cvf_tuv_year" class="cvf-select" aria-label="<?php esc_attr_e( 'Jahr', 'car-valuation-form' ); ?>">
                                            <option value=""><?php esc_html_e( 'Jahr', 'car-valuation-form' ); ?></option>
                                            <?php foreach ( $this->get_tuv_year_options() as $year_value ) : ?>
                                                <option value="<?php echo esc_attr( $year_value ); ?>"><?php echo esc_html( $year_value ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_owners" class="cvf-label"><?php esc_html_e( 'Anzahl der Vorbesitzer', 'car-valuation-form' ); ?></label>
                                    <select id="cvf_owners" name="cvf_owners" class="cvf-select">
                                        <option value=""><?php esc_html_e( 'Bitte wählen...', 'car-valuation-form' ); ?></option>
                                        <?php $this->render_options( $this->get_owner_options() ); ?>
                                    </select>
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_price" class="cvf-label"><?php esc_html_e( 'Ihre Preisvorstellung in Euro', 'car-valuation-form' ); ?></label>
                                    <input type="text" id="cvf_price" name="cvf_price" class="cvf-input" placeholder="<?php esc_attr_e( 'z.B. 42000', 'car-valuation-form' ); ?>" />
                                </div>
                            </div>
                        </section>

                        <section class="cvf-section">
                            <div class="cvf-section-head">
                                <span class="cvf-section-index">03</span>
                                <div>
                                    <h3><?php esc_html_e( 'Fahrzeugfotos & Dokumente', 'car-valuation-form' ); ?></h3>
                                </div>
                            </div>

                            <span class="cvf-label cvf-upload-label"><?php esc_html_e( 'Bilder hochladen', 'car-valuation-form' ); ?></span>
                            <div class="cvf-upload-zone" id="cvf-upload-zone">
                                <input type="file" id="cvf_images" name="cvf_images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="cvf-file-hidden" />
                                <div class="cvf-upload-content">
                                    <div class="cvf-upload-icon-wrap">
                                        <svg class="cvf-upload-svg" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="6" y="10" width="36" height="28" rx="4" stroke="currentColor" stroke-width="2"/>
                                            <circle cx="18" cy="22" r="4" stroke="currentColor" stroke-width="2"/>
                                            <path d="M6 34l10-10 8 8 6-6 12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                    <p class="cvf-upload-text"><?php esc_html_e( 'Klicken oder Bilder hierher ziehen', 'car-valuation-form' ); ?></p>
                                    <p class="cvf-upload-hint"><?php
                                        printf(
                                            esc_html__( 'JPG, PNG, WEBP. Max. %d Dateien, je Datei max. %d MB.', 'car-valuation-form' ),
                                            absint( get_option( 'cvf_max_files', 10 ) ),
                                            absint( get_option( 'cvf_max_file_size', 5 ) )
                                        );
                                    ?></p>
                                </div>
                            </div>
                            <div id="cvf-preview" class="cvf-preview"></div>

                            <div class="cvf-documents-field">
                                <label for="cvf_documents" class="cvf-label cvf-upload-label"><?php esc_html_e( 'Dokumente hochladen', 'car-valuation-form' ); ?></label>
                                <input type="file" id="cvf_documents" name="cvf_documents[]" multiple accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="cvf-file-styled" />
                                <p class="cvf-hint"><?php esc_html_e( 'PDF, DOC oder DOCX. Mehrere Dateien sind erlaubt.', 'car-valuation-form' ); ?></p>
                            </div>
                        </section>

                        <section class="cvf-section cvf-section-contact">
                            <div class="cvf-section-head">
                                <span class="cvf-section-index">04</span>
                                <div>
                                    <h3><?php esc_html_e( 'Ihre Kontaktdaten', 'car-valuation-form' ); ?></h3>
                                </div>
                            </div>

                            <div class="cvf-grid">
                                <div class="cvf-field">
                                    <label for="cvf_salutation" class="cvf-label"><?php esc_html_e( 'Anrede', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <select id="cvf_salutation" name="cvf_salutation" required class="cvf-select">
                                        <option value=""><?php esc_html_e( 'Bitte wählen...', 'car-valuation-form' ); ?></option>
                                        <?php $this->render_options( $this->get_salutation_options() ); ?>
                                    </select>
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_full_name" class="cvf-label"><?php esc_html_e( 'Name', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <input type="text" id="cvf_full_name" name="cvf_full_name" required class="cvf-input" />
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_email" class="cvf-label"><?php esc_html_e( 'E-Mail', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <input type="email" id="cvf_email" name="cvf_email" required class="cvf-input" />
                                </div>
                                <div class="cvf-field">
                                    <label for="cvf_phone" class="cvf-label"><?php esc_html_e( 'Telefon', 'car-valuation-form' ); ?> <span class="cvf-req">*</span></label>
                                    <input type="tel" id="cvf_phone" name="cvf_phone" required class="cvf-input" />
                                </div>
                                <div class="cvf-field cvf-field-full">
                                    <label for="cvf_message" class="cvf-label"><?php esc_html_e( 'Nachricht', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_message" name="cvf_message" rows="4" class="cvf-textarea" placeholder="<?php esc_attr_e( 'Weitere Informationen zu Ihrem Fahrzeug oder Ihrer Anfrage ...', 'car-valuation-form' ); ?>"></textarea>
                                </div>
                            </div>

                            <div class="cvf-consent">
                                <label class="cvf-checkbox-label">
                                    <input type="checkbox" name="cvf_privacy" id="cvf_privacy" required value="1" />
                                    <span class="cvf-checkmark-box"></span>
                                    <span class="cvf-consent-text"><?php
                                        if ( $privacy_url ) {
                                            printf(
                                                wp_kses(
                                                    __( 'Ich stimme der Verarbeitung meiner Daten gemäß der <a href="%s" target="_blank" rel="noopener">Datenschutzerklärung</a> von Waliser Automobile zu. Eine Weitergabe an Dritte findet nicht statt.', 'car-valuation-form' ),
                                                    [ 'a' => [ 'href' => [], 'target' => [], 'rel' => [] ] ]
                                                ),
                                                esc_url( $privacy_url )
                                            );
                                        } else {
                                                esc_html_e( 'Ich stimme der Verarbeitung meiner Daten gemäß der Datenschutzerklärung von Waliser Automobile zu. Eine Weitergabe an Dritte findet nicht statt.', 'car-valuation-form' );
                                        }
                                    ?> <span class="cvf-consent-required">*</span></span>
                                </label>
                            </div>

                                <p class="cvf-submit-note"><?php esc_html_e( '* Pflichtfelder. Antwort in der Regel innerhalb von 24 Stunden.', 'car-valuation-form' ); ?></p>

                            <div class="cvf-submit-row">
                                <button type="submit" class="cvf-btn cvf-btn-submit" id="cvf-btn-submit">
                                        <?php echo esc_html( get_option( 'cvf_button_label', 'Jetzt Angebot anfordern' ) ); ?>
                                </button>
                            </div>
                        </section>
                </div>
            </form>
        </div>
        <?php
    }

    private function render_options( array $options ) {
        foreach ( $options as $opt ) {
            if ( '---' === $opt ) {
                echo '<option value="---" disabled>────────────</option>';
            } else {
                echo '<option value="' . esc_attr( $opt ) . '">' . esc_html( $opt ) . '</option>';
            }
        }
    }

    private function get_allowed_heading_html() {
        return [
            'span' => [
                'class' => true,
                'style' => true,
            ],
            'strong' => [
                'class' => true,
                'style' => true,
            ],
            'em' => [
                'class' => true,
                'style' => true,
            ],
            'br' => [],
        ];
    }

    private function get_salutation_options() {
        return $this->get_saved_options( 'cvf_salutation_options', [ 'Frau', 'Herr', 'Firma' ] );
    }

    private function get_fuel_options() {
        return $this->get_saved_options(
            'cvf_fuel_options',
            [ 'Benzin', 'Diesel', 'Hybrid', 'Elektro', 'LPG / Autogas', 'Sonstige' ]
        );
    }

    private function get_transmission_options() {
        return $this->get_saved_options( 'cvf_transmission_options', [ 'Schaltgetriebe', 'Automatik', 'Halbautomatik' ] );
    }

    private function get_door_options() {
        return $this->get_saved_options( 'cvf_door_options', [ '2/3 Türen', '4/5 Türen' ] );
    }

    private function get_air_conditioning_options() {
        return $this->get_saved_options( 'cvf_air_conditioning_options', [ 'Klimaanlage', 'Klimaautomatik', 'Keine Klimatisierung' ] );
    }

    private function get_month_options() {
        return [
            '01' => __( '01 - Januar', 'car-valuation-form' ),
            '02' => __( '02 - Februar', 'car-valuation-form' ),
            '03' => __( '03 - März', 'car-valuation-form' ),
            '04' => __( '04 - April', 'car-valuation-form' ),
            '05' => __( '05 - Mai', 'car-valuation-form' ),
            '06' => __( '06 - Juni', 'car-valuation-form' ),
            '07' => __( '07 - Juli', 'car-valuation-form' ),
            '08' => __( '08 - August', 'car-valuation-form' ),
            '09' => __( '09 - September', 'car-valuation-form' ),
            '10' => __( '10 - Oktober', 'car-valuation-form' ),
            '11' => __( '11 - November', 'car-valuation-form' ),
            '12' => __( '12 - Dezember', 'car-valuation-form' ),
        ];
    }

    private function get_year_options() {
        $current_year = (int) current_time( 'Y' );
        $years = [];
        for ( $y = $current_year; $y >= 1970; $y-- ) {
            $years[] = (string) $y;
        }
        return $years;
    }

    private function get_tuv_year_options() {
        // HU / TÜV is a "valid until" date, so it can be in the future.
        // Always allow selecting up to two years ahead of the current year.
        $current_year = (int) current_time( 'Y' );
        $years = [];
        for ( $y = $current_year + 2; $y >= 1970; $y-- ) {
            $years[] = (string) $y;
        }
        return $years;
    }

    private function get_service_history_options() {
        return $this->get_saved_options(
            'cvf_service_history_options',
            [
                'Ja - Scheckheft gepflegt bei Vertragswerkstatt',
                'Ja - Scheckheft gepflegt bei freier Werkstatt',
                'Teilweise - Scheckheft gepflegt',
                'Nein - Kein Scheckheft vorhanden',
            ]
        );
    }

    private function get_accident_options() {
        return [ 'Kein Unfallschaden', 'Reparierter Schaden', 'Schaden vorhanden' ];
    }

    private function get_tuv_options() {
        return $this->get_saved_options(
            'cvf_tuv_options',
            [
                'Kein TÜV', '2 Wochen', '1 Monat', '2 Monate', '3 Monate', '4 Monate',
                '5 Monate', '6 Monate', '7 Monate', '8 Monate', '9 Monate', '10 Monate',
                '11 Monate', '12 Monate', '13-15 Monate', '16-18 Monate', '19-21 Monate', '22-24 Monate',
            ]
        );
    }

    private function get_owner_options() {
        return $this->get_saved_options( 'cvf_owner_options', [ '1', '2', '3', '4+', 'Nicht bekannt' ] );
    }

    private function get_makes() {
        return $this->get_saved_options(
            'cvf_make_options',
            [
                'Audi', 'BMW', 'Mercedes-Benz', 'Porsche', 'Volkswagen', 'Ford', 'Opel', 'Toyota',
                'Hyundai', 'Skoda', 'Seat', 'Renault', 'Peugeot', 'Tesla', 'Honda', 'Kia', 'Fiat',
                'Mazda', 'Mini', 'Suzuki', 'Dacia', 'Sonstige',
            ]
        );
    }

    private function get_saved_options( $option_name, array $defaults ) {
        $raw_value = get_option( $option_name, '' );
        if ( empty( $raw_value ) || ! is_string( $raw_value ) ) {
            return $defaults;
        }

        $lines = preg_split( '/\r\n|\r|\n/', $raw_value );
        if ( ! is_array( $lines ) ) {
            return $defaults;
        }

        $options = [];
        foreach ( $lines as $line ) {
            $line = trim( wp_strip_all_tags( $line ) );
            if ( '' === $line ) {
                continue;
            }
            $options[] = $line;
        }

        return ! empty( $options ) ? $options : $defaults;
    }
}
