<?php
/**
 * Plugin Name: Car Valuation Form
 * Plugin URI:  https://example.com/car-valuation-form
 * Description: A reusable car valuation inquiry form plugin. Embed via [car_valuation_form] shortcode.
 * Version:     1.0.0
 * Author:      Mehedi H Sajal
 * License:     GPL-2.0+
 * Text Domain: car-valuation-form
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CVF_VERSION', '1.3.3' );
define( 'CVF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CVF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CVF_PLUGIN_DIR . 'includes/class-cvf-admin.php';
require_once CVF_PLUGIN_DIR . 'includes/class-cvf-form.php';
require_once CVF_PLUGIN_DIR . 'includes/class-cvf-handler.php';

final class Car_Valuation_Form {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        new CVF_Admin();
        new CVF_Form();
        new CVF_Handler();
    }
}

add_action( 'plugins_loaded', [ 'Car_Valuation_Form', 'instance' ] );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=car-valuation-form' ) ) . '">' . esc_html__( 'Settings', 'car-valuation-form' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
} );

function cvf_get_brand_defaults() {
    return [
        'cvf_primary_color'    => '#2d7a58',
        'cvf_bg_color'         => '#0b1f1a',
        'cvf_section_bg_color' => '#102a23',
        'cvf_text_color'       => '#ebe5d3',
        'cvf_button_color'     => '#2d7a58',
        'cvf_button_text'      => '#ffffff',
        'cvf_accent_color'     => '#14302a',
        'cvf_border_color'     => '#264c41',
        'cvf_field_bg_color'   => '#163a31',
        'cvf_field_focus_color'=> '#3a9c75',
        'cvf_hero_bg_color'    => '#0a1f1a',
        'cvf_divider_color'    => '#c2a672',
        'cvf_heading_color'    => '#f3ecd9',
        'cvf_subheading_color' => '#94a89e',
    ];
}

register_activation_hook( __FILE__, function () {
    $brand = cvf_get_brand_defaults();
    $defaults = array_merge( $brand, [
        'cvf_recipient_email'  => get_option( 'admin_email' ),
        'cvf_cc_email'         => '',
        'cvf_email_subject'    => '',
        'cvf_confirmation_enabled' => 1,
        'cvf_confirmation_subject' => '',
        'cvf_confirmation_intro'   => '',
        'cvf_confirmation_signoff' => '',
        'cvf_confirmation_contact_phone' => '',
        'cvf_confirmation_contact_email' => '',
        'cvf_max_file_size'    => 5,
        'cvf_max_files'        => 10,
        'cvf_privacy_url'      => '',
        'cvf_success_message'  => '',
        'cvf_error_message'    => '',
        'cvf_custom_css'       => '',
        'cvf_logo_url'         => 'https://waliser-automobile.de/wp-content/uploads/2025/06/02.png',
        'cvf_form_title'       => 'WALISER AUTOMOBILE',
        'cvf_form_subtitle'    => 'Fahrzeug verkaufen · Kostenlose & unverbindliche Bewertung · Antwort in 24 Stunden',
        'cvf_button_label'     => 'Anfrage absenden',
        'cvf_border_radius'    => 8,
        'cvf_heading_font_size'=> 32,
        'cvf_subheading_font_size' => 14,
        'cvf_label_font_size'  => 12,
        'cvf_make_options'     => "Audi\nBMW\nFord\nHyundai\nMercedes-Benz\nOpel\nVolkswagen\n---\nAbarth\nAC\nAcura\nAixam\nAlfa Romeo\nAlpina\nAston Martin\nAustin\nAutobianchi\nBentley\nBrilliance\nBugatti\nBuick\nBYD\nCadillac\nCaterham\nChatenet\nChery\nChevrolet\nChrysler\nCitroen\nCorvette\nDacia\nDaewoo\nDAF\nDaihatsu\nDerways\nDodge\nDonkervoort\nDR Motor\nFerrari\nFiat\nFISKER\nGAC Gonow\nGalloper\nGAZ\nGeely\nGMC\nGreat Wall\nHaima\nHamann\nHonda\nHUMMER\nInfiniti\nInnocenti\nIsuzu\nIveco\nJaguar\nJeep\nKia\nLada\nLamborghini\nLancia\nLand Rover\nLexus\nLifan\nLincoln\nLotus\nMahindra\nMaserati\nMaybach\nMazda\nMcLaren\nMercury\nMG\nMicrocar\nMINI\nMitsubishi\nMorgan\nNissan\nOldsmobile\nPagani\nPeugeot\nPiaggio\nPontiac\nPorsche\nProton\nRenault\nRolls-Royce\nRover\nSaab\nSantana\nSeat\nSkoda\nSmart\nSsangYong\nSubaru\nTesla\nToyota\nTrabant\nTriumph\nTVR\nVolvo\nWartburg\nWiesmann\nSonstige",
        'cvf_fuel_options'     => "Benzin\nDiesel\nAutogas (LPG)\nErdgas (CNG)\nElektro\nHybrid (Benzin/Elektro)",
        'cvf_transmission_options' => "Manuell\nHalbautomatik\nAutomatik",
        'cvf_salutation_options' => "Frau\nHerr",
        'cvf_door_options' => "2/3 Türen\n4/5 Türen",
        'cvf_air_conditioning_options' => "Klimaanlage\nKlimaautomatik\nKeine Klimatisierung",
        'cvf_service_history_options' => "Ja - Scheckheft gepflegt bei Vertragswerkstatt\nJa - Scheckheft gepflegt bei freier Werkstatt\nTeilweise - Scheckheft gepflegt\nNein - Kein Scheckheft vorhanden",
        'cvf_tuv_options' => "Kein TÜV\n2 Wochen\n1 Monat\n2 Monate\n3 Monate\n4 Monate\n5 Monate\n6 Monate\n7 Monate\n8 Monate\n9 Monate\n10 Monate\n11 Monate\n12 Monate\n13-15 Monate\n16-18 Monate\n19-21 Monate\n22-24 Monate",
        'cvf_owner_options' => "1\n2\n3\n4+\nNicht bekannt",
    ] );
    foreach ( $defaults as $key => $value ) {
        if ( false === get_option( $key ) ) {
            add_option( $key, $value );
        }
    }
    update_option( 'cvf_installed_version', CVF_VERSION );
});

add_action( 'plugins_loaded', function () {
    $stored = get_option( 'cvf_installed_version', '0' );
    if ( version_compare( $stored, '1.1.1', '<' ) ) {
        foreach ( cvf_get_brand_defaults() as $key => $value ) {
            update_option( $key, $value );
        }
        if ( ! get_option( 'cvf_logo_url' ) ) {
            add_option( 'cvf_logo_url', 'https://waliser-automobile.de/wp-content/uploads/2025/06/02.png' );
        }
        $current_title = (string) get_option( 'cvf_form_title', '' );
        if ( '' === trim( $current_title ) || false !== stripos( $current_title, 'PRIMECARS' ) || false !== stripos( $current_title, 'PRIME CARS' ) ) {
            update_option( 'cvf_form_title', 'WALISER AUTOMOBILE' );
        }
        update_option( 'cvf_installed_version', CVF_VERSION );
    }
}, 5 );
