<?php
/**
 * Class for handling admin settings
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Autuskey_JLM_Admin_Settings {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'autuskey_jlm_add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'autuskey_jlm_init_settings' ) );
    }

    /**
     * Add admin menu
     */
    public function autuskey_jlm_add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __( 'Jewelry Manager Settings', 'autuskey-jewelry-manager' ),
            __( 'Jewelry Manager', 'autuskey-jewelry-manager' ),
            'manage_woocommerce',
            'autuskey-jewelry-manager',
            array( $this, 'autuskey_jlm_settings_page' )
        );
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
        
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Jewelry Manager Settings', 'autuskey-jewelry-manager' ); ?></h1>
            
            <div class="notice notice-info">
                <p><?php esc_html_e( 'Configure default settings for your jewelry products. These can be overridden for individual products.', 'autuskey-jewelry-manager' ); ?></p>
            </div>

            <form action="options.php" method="post">
                <?php
                settings_fields( 'autuskey_jlm_settings' );
                do_settings_sections( 'autuskey_jlm_settings' );
                submit_button();
                ?>
            </form>

            <div class="jewelry-manager-help">
                <h2><?php esc_html_e( 'How to Use', 'autuskey-jewelry-manager' ); ?></h2>
                <ol>
                    <li><?php esc_html_e( 'Configure your metal types and purity options above.', 'autuskey-jewelry-manager' ); ?></li>
                    <li><?php esc_html_e( 'Set default making charges that can be applied to products.', 'autuskey-jewelry-manager' ); ?></li>
                    <li><?php esc_html_e( 'Go to any WooCommerce product edit page to see the new "Jewelry Details" section.', 'autuskey-jewelry-manager' ); ?></li>
                    <li><?php esc_html_e( 'Fill in the jewelry information for your products.', 'autuskey-jewelry-manager' ); ?></li>
                    <li><?php esc_html_e( 'The information will automatically display on product pages, cart, and checkout.', 'autuskey-jewelry-manager' ); ?></li>
                </ol>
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

        echo '<div id="metal-types-container">';
        foreach ( $metal_types as $key => $value ) {
            echo '<div class="metal-type-row">';
            echo '<input type="text" name="autuskey_jlm_metal_types[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr__( 'Metal Name', 'autuskey-jewelry-manager' ) . '" />';
            echo '<button type="button" class="button remove-metal-type">' . esc_html__( 'Remove', 'autuskey-jewelry-manager' ) . '</button>';
            echo '</div>';
        }
        echo '</div>';
        echo '<button type="button" id="add-metal-type" class="button">' . esc_html__( 'Add Metal Type', 'autuskey-jewelry-manager' ) . '</button>';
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
            echo '<div class="purity-group">';
            echo '<h4>' . esc_html( ucfirst( $metal ) ) . '</h4>';
            echo '<input type="text" name="autuskey_jlm_purity_options[' . esc_attr( $metal ) . ']" value="' . esc_attr( implode( ', ', $purities ) ) . '" placeholder="' . esc_attr__( 'e.g., 18K, 22K, 24K', 'autuskey-jewelry-manager' ) . '" class="regular-text" />';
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
        
        foreach ( $input as $metal => $purities ) {
            $sanitized_metal = sanitize_key( $metal );
            if ( is_string( $purities ) ) {
                // Convert comma-separated string to array
                $purity_array = array_map( 'trim', explode( ',', $purities ) );
                $purity_array = array_map( 'sanitize_text_field', $purity_array );
                $purity_array = array_filter( $purity_array ); // Remove empty values
                
                // Additional validation - limit number and length of purity options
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
                    $sanitized[ $sanitized_metal ] = $validated_purities;
                }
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
