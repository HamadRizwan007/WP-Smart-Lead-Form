<?php
/**
 * Plugin Name: WP Smart Lead Form
 * Description: Bootstrap for the WP Smart Lead Form plugin — registers shortcode, admin menu, and activation DB setup. No business logic here.
 * Version: 1.0.0
 * Author: Hamad Rizwan
 * License: GPL2
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin directory path constant.
 */
if ( ! defined( 'WPSLF_PATH' ) ) {
    define( 'WPSLF_PATH', plugin_dir_path( __FILE__ ) );
}

/**
 * Plugin directory URL constant.
 */
if ( ! defined( 'WPSLF_URL' ) ) {
    define( 'WPSLF_URL', plugin_dir_url( __FILE__ ) );
}

/**
 * Activation callback: ensure DB manager is loaded and run installer.
 */
function wpslf_activate() {
    // Include DB manager directly to ensure the install method is available on activation.
    if ( file_exists( WPSLF_PATH . 'includes/class-db-manager.php' ) ) {
        require_once WPSLF_PATH . 'includes/class-db-manager.php';

        if ( class_exists( 'WPSLF_DB_Manager' ) && method_exists( 'WPSLF_DB_Manager', 'install' ) ) {
            WPSLF_DB_Manager::install();
        }
    }
}

register_activation_hook( __FILE__, 'wpslf_activate' );

/**
 * Include all PHP files from the includes/ directory.
 */
foreach ( glob( WPSLF_PATH . 'includes/*.php' ) as $wpslf_include ) {
    require_once $wpslf_include;
}

/**
 * Shortcode callback. Enqueues assets only when shortcode is present on the page.
 * Delegates rendering to the form handler class.
 *
 * @param array $atts Shortcode attributes.
 * @return string HTML output for the form.
 */
function wpslf_smart_lead_form_shortcode( $atts = array() ) {
    // Enqueue style and script for the form when shortcode is used.
    wp_enqueue_style( 'wpslf-style', WPSLF_URL . 'assets/style.css', array(), '1.0.0' );
    wp_enqueue_script( 'wpslf-script', WPSLF_URL . 'assets/script.js', array(), '1.0.0', true );
    // Localize AJAX URL for the frontend script
    wp_localize_script( 'wpslf-script', 'wpslfData', array(
        'ajax_url' => admin_url( 'admin-ajax.php' ),
    ) );

    if ( class_exists( 'WPSLF_Form_Handler' ) && method_exists( 'WPSLF_Form_Handler', 'render_form' ) ) {
        return WPSLF_Form_Handler::render_form( $atts );
    }

    return ''; // Fail gracefully if handler not available.
}

add_shortcode( 'smart_lead_form', 'wpslf_smart_lead_form_shortcode' );

/**
 * Add admin menu for Lead Forms.
 */
function wpslf_admin_menu() {
    add_menu_page(
        /* page_title */ 'Lead Forms',
        /* menu_title */ 'Lead Forms',
        /* capability */ 'manage_options',
        /* menu_slug */ 'wpslf-lead-forms',
        /* function */ 'wpslf_admin_page_callback',
        /* icon_url */ 'dashicons-email'
    );
}

add_action( 'admin_menu', 'wpslf_admin_menu' );

/**
 * Admin page callback for the Lead Forms menu.
 */
function wpslf_admin_page_callback() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( class_exists( 'WPSLF_Admin_Page' ) && method_exists( 'WPSLF_Admin_Page', 'render_page' ) ) {
        WPSLF_Admin_Page::render_page();
        return;
    }

    echo '<div class="wrap"><h1>Lead Forms</h1><p>Manage your lead forms here. (No business logic in bootstrap.)</p></div>';
}

// End of plugin file.
