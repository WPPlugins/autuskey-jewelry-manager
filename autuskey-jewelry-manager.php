<?php
/**
 * Plugin Name: Autuskey Jewelry Manager
 * Description: A comprehensive jewelry management plugin for WooCommerce that allows you to manage jewelry products with features like making charges, purity settings, weight calculations, and stone settings.
 * Version: 1.0.0
 * Author: Autuskey
 * Author URI: https://autuskey.com
 * Text Domain: autuskey-jewelry-manager
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 6.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Check if WooCommerce is active
if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
    return;
}

// Define plugin constants
define( 'AUTUSKEY_JLM_VERSION', '1.0.0' );
define( 'AUTUSKEY_JLM_PLUGIN_FILE', __FILE__ );
define( 'AUTUSKEY_JLM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AUTUSKEY_JLM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main Autuskey Jewelry Manager Class
 */
final class Autuskey_Jewelry_Manager {

    /**
     * The single instance of the class.
     */
    protected static $_instance = null;

    /**
     * Main Autuskey_Jewelry_Manager Instance.
     */
    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor.
     */
    public function __construct() {
        $this->init_hooks();
    }

    /**
     * Hook into actions and filters.
     */
    private function init_hooks() {
        add_action( 'plugins_loaded', array( $this, 'autuskey_jlm_init' ) );
        register_activation_hook( __FILE__, array( $this, 'autuskey_jlm_activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'autuskey_jlm_deactivate' ) );
    }

    /**
     * Init the plugin after plugins_loaded so environment variables are set.
     */
    public function autuskey_jlm_init() {
        // Initialize the plugin
        $this->autuskey_jlm_includes();
        $this->autuskey_jlm_init_classes();
    }

    /**
     * Include required core files.
     */
    public function autuskey_jlm_includes() {
        include_once AUTUSKEY_JLM_PLUGIN_DIR . 'includes/class-jewelry-product-fields.php';
        include_once AUTUSKEY_JLM_PLUGIN_DIR . 'includes/class-jewelry-frontend-display.php';
        include_once AUTUSKEY_JLM_PLUGIN_DIR . 'includes/class-jewelry-cart-checkout.php';
        include_once AUTUSKEY_JLM_PLUGIN_DIR . 'includes/class-jewelry-admin-settings.php';
    }

    /**
     * Initialize classes.
     */
    public function autuskey_jlm_init_classes() {
        new Autuskey_JLM_Product_Fields();
        new Autuskey_JLM_Frontend_Display();
        new Autuskey_JLM_Cart_Checkout();
        new Autuskey_JLM_Admin_Settings();
        
        // Add AJAX handlers
        add_action( 'wp_ajax_autuskey_jlm_get_attachment_filename', array( $this, 'autuskey_jlm_get_attachment_filename' ) );
    }
    
    /**
     * AJAX handler to get attachment filename
     */
    public function autuskey_jlm_get_attachment_filename() {
        // Security check
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die( -1, 403 );
        }
        
        // Verify nonce
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'autuskey_jlm_nonce' ) ) {
            wp_die( -1, 403 );
        }
        
        $attachment_id = isset( $_POST['attachment_id'] ) ? intval( $_POST['attachment_id'] ) : 0;
        
        if ( $attachment_id ) {
            $filename = get_the_title( $attachment_id );
            if ( $filename ) {
                wp_send_json_success( $filename );
            }
        }
        
        wp_send_json_error();
    }

    /**
     * Plugin activation.
     */
    public function autuskey_jlm_activate() {
        // Create upload directory for certificates
        $upload_dir = wp_upload_dir();
        $jewelry_dir = $upload_dir['basedir'] . '/jewelry-certificates';
        
        if ( ! file_exists( $jewelry_dir ) ) {
            wp_mkdir_p( $jewelry_dir );
        }

        // Add default plugin options
        add_option( 'autuskey_jlm_metal_types', array(
            'gold' => __( 'Gold', 'autuskey-jewelry-manager' ),
            'silver' => __( 'Silver', 'autuskey-jewelry-manager' ),
            'platinum' => __( 'Platinum', 'autuskey-jewelry-manager' ),
            'palladium' => __( 'Palladium', 'autuskey-jewelry-manager' )
        ) );

        add_option( 'autuskey_jlm_purity_options', array(
            'gold' => array( '18K', '22K', '24K' ),
            'silver' => array( '925', '999' ),
            'platinum' => array( '950', '999' ),
            'palladium' => array( '950', '999' )
        ) );

        add_option( 'autuskey_jlm_making_charge_type', 'fixed' );
        add_option( 'autuskey_jlm_making_charge_value', '50' );
    }

    /**
     * Plugin deactivation.
     */
    public function autuskey_jlm_deactivate() {
        // Clean up if needed
    }
}

/**
 * Main instance of Autuskey_Jewelry_Manager.
 */
function AUTUSKEY_JLM() {
    return Autuskey_Jewelry_Manager::instance();
}

// Global for backwards compatibility
$GLOBALS['autuskey_jewelry_manager'] = AUTUSKEY_JLM();