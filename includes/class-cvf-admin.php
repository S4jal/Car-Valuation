<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CVF_Admin {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
    }

    public function add_menu() {
        add_menu_page(
            __( 'Car Valuation', 'car-valuation-form' ),
            __( 'Car Valuation', 'car-valuation-form' ),
            'manage_options',
            'car-valuation-form',
            [ $this, 'render_settings_page' ],
            'dashicons-car',
            58
        );
    }

    public function register_settings() {
        $hex = 'sanitize_hex_color';

        $fields = [
            // General / email / behavior
            'cvf_recipient_email'  => 'sanitize_email',
            'cvf_cc_email'         => 'sanitize_text_field',
            'cvf_email_subject'    => 'sanitize_text_field',
            'cvf_confirmation_enabled' => 'absint',
            'cvf_confirmation_subject' => 'sanitize_text_field',
            'cvf_confirmation_intro'   => 'sanitize_textarea_field',
            'cvf_confirmation_signoff' => 'sanitize_text_field',
            'cvf_confirmation_contact_phone' => 'sanitize_text_field',
            'cvf_confirmation_contact_email' => 'sanitize_email',
            'cvf_max_file_size'    => 'absint',
            'cvf_max_files'        => 'absint',
            'cvf_privacy_url'      => 'esc_url_raw',
            'cvf_success_message'  => 'sanitize_textarea_field',
            'cvf_error_message'    => 'sanitize_textarea_field',
            'cvf_custom_css'       => [ $this, 'sanitize_css' ],
            'cvf_form_title'       => [ $this, 'sanitize_rich_text' ],
            'cvf_form_subtitle'    => [ $this, 'sanitize_rich_text' ],
            'cvf_button_label'     => 'sanitize_text_field',
            'cvf_logo_url'         => 'esc_url_raw',

            // Form container / global
            'cvf_primary_color'    => $hex,
            'cvf_accent_color'     => $hex,
            'cvf_bg_color'         => $hex,
            'cvf_form_border_color' => $hex,
            'cvf_border_radius'    => 'absint',

            // Hero / heading
            'cvf_hero_bg_color'    => $hex,
            'cvf_heading_color'    => $hex,
            'cvf_subheading_color' => $hex,
            'cvf_divider_color'    => $hex,
            'cvf_heading_font_size' => 'absint',
            'cvf_subheading_font_size' => 'absint',

            // Section cards
            'cvf_section_bg_color' => $hex,
            'cvf_section_border_color' => $hex,
            'cvf_section_title_color' => $hex,
            'cvf_section_index_bg' => $hex,
            'cvf_section_index_color' => $hex,

            // Labels & text
            'cvf_label_color'      => $hex,
            'cvf_label_font_size'  => 'absint',
            'cvf_text_color'       => $hex,
            'cvf_hint_color'       => $hex,
            'cvf_required_color'   => $hex,

            // Input fields
            'cvf_field_bg_color'   => $hex,
            'cvf_field_text_color' => $hex,
            'cvf_border_color'     => $hex,
            'cvf_field_focus_color'=> $hex,
            'cvf_field_placeholder_color' => $hex,

            // Dropdown / select
            'cvf_dropdown_bg_color' => $hex,
            'cvf_dropdown_text_color' => $hex,
            'cvf_dropdown_option_bg' => $hex,
            'cvf_dropdown_option_hover_bg' => $hex,
            'cvf_dropdown_arrow_color' => $hex,

            // Checkbox / radio / toggle / stars
            'cvf_checkbox_bg_color' => $hex,
            'cvf_checkbox_border_color' => $hex,
            'cvf_checkbox_checked_bg' => $hex,
            'cvf_checkbox_check_color' => $hex,
            'cvf_toggle_bg_color'  => $hex,
            'cvf_toggle_text_color' => $hex,
            'cvf_toggle_active_bg' => $hex,
            'cvf_toggle_active_text' => $hex,
            'cvf_star_inactive_color' => $hex,
            'cvf_star_active_color' => $hex,

            // File upload
            'cvf_upload_bg_color'  => $hex,
            'cvf_upload_border_color' => $hex,
            'cvf_upload_text_color' => $hex,
            'cvf_upload_icon_color' => $hex,
            'cvf_upload_hint_color' => $hex,
            'cvf_file_btn_bg_color' => $hex,
            'cvf_file_btn_text_color' => $hex,

            // Submit button
            'cvf_button_color'     => $hex,
            'cvf_button_text'      => $hex,
            'cvf_button_hover_bg'  => $hex,
            'cvf_button_border_color' => $hex,

            // Dropdown source options
            'cvf_make_options'     => 'sanitize_textarea_field',
            'cvf_fuel_options'     => 'sanitize_textarea_field',
            'cvf_transmission_options' => 'sanitize_textarea_field',
            'cvf_salutation_options' => 'sanitize_textarea_field',
            'cvf_door_options' => 'sanitize_textarea_field',
            'cvf_air_conditioning_options' => 'sanitize_textarea_field',
            'cvf_service_history_options' => 'sanitize_textarea_field',
            'cvf_tuv_options' => 'sanitize_textarea_field',
            'cvf_owner_options' => 'sanitize_textarea_field',
        ];
        foreach ( $fields as $name => $sanitize ) {
            register_setting( 'cvf_settings_group', $name, [ 'sanitize_callback' => $sanitize ] );
        }
    }

    /**
     * Defaults map used by both register/rendering and by the inline CSS generator.
     */
    public static function color_defaults() {
        return [
            'cvf_primary_color'    => '#2d7a58',
            'cvf_accent_color'     => '#14302a',
            'cvf_bg_color'         => '#0b1f1a',
            'cvf_form_border_color' => '#c2a672',

            'cvf_hero_bg_color'    => '#0a1f1a',
            'cvf_heading_color'    => '#f3ecd9',
            'cvf_subheading_color' => '#94a89e',
            'cvf_divider_color'    => '#c2a672',

            'cvf_section_bg_color' => '#102a23',
            'cvf_section_border_color' => '#264c41',
            'cvf_section_title_color' => '#f3ecd9',
            'cvf_section_index_bg' => '#1a3a32',
            'cvf_section_index_color' => '#c2a672',

            'cvf_label_color'      => '#94a89e',
            'cvf_text_color'       => '#ebe5d3',
            'cvf_hint_color'       => '#94a89e',
            'cvf_required_color'   => '#c2a672',

            'cvf_field_bg_color'   => '#163a31',
            'cvf_field_text_color' => '#ebe5d3',
            'cvf_border_color'     => '#264c41',
            'cvf_field_focus_color'=> '#3a9c75',
            'cvf_field_placeholder_color' => '#7a8e85',

            'cvf_dropdown_bg_color' => '#163a31',
            'cvf_dropdown_text_color' => '#ebe5d3',
            'cvf_dropdown_option_bg' => '#14201b',
            'cvf_dropdown_option_hover_bg' => '#1f6b4a',
            'cvf_dropdown_arrow_color' => '#949aa2',

            'cvf_checkbox_bg_color' => '#163a31',
            'cvf_checkbox_border_color' => '#264c41',
            'cvf_checkbox_checked_bg' => '#2d7a58',
            'cvf_checkbox_check_color' => '#ffffff',
            'cvf_toggle_bg_color'  => '#163a31',
            'cvf_toggle_text_color' => '#ebe5d3',
            'cvf_toggle_active_bg' => '#2d7a58',
            'cvf_toggle_active_text' => '#ffffff',
            'cvf_star_inactive_color' => '#71827b',
            'cvf_star_active_color' => '#c2a672',

            'cvf_upload_bg_color'  => '#14302a',
            'cvf_upload_border_color' => '#3a9c75',
            'cvf_upload_text_color' => '#ebe5d3',
            'cvf_upload_icon_color' => '#c2a672',
            'cvf_upload_hint_color' => '#94a89e',
            'cvf_file_btn_bg_color' => '#2d7a58',
            'cvf_file_btn_text_color' => '#ffffff',

            'cvf_button_color'     => '#2d7a58',
            'cvf_button_text'      => '#ffffff',
            'cvf_button_hover_bg'  => '#235e44',
            'cvf_button_border_color' => '#3a9c75',

            'cvf_border_radius'    => 8,
            'cvf_heading_font_size' => 32,
            'cvf_subheading_font_size' => 14,
            'cvf_label_font_size'  => 12,
        ];
    }

    public function sanitize_css( $css ) {
        return wp_strip_all_tags( $css );
    }

    public function sanitize_rich_text( $value ) {
        $value = html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

        $allowed_tags = [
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

        return wp_kses( $value, $allowed_tags );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'toplevel_page_car-valuation-form' !== $hook ) {
            return;
        }
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
        wp_enqueue_media();
        wp_enqueue_style( 'cvf-admin', CVF_PLUGIN_URL . 'assets/css/cvf-admin.css', [], CVF_VERSION );
        wp_enqueue_script( 'cvf-admin', CVF_PLUGIN_URL . 'assets/js/cvf-admin.js', [ 'jquery', 'wp-color-picker' ], CVF_VERSION, true );
    }

    public function render_settings_page() {
        $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
        ?>
        <div class="cvf-admin-wrap">

            <!-- Header -->
            <div class="cvf-admin-header">
                <div class="cvf-header-left">
                    <span class="dashicons dashicons-car cvf-header-icon"></span>
                    <div>
                        <h1><?php esc_html_e( 'Car Valuation Form', 'car-valuation-form' ); ?></h1>
                        <p class="cvf-version">v<?php echo esc_html( CVF_VERSION ); ?></p>
                    </div>
                </div>
                <div class="cvf-header-right">
                    <div class="cvf-shortcode-box">
                        <span class="cvf-shortcode-label"><?php esc_html_e( 'Shortcode', 'car-valuation-form' ); ?></span>
                        <code id="cvf-shortcode-code">[car_valuation_form]</code>
                        <button type="button" class="cvf-copy-btn" id="cvf-copy-shortcode" title="<?php esc_attr_e( 'Copy', 'car-valuation-form' ); ?>">
                            <span class="dashicons dashicons-clipboard"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Status Cards -->
            <div class="cvf-status-cards">
                <div class="cvf-card cvf-card-info">
                    <span class="dashicons dashicons-email-alt"></span>
                    <div>
                        <span class="cvf-card-label"><?php esc_html_e( 'Recipient', 'car-valuation-form' ); ?></span>
                        <span class="cvf-card-value"><?php echo esc_html( get_option( 'cvf_recipient_email', 'Not set' ) ); ?></span>
                    </div>
                </div>
                <div class="cvf-card cvf-card-info">
                    <span class="dashicons dashicons-format-image"></span>
                    <div>
                        <span class="cvf-card-label"><?php esc_html_e( 'Upload Limit', 'car-valuation-form' ); ?></span>
                        <span class="cvf-card-value"><?php printf( '%d files / %d MB each', absint( get_option( 'cvf_max_files', 10 ) ), absint( get_option( 'cvf_max_file_size', 5 ) ) ); ?></span>
                    </div>
                </div>
                <div class="cvf-card cvf-card-info">
                    <span class="dashicons dashicons-admin-appearance"></span>
                    <div>
                        <span class="cvf-card-label"><?php esc_html_e( 'Primary Color', 'car-valuation-form' ); ?></span>
                        <span class="cvf-card-value">
                            <span class="cvf-color-dot" style="background:<?php echo esc_attr( get_option( 'cvf_primary_color', '#2d7a58' ) ); ?>;"></span>
                            <?php echo esc_html( get_option( 'cvf_primary_color', '#2d7a58' ) ); ?>
                        </span>
                    </div>
                </div>
                <div class="cvf-card cvf-card-info">
                    <span class="dashicons dashicons-shield"></span>
                    <div>
                        <span class="cvf-card-label"><?php esc_html_e( 'Privacy URL', 'car-valuation-form' ); ?></span>
                        <span class="cvf-card-value"><?php echo get_option( 'cvf_privacy_url' ) ? esc_html__( 'Configured', 'car-valuation-form' ) : '<span class="cvf-badge-warn">' . esc_html__( 'Not set', 'car-valuation-form' ) . '</span>'; ?></span>
                    </div>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="cvf-tabs-nav">
                <a href="?page=car-valuation-form&tab=general" class="cvf-tab <?php echo 'general' === $active_tab ? 'cvf-tab-active' : ''; ?>">
                    <span class="dashicons dashicons-admin-settings"></span>
                    <?php esc_html_e( 'General', 'car-valuation-form' ); ?>
                </a>
                <a href="?page=car-valuation-form&tab=design" class="cvf-tab <?php echo 'design' === $active_tab ? 'cvf-tab-active' : ''; ?>">
                    <span class="dashicons dashicons-art"></span>
                    <?php esc_html_e( 'Design', 'car-valuation-form' ); ?>
                </a>
                <a href="?page=car-valuation-form&tab=email" class="cvf-tab <?php echo 'email' === $active_tab ? 'cvf-tab-active' : ''; ?>">
                    <span class="dashicons dashicons-email"></span>
                    <?php esc_html_e( 'Email', 'car-valuation-form' ); ?>
                </a>
                <a href="?page=car-valuation-form&tab=uploads" class="cvf-tab <?php echo 'uploads' === $active_tab ? 'cvf-tab-active' : ''; ?>">
                    <span class="dashicons dashicons-upload"></span>
                    <?php esc_html_e( 'Uploads', 'car-valuation-form' ); ?>
                </a>
                <a href="?page=car-valuation-form&tab=advanced" class="cvf-tab <?php echo 'advanced' === $active_tab ? 'cvf-tab-active' : ''; ?>">
                    <span class="dashicons dashicons-admin-tools"></span>
                    <?php esc_html_e( 'Advanced', 'car-valuation-form' ); ?>
                </a>
            </div>

            <!-- Tab Content -->
            <form method="post" action="options.php" class="cvf-settings-form">
                <?php settings_fields( 'cvf_settings_group' ); ?>

                <!-- General Tab -->
                <div class="cvf-tab-content <?php echo 'general' === $active_tab ? 'cvf-tab-visible' : ''; ?>" id="cvf-tab-general">
                    <div class="cvf-settings-panel">
                        <div class="cvf-panel-header">
                            <h2><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e( 'General Settings', 'car-valuation-form' ); ?></h2>
                            <p><?php esc_html_e( 'Configure the basic form settings and behavior.', 'car-valuation-form' ); ?></p>
                        </div>
                        <div class="cvf-panel-body">
                            <div class="cvf-field-group">
                                <label for="cvf_form_title" class="cvf-field-label"><?php esc_html_e( 'Form Heading', 'car-valuation-form' ); ?></label>
                                <textarea id="cvf_form_title" name="cvf_form_title" rows="2" class="cvf-field-textarea cvf-code-textarea" placeholder="WALISER AUTOMOBILE"><?php echo esc_textarea( get_option( 'cvf_form_title', 'WALISER AUTOMOBILE' ) ); ?></textarea>
                                <p class="cvf-field-hint"><?php esc_html_e( 'Main heading shown at the top of the frontend form. You can use HTML like <span style="color:#b79a6a;font-weight:700;">AUTOMOBILE</span>.', 'car-valuation-form' ); ?></p>
                            </div>
                            <div class="cvf-field-group">
                                <label for="cvf_logo_url" class="cvf-field-label"><?php esc_html_e( 'Logo', 'car-valuation-form' ); ?></label>
                                <?php $logo_url_val = get_option( 'cvf_logo_url', '' ); ?>
                                <div class="cvf-media-uploader" data-target="cvf_logo_url">
                                    <div class="cvf-media-preview<?php echo $logo_url_val ? '' : ' is-empty'; ?>">
                                        <?php if ( $logo_url_val ) : ?>
                                            <img src="<?php echo esc_url( $logo_url_val ); ?>" alt="" />
                                        <?php else : ?>
                                            <span class="dashicons dashicons-format-image"></span>
                                            <span class="cvf-media-empty-text"><?php esc_html_e( 'No logo selected', 'car-valuation-form' ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cvf-media-actions">
                                        <button type="button" class="button cvf-media-upload">
                                            <span class="dashicons dashicons-upload"></span>
                                            <?php echo $logo_url_val ? esc_html__( 'Change Logo', 'car-valuation-form' ) : esc_html__( 'Upload / Choose Logo', 'car-valuation-form' ); ?>
                                        </button>
                                        <button type="button" class="button cvf-media-remove"<?php echo $logo_url_val ? '' : ' style="display:none"'; ?>>
                                            <span class="dashicons dashicons-trash"></span>
                                            <?php esc_html_e( 'Remove', 'car-valuation-form' ); ?>
                                        </button>
                                    </div>
                                    <input type="hidden" id="cvf_logo_url" name="cvf_logo_url" value="<?php echo esc_attr( $logo_url_val ); ?>" />
                                </div>
                                <p class="cvf-field-hint"><?php esc_html_e( 'Choose a logo from the media library. Displayed above the form heading. Recommended size: 200x80px (PNG with transparency).', 'car-valuation-form' ); ?></p>
                            </div>
                            <div class="cvf-field-group">
                                <label for="cvf_form_subtitle" class="cvf-field-label"><?php esc_html_e( 'Form Subheading', 'car-valuation-form' ); ?></label>
                                <textarea id="cvf_form_subtitle" name="cvf_form_subtitle" rows="2" class="cvf-field-textarea cvf-code-textarea"><?php echo esc_textarea( get_option( 'cvf_form_subtitle', 'Fahrzeug verkaufen · Kostenlose & unverbindliche Bewertung · Antwort in 24 Stunden' ) ); ?></textarea>
                                <p class="cvf-field-hint"><?php esc_html_e( 'Short text shown directly under the heading. Basic HTML is allowed.', 'car-valuation-form' ); ?></p>
                            </div>
                            <div class="cvf-field-group">
                                <label for="cvf_button_label" class="cvf-field-label"><?php esc_html_e( 'Submit Button Text', 'car-valuation-form' ); ?></label>
                                <input type="text" id="cvf_button_label" name="cvf_button_label" value="<?php echo esc_attr( get_option( 'cvf_button_label', 'Anfrage absenden' ) ); ?>" class="cvf-field-input" />
                            </div>
                            <div class="cvf-field-row">
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_make_options" class="cvf-field-label"><?php esc_html_e( 'Marke Dropdown Items', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_make_options" name="cvf_make_options" rows="10" class="cvf-field-textarea cvf-code-textarea" placeholder="Audi&#10;BMW&#10;Mercedes-Benz"><?php echo esc_textarea( get_option( 'cvf_make_options', "Audi\nBMW\nFord" ) ); ?></textarea>
                                    <p class="cvf-field-hint"><?php esc_html_e( 'One item per line. Use --- on its own line to create a separator.', 'car-valuation-form' ); ?></p>
                                </div>
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_fuel_options" class="cvf-field-label"><?php esc_html_e( 'Kraftstoff Dropdown Items', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_fuel_options" name="cvf_fuel_options" rows="4" class="cvf-field-textarea cvf-code-textarea" placeholder="Benzin&#10;Diesel&#10;Elektro"><?php echo esc_textarea( get_option( 'cvf_fuel_options', "Benzin\nDiesel\nElektro" ) ); ?></textarea>
                                </div>
                            </div>
                            <div class="cvf-field-group">
                                <label for="cvf_transmission_options" class="cvf-field-label"><?php esc_html_e( 'Getriebe Dropdown Items', 'car-valuation-form' ); ?></label>
                                <textarea id="cvf_transmission_options" name="cvf_transmission_options" rows="4" class="cvf-field-textarea cvf-code-textarea" placeholder="Manuell&#10;Automatik"><?php echo esc_textarea( get_option( 'cvf_transmission_options', "Manuell\nHalbautomatik\nAutomatik" ) ); ?></textarea>
                                <p class="cvf-field-hint"><?php esc_html_e( 'Each line becomes one dropdown option in the frontend form.', 'car-valuation-form' ); ?></p>
                            </div>
                            <div class="cvf-field-row">
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_salutation_options" class="cvf-field-label"><?php esc_html_e( 'Anrede Dropdown Items', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_salutation_options" name="cvf_salutation_options" rows="4" class="cvf-field-textarea cvf-code-textarea"><?php echo esc_textarea( get_option( 'cvf_salutation_options', "Frau\nHerr" ) ); ?></textarea>
                                </div>
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_door_options" class="cvf-field-label"><?php esc_html_e( 'Anzahl Türen Dropdown Items', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_door_options" name="cvf_door_options" rows="4" class="cvf-field-textarea cvf-code-textarea"><?php echo esc_textarea( get_option( 'cvf_door_options', "2/3 Türen\n4/5 Türen" ) ); ?></textarea>
                                </div>
                            </div>
                            <div class="cvf-field-row">
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_air_conditioning_options" class="cvf-field-label"><?php esc_html_e( 'Klimaanlage Dropdown Items', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_air_conditioning_options" name="cvf_air_conditioning_options" rows="4" class="cvf-field-textarea cvf-code-textarea"><?php echo esc_textarea( get_option( 'cvf_air_conditioning_options', "Klimaanlage\nKlimaautomatik\nKeine Klimatisierung" ) ); ?></textarea>
                                </div>
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_service_history_options" class="cvf-field-label"><?php esc_html_e( 'Scheckheft Dropdown Items', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_service_history_options" name="cvf_service_history_options" rows="6" class="cvf-field-textarea cvf-code-textarea"><?php echo esc_textarea( get_option( 'cvf_service_history_options', "Ja - Scheckheft gepflegt bei Vertragswerkstatt\nJa - Scheckheft gepflegt bei freier Werkstatt\nTeilweise - Scheckheft gepflegt\nNein - Kein Scheckheft vorhanden" ) ); ?></textarea>
                                </div>
                            </div>
                            <div class="cvf-field-row">
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_tuv_options" class="cvf-field-label"><?php esc_html_e( 'HU / TÜV Dropdown Items', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_tuv_options" name="cvf_tuv_options" rows="8" class="cvf-field-textarea cvf-code-textarea"><?php echo esc_textarea( get_option( 'cvf_tuv_options', "Kein TÜV\n2 Wochen\n1 Monat\n2 Monate\n3 Monate\n4 Monate\n5 Monate\n6 Monate\n7 Monate\n8 Monate\n9 Monate\n10 Monate\n11 Monate\n12 Monate\n13-15 Monate\n16-18 Monate\n19-21 Monate\n22-24 Monate" ) ); ?></textarea>
                                </div>
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_owner_options" class="cvf-field-label"><?php esc_html_e( 'Vorbesitzer Dropdown Items', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_owner_options" name="cvf_owner_options" rows="4" class="cvf-field-textarea cvf-code-textarea"><?php echo esc_textarea( get_option( 'cvf_owner_options', "1\n2\n3\n4+\nNicht bekannt" ) ); ?></textarea>
                                </div>
                            </div>
                            <div class="cvf-field-group">
                                <label for="cvf_privacy_url" class="cvf-field-label"><?php esc_html_e( 'Privacy Policy URL', 'car-valuation-form' ); ?></label>
                                <input type="url" id="cvf_privacy_url" name="cvf_privacy_url" value="<?php echo esc_attr( get_option( 'cvf_privacy_url' ) ); ?>" class="cvf-field-input" placeholder="https://example.com/privacy-policy" />
                                <p class="cvf-field-hint"><?php esc_html_e( 'Link in the GDPR consent checkbox. Leave empty for plain text.', 'car-valuation-form' ); ?></p>
                            </div>
                            <div class="cvf-field-row">
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_success_message" class="cvf-field-label"><?php esc_html_e( 'Success Message', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_success_message" name="cvf_success_message" rows="3" class="cvf-field-textarea" placeholder="<?php esc_attr_e( 'Vielen Dank! Ihre Anfrage wurde erfolgreich gesendet.', 'car-valuation-form' ); ?>"><?php echo esc_textarea( get_option( 'cvf_success_message', '' ) ); ?></textarea>
                                </div>
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_error_message" class="cvf-field-label"><?php esc_html_e( 'Error Message', 'car-valuation-form' ); ?></label>
                                    <textarea id="cvf_error_message" name="cvf_error_message" rows="3" class="cvf-field-textarea" placeholder="<?php esc_attr_e( 'Es ist ein Fehler aufgetreten. Bitte versuchen Sie es erneut.', 'car-valuation-form' ); ?>"><?php echo esc_textarea( get_option( 'cvf_error_message', '' ) ); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Design Tab -->
                <div class="cvf-tab-content <?php echo 'design' === $active_tab ? 'cvf-tab-visible' : ''; ?>" id="cvf-tab-design">
                    <?php $defaults = self::color_defaults(); ?>
                    <div class="cvf-design-layout">
                        <div class="cvf-design-main">

                            <div class="cvf-design-toolbar">
                                <div class="cvf-design-toolbar-text">
                                    <h2><?php esc_html_e( 'Advanced Customization', 'car-valuation-form' ); ?></h2>
                                    <p><?php esc_html_e( 'Customize every part of the form. Each group can be expanded individually.', 'car-valuation-form' ); ?></p>
                                </div>
                                <div class="cvf-design-toolbar-actions">
                                    <button type="button" class="button cvf-group-toggle-all" data-action="expand"><?php esc_html_e( 'Expand all', 'car-valuation-form' ); ?></button>
                                    <button type="button" class="button cvf-group-toggle-all" data-action="collapse"><?php esc_html_e( 'Collapse all', 'car-valuation-form' ); ?></button>
                                </div>
                            </div>

                            <?php
                            $this->render_design_group(
                                'container',
                                __( 'Form Container & Background', 'car-valuation-form' ),
                                __( 'Outer form background and global look.', 'car-valuation-form' ),
                                'dashicons-screenoptions',
                                [
                                    [ 'name' => 'cvf_bg_color', 'label' => __( 'Form Background', 'car-valuation-form' ), 'hint' => __( 'Outer form background gradient base.', 'car-valuation-form' ), 'default' => $defaults['cvf_bg_color'] ],
                                    [ 'name' => 'cvf_form_border_color', 'label' => __( 'Form Border', 'car-valuation-form' ), 'hint' => __( 'Outline color around the entire form card.', 'car-valuation-form' ), 'default' => $defaults['cvf_form_border_color'] ],
                                    [ 'name' => 'cvf_primary_color', 'label' => __( 'Primary Color', 'car-valuation-form' ), 'hint' => __( 'Used for highlights, focus rings, accents.', 'car-valuation-form' ), 'default' => $defaults['cvf_primary_color'] ],
                                    [ 'name' => 'cvf_accent_color', 'label' => __( 'Accent Color', 'car-valuation-form' ), 'hint' => __( 'Subtle background tint (upload zone fallback, soft surfaces).', 'car-valuation-form' ), 'default' => $defaults['cvf_accent_color'] ],
                                    [ 'name' => 'cvf_border_radius', 'label' => __( 'Border Radius (px)', 'car-valuation-form' ), 'type' => 'range', 'min' => 0, 'max' => 24, 'default' => $defaults['cvf_border_radius'] ],
                                ],
                                true
                            );

                            $this->render_design_group(
                                'hero',
                                __( 'Hero / Heading Section', 'car-valuation-form' ),
                                __( 'Top banner area with logo, title and tagline.', 'car-valuation-form' ),
                                'dashicons-megaphone',
                                [
                                    [ 'name' => 'cvf_hero_bg_color', 'label' => __( 'Hero Background', 'car-valuation-form' ), 'hint' => __( 'Background for the heading/banner section.', 'car-valuation-form' ), 'default' => $defaults['cvf_hero_bg_color'] ],
                                    [ 'name' => 'cvf_heading_color', 'label' => __( 'Heading Text', 'car-valuation-form' ), 'hint' => __( 'Main heading color.', 'car-valuation-form' ), 'default' => $defaults['cvf_heading_color'] ],
                                    [ 'name' => 'cvf_subheading_color', 'label' => __( 'Subheading Text', 'car-valuation-form' ), 'hint' => __( 'Tagline / subtitle color.', 'car-valuation-form' ), 'default' => $defaults['cvf_subheading_color'] ],
                                    [ 'name' => 'cvf_divider_color', 'label' => __( 'Divider Line', 'car-valuation-form' ), 'hint' => __( 'Line shown below the heading area.', 'car-valuation-form' ), 'default' => $defaults['cvf_divider_color'] ],
                                    [ 'name' => 'cvf_heading_font_size', 'label' => __( 'Heading Font Size (px)', 'car-valuation-form' ), 'type' => 'number', 'min' => 14, 'max' => 64, 'default' => $defaults['cvf_heading_font_size'] ],
                                    [ 'name' => 'cvf_subheading_font_size', 'label' => __( 'Subheading Font Size (px)', 'car-valuation-form' ), 'type' => 'number', 'min' => 10, 'max' => 28, 'default' => $defaults['cvf_subheading_font_size'] ],
                                ]
                            );

                            $this->render_design_group(
                                'section',
                                __( 'Section Cards', 'car-valuation-form' ),
                                __( 'Each numbered step (01, 02, 03, 04) is a section card.', 'car-valuation-form' ),
                                'dashicons-layout',
                                [
                                    [ 'name' => 'cvf_section_bg_color', 'label' => __( 'Section Background', 'car-valuation-form' ), 'hint' => __( 'Background of each section card.', 'car-valuation-form' ), 'default' => $defaults['cvf_section_bg_color'] ],
                                    [ 'name' => 'cvf_section_border_color', 'label' => __( 'Section Border', 'car-valuation-form' ), 'hint' => __( 'Card outline and divider.', 'car-valuation-form' ), 'default' => $defaults['cvf_section_border_color'] ],
                                    [ 'name' => 'cvf_section_title_color', 'label' => __( 'Section Title', 'car-valuation-form' ), 'hint' => __( 'Title text inside each section ("Fahrzeugdaten" etc).', 'car-valuation-form' ), 'default' => $defaults['cvf_section_title_color'] ],
                                    [ 'name' => 'cvf_section_index_bg', 'label' => __( 'Section Index Background', 'car-valuation-form' ), 'hint' => __( 'Background of the round 01/02/03 badge.', 'car-valuation-form' ), 'default' => $defaults['cvf_section_index_bg'] ],
                                    [ 'name' => 'cvf_section_index_color', 'label' => __( 'Section Index Text', 'car-valuation-form' ), 'hint' => __( 'Number color inside the section badge.', 'car-valuation-form' ), 'default' => $defaults['cvf_section_index_color'] ],
                                ]
                            );

                            $this->render_design_group(
                                'labels',
                                __( 'Labels & Text', 'car-valuation-form' ),
                                __( 'Field labels, hints, required marker, helper text.', 'car-valuation-form' ),
                                'dashicons-editor-textcolor',
                                [
                                    [ 'name' => 'cvf_label_color', 'label' => __( 'Field Label Color', 'car-valuation-form' ), 'hint' => __( 'Label above each input (e.g. "Marke", "Modell").', 'car-valuation-form' ), 'default' => $defaults['cvf_label_color'] ],
                                    [ 'name' => 'cvf_text_color', 'label' => __( 'General Text Color', 'car-valuation-form' ), 'hint' => __( 'Default body text color inside the form.', 'car-valuation-form' ), 'default' => $defaults['cvf_text_color'] ],
                                    [ 'name' => 'cvf_hint_color', 'label' => __( 'Hint / Helper Text', 'car-valuation-form' ), 'hint' => __( 'Small helper text under fields and the consent line.', 'car-valuation-form' ), 'default' => $defaults['cvf_hint_color'] ],
                                    [ 'name' => 'cvf_required_color', 'label' => __( 'Required Asterisk (*)', 'car-valuation-form' ), 'hint' => __( 'Color of the * marker on required fields.', 'car-valuation-form' ), 'default' => $defaults['cvf_required_color'] ],
                                    [ 'name' => 'cvf_label_font_size', 'label' => __( 'Label Font Size (px)', 'car-valuation-form' ), 'type' => 'number', 'min' => 10, 'max' => 20, 'default' => $defaults['cvf_label_font_size'] ],
                                ]
                            );

                            $this->render_design_group(
                                'fields',
                                __( 'Input Fields', 'car-valuation-form' ),
                                __( 'Text inputs, number, email, textarea fields.', 'car-valuation-form' ),
                                'dashicons-edit',
                                [
                                    [ 'name' => 'cvf_field_bg_color', 'label' => __( 'Field Background', 'car-valuation-form' ), 'hint' => __( 'Background color of input and textarea fields.', 'car-valuation-form' ), 'default' => $defaults['cvf_field_bg_color'] ],
                                    [ 'name' => 'cvf_field_text_color', 'label' => __( 'Field Text Color', 'car-valuation-form' ), 'hint' => __( 'Text typed inside the input.', 'car-valuation-form' ), 'default' => $defaults['cvf_field_text_color'] ],
                                    [ 'name' => 'cvf_border_color', 'label' => __( 'Field Border', 'car-valuation-form' ), 'hint' => __( 'Default field border color.', 'car-valuation-form' ), 'default' => $defaults['cvf_border_color'] ],
                                    [ 'name' => 'cvf_field_focus_color', 'label' => __( 'Field Focus Color', 'car-valuation-form' ), 'hint' => __( 'Border + glow color when a field is focused.', 'car-valuation-form' ), 'default' => $defaults['cvf_field_focus_color'] ],
                                    [ 'name' => 'cvf_field_placeholder_color', 'label' => __( 'Placeholder Color', 'car-valuation-form' ), 'hint' => __( 'Placeholder text inside empty fields.', 'car-valuation-form' ), 'default' => $defaults['cvf_field_placeholder_color'] ],
                                ]
                            );

                            $this->render_design_group(
                                'dropdown',
                                __( 'Dropdown / Select', 'car-valuation-form' ),
                                __( 'Native dropdown trigger, options, hover state, arrow.', 'car-valuation-form' ),
                                'dashicons-arrow-down-alt2',
                                [
                                    [ 'name' => 'cvf_dropdown_bg_color', 'label' => __( 'Dropdown Background', 'car-valuation-form' ), 'hint' => __( 'Background of the closed dropdown control.', 'car-valuation-form' ), 'default' => $defaults['cvf_dropdown_bg_color'] ],
                                    [ 'name' => 'cvf_dropdown_text_color', 'label' => __( 'Dropdown Text', 'car-valuation-form' ), 'hint' => __( 'Selected value text color.', 'car-valuation-form' ), 'default' => $defaults['cvf_dropdown_text_color'] ],
                                    [ 'name' => 'cvf_dropdown_option_bg', 'label' => __( 'Option List Background', 'car-valuation-form' ), 'hint' => __( 'Background of the open options list.', 'car-valuation-form' ), 'default' => $defaults['cvf_dropdown_option_bg'] ],
                                    [ 'name' => 'cvf_dropdown_option_hover_bg', 'label' => __( 'Option Hover Background', 'car-valuation-form' ), 'hint' => __( 'Highlight color when hovering an option.', 'car-valuation-form' ), 'default' => $defaults['cvf_dropdown_option_hover_bg'] ],
                                    [ 'name' => 'cvf_dropdown_arrow_color', 'label' => __( 'Dropdown Arrow', 'car-valuation-form' ), 'hint' => __( 'Color of the small chevron on the right side.', 'car-valuation-form' ), 'default' => $defaults['cvf_dropdown_arrow_color'] ],
                                ]
                            );

                            $this->render_design_group(
                                'choice',
                                __( 'Checkbox, Toggle Pills & Stars', 'car-valuation-form' ),
                                __( 'Consent checkbox, "Unfallschaden" pills, rating stars.', 'car-valuation-form' ),
                                'dashicons-yes-alt',
                                [
                                    [ 'name' => 'cvf_checkbox_bg_color', 'label' => __( 'Checkbox Background', 'car-valuation-form' ), 'hint' => __( 'Background of unchecked checkbox.', 'car-valuation-form' ), 'default' => $defaults['cvf_checkbox_bg_color'] ],
                                    [ 'name' => 'cvf_checkbox_border_color', 'label' => __( 'Checkbox Border', 'car-valuation-form' ), 'hint' => __( 'Border color of the checkbox.', 'car-valuation-form' ), 'default' => $defaults['cvf_checkbox_border_color'] ],
                                    [ 'name' => 'cvf_checkbox_checked_bg', 'label' => __( 'Checkbox Checked Background', 'car-valuation-form' ), 'hint' => __( 'Background after the checkbox is selected.', 'car-valuation-form' ), 'default' => $defaults['cvf_checkbox_checked_bg'] ],
                                    [ 'name' => 'cvf_checkbox_check_color', 'label' => __( 'Checkmark Color', 'car-valuation-form' ), 'hint' => __( 'The ✓ inside the checked box.', 'car-valuation-form' ), 'default' => $defaults['cvf_checkbox_check_color'] ],
                                    [ 'name' => 'cvf_toggle_bg_color', 'label' => __( 'Toggle Pill Background', 'car-valuation-form' ), 'hint' => __( 'Unselected pill ("Kein Unfallschaden" etc).', 'car-valuation-form' ), 'default' => $defaults['cvf_toggle_bg_color'] ],
                                    [ 'name' => 'cvf_toggle_text_color', 'label' => __( 'Toggle Pill Text', 'car-valuation-form' ), 'hint' => __( 'Text color of unselected pills.', 'car-valuation-form' ), 'default' => $defaults['cvf_toggle_text_color'] ],
                                    [ 'name' => 'cvf_toggle_active_bg', 'label' => __( 'Toggle Active Background', 'car-valuation-form' ), 'hint' => __( 'Background of the selected pill.', 'car-valuation-form' ), 'default' => $defaults['cvf_toggle_active_bg'] ],
                                    [ 'name' => 'cvf_toggle_active_text', 'label' => __( 'Toggle Active Text', 'car-valuation-form' ), 'hint' => __( 'Text color of the selected pill.', 'car-valuation-form' ), 'default' => $defaults['cvf_toggle_active_text'] ],
                                    [ 'name' => 'cvf_star_inactive_color', 'label' => __( 'Star Inactive Color', 'car-valuation-form' ), 'hint' => __( 'Empty rating stars.', 'car-valuation-form' ), 'default' => $defaults['cvf_star_inactive_color'] ],
                                    [ 'name' => 'cvf_star_active_color', 'label' => __( 'Star Active Color', 'car-valuation-form' ), 'hint' => __( 'Filled rating stars (selected).', 'car-valuation-form' ), 'default' => $defaults['cvf_star_active_color'] ],
                                ]
                            );

                            $this->render_design_group(
                                'upload',
                                __( 'Image & Document Upload', 'car-valuation-form' ),
                                __( 'Drag-and-drop zone for photos and PDF/DOC uploads.', 'car-valuation-form' ),
                                'dashicons-upload',
                                [
                                    [ 'name' => 'cvf_upload_bg_color', 'label' => __( 'Upload Zone Background', 'car-valuation-form' ), 'hint' => __( 'Background of the drag-drop upload area.', 'car-valuation-form' ), 'default' => $defaults['cvf_upload_bg_color'] ],
                                    [ 'name' => 'cvf_upload_border_color', 'label' => __( 'Upload Zone Border', 'car-valuation-form' ), 'hint' => __( 'Dashed border around the upload area.', 'car-valuation-form' ), 'default' => $defaults['cvf_upload_border_color'] ],
                                    [ 'name' => 'cvf_upload_text_color', 'label' => __( 'Upload Main Text', 'car-valuation-form' ), 'hint' => __( '"Klicken oder Bilder hierher ziehen" text.', 'car-valuation-form' ), 'default' => $defaults['cvf_upload_text_color'] ],
                                    [ 'name' => 'cvf_upload_icon_color', 'label' => __( 'Upload Icon Color', 'car-valuation-form' ), 'hint' => __( 'Color of the upload icon SVG.', 'car-valuation-form' ), 'default' => $defaults['cvf_upload_icon_color'] ],
                                    [ 'name' => 'cvf_upload_hint_color', 'label' => __( 'Upload Hint Text', 'car-valuation-form' ), 'hint' => __( '"JPG, PNG, WEBP..." hint text.', 'car-valuation-form' ), 'default' => $defaults['cvf_upload_hint_color'] ],
                                    [ 'name' => 'cvf_file_btn_bg_color', 'label' => __( 'Choose File Button BG', 'car-valuation-form' ), 'hint' => __( 'Native "Browse..." button background (document upload).', 'car-valuation-form' ), 'default' => $defaults['cvf_file_btn_bg_color'] ],
                                    [ 'name' => 'cvf_file_btn_text_color', 'label' => __( 'Choose File Button Text', 'car-valuation-form' ), 'hint' => __( 'Native "Browse..." button text color.', 'car-valuation-form' ), 'default' => $defaults['cvf_file_btn_text_color'] ],
                                ]
                            );

                            $this->render_design_group(
                                'button',
                                __( 'Submit Button', 'car-valuation-form' ),
                                __( 'The big "Anfrage absenden" button at the bottom.', 'car-valuation-form' ),
                                'dashicons-button',
                                [
                                    [ 'name' => 'cvf_button_color', 'label' => __( 'Button Background', 'car-valuation-form' ), 'hint' => __( 'Background color of the submit button.', 'car-valuation-form' ), 'default' => $defaults['cvf_button_color'] ],
                                    [ 'name' => 'cvf_button_text', 'label' => __( 'Button Text', 'car-valuation-form' ), 'hint' => __( 'Text/label color of the submit button.', 'car-valuation-form' ), 'default' => $defaults['cvf_button_text'] ],
                                    [ 'name' => 'cvf_button_hover_bg', 'label' => __( 'Button Hover Background', 'car-valuation-form' ), 'hint' => __( 'Bottom gradient stop / hover tint.', 'car-valuation-form' ), 'default' => $defaults['cvf_button_hover_bg'] ],
                                    [ 'name' => 'cvf_button_border_color', 'label' => __( 'Button Border', 'car-valuation-form' ), 'hint' => __( 'Outline color of the submit button.', 'car-valuation-form' ), 'default' => $defaults['cvf_button_border_color'] ],
                                ]
                            );
                            ?>
                        </div>

                        <!-- Live Preview -->
                        <div class="cvf-settings-panel cvf-preview-panel">
                            <div class="cvf-panel-header">
                                <h2><span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Live Preview', 'car-valuation-form' ); ?></h2>
                            </div>
                            <div class="cvf-panel-body">
                                <div class="cvf-live-preview" id="cvf-live-preview">
                                    <div class="cvf-lp-hero">
                                        <h3 class="cvf-lp-title"><?php echo esc_html( wp_strip_all_tags( get_option( 'cvf_form_title', 'WALISER AUTOMOBILE' ) ) ); ?></h3>
                                        <p class="cvf-lp-subtitle"><?php echo esc_html( wp_strip_all_tags( get_option( 'cvf_form_subtitle', 'Fahrzeug verkaufen - Kostenlose & unverbindliche Bewertung - Antwort in 24 Stunden' ) ) ); ?></p>
                                        <div class="cvf-lp-divider"></div>
                                    </div>

                                    <div class="cvf-lp-fieldset">
                                        <div class="cvf-lp-section-head">
                                            <span class="cvf-lp-index">01</span>
                                            <span class="cvf-lp-step"><?php esc_html_e( 'Fahrzeugdaten', 'car-valuation-form' ); ?></span>
                                            <span class="cvf-lp-line"></span>
                                        </div>
                                        <div class="cvf-lp-row">
                                            <div class="cvf-lp-field">
                                                <span class="cvf-lp-label"><?php esc_html_e( 'Marke', 'car-valuation-form' ); ?> <span class="cvf-lp-req">*</span></span>
                                                <div class="cvf-lp-select cvf-lp-input-active">
                                                    <span class="cvf-lp-select-value"><?php esc_html_e( 'Audi', 'car-valuation-form' ); ?></span>
                                                    <span class="cvf-lp-select-arrow">▾</span>
                                                </div>
                                            </div>
                                            <div class="cvf-lp-field">
                                                <span class="cvf-lp-label"><?php esc_html_e( 'Modell', 'car-valuation-form' ); ?> <span class="cvf-lp-req">*</span></span>
                                                <div class="cvf-lp-input cvf-lp-placeholder"><?php esc_html_e( 'z.B. A4, Golf, 3er', 'car-valuation-form' ); ?></div>
                                            </div>
                                        </div>
                                        <div class="cvf-lp-dropdown-list">
                                            <div class="cvf-lp-option cvf-lp-option-hover">Audi</div>
                                            <div class="cvf-lp-option">BMW</div>
                                            <div class="cvf-lp-option">Mercedes-Benz</div>
                                        </div>
                                        <div class="cvf-lp-row">
                                            <div class="cvf-lp-field">
                                                <span class="cvf-lp-label"><?php esc_html_e( 'Erstzulassung', 'car-valuation-form' ); ?> <span class="cvf-lp-req">*</span></span>
                                                <div class="cvf-lp-input">MM/JJJJ</div>
                                            </div>
                                            <div class="cvf-lp-field">
                                                <span class="cvf-lp-label"><?php esc_html_e( 'Kilometerstand', 'car-valuation-form' ); ?> <span class="cvf-lp-req">*</span></span>
                                                <div class="cvf-lp-input">85.000 km</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="cvf-lp-fieldset">
                                        <div class="cvf-lp-section-head">
                                            <span class="cvf-lp-index">02</span>
                                            <span class="cvf-lp-step"><?php esc_html_e( 'Unfallschaden', 'car-valuation-form' ); ?></span>
                                            <span class="cvf-lp-line"></span>
                                        </div>
                                        <div class="cvf-lp-pills">
                                            <span class="cvf-lp-pill cvf-lp-pill-active">Kein Unfallschaden</span>
                                            <span class="cvf-lp-pill">Reparierter Schaden</span>
                                            <span class="cvf-lp-pill">Schaden vorhanden</span>
                                        </div>
                                        <div class="cvf-lp-row">
                                            <div class="cvf-lp-field cvf-lp-field-full">
                                                <span class="cvf-lp-label"><?php esc_html_e( 'Allgemeiner Zustand', 'car-valuation-form' ); ?> <span class="cvf-lp-req">*</span></span>
                                                <div class="cvf-lp-stars">
                                                    <span class="cvf-lp-star cvf-lp-star-active">★</span>
                                                    <span class="cvf-lp-star cvf-lp-star-active">★</span>
                                                    <span class="cvf-lp-star cvf-lp-star-active">★</span>
                                                    <span class="cvf-lp-star cvf-lp-star-active">★</span>
                                                    <span class="cvf-lp-star">★</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="cvf-lp-fieldset">
                                        <div class="cvf-lp-section-head">
                                            <span class="cvf-lp-index">03</span>
                                            <span class="cvf-lp-step"><?php esc_html_e( 'Fahrzeugfotos', 'car-valuation-form' ); ?></span>
                                            <span class="cvf-lp-line"></span>
                                        </div>
                                        <div class="cvf-lp-upload">
                                            <div class="cvf-lp-upload-icon">
                                                <svg viewBox="0 0 48 48" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="6" y="10" width="36" height="28" rx="4"/>
                                                    <circle cx="18" cy="22" r="4"/>
                                                    <path d="M6 34l10-10 8 8 6-6 12 12" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                            </div>
                                            <div class="cvf-lp-upload-text"><?php esc_html_e( 'Klicken oder Bilder hierher ziehen', 'car-valuation-form' ); ?></div>
                                            <div class="cvf-lp-upload-hint"><?php esc_html_e( 'JPG, PNG, WEBP. Max. 10 Dateien.', 'car-valuation-form' ); ?></div>
                                        </div>
                                        <div class="cvf-lp-file-btn-wrap">
                                            <span class="cvf-lp-file-btn">Datei auswählen</span>
                                            <span class="cvf-lp-file-name"><?php esc_html_e( 'Keine ausgewählt', 'car-valuation-form' ); ?></span>
                                        </div>
                                    </div>

                                    <div class="cvf-lp-fieldset">
                                        <div class="cvf-lp-section-head">
                                            <span class="cvf-lp-index">04</span>
                                            <span class="cvf-lp-step"><?php esc_html_e( 'Kontaktdaten', 'car-valuation-form' ); ?></span>
                                            <span class="cvf-lp-line"></span>
                                        </div>
                                        <div class="cvf-lp-row">
                                            <div class="cvf-lp-field">
                                                <span class="cvf-lp-label"><?php esc_html_e( 'E-Mail', 'car-valuation-form' ); ?> <span class="cvf-lp-req">*</span></span>
                                                <div class="cvf-lp-input">info@example.com</div>
                                            </div>
                                            <div class="cvf-lp-field">
                                                <span class="cvf-lp-label"><?php esc_html_e( 'Telefon', 'car-valuation-form' ); ?> <span class="cvf-lp-req">*</span></span>
                                                <div class="cvf-lp-input">+49 176 99 222 326</div>
                                            </div>
                                        </div>
                                        <div class="cvf-lp-consent">
                                            <span class="cvf-lp-checkbox cvf-lp-checkbox-checked"><span class="cvf-lp-check">✓</span></span>
                                            <span class="cvf-lp-consent-text"><?php esc_html_e( 'Ich stimme der Datenschutzerklärung zu.', 'car-valuation-form' ); ?> <span class="cvf-lp-req">*</span></span>
                                        </div>
                                        <p class="cvf-lp-note">* <?php esc_html_e( 'Pflichtfelder.', 'car-valuation-form' ); ?></p>
                                    </div>

                                    <div class="cvf-lp-btn"><?php echo esc_html( get_option( 'cvf_button_label', 'Anfrage absenden' ) ); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Email Tab -->
                <div class="cvf-tab-content <?php echo 'email' === $active_tab ? 'cvf-tab-visible' : ''; ?>" id="cvf-tab-email">
                    <div class="cvf-settings-panel">
                        <div class="cvf-panel-header">
                            <h2><span class="dashicons dashicons-email"></span> <?php esc_html_e( 'Email Settings', 'car-valuation-form' ); ?></h2>
                            <p><?php esc_html_e( 'Configure how form submissions are delivered via email.', 'car-valuation-form' ); ?></p>
                        </div>
                        <div class="cvf-panel-body">
                            <div class="cvf-field-group">
                                <label for="cvf_recipient_email" class="cvf-field-label">
                                    <?php esc_html_e( 'Recipient Email', 'car-valuation-form' ); ?>
                                    <span class="cvf-required-badge"><?php esc_html_e( 'Required', 'car-valuation-form' ); ?></span>
                                </label>
                                <input type="email" id="cvf_recipient_email" name="cvf_recipient_email" value="<?php echo esc_attr( get_option( 'cvf_recipient_email' ) ); ?>" class="cvf-field-input" required placeholder="admin@example.com" />
                                <p class="cvf-field-hint"><?php esc_html_e( 'All form submissions will be sent to this email address.', 'car-valuation-form' ); ?></p>
                            </div>
                            <div class="cvf-field-group">
                                <label for="cvf_cc_email" class="cvf-field-label"><?php esc_html_e( 'CC Email (optional)', 'car-valuation-form' ); ?></label>
                                <input type="text" id="cvf_cc_email" name="cvf_cc_email" value="<?php echo esc_attr( get_option( 'cvf_cc_email', '' ) ); ?>" class="cvf-field-input" placeholder="cc@example.com" />
                                <p class="cvf-field-hint"><?php esc_html_e( 'Send a copy to this address. Separate multiple with commas.', 'car-valuation-form' ); ?></p>
                            </div>
                            <div class="cvf-field-group">
                                <label for="cvf_email_subject" class="cvf-field-label"><?php esc_html_e( 'Email Subject Template', 'car-valuation-form' ); ?></label>
                                <input type="text" id="cvf_email_subject" name="cvf_email_subject" value="<?php echo esc_attr( get_option( 'cvf_email_subject', '' ) ); ?>" class="cvf-field-input" placeholder="Fahrzeugbewertung: {make} {model} ({year})" />
                                <p class="cvf-field-hint"><?php esc_html_e( 'Available tags: {make}, {model}, {year}, {email}. Leave empty for default.', 'car-valuation-form' ); ?></p>
                            </div>

                            <div class="cvf-panel-header" style="margin-top:30px;border-top:1px solid #e2e8f0;padding-top:24px;">
                                <h2><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Visitor Confirmation Email', 'car-valuation-form' ); ?></h2>
                                <p><?php esc_html_e( 'Send an automatic confirmation email to the form submitter after their request is received.', 'car-valuation-form' ); ?></p>
                            </div>

                            <div class="cvf-field-group">
                                <label class="cvf-field-label" style="display:flex;align-items:center;gap:10px;">
                                    <input type="checkbox" name="cvf_confirmation_enabled" value="1" <?php checked( 1, (int) get_option( 'cvf_confirmation_enabled', 1 ) ); ?> />
                                    <?php esc_html_e( 'Send confirmation email to the submitter', 'car-valuation-form' ); ?>
                                </label>
                                <p class="cvf-field-hint"><?php esc_html_e( 'When enabled, the visitor receives a confirmation email summarizing their request.', 'car-valuation-form' ); ?></p>
                            </div>

                            <div class="cvf-field-group">
                                <label for="cvf_confirmation_subject" class="cvf-field-label"><?php esc_html_e( 'Confirmation Subject', 'car-valuation-form' ); ?></label>
                                <input type="text" id="cvf_confirmation_subject" name="cvf_confirmation_subject" value="<?php echo esc_attr( get_option( 'cvf_confirmation_subject', '' ) ); ?>" class="cvf-field-input" placeholder="Ihre Anfrage bei {site_name} - {make} {model}" />
                                <p class="cvf-field-hint"><?php esc_html_e( 'Available tags: {site_name}, {make}, {model}, {year}, {name}. Leave empty for default.', 'car-valuation-form' ); ?></p>
                            </div>

                            <div class="cvf-field-group">
                                <label for="cvf_confirmation_intro" class="cvf-field-label"><?php esc_html_e( 'Intro Message', 'car-valuation-form' ); ?></label>
                                <textarea id="cvf_confirmation_intro" name="cvf_confirmation_intro" rows="4" class="cvf-field-textarea" placeholder="<?php esc_attr_e( 'vielen Dank für Ihre Anfrage zur Fahrzeugbewertung. Wir haben Ihre Daten erhalten und werden uns innerhalb von 24 Stunden bei Ihnen melden.', 'car-valuation-form' ); ?>"><?php echo esc_textarea( get_option( 'cvf_confirmation_intro', '' ) ); ?></textarea>
                                <p class="cvf-field-hint"><?php esc_html_e( 'The personalised greeting body, shown right after the salutation. Available tags: {name}, {site_name}.', 'car-valuation-form' ); ?></p>
                            </div>

                            <div class="cvf-field-row">
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_confirmation_contact_phone" class="cvf-field-label"><?php esc_html_e( 'Contact Phone (shown in email)', 'car-valuation-form' ); ?></label>
                                    <input type="text" id="cvf_confirmation_contact_phone" name="cvf_confirmation_contact_phone" value="<?php echo esc_attr( get_option( 'cvf_confirmation_contact_phone', '' ) ); ?>" class="cvf-field-input" placeholder="+49 30 1234567" />
                                </div>
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_confirmation_contact_email" class="cvf-field-label"><?php esc_html_e( 'Contact Email (shown in email)', 'car-valuation-form' ); ?></label>
                                    <input type="email" id="cvf_confirmation_contact_email" name="cvf_confirmation_contact_email" value="<?php echo esc_attr( get_option( 'cvf_confirmation_contact_email', '' ) ); ?>" class="cvf-field-input" placeholder="info@example.com" />
                                </div>
                            </div>

                            <div class="cvf-field-group">
                                <label for="cvf_confirmation_signoff" class="cvf-field-label"><?php esc_html_e( 'Sign-off Name', 'car-valuation-form' ); ?></label>
                                <input type="text" id="cvf_confirmation_signoff" name="cvf_confirmation_signoff" value="<?php echo esc_attr( get_option( 'cvf_confirmation_signoff', '' ) ); ?>" class="cvf-field-input" placeholder="Ihr Team von Waliser Automobile" />
                                <p class="cvf-field-hint"><?php esc_html_e( 'Name shown at the bottom of the confirmation email. Leaves empty uses the site name.', 'car-valuation-form' ); ?></p>
                            </div>

                            <div class="cvf-info-box">
                                <span class="dashicons dashicons-info-outline"></span>
                                <div>
                                    <strong><?php esc_html_e( 'How it works', 'car-valuation-form' ); ?></strong>
                                    <p><?php esc_html_e( 'Submissions are sent as structured HTML emails via wp_mail(). Images and documents are included as attachments. No data is stored in WordPress.', 'car-valuation-form' ); ?></p>
                                </div>
                            </div>

                            <div class="cvf-email-preview-wrap">
                                <h3 class="cvf-email-preview-title"><?php esc_html_e( 'Email Template Preview', 'car-valuation-form' ); ?></h3>
                                <p class="cvf-field-hint"><?php esc_html_e( 'This preview uses sample data and your current subject template. Save settings to refresh preview after changes.', 'car-valuation-form' ); ?></p>
                                <div class="cvf-email-preview-subject">
                                    <strong><?php esc_html_e( 'Subject:', 'car-valuation-form' ); ?></strong>
                                    <span><?php echo esc_html( $this->get_email_preview_subject() ); ?></span>
                                </div>
                                <div class="cvf-email-preview-body">
                                    <?php echo wp_kses_post( $this->get_email_preview_html() ); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Uploads Tab -->
                <div class="cvf-tab-content <?php echo 'uploads' === $active_tab ? 'cvf-tab-visible' : ''; ?>" id="cvf-tab-uploads">
                    <div class="cvf-settings-panel">
                        <div class="cvf-panel-header">
                            <h2><span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'File Upload Settings', 'car-valuation-form' ); ?></h2>
                            <p><?php esc_html_e( 'Control file upload limits and allowed types.', 'car-valuation-form' ); ?></p>
                        </div>
                        <div class="cvf-panel-body">
                            <div class="cvf-field-row">
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_max_file_size" class="cvf-field-label"><?php esc_html_e( 'Max File Size', 'car-valuation-form' ); ?></label>
                                    <div class="cvf-input-suffix">
                                        <input type="number" id="cvf_max_file_size" name="cvf_max_file_size" value="<?php echo esc_attr( get_option( 'cvf_max_file_size', 5 ) ); ?>" min="1" max="50" class="cvf-field-input" />
                                        <span class="cvf-suffix">MB</span>
                                    </div>
                                    <p class="cvf-field-hint"><?php esc_html_e( 'Maximum size per uploaded file (1-50 MB).', 'car-valuation-form' ); ?></p>
                                </div>
                                <div class="cvf-field-group cvf-field-half">
                                    <label for="cvf_max_files" class="cvf-field-label"><?php esc_html_e( 'Max Number of Files', 'car-valuation-form' ); ?></label>
                                    <div class="cvf-input-suffix">
                                        <input type="number" id="cvf_max_files" name="cvf_max_files" value="<?php echo esc_attr( get_option( 'cvf_max_files', 10 ) ); ?>" min="1" max="20" class="cvf-field-input" />
                                        <span class="cvf-suffix"><?php esc_html_e( 'files', 'car-valuation-form' ); ?></span>
                                    </div>
                                    <p class="cvf-field-hint"><?php esc_html_e( 'Total files allowed per submission (1-20).', 'car-valuation-form' ); ?></p>
                                </div>
                            </div>

                            <div class="cvf-info-box">
                                <span class="dashicons dashicons-info-outline"></span>
                                <div>
                                    <strong><?php esc_html_e( 'Accepted file types', 'car-valuation-form' ); ?></strong>
                                    <p>
                                        <strong><?php esc_html_e( 'Images:', 'car-valuation-form' ); ?></strong> JPG, PNG, WebP, GIF<br>
                                        <strong><?php esc_html_e( 'Documents:', 'car-valuation-form' ); ?></strong> PDF, DOC, DOCX
                                    </p>
                                    <p><?php esc_html_e( 'Files are validated server-side by MIME type. Temporary files are deleted immediately after email delivery.', 'car-valuation-form' ); ?></p>
                                </div>
                            </div>

                            <?php
                            $upload_max = ini_get( 'upload_max_filesize' );
                            $post_max   = ini_get( 'post_max_size' );
                            ?>
                            <div class="cvf-info-box cvf-info-box-warn">
                                <span class="dashicons dashicons-warning"></span>
                                <div>
                                    <strong><?php esc_html_e( 'Server Limits', 'car-valuation-form' ); ?></strong>
                                    <p>
                                        upload_max_filesize: <code><?php echo esc_html( $upload_max ); ?></code> &nbsp;|&nbsp;
                                        post_max_size: <code><?php echo esc_html( $post_max ); ?></code>
                                    </p>
                                    <p><?php esc_html_e( 'Your plugin settings cannot exceed these PHP limits. Contact your host to increase them if needed.', 'car-valuation-form' ); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Advanced Tab -->
                <div class="cvf-tab-content <?php echo 'advanced' === $active_tab ? 'cvf-tab-visible' : ''; ?>" id="cvf-tab-advanced">
                    <div class="cvf-settings-panel">
                        <div class="cvf-panel-header">
                            <h2><span class="dashicons dashicons-admin-tools"></span> <?php esc_html_e( 'Advanced Settings', 'car-valuation-form' ); ?></h2>
                            <p><?php esc_html_e( 'Custom CSS and developer options.', 'car-valuation-form' ); ?></p>
                        </div>
                        <div class="cvf-panel-body">
                            <div class="cvf-field-group">
                                <label for="cvf_custom_css" class="cvf-field-label"><?php esc_html_e( 'Custom CSS', 'car-valuation-form' ); ?></label>
                                <textarea id="cvf_custom_css" name="cvf_custom_css" rows="12" class="cvf-field-textarea cvf-code-textarea" placeholder="/* Your custom CSS here */
.cvf-form-wrap {
    /* example */
}"><?php echo esc_textarea( get_option( 'cvf_custom_css', '' ) ); ?></textarea>
                                <p class="cvf-field-hint"><?php esc_html_e( 'Add custom CSS to override default form styles. All form elements use the .cvf- prefix.', 'car-valuation-form' ); ?></p>
                            </div>

                            <div class="cvf-info-box">
                                <span class="dashicons dashicons-editor-code"></span>
                                <div>
                                    <strong><?php esc_html_e( 'CSS Class Reference', 'car-valuation-form' ); ?></strong>
                                    <p>
                                        <code>.cvf-form-wrap</code> - <?php esc_html_e( 'Form container', 'car-valuation-form' ); ?><br>
                                        <code>.cvf-fieldset</code> - <?php esc_html_e( 'Section wrapper', 'car-valuation-form' ); ?><br>
                                        <code>.cvf-legend</code> - <?php esc_html_e( 'Section title', 'car-valuation-form' ); ?><br>
                                        <code>.cvf-input</code> / <code>.cvf-select</code> - <?php esc_html_e( 'Input fields', 'car-valuation-form' ); ?><br>
                                        <code>.cvf-submit-btn</code> - <?php esc_html_e( 'Submit button', 'car-valuation-form' ); ?><br>
                                        <code>.cvf-upload-area</code> - <?php esc_html_e( 'Drag-drop zone', 'car-valuation-form' ); ?><br>
                                        <code>.cvf-notice-success</code> / <code>.cvf-notice-error</code> - <?php esc_html_e( 'Messages', 'car-valuation-form' ); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Save Button (sticky) -->
                <div class="cvf-save-bar">
                    <?php submit_button( __( 'Save Settings', 'car-valuation-form' ), 'primary cvf-save-btn', 'submit', false ); ?>
                </div>
            </form>

        </div>
        <?php
    }

    /**
     * Render a single collapsible Design group panel.
     *
     * @param string $key     Unique slug for the group.
     * @param string $title   Panel heading.
     * @param string $desc    Panel description / subtitle.
     * @param string $icon    Dashicons class (e.g. 'dashicons-art').
     * @param array  $fields  List of fields. Each item: name, label, default, [hint], [type=color|range|number], [min], [max].
     * @param bool   $open    Whether the panel is open by default.
     */
    private function render_design_group( $key, $title, $desc, $icon, $fields, $open = false ) {
        $open_class = $open ? ' is-open' : '';
        ?>
        <div class="cvf-settings-panel cvf-design-group<?php echo esc_attr( $open_class ); ?>" data-group="<?php echo esc_attr( $key ); ?>">
            <button type="button" class="cvf-design-group-header" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>">
                <span class="cvf-design-group-icon dashicons <?php echo esc_attr( $icon ); ?>"></span>
                <span class="cvf-design-group-text">
                    <span class="cvf-design-group-title"><?php echo esc_html( $title ); ?></span>
                    <span class="cvf-design-group-desc"><?php echo esc_html( $desc ); ?></span>
                </span>
                <span class="cvf-design-group-count"><?php echo count( $fields ); ?> <?php esc_html_e( 'options', 'car-valuation-form' ); ?></span>
                <span class="cvf-design-group-caret dashicons dashicons-arrow-down-alt2"></span>
            </button>
            <div class="cvf-design-group-body">
                <div class="cvf-design-group-toolbar">
                    <button type="button" class="button-link cvf-group-reset" data-group="<?php echo esc_attr( $key ); ?>">
                        <span class="dashicons dashicons-image-rotate"></span>
                        <?php esc_html_e( 'Reset this group', 'car-valuation-form' ); ?>
                    </button>
                </div>
                <div class="cvf-color-grid">
                    <?php foreach ( $fields as $field ) :
                        $type    = isset( $field['type'] ) ? $field['type'] : 'color';
                        $name    = $field['name'];
                        $label   = $field['label'];
                        $hint    = isset( $field['hint'] ) ? $field['hint'] : '';
                        $default = isset( $field['default'] ) ? $field['default'] : '';
                        $value   = get_option( $name, $default );
                        ?>
                        <div class="cvf-color-field cvf-field-type-<?php echo esc_attr( $type ); ?>">
                            <label class="cvf-field-label" for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
                            <?php if ( 'color' === $type ) : ?>
                                <input type="text" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" class="cvf-color-picker" data-default="<?php echo esc_attr( $default ); ?>" />
                            <?php elseif ( 'range' === $type ) : ?>
                                <div class="cvf-range-wrap">
                                    <input type="range" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" min="<?php echo esc_attr( isset( $field['min'] ) ? $field['min'] : 0 ); ?>" max="<?php echo esc_attr( isset( $field['max'] ) ? $field['max'] : 24 ); ?>" data-default="<?php echo esc_attr( $default ); ?>" class="cvf-range-input cvf-range-live" />
                                    <span class="cvf-range-value" data-for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $value ); ?>px</span>
                                </div>
                            <?php else : /* number */ ?>
                                <input type="number" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" min="<?php echo esc_attr( isset( $field['min'] ) ? $field['min'] : 0 ); ?>" max="<?php echo esc_attr( isset( $field['max'] ) ? $field['max'] : 100 ); ?>" step="1" data-default="<?php echo esc_attr( $default ); ?>" class="cvf-field-input cvf-number-input" />
                            <?php endif; ?>
                            <?php if ( $hint ) : ?>
                                <p class="cvf-field-hint"><?php echo esc_html( $hint ); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
    }

    private function get_email_preview_subject() {
        $sample_data = [
            'make'  => 'BMW',
            'model' => '320d',
            'year'  => '2019',
            'email' => 'kunde@example.com',
        ];

        $subject_template = get_option( 'cvf_email_subject', '' );
        if ( ! empty( $subject_template ) ) {
            return str_replace(
                [ '{make}', '{model}', '{year}', '{email}' ],
                [ $sample_data['make'], $sample_data['model'], $sample_data['year'], $sample_data['email'] ],
                $subject_template
            );
        }

        return sprintf( 'Fahrzeugbewertung: %s %s (%s)', $sample_data['make'], $sample_data['model'], $sample_data['year'] );
    }

    private function get_email_preview_html() {
        $sample = [
            'make'             => 'BMW',
            'model'            => '320d',
            'year'             => '2019',
            'mileage'          => '98500',
            'fuel'             => 'Diesel',
            'transmission'     => 'Automatik',
            'doors'            => '4/5 Türen',
            'postal_code'      => '90402',
            'air_conditioning' => 'Klimaautomatik',
            'service_history'  => 'Ja - Scheckheft gepflegt bei Vertragswerkstatt',
            'accident'         => 'Kein Unfallschaden',
            'condition'        => '4',
            'tuv'              => '12 Monate',
            'owners'           => '2',
            'price'            => '18500',
            'salutation'       => 'Herr',
            'full_name'        => 'Max Mustermann',
            'email'            => 'kunde@example.com',
            'phone'            => '+49 176 99 222 326',
            'message'          => 'Fahrzeug ist gepflegt und sofort verfügbar.',
        ];

        $labels = [
            'make'             => 'Automarke',
            'model'            => 'Modell',
            'year'             => 'Erstzulassung',
            'mileage'          => 'Kilometerstand',
            'fuel'             => 'Kraftstoff',
            'transmission'     => 'Getriebe',
            'doors'            => 'Anzahl Türen',
            'postal_code'      => 'Postleitzahl',
            'air_conditioning' => 'Klimaanlage',
            'service_history'  => 'Scheckheft',
            'accident'         => 'Unfallfahrzeug',
            'condition'        => 'Allgemeiner Zustand',
            'tuv'              => 'HU / TÜV Status',
            'owners'           => 'Anzahl der Vorbesitzer',
            'price'            => 'Preisvorstellung',
            'salutation'       => 'Anrede',
            'full_name'        => 'Name',
            'email'            => 'E-Mail',
            'phone'            => 'Telefon',
            'message'          => 'Nachricht',
        ];

        $html  = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin:0;padding:0;background:#f2f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f2f5f9;padding:26px 10px;"><tr><td align="center">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:700px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">';

        $html .= '<tr><td style="padding:24px 28px;background:#0f766e;">';
        $html .= '<div style="font-size:11px;letter-spacing:0.9px;text-transform:uppercase;color:#ccfbf1;font-weight:bold;">Car Valuation Request</div>';
        $html .= '<div style="margin-top:8px;font-size:24px;line-height:1.25;font-weight:700;color:#ffffff;">Neue Fahrzeugbewertung Anfrage</div>';
        $html .= '<div style="margin-top:8px;font-size:13px;color:#e6fffa;">Website: ' . esc_html( get_bloginfo( 'name' ) ) . '</div>';
        $html .= '</td></tr>';

        $row_left_style  = 'padding:10px 14px;border-bottom:1px solid #e2e8f0;font-weight:bold;width:42%;vertical-align:top;color:#334155;background:#f8fafc;';
        $row_right_style = 'padding:10px 14px;border-bottom:1px solid #e2e8f0;color:#0f172a;';

        $html .= '<tr><td style="padding:22px 24px 0;">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">';
        $html .= '<tr><td style="font-size:16px;font-weight:700;color:#0f766e;padding:0 0 10px;">Fahrzeugdaten</td></tr>';
        $html .= '</table>';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">';

        $vehicle_fields = [ 'make', 'model', 'year', 'mileage', 'fuel', 'transmission', 'doors', 'postal_code', 'air_conditioning', 'service_history', 'accident', 'condition', 'tuv', 'owners', 'price' ];
        foreach ( $vehicle_fields as $field ) {
            $value = $sample[ $field ];
            if ( 'mileage' === $field ) {
                $value = number_format( (int) $sample[ $field ], 0, ',', '.' ) . ' km';
            } elseif ( 'condition' === $field ) {
                $value = absint( $sample[ $field ] ) . ' / 5';
            }
            $html .= sprintf(
                '<tr><td style="%s">%s</td><td style="%s">%s</td></tr>',
                esc_attr( $row_left_style ),
                esc_html( $labels[ $field ] ),
                esc_attr( $row_right_style ),
                esc_html( $value )
            );
        }
        $html .= '</table>';
        $html .= '</td></tr>';

        $html .= '<tr><td style="padding:18px 24px 0;">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">';
        $html .= '<tr><td style="font-size:16px;font-weight:700;color:#0f766e;padding:0 0 10px;">Persönliche Angaben</td></tr>';
        $html .= '</table>';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">';
        $personal_fields = [ 'salutation', 'full_name', 'phone', 'email', 'message' ];
        foreach ( $personal_fields as $field ) {
            $value = $sample[ $field ];
            if ( 'email' === $field ) {
                $value = '<a href="mailto:' . esc_attr( $sample['email'] ) . '" style="color:#0f766e;text-decoration:none;">' . esc_html( $sample['email'] ) . '</a>';
            } elseif ( 'message' === $field ) {
                $value = nl2br( esc_html( $sample['message'] ) );
            }
            $html .= sprintf(
                '<tr><td style="%s">%s</td><td style="%s">%s</td></tr>',
                esc_attr( $row_left_style ),
                esc_html( $labels[ $field ] ),
                esc_attr( $row_right_style ),
                in_array( $field, [ 'email', 'message' ], true ) ? $value : esc_html( $value )
            );
        }
        $html .= '</table>';
        $html .= '</td></tr>';

        $html .= '<tr><td style="padding:18px 24px 0;">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;">';
        $html .= '<tr><td style="padding:12px 14px;font-size:14px;color:#334155;"><strong style="color:#0f766e;">Anhänge:</strong> 4 Datei(en) angehängt. (3 Bilder + 1 Dokument)</td></tr>';
        $html .= '</table>';
        $html .= '</td></tr>';

        $html .= '<tr><td style="padding:24px 24px 28px;">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">';
        $html .= '<tr><td style="font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #e2e8f0;padding-top:14px;">Diese Anfrage wurde über das Fahrzeugbewertungsformular auf ' . esc_html( get_bloginfo( 'name' ) ) . ' gesendet.</td></tr>';
        $html .= '</table>';
        $html .= '</td></tr>';

        $html .= '</table>';
        $html .= '</td></tr></table>';
        $html .= '</body></html>';

        return $html;
    }
}
