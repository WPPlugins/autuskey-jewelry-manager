<?php
/**
 * Class for handling admin settings
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Autuskey_JLM_Admin_Settings {

    /**
     * Admin page hook suffix returned by add_submenu_page().
     * Used to enqueue assets only on the settings page.
     *
     * @var string
     */
    protected $settings_page_hook = '';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'autuskey_jlm_add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'autuskey_jlm_init_settings' ) );
    }

    /**
     * Enqueue admin assets only for the plugin settings page.
     *
     * @param string $hook_suffix Current admin page hook suffix.
     */
    public function autuskey_jlm_enqueue_assets( $hook_suffix ) {
        // Only enqueue on our settings page
        if ( empty( $this->settings_page_hook ) || $hook_suffix !== $this->settings_page_hook ) {
            return;
        }

        // Define paths
        $css_path = AUTUSKEY_JLM_PLUGIN_DIR . 'admin/css/autuskey-jlm-settings.css';
        $js_path  = AUTUSKEY_JLM_PLUGIN_DIR . 'admin/js/autuskey-jlm-settings.js';
        $css_url  = defined( 'AUTUSKEY_JLM_PLUGIN_URL' ) ? AUTUSKEY_JLM_PLUGIN_URL . 'admin/css/autuskey-jlm-settings.css' : ''; 
        $js_url   = defined( 'AUTUSKEY_JLM_PLUGIN_URL' ) ? AUTUSKEY_JLM_PLUGIN_URL . 'admin/js/autuskey-jlm-settings.js' : '';

        // Use filemtime for versioning when files exist, otherwise fallback to plugin version-less enqueue
        $css_ver = file_exists( $css_path ) ? filemtime( $css_path ) : false;
        $js_ver  = file_exists( $js_path ) ? filemtime( $js_path ) : false;

        if ( $css_url ) {
            wp_enqueue_style( 'autuskey-jlm-settings', $css_url, array(), $css_ver );
        }

        if ( $js_url ) {
            wp_enqueue_script( 'autuskey-jlm-settings', $js_url, array(), $js_ver, true );
        }
    }

    /**
     * Add admin menu
     */
    public function autuskey_jlm_add_admin_menu() {
        $this->settings_page_hook = add_submenu_page(
            'woocommerce',
            __( 'Jewelry Manager Settings', 'autuskey-jewelry-manager' ),
            __( 'Jewelry Manager', 'autuskey-jewelry-manager' ),
            'manage_woocommerce',
            'autuskey-jewelry-manager',
            array( $this, 'autuskey_jlm_settings_page' )
        );

        // Enqueue assets only for our settings page
        add_action( 'admin_enqueue_scripts', array( $this, 'autuskey_jlm_enqueue_assets' ) );
    }

    /**
     * Initialize settings
     */
    public function autuskey_jlm_init_settings() {
        register_setting( 'autuskey_jlm_settings', 'autuskey_jlm_metal_types', array(
            'type' => 'array',
            'sanitize_callback' => array( $this, 'autuskey_jlm_sanitize_metal_types' ),
            'default' => array()
        ) );
        register_setting( 'autuskey_jlm_settings', 'autuskey_jlm_purity_options', array(
            'type' => 'array',
            'sanitize_callback' => array( $this, 'autuskey_jlm_sanitize_purity_options' ),
            'default' => array()
        ) );
        register_setting( 'autuskey_jlm_settings', 'autuskey_jlm_making_charge_type', array(
            'type' => 'string',
            'sanitize_callback' => array( $this, 'autuskey_jlm_sanitize_charge_type' ),
            'default' => 'fixed'
        ) );
        register_setting( 'autuskey_jlm_settings', 'autuskey_jlm_making_charge_value', array(
            'type' => 'number',
            'sanitize_callback' => array( $this, 'autuskey_jlm_sanitize_numeric_value' ),
            'default' => 50
        ) );

        // Metal Types Section
        add_settings_section(
            'autuskey_jlm_metal_section',
            __( 'Metal Types & Purity Settings', 'autuskey-jewelry-manager' ),
            array( $this, 'autuskey_jlm_metal_section_callback' ),
            'autuskey_jlm_settings'
        );

        add_settings_field(
            'autuskey_jlm_metal_types',
            __( 'Metal Types', 'autuskey-jewelry-manager' ),
            array( $this, 'autuskey_jlm_metal_types_field' ),
            'autuskey_jlm_settings',
            'autuskey_jlm_metal_section'
        );

        add_settings_field(
            'autuskey_jlm_purity_options',
            __( 'Purity Options', 'autuskey-jewelry-manager' ),
            array( $this, 'autuskey_jlm_purity_options_field' ),
            'autuskey_jlm_settings',
            'autuskey_jlm_metal_section'
        );

        // Making Charges Section
        add_settings_section(
            'autuskey_jlm_charges_section',
            __( 'Default Making Charges', 'autuskey-jewelry-manager' ),
            array( $this, 'autuskey_jlm_charges_section_callback' ),
            'autuskey_jlm_settings'
        );

        add_settings_field(
            'autuskey_jlm_making_charge_type',
            __( 'Default Charge Type', 'autuskey-jewelry-manager' ),
            array( $this, 'autuskey_jlm_making_charge_type_field' ),
            'autuskey_jlm_settings',
            'autuskey_jlm_charges_section'
        );

        add_settings_field(
            'autuskey_jlm_making_charge_value',
            __( 'Default Charge Value', 'autuskey-jewelry-manager' ),
            array( $this, 'autuskey_jlm_making_charge_value_field' ),
            'autuskey_jlm_settings',
            'autuskey_jlm_charges_section'
        );
    }

    /**
     * Settings page
     */
    public function autuskey_jlm_settings_page() {
        // Check user capabilities
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'autuskey-jewelry-manager' ) );
        }
        
        // Use plugin constant for assets URL
        $banner_url = defined( 'AUTUSKEY_JLM_PLUGIN_URL' ) ? AUTUSKEY_JLM_PLUGIN_URL . 'admin/images/banner-1544x500.png' : '';
        ?>

        <div class="wrap autuskey-jlm-admin">
            <?php if ( ! empty( $banner_url ) ) : ?>
                    <div class="autuskey-jlm-hero" role="img" aria-label="<?php echo esc_attr__( 'Autuskey Jewelry Manager banner', 'autuskey-jewelry-manager' ); ?>">
                        <img src="<?php echo esc_url( $banner_url ); ?>" alt="<?php esc_attr_e( 'Autuskey Jewelry Manager', 'autuskey-jewelry-manager' ); ?>" />
                    </div>

                    <div class="autuskey-jlm-banner-text">
                        <h1 class="autuskey-jlm-title"><span class="icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 22 12 18.77 5.82 22 7 14.14 2 9.27l6.91-1.01L12 2z" fill="currentColor"/></svg>
                        </span><?php esc_html_e( 'Jewelry Manager', 'autuskey-jewelry-manager' ); ?></h1>
                        <p class="subtitle"><?php esc_html_e( 'Beautifully manage metals, purities, and default charges for your store.', 'autuskey-jewelry-manager' ); ?></p>
                    </div>
            <?php endif; ?>

            <?php // Styles and scripts are now enqueued via admin_enqueue_scripts for this page. ?>

            <div class="autuskey-jlm-container">
                <?php
                // Diagnostic: if WP didn't register settings sections for our page, show a helpful notice.
                if ( empty( $GLOBALS['wp_settings_sections']['autuskey_jlm_settings'] ) ) :
                    echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Settings sections are not registered for this page. This usually means the plugin did not run its admin_init registration. Try reloading the admin page or ensuring the plugin is active.', 'autuskey-jewelry-manager' ) . '</p></div>';
                endif;
                ?>
                <div class="autuskey-jlm-main">
                    <div class="autuskey-jlm-card autuskey-jlm-form">
                        <form action="options.php" method="post">
                            <?php
                            settings_fields( 'autuskey_jlm_settings' );
                            do_settings_sections( 'autuskey_jlm_settings' );
                            ?>
                            <div class="form-actions">
                                <?php submit_button( __( 'Save Changes', 'autuskey-jewelry-manager' ), 'primary' ); ?>
                            </div>
                        </form>
                    </div>
                </div>

                <aside class="autuskey-jlm-side">
                    <div class="autuskey-jlm-card --compact">
                        <div class="card-head">
                            <h2><?php esc_html_e( 'Quick Help', 'autuskey-jewelry-manager' ); ?></h2>
                            <p class="muted"><?php esc_html_e( 'Tips and documentation links.', 'autuskey-jewelry-manager' ); ?></p>
                        </div>
                        <div class="card-body">
                            <p><?php esc_html_e( 'Configure metal types, purity values and default making charges here. Use product edit pages to set item-specific values.', 'autuskey-jewelry-manager' ); ?></p>
                        </div>
                    </div>

                     <div style="margin-top:20px;">
                        <div class="autuskey-jlm-card">
                            <h3 style="margin-top:0;"><?php esc_html_e( 'How to Use', 'autuskey-jewelry-manager' ); ?></h3>
                            <p class="muted"><?php esc_html_e( 'Follow these steps to set up your jewelry management system.', 'autuskey-jewelry-manager' ); ?></p>
                            <ul class="how-to-list">
                                <li><?php esc_html_e( 'Configure your metal types and purity options above.', 'autuskey-jewelry-manager' ); ?></li>
                                <li><?php esc_html_e( 'Set default making charges that can be applied to products.', 'autuskey-jewelry-manager' ); ?></li>
                                <li><?php esc_html_e( 'Go to any WooCommerce product edit page to see the new "Jewelry Details" section.', 'autuskey-jewelry-manager' ); ?></li>
                                <li><?php esc_html_e( 'Fill in the jewelry information for your products.', 'autuskey-jewelry-manager' ); ?></li>
                                <li><?php esc_html_e( 'The information will automatically display on product pages, cart, and checkout.', 'autuskey-jewelry-manager' ); ?></li>
                            </ul>
                        </div>
                    </div>

                </aside>
            </div>

           

        </div>

    <?php
    }

    /**
     * Metal section callback
     */
    public function autuskey_jlm_metal_section_callback() {
        echo '<p>' . esc_html__( 'Configure the available metal types and their purity options.', 'autuskey-jewelry-manager' ) . '</p>';
    }

    /**
     * Charges section callback
     */
    public function autuskey_jlm_charges_section_callback() {
        echo '<p>' . esc_html__( 'Set default making charges that will be applied to new products.', 'autuskey-jewelry-manager' ) . '</p>';
    }

    /**
     * Metal types field
     */
    public function autuskey_jlm_metal_types_field() {
        $metal_types = get_option( 'autuskey_jlm_metal_types', array(
            'gold' => __( 'Gold', 'autuskey-jewelry-manager' ),
            'silver' => __( 'Silver', 'autuskey-jewelry-manager' ),
            'platinum' => __( 'Platinum', 'autuskey-jewelry-manager' ),
            'palladium' => __( 'Palladium', 'autuskey-jewelry-manager' )
        ) );

        // search/filter input for metal types
        echo '<div style="margin-bottom:12px;">';
        echo '<input type="search" id="metal-types-search" placeholder="' . esc_attr__( 'Search metal types...', 'autuskey-jewelry-manager' ) . '" class="regular-text" style="max-width:420px;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,0.2);background:rgba(255,255,255,0.01);color:inherit;" />';
        echo '</div>';

        echo '<div id="metal-types-container">';
        foreach ( $metal_types as $key => $value ) {
            // Render each metal with its slug as the input key so option array remains associative
            $slug = sanitize_key( $key );
            echo '<div class="metal-type-row" data-slug="' . esc_attr( $slug ) . '">';
            echo '<input type="text" name="autuskey_jlm_metal_types[' . esc_attr( $slug ) . ']" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr__( 'Metal Name', 'autuskey-jewelry-manager' ) . '" />';
            // use an icon-only remove button for consistency with the reference UI
            echo '<button type="button" class="remove-metal-type" aria-label="' . esc_attr__( 'Remove metal type', 'autuskey-jewelry-manager' ) . '">✕</button>';
            echo '</div>';
        }
        echo '</div>';
        // new input to add a metal type inline
        echo '<div class="add-metal-row" style="display:flex;gap:10px;margin-top:10px;">';
        echo '<input type="text" id="new-metal-type-input" class="regular-text" placeholder="' . esc_attr__( 'Enter new metal type...', 'autuskey-jewelry-manager' ) . '" />';
        echo '<button type="button" id="add-metal-type" class="button button-primary">' . esc_html__( '+ Add Metal Type', 'autuskey-jewelry-manager' ) . '</button>';
        echo '</div>';
        echo '<p class="description">' . esc_html__( 'Add or modify metal types available for jewelry products.', 'autuskey-jewelry-manager' ) . '</p>';
    }

    /**
     * Purity options field
     */
    public function autuskey_jlm_purity_options_field() {
        $purity_options = get_option( 'autuskey_jlm_purity_options', array(
            'gold' => array( '18K', '22K', '24K' ),
            'silver' => array( '925', '999' ),
            'platinum' => array( '950', '999' ),
            'palladium' => array( '950', '999' )
        ) );

        echo '<div id="purity-options-container">';
        foreach ( $purity_options as $metal => $purities ) {
            $sanitized_metal = sanitize_key( $metal );
            echo '<div class="purity-group" data-slug="' . esc_attr( $sanitized_metal ) . '">';
            echo '<h4>' . esc_html( ucfirst( $metal ) ) . '</h4>';
            echo '<input type="text" name="autuskey_jlm_purity_options[' . esc_attr( $sanitized_metal ) . ']" value="' . esc_attr( implode( ', ', $purities ) ) . '" placeholder="' . esc_attr__( 'e.g., 18K, 22K, 24K', 'autuskey-jewelry-manager' ) . '" class="regular-text" />';
            echo '<p class="description">' . esc_html__( 'Comma-separated purity values for', 'autuskey-jewelry-manager' ) . ' ' . esc_html( $metal ) . '</p>';
            echo '</div>';
        }
        echo '</div>';
    }

    /**
     * Making charge type field
     */
    public function autuskey_jlm_making_charge_type_field() {
        $current_type = get_option( 'autuskey_jlm_making_charge_type', 'fixed' );
        ?>
        <select name="autuskey_jlm_making_charge_type">
            <option value="fixed" <?php selected( $current_type, 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'autuskey-jewelry-manager' ); ?></option>
            <option value="percentage" <?php selected( $current_type, 'percentage' ); ?>><?php esc_html_e( 'Percentage', 'autuskey-jewelry-manager' ); ?></option>
        </select>
        <p class="description"><?php esc_html_e( 'Choose how making charges are calculated by default.', 'autuskey-jewelry-manager' ); ?></p>
        <?php
    }

    /**
     * Making charge value field
     */
    public function autuskey_jlm_making_charge_value_field() {
        $current_value = get_option( 'autuskey_jlm_making_charge_value', '50' );
        ?>
        <input type="number" name="autuskey_jlm_making_charge_value" value="<?php echo esc_attr( $current_value ); ?>" step="0.01" min="0" />
        <p class="description"><?php esc_html_e( 'Default making charge value (amount or percentage).', 'autuskey-jewelry-manager' ); ?></p>
        <?php
    }

    /**
     * Sanitize metal types array
     */
    public function autuskey_jlm_sanitize_metal_types( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }

        $sanitized = array();
        $max_items = 20; // Limit number of metal types
        $count = 0;
        
        foreach ( $input as $key => $value ) {
            if ( $count >= $max_items ) {
                break;
            }
            
            $sanitized_key = sanitize_key( $key );
            $sanitized_value = sanitize_text_field( $value );
            
            // Additional validation - limit length and ensure reasonable characters
            if ( ! empty( $sanitized_key ) && ! empty( $sanitized_value ) 
                && strlen( $sanitized_value ) <= 50 
                && preg_match( '/^[a-zA-Z0-9\s\-_]+$/', $sanitized_value ) ) {
                $sanitized[ $sanitized_key ] = $sanitized_value;
                $count++;
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize purity options array
     */
    public function autuskey_jlm_sanitize_purity_options( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }
        $sanitized = array();
        $max_purities_per_metal = 10; // Limit number of purity options per metal

        // Get currently registered metal types to help map numeric indexes to slugs when needed
        $existing_metals = get_option( 'autuskey_jlm_metal_types', array() );
        $existing_slugs = array_keys( (array) $existing_metals );

        foreach ( $input as $metal => $purities ) {
            // Handle numeric keys (older form submissions) by mapping to existing slugs
            $key = (string) $metal;
            if ( ctype_digit( $key ) ) {
                $idx = intval( $key );
                if ( isset( $existing_slugs[ $idx ] ) ) {
                    $sanitized_metal = sanitize_key( $existing_slugs[ $idx ] );
                } else {
                    // fallback to a generic key
                    $sanitized_metal = 'metal_' . $idx;
                }
            } else {
                $sanitized_metal = sanitize_key( $key );
            }

            // Normalize purities to an array of strings
            $purity_array = array();
            if ( is_array( $purities ) ) {
                $purity_array = array_map( 'strval', $purities );
            } elseif ( is_string( $purities ) ) {
                $purity_array = array_map( 'trim', explode( ',', $purities ) );
            }

            // sanitize and validate
            $purity_array = array_map( 'sanitize_text_field', $purity_array );
            $purity_array = array_filter( $purity_array ); // Remove empty values

            $validated_purities = array();
            $count = 0;
            foreach ( $purity_array as $purity ) {
                if ( $count >= $max_purities_per_metal ) {
                    break;
                }
                if ( strlen( $purity ) <= 20 && preg_match( '/^[a-zA-Z0-9\.\-\+%]+$/', $purity ) ) {
                    $validated_purities[] = $purity;
                    $count++;
                }
            }

            if ( ! empty( $sanitized_metal ) && ! empty( $validated_purities ) ) {
                // ensure unique key
                $final_key = $sanitized_metal;
                $suffix = 1;
                while ( isset( $sanitized[ $final_key ] ) ) {
                    $final_key = $sanitized_metal . '_' . $suffix;
                    $suffix++;
                }
                $sanitized[ $final_key ] = $validated_purities;
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize charge type field
     */
    public function autuskey_jlm_sanitize_charge_type( $input ) {
        $allowed_types = array( 'fixed', 'percentage' );
        $sanitized = sanitize_text_field( $input );
        
        return in_array( $sanitized, $allowed_types, true ) ? $sanitized : 'fixed';
    }

    /**
     * Sanitize numeric value
     */
    public function autuskey_jlm_sanitize_numeric_value( $input ) {
        $value = sanitize_text_field( $input );
        
        // Additional validation for numeric values
        if ( ! is_numeric( $value ) ) {
            return 0;
        }
        
        $numeric_value = floatval( $value );
        
        // Set reasonable bounds for making charges
        if ( $numeric_value < 0 ) {
            return 0;
        }
        
        if ( $numeric_value > 999999 ) {
            return 999999;
        }
        
        return $numeric_value;
    }
}
