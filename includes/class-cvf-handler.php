<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CVF_Handler {

    public function __construct() {
        add_action( 'init', [ $this, 'handle_submission' ] );
        add_action( 'wp_ajax_cvf_submit', [ $this, 'handle_ajax_submission' ] );
        add_action( 'wp_ajax_nopriv_cvf_submit', [ $this, 'handle_ajax_submission' ] );
    }

    public function handle_submission() {
        if ( ! isset( $_POST['cvf_action'] ) || 'submit_valuation' !== $_POST['cvf_action'] ) {
            return;
        }

        // Skip the non-AJAX redirect flow when WP is handling the AJAX action.
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            return;
        }

        $result = $this->process_submission();
        $this->redirect( $result['ok'] ? 'success' : 'error' );
    }

    public function handle_ajax_submission() {
        $result = $this->process_submission();
        if ( $result['ok'] ) {
            $success_message = get_option( 'cvf_success_message', '' );
            if ( empty( $success_message ) ) {
                $success_message = __( 'Request successfully submitted. We will contact you within 24 hours.', 'car-valuation-form' );
            }
            wp_send_json_success( [
                'message' => $success_message,
            ] );
        } else {
            $reason        = $result['reason'];
            $error_message = get_option( 'cvf_error_message', '' );

            // Reason-specific messages so the user gets actionable guidance instead
            // of a misleading "check the form" notice (the form is often fine).
            if ( 'post_too_large' === $reason ) {
                $error_message = __( 'Die hochgeladenen Dateien sind zu groß. Bitte verkleinern Sie die Bilder oder laden Sie weniger Dateien hoch und versuchen Sie es erneut.', 'car-valuation-form' );
            } elseif ( 'rate_limit' === $reason ) {
                $error_message = __( 'Wir haben gerade eine Anfrage von Ihnen erhalten. Bitte warten Sie eine Minute, bevor Sie es erneut versuchen.', 'car-valuation-form' );
            } elseif ( empty( $error_message ) ) {
                $error_message = __( 'Failed to submit. Please check the form and try again.', 'car-valuation-form' );
            }

            wp_send_json_error( [
                'message' => $error_message,
                'reason'  => $reason,
            ], 400 );
        }
    }

    private function process_submission() {
        // Detect a POST body that exceeded PHP's post_max_size. When that limit is
        // hit, PHP silently discards $_POST and $_FILES, so the nonce check below
        // would fail with a misleading "check the form" message. This is the classic
        // cause of mobile submissions failing — phone camera photos are large.
        $content_length = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
        if ( empty( $_POST ) && $content_length > 0 ) {
            return [ 'ok' => false, 'reason' => 'post_too_large' ];
        }

        if ( ! isset( $_POST['cvf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cvf_nonce'] ) ), 'cvf_form_submit' ) ) {
            return [ 'ok' => false, 'reason' => 'nonce' ];
        }

        // Honeypot check (hidden field added via JS)
        if ( ! empty( $_POST['cvf_website'] ) ) {
            return [ 'ok' => true, 'reason' => 'honeypot' ];
        }

        // Rate limiting via transient
        $ip_hash = md5( $this->get_client_ip() );
        $transient_key = 'cvf_rate_' . $ip_hash;
        if ( get_transient( $transient_key ) ) {
            return [ 'ok' => false, 'reason' => 'rate_limit' ];
        }
        set_transient( $transient_key, 1, 60 );

        $data = $this->sanitize_form_data();

        $required = [ 'make', 'model', 'year', 'mileage', 'fuel', 'transmission', 'doors', 'accident', 'condition', 'service_history', 'salutation', 'full_name', 'email', 'phone' ];
        foreach ( $required as $field ) {
            if ( empty( $data[ $field ] ) ) {
                return [ 'ok' => false, 'reason' => 'required:' . $field ];
            }
        }

        if ( ! is_email( $data['email'] ) ) {
            return [ 'ok' => false, 'reason' => 'email' ];
        }

        if ( empty( $_POST['cvf_privacy'] ) ) {
            return [ 'ok' => false, 'reason' => 'privacy' ];
        }

        $attachments = $this->process_uploads();
        $sent        = $this->send_email( $data, $attachments );

        if ( $sent && (int) get_option( 'cvf_confirmation_enabled', 1 ) === 1 ) {
            $this->send_confirmation_email( $data, $attachments );
        }

        foreach ( $attachments as $file ) {
            if ( file_exists( $file ) ) {
                wp_delete_file( $file );
            }
        }

        return [ 'ok' => (bool) $sent, 'reason' => $sent ? 'sent' : 'mail_failed' ];
    }

    private function sanitize_form_data() {
        $text_fields = [
            'make'            => 'cvf_make',
            'model'           => 'cvf_model',
            'power'           => 'cvf_power',
            'mileage'         => 'cvf_mileage',
            'fuel'            => 'cvf_fuel',
            'transmission'    => 'cvf_transmission',
            'doors'           => 'cvf_doors',
            'service_history' => 'cvf_service_history',
            'accident'        => 'cvf_accident',
            'condition'       => 'cvf_condition',
            'owners'          => 'cvf_owners',
            'price'           => 'cvf_price',
            'salutation'      => 'cvf_salutation',
            'full_name'       => 'cvf_full_name',
            'phone'           => 'cvf_phone',
        ];

        $data = [];
        foreach ( $text_fields as $key => $post_key ) {
            $data[ $key ] = isset( $_POST[ $post_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) ) : '';
        }

        $year_month = isset( $_POST['cvf_year_month'] ) ? sanitize_text_field( wp_unslash( $_POST['cvf_year_month'] ) ) : '';
        $year_year  = isset( $_POST['cvf_year_year'] ) ? sanitize_text_field( wp_unslash( $_POST['cvf_year_year'] ) ) : '';
        if ( preg_match( '/^(0[1-9]|1[0-2])$/', $year_month ) && preg_match( '/^\d{4}$/', $year_year ) ) {
            $data['year'] = $year_month . '/' . $year_year;
        } else {
            $data['year'] = '';
        }

        $tuv_month = isset( $_POST['cvf_tuv_month'] ) ? sanitize_text_field( wp_unslash( $_POST['cvf_tuv_month'] ) ) : '';
        $tuv_year  = isset( $_POST['cvf_tuv_year'] ) ? sanitize_text_field( wp_unslash( $_POST['cvf_tuv_year'] ) ) : '';
        if ( preg_match( '/^(0[1-9]|1[0-2])$/', $tuv_month ) && preg_match( '/^\d{4}$/', $tuv_year ) ) {
            $data['tuv'] = $tuv_month . '/' . $tuv_year;
        } else {
            $data['tuv'] = '';
        }

        $data['email'] = isset( $_POST['cvf_email'] ) ? sanitize_email( wp_unslash( $_POST['cvf_email'] ) ) : '';
        $data['message'] = isset( $_POST['cvf_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cvf_message'] ) ) : '';

        return $data;
    }

    private function process_uploads() {
        $attachments    = [];
        $max_file_size  = absint( get_option( 'cvf_max_file_size', 5 ) ) * 1024 * 1024;
        $max_files      = absint( get_option( 'cvf_max_files', 10 ) );
        $allowed_images = [
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
            'gif'          => 'image/gif',
        ];
        $allowed_docs   = [
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        $upload_dir     = wp_upload_dir();
        $tmp_dir        = trailingslashit( $upload_dir['basedir'] ) . 'cvf-tmp/';

        if ( ! file_exists( $tmp_dir ) ) {
            wp_mkdir_p( $tmp_dir );
            // Add an index.php to prevent directory listing
            file_put_contents( $tmp_dir . 'index.php', '<?php // Silence is golden.' );
        }

        $attachments = array_merge(
            $attachments,
            $this->process_upload_group( 'cvf_images', $allowed_images, $max_file_size, $max_files, $tmp_dir, count( $attachments ) )
        );
        $attachments = array_merge(
            $attachments,
            $this->process_upload_group( 'cvf_documents', $allowed_docs, $max_file_size, $max_files, $tmp_dir, count( $attachments ) )
        );

        return $attachments;
    }

    private function process_upload_group( $field_name, array $allowed_mimes, $max_file_size, $max_files, $tmp_dir, $current_count ) {
        $attachments = [];

        if ( empty( $_FILES[ $field_name ]['name'][0] ) ) {
            return $attachments;
        }

        foreach ( $_FILES[ $field_name ]['name'] as $index => $name ) {
            if ( $current_count + count( $attachments ) >= $max_files ) {
                break;
            }

            if ( ! $this->is_valid_uploaded_file( $field_name, $index, $name, $allowed_mimes, $max_file_size ) ) {
                continue;
            }

            $tmp_name  = $_FILES[ $field_name ]['tmp_name'][ $index ];
            $safe_name = wp_unique_filename( $tmp_dir, sanitize_file_name( $name ) );
            $dest      = $tmp_dir . $safe_name;

            if ( move_uploaded_file( $tmp_name, $dest ) ) {
                $attachments[] = $dest;
            }
        }

        return $attachments;
    }

    private function is_valid_uploaded_file( $field_name, $index, $name, array $allowed_mimes, $max_file_size ) {
        if ( empty( $_FILES[ $field_name ]['tmp_name'][ $index ] ) ) {
            return false;
        }

        if ( UPLOAD_ERR_OK !== (int) $_FILES[ $field_name ]['error'][ $index ] ) {
            return false;
        }

        if ( (int) $_FILES[ $field_name ]['size'][ $index ] > $max_file_size ) {
            return false;
        }

        $tmp_name = $_FILES[ $field_name ]['tmp_name'][ $index ];
        if ( ! is_uploaded_file( $tmp_name ) ) {
            return false;
        }

        // Build flat list of allowed extensions and MIME types from the WP-style map.
        $allowed_exts  = [];
        $allowed_types = array_values( $allowed_mimes );
        foreach ( array_keys( $allowed_mimes ) as $ext_pattern ) {
            foreach ( explode( '|', $ext_pattern ) as $ext ) {
                $allowed_exts[] = strtolower( $ext );
            }
        }

        $extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
        if ( '' === $extension || ! in_array( $extension, $allowed_exts, true ) ) {
            return false;
        }

        // Verify the real MIME via finfo when available — more reliable than
        // wp_check_filetype_and_ext, which also calls getimagesize() and can
        // reject valid images on hosts where GD/imagick or fileinfo is misconfigured.
        if ( function_exists( 'finfo_open' ) ) {
            $finfo = finfo_open( FILEINFO_MIME_TYPE );
            if ( $finfo ) {
                $real_mime = finfo_file( $finfo, $tmp_name );
                finfo_close( $finfo );
                if ( $real_mime && ! in_array( $real_mime, $allowed_types, true ) ) {
                    return false;
                }
            }
        }

        return true;
    }

    private function send_email( array $data, array $attachments ) {
        $to      = sanitize_email( get_option( 'cvf_recipient_email', get_option( 'admin_email' ) ) );

        $subject_template = get_option( 'cvf_email_subject', '' );
        if ( ! empty( $subject_template ) ) {
            $subject = str_replace(
                [ '{make}', '{model}', '{year}', '{email}' ],
                [ $data['make'], $data['model'], $data['year'], $data['email'] ],
                $subject_template
            );
        } else {
            $subject = sprintf( 'Fahrzeugbewertung: %s %s (%s)', $data['make'], $data['model'], $data['year'] );
        }

        $labels = [
            'make'            => 'Automarke',
            'model'           => 'Modell',
            'power'           => 'Leistung (PS)',
            'year'            => 'Erstzulassung',
            'mileage'         => 'Kilometerstand',
            'fuel'            => 'Kraftstoff',
            'transmission'    => 'Getriebe',
            'doors'           => 'Anzahl Türen',
            'service_history' => 'Scheckheft',
            'accident'        => 'Unfallfahrzeug',
            'condition'       => 'Allgemeiner Zustand',
            'tuv'             => 'HU / TÜV Status',
            'owners'          => 'Anzahl der Vorbesitzer',
            'price'           => 'Preisvorstellung',
            'salutation'      => 'Anrede',
            'full_name'       => 'Name',
            'email'           => 'E-Mail',
            'phone'           => 'Telefon',
            'message'         => 'Nachricht',
        ];

        // Build modern HTML email (table-based for strong email-client compatibility).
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

        $vehicle_fields = [ 'make', 'model', 'power', 'year', 'mileage', 'fuel', 'transmission', 'doors', 'service_history', 'accident', 'condition', 'tuv', 'owners', 'price' ];
        foreach ( $vehicle_fields as $field ) {
            if ( ! empty( $data[ $field ] ) ) {
                $value = $data[ $field ];
                if ( 'mileage' === $field ) {
                    $value = number_format( (int) $data[ $field ], 0, ',', '.' ) . ' km';
                } elseif ( 'condition' === $field ) {
                    $value = absint( $data[ $field ] ) . ' / 5';
                }
                $html .= sprintf(
                    '<tr><td style="%s">%s</td><td style="%s">%s</td></tr>',
                    esc_attr( $row_left_style ),
                    esc_html( $labels[ $field ] ),
                    esc_attr( $row_right_style ),
                    esc_html( $value )
                );
            }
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
            if ( ! empty( $data[ $field ] ) ) {
                $value = $data[ $field ];
                if ( 'email' === $field ) {
                    $value = '<a href="mailto:' . esc_attr( $data['email'] ) . '" style="color:#0f766e;text-decoration:none;">' . esc_html( $data['email'] ) . '</a>';
                } elseif ( 'message' === $field ) {
                    $value = nl2br( esc_html( $data['message'] ) );
                }
                $html .= sprintf(
                    '<tr><td style="%s">%s</td><td style="%s">%s</td></tr>',
                    esc_attr( $row_left_style ),
                    esc_html( $labels[ $field ] ),
                    esc_attr( $row_right_style ),
                    in_array( $field, [ 'email', 'message' ], true ) ? $value : esc_html( $value )
                );
            }
        }
        $html .= '</table>';
        $html .= '</td></tr>';

        if ( ! empty( $attachments ) ) {
            $html .= '<tr><td style="padding:18px 24px 0;">';
            $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;">';
            $html .= '<tr><td style="padding:12px 14px;font-size:14px;color:#334155;"><strong style="color:#0f766e;">Anhänge:</strong> ' . count( $attachments ) . ' Datei(en) angehängt.</td></tr>';
            $html .= '</table>';
            $html .= '</td></tr>';
        }

        $html .= '<tr><td style="padding:24px 24px 28px;">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">';
        $html .= '<tr><td style="font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #e2e8f0;padding-top:14px;">Diese Anfrage wurde über das Fahrzeugbewertungsformular auf ' . esc_html( get_bloginfo( 'name' ) ) . ' gesendet.</td></tr>';
        $html .= '</table>';
        $html .= '</td></tr>';

        $html .= '</table>';
        $html .= '</td></tr></table>';
        $html .= '</body></html>';

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'Reply-To: <' . $data['email'] . '>',
        ];

        $cc = get_option( 'cvf_cc_email', '' );
        if ( ! empty( $cc ) ) {
            $cc_list = array_map( 'trim', explode( ',', $cc ) );
            foreach ( $cc_list as $cc_addr ) {
                if ( is_email( $cc_addr ) ) {
                    $headers[] = 'Cc: ' . $cc_addr;
                }
            }
        }

        return wp_mail( $to, $subject, $html, $headers, $attachments );
    }

    private function send_confirmation_email( array $data, array $attachments = [] ) {
        $recipient = sanitize_email( $data['email'] );
        if ( ! is_email( $recipient ) ) {
            return false;
        }

        $site_name = get_bloginfo( 'name' );
        $name      = $data['full_name'] !== '' ? $data['full_name'] : '';
        $salutation = $data['salutation'] !== '' ? $data['salutation'] : '';

        $subject_template = get_option( 'cvf_confirmation_subject', '' );
        if ( '' === $subject_template ) {
            $subject_template = sprintf( 'Ihre Anfrage bei %s - {make} {model}', $site_name );
        }
        $subject = strtr(
            $subject_template,
            [
                '{site_name}' => $site_name,
                '{make}'      => $data['make'],
                '{model}'     => $data['model'],
                '{year}'      => $data['year'],
                '{name}'      => $name,
            ]
        );

        $intro_template = get_option( 'cvf_confirmation_intro', '' );
        if ( '' === $intro_template ) {
            $intro_template = __( 'vielen Dank für Ihre Anfrage zur Fahrzeugbewertung. Wir haben Ihre Daten erhalten und werden uns innerhalb von 24 Stunden bei Ihnen melden.', 'car-valuation-form' );
        }
        $intro = strtr(
            $intro_template,
            [
                '{name}'      => $name,
                '{site_name}' => $site_name,
            ]
        );

        $signoff = get_option( 'cvf_confirmation_signoff', '' );
        if ( '' === $signoff ) {
            $signoff = sprintf( __( 'Ihr Team von %s', 'car-valuation-form' ), $site_name );
        }

        $contact_phone = get_option( 'cvf_confirmation_contact_phone', '' );
        $contact_email = get_option( 'cvf_confirmation_contact_email', '' );

        $primary_color   = sanitize_hex_color( get_option( 'cvf_primary_color', '#2d7a58' ) ) ?: '#2d7a58';
        $heading_color   = sanitize_hex_color( get_option( 'cvf_heading_color', '#0f172a' ) ) ?: '#0f172a';
        $logo_url        = esc_url( get_option( 'cvf_logo_url', '' ) );

        // Build greeting line (e.g. "Sehr geehrter Herr Müller,")
        $greeting_prefix = __( 'Sehr geehrte/r', 'car-valuation-form' );
        if ( '' !== $salutation ) {
            $lower = mb_strtolower( $salutation );
            if ( false !== mb_strpos( $lower, 'herr' ) ) {
                $greeting_prefix = __( 'Sehr geehrter Herr', 'car-valuation-form' );
            } elseif ( false !== mb_strpos( $lower, 'frau' ) ) {
                $greeting_prefix = __( 'Sehr geehrte Frau', 'car-valuation-form' );
            }
        }
        $greeting = trim( $greeting_prefix . ' ' . $name ) . ',';

        $vehicle_rows = [
            __( 'Marke', 'car-valuation-form' )         => $data['make'],
            __( 'Modell', 'car-valuation-form' )        => $data['model'],
            __( 'Erstzulassung', 'car-valuation-form' ) => $data['year'],
            __( 'Kilometerstand', 'car-valuation-form' ) => $data['mileage'] !== '' ? number_format( (int) $data['mileage'], 0, ',', '.' ) . ' km' : '',
            __( 'Kraftstoff', 'car-valuation-form' )    => $data['fuel'],
            __( 'Getriebe', 'car-valuation-form' )      => $data['transmission'],
        ];

        $row_label_style = 'padding:11px 16px;border-bottom:1px solid #e7eaee;color:#475569;font-size:13px;width:42%;vertical-align:top;font-weight:600;';
        $row_value_style = 'padding:11px 16px;border-bottom:1px solid #e7eaee;color:#0f172a;font-size:14px;';

        $html  = '<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>';
        $html .= '<body style="margin:0;padding:0;background:#f4f6f9;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f4f6f9;padding:32px 14px;"><tr><td align="center">';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:640px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 8px 32px rgba(15,23,42,0.06);">';

        // Header band with logo.
        $html .= '<tr><td style="background:' . esc_attr( $primary_color ) . ';padding:30px 32px 26px;text-align:center;">';
        if ( $logo_url ) {
            $html .= '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $site_name ) . '" style="max-height:54px;width:auto;display:inline-block;margin-bottom:14px;" />';
        }
        $html .= '<div style="display:inline-block;background:rgba(255,255,255,0.18);color:#ffffff;font-size:11px;letter-spacing:1.4px;text-transform:uppercase;font-weight:700;padding:6px 12px;border-radius:999px;">' . esc_html__( 'Bestätigung', 'car-valuation-form' ) . '</div>';
        $html .= '<div style="margin-top:14px;font-size:24px;font-weight:700;color:#ffffff;line-height:1.3;">' . esc_html__( 'Ihre Anfrage ist eingegangen', 'car-valuation-form' ) . '</div>';
        $html .= '</td></tr>';

        // Greeting + intro.
        $html .= '<tr><td style="padding:30px 32px 6px;">';
        $html .= '<p style="margin:0 0 14px;font-size:16px;color:' . esc_attr( $heading_color ) . ';font-weight:600;">' . esc_html( $greeting ) . '</p>';
        $html .= '<p style="margin:0;font-size:15px;line-height:1.65;color:#334155;">' . nl2br( esc_html( $intro ) ) . '</p>';
        $html .= '</td></tr>';

        // Vehicle summary card.
        $html .= '<tr><td style="padding:26px 32px 8px;">';
        $html .= '<div style="font-size:12px;letter-spacing:1.2px;text-transform:uppercase;color:' . esc_attr( $primary_color ) . ';font-weight:700;margin-bottom:12px;">' . esc_html__( 'Ihre Angaben im Überblick', 'car-valuation-form' ) . '</div>';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">';
        foreach ( $vehicle_rows as $label => $value ) {
            if ( '' === $value ) {
                continue;
            }
            $html .= '<tr><td style="' . esc_attr( $row_label_style ) . '">' . esc_html( $label ) . '</td><td style="' . esc_attr( $row_value_style ) . '">' . esc_html( $value ) . '</td></tr>';
        }
        $html .= '</table>';
        $html .= '</td></tr>';

        // Next steps card.
        $html .= '<tr><td style="padding:24px 32px 8px;">';
        $html .= '<div style="font-size:12px;letter-spacing:1.2px;text-transform:uppercase;color:' . esc_attr( $primary_color ) . ';font-weight:700;margin-bottom:12px;">' . esc_html__( 'Wie es weitergeht', 'car-valuation-form' ) . '</div>';
        $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">';
        $steps = [
            [ '1', __( 'Wir prüfen Ihre Angaben sorgfältig.', 'car-valuation-form' ) ],
            [ '2', __( 'Wir erstellen für Sie ein individuelles Angebot.', 'car-valuation-form' ) ],
            [ '3', __( 'Wir nehmen innerhalb von 24 Stunden persönlich Kontakt auf.', 'car-valuation-form' ) ],
        ];
        foreach ( $steps as $step ) {
            $html .= '<tr>';
            $html .= '<td valign="top" style="padding:8px 14px 8px 0;width:36px;">';
            $html .= '<div style="width:28px;height:28px;border-radius:50%;background:' . esc_attr( $primary_color ) . ';color:#ffffff;font-weight:700;font-size:13px;text-align:center;line-height:28px;">' . esc_html( $step[0] ) . '</div>';
            $html .= '</td>';
            $html .= '<td style="padding:8px 0;font-size:14px;line-height:1.6;color:#334155;">' . esc_html( $step[1] ) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';
        $html .= '</td></tr>';

        // Attachments summary (shown when files were uploaded).
        if ( ! empty( $attachments ) ) {
            $file_count = count( $attachments );
            $html .= '<tr><td style="padding:24px 32px 0;">';
            $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;background:#eef7f2;border:1px solid ' . esc_attr( $primary_color ) . ';border-radius:12px;">';
            $html .= '<tr><td style="padding:16px 20px;font-size:14px;color:#0f172a;">';
            $html .= '<div style="font-weight:700;color:' . esc_attr( $primary_color ) . ';margin-bottom:4px;">📎 ' . esc_html__( 'Ihre hochgeladenen Dateien', 'car-valuation-form' ) . '</div>';
            $html .= '<div style="color:#334155;">' . esc_html(
                sprintf(
                    _n(
                        'Sie haben %d Datei hochgeladen. Sie finden diese als Anhang in dieser E-Mail.',
                        'Sie haben %d Dateien hochgeladen. Sie finden diese als Anhang in dieser E-Mail.',
                        $file_count,
                        'car-valuation-form'
                    ),
                    $file_count
                )
            ) . '</div>';
            $html .= '</td></tr></table>';
            $html .= '</td></tr>';
        }

        // Contact block (if configured).
        if ( '' !== $contact_phone || '' !== $contact_email ) {
            $html .= '<tr><td style="padding:24px 32px 0;">';
            $html .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;background:#f1f5f4;border-radius:12px;">';
            $html .= '<tr><td style="padding:18px 20px;font-size:14px;color:#334155;line-height:1.6;">';
            $html .= '<div style="font-weight:700;color:' . esc_attr( $heading_color ) . ';margin-bottom:6px;">' . esc_html__( 'Haben Sie Fragen?', 'car-valuation-form' ) . '</div>';
            if ( '' !== $contact_phone ) {
                $html .= '<div>📞 <a href="tel:' . esc_attr( preg_replace( '/[^+\d]/', '', $contact_phone ) ) . '" style="color:' . esc_attr( $primary_color ) . ';text-decoration:none;font-weight:600;">' . esc_html( $contact_phone ) . '</a></div>';
            }
            if ( '' !== $contact_email ) {
                $html .= '<div style="margin-top:4px;">✉️ <a href="mailto:' . esc_attr( $contact_email ) . '" style="color:' . esc_attr( $primary_color ) . ';text-decoration:none;font-weight:600;">' . esc_html( $contact_email ) . '</a></div>';
            }
            $html .= '</td></tr>';
            $html .= '</table>';
            $html .= '</td></tr>';
        }

        // Sign-off.
        $html .= '<tr><td style="padding:28px 32px 8px;">';
        $html .= '<p style="margin:0;font-size:15px;color:#334155;">' . esc_html__( 'Mit freundlichen Grüßen', 'car-valuation-form' ) . '</p>';
        $html .= '<p style="margin:6px 0 0;font-size:15px;font-weight:700;color:' . esc_attr( $heading_color ) . ';">' . esc_html( $signoff ) . '</p>';
        $html .= '</td></tr>';

        // Footer.
        $html .= '<tr><td style="padding:24px 32px 28px;">';
        $html .= '<div style="border-top:1px solid #e2e8f0;padding-top:14px;font-size:11px;line-height:1.6;color:#94a3b8;">';
        $html .= esc_html__( 'Diese E-Mail wurde automatisch generiert. Bitte antworten Sie nicht direkt auf diese Nachricht.', 'car-valuation-form' );
        $html .= '<br>&copy; ' . esc_html( gmdate( 'Y' ) ) . ' ' . esc_html( $site_name );
        $html .= '</div>';
        $html .= '</td></tr>';

        $html .= '</table>';
        $html .= '</td></tr></table></body></html>';

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
        ];
        $from_email = sanitize_email( get_option( 'cvf_recipient_email', get_option( 'admin_email' ) ) );
        if ( $from_email && '' !== $contact_email && is_email( $contact_email ) ) {
            $headers[] = 'Reply-To: ' . $contact_email;
        }

        return wp_mail( $recipient, $subject, $html, $headers, $attachments );
    }

    private function redirect( $status ) {
        // Always send the user back to the page where the form was submitted,
        // not wherever HTTP_REFERER happens to point (which can be the home page).
        if ( isset( $_SERVER['REQUEST_URI'] ) ) {
            $base_url = home_url( wp_unslash( $_SERVER['REQUEST_URI'] ) );
        } else {
            $base_url = wp_get_referer();
            if ( ! $base_url ) {
                $base_url = home_url();
            }
        }
        $base_url = remove_query_arg( [ 'cvf_status', 'cvf_ts' ], $base_url );
        $url = add_query_arg(
            [
                'cvf_status' => $status,
                'cvf_ts'     => time(),
            ],
            $base_url
        );
        wp_safe_redirect( $url );
        exit;
    }

    private function get_client_ip() {
        $ip = '';
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }
        return $ip;
    }
}
