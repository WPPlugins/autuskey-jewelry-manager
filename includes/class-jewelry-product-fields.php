<?php
/**
 * Class for handling jewelry product fields in admin
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Autuskey_JLM_Product_Fields {

    public function __construct() {
        add_action( 'woocommerce_product_options_general_product_data', array( $this, 'autuskey_jlm_add_jewelry_fields' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'autuskey_jlm_save_jewelry_fields' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'autuskey_jlm_enqueue_admin_scripts' ) );
    }

    /**
     * Add jewelry fields to product edit page
     */
    public function autuskey_jlm_add_jewelry_fields() {
        global $post;

        echo '<div class="options_group">';
        echo '<h3>' . esc_html__( 'Jewelry Product', 'autuskey-jewelry-manager' ) . '</h3>';

        // Master checkbox to enable/disable jewelry features
        woocommerce_wp_checkbox( array(
            'id' => '_is_jewelry_product',
            'label' => __( 'This is a jewelry product', 'autuskey-jewelry-manager' ),
            'desc_tip' => true,
            'description' => __( 'Check this box to enable jewelry-specific fields and features for this product.', 'autuskey-jewelry-manager' )
        ) );

        echo '</div>';

        // Container for all jewelry fields (will be shown/hidden based on checkbox)
        echo '<div id="jewelry-fields-container" style="display: none;">';

        // Add tabbed interface
        echo '<div class="jewelry-tabs-wrapper">';
        
        // Tab navigation
        echo '<ul class="jewelry-tabs-nav">';
        echo '<li><a href="#jewelry-tab-metal" class="jewelry-tab-link active" data-tab="metal">' . esc_html__( 'Metal Details', 'autuskey-jewelry-manager' ) . '</a></li>';
        echo '<li><a href="#jewelry-tab-weight" class="jewelry-tab-link" data-tab="weight">' . esc_html__( 'Weight Details', 'autuskey-jewelry-manager' ) . '</a></li>';
        echo '<li><a href="#jewelry-tab-making" class="jewelry-tab-link" data-tab="making">' . esc_html__( 'Making Charges', 'autuskey-jewelry-manager' ) . '</a></li>';
        echo '<li><a href="#jewelry-tab-stone" class="jewelry-tab-link" data-tab="stone">' . esc_html__( 'Stone Details', 'autuskey-jewelry-manager' ) . '</a></li>';
        echo '<li><a href="#jewelry-tab-certification" class="jewelry-tab-link" data-tab="certification">' . esc_html__( 'Certification', 'autuskey-jewelry-manager' ) . '</a></li>';
        echo '</ul>';

        // Tab content containers
        echo '<div class="jewelry-tabs-content">';

        // Metal Details Tab
        echo '<div id="jewelry-tab-metal" class="jewelry-tab-panel active" data-tab-title="' . esc_attr__( 'Metal Details', 'autuskey-jewelry-manager' ) . '">';
        echo '<div class="options_group">';

        // Metal Type
        $metal_types = get_option( 'autuskey_jlm_metal_types', array() );
        woocommerce_wp_select( array(
            'id' => '_jewelry_metal_type',
            'label' => __( 'Metal Type', 'autuskey-jewelry-manager' ),
            'options' => array_merge( array( '' => __( 'Select Metal', 'autuskey-jewelry-manager' ) ), $metal_types ),
            'desc_tip' => true,
            'description' => __( 'Select the metal type for this jewelry item.', 'autuskey-jewelry-manager' )
        ) );

        // Purity
        $saved_purity = get_post_meta( $post->ID, '_jewelry_purity', true );
        woocommerce_wp_select( array(
            'id' => '_jewelry_purity',
            'label' => __( 'Purity', 'autuskey-jewelry-manager' ),
            'options' => array( '' => __( 'Select Purity', 'autuskey-jewelry-manager' ) ),
            'desc_tip' => true,
            'description' => __( 'Select the purity level for this jewelry item.', 'autuskey-jewelry-manager' ),
            'custom_attributes' => array(
                'data-saved-value' => $saved_purity
            )
        ) );

        echo '</div>';
        echo '</div>'; // End metal tab

        // Weight Details Tab
        echo '<div id="jewelry-tab-weight" class="jewelry-tab-panel" data-tab-title="' . esc_attr__( 'Weight Details', 'autuskey-jewelry-manager' ) . '">';
        echo '<div class="options_group">';

        // Gross Weight
        woocommerce_wp_text_input( array(
            'id' => '_jewelry_gross_weight',
            'label' => __( 'Gross Weight (grams)', 'autuskey-jewelry-manager' ),
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '0.01',
                'min' => '0'
            ),
            'desc_tip' => true,
            'description' => __( 'Enter the gross weight of the jewelry item in grams.', 'autuskey-jewelry-manager' )
        ) );

        // Stone Weight
        woocommerce_wp_text_input( array(
            'id' => '_jewelry_stone_weight',
            'label' => __( 'Stone Weight (grams)', 'autuskey-jewelry-manager' ),
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '0.01',
                'min' => '0'
            ),
            'desc_tip' => true,
            'description' => __( 'Enter the weight of stones in grams. Net metal weight will be calculated automatically.', 'autuskey-jewelry-manager' )
        ) );

        // Net Metal Weight (calculated)
        woocommerce_wp_text_input( array(
            'id' => '_jewelry_net_weight',
            'label' => __( 'Net Metal Weight (grams)', 'autuskey-jewelry-manager' ),
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '0.01',
                'min' => '0',
                'readonly' => 'readonly'
            ),
            'desc_tip' => true,
            'description' => __( 'Net metal weight (Gross Weight - Stone Weight). This is calculated automatically.', 'autuskey-jewelry-manager' )
        ) );

        echo '</div>';
        echo '</div>'; // End weight tab

        // Making Charges Tab
        echo '<div id="jewelry-tab-making" class="jewelry-tab-panel" data-tab-title="' . esc_attr__( 'Making Charges', 'autuskey-jewelry-manager' ) . '">';
        echo '<div class="options_group">';

        // Making Charge Type
        woocommerce_wp_select( array(
            'id' => '_jewelry_making_charge_type',
            'label' => __( 'Making Charge Type', 'autuskey-jewelry-manager' ),
            'options' => array(
                'fixed' => __( 'Fixed Amount', 'autuskey-jewelry-manager' ),
                'percentage' => __( 'Percentage', 'autuskey-jewelry-manager' )
            ),
            'desc_tip' => true,
            'description' => __( 'Choose how making charges are calculated.', 'autuskey-jewelry-manager' )
        ) );

        // Making Charge Value
        woocommerce_wp_text_input( array(
            'id' => '_jewelry_making_charge_value',
            'label' => __( 'Making Charge Value', 'autuskey-jewelry-manager' ),
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '0.01',
                'min' => '0'
            ),
            'desc_tip' => true,
            'description' => __( 'Enter the making charge value (amount or percentage).', 'autuskey-jewelry-manager' )
        ) );

        echo '</div>';
        echo '</div>'; // End making charges tab

        // Stone Details Tab
        echo '<div id="jewelry-tab-stone" class="jewelry-tab-panel" data-tab-title="' . esc_attr__( 'Stone Details', 'autuskey-jewelry-manager' ) . '">';
        echo '<div class="options_group">';

        // Has Stone
        woocommerce_wp_checkbox( array(
            'id' => '_jewelry_has_stone',
            'label' => __( 'Has Stone?', 'autuskey-jewelry-manager' ),
            'desc_tip' => true,
            'description' => __( 'Check if this jewelry item contains stones.', 'autuskey-jewelry-manager' )
        ) );

        // Stone Type
        woocommerce_wp_text_input( array(
            'id' => '_jewelry_stone_type',
            'label' => __( 'Stone Type', 'autuskey-jewelry-manager' ),
            'desc_tip' => true,
            'description' => __( 'Enter the type of stone (e.g., Diamond, Ruby, Emerald).', 'autuskey-jewelry-manager' )
        ) );

        echo '</div>';
        echo '</div>'; // End stone tab

        // Certification Tab
        echo '<div id="jewelry-tab-certification" class="jewelry-tab-panel" data-tab-title="' . esc_attr__( 'Certification', 'autuskey-jewelry-manager' ) . '">';
        echo '<div class="options_group">';

        // Is Certified
        woocommerce_wp_checkbox( array(
            'id' => '_jewelry_is_certified',
            'label' => __( 'Certified/Hallmarked', 'autuskey-jewelry-manager' ),
            'desc_tip' => true,
            'description' => __( 'Check if this jewelry item is certified or hallmarked.', 'autuskey-jewelry-manager' )
        ) );

        // Certificate Upload
        echo '<p class="form-field _jewelry_certificate_field">';
        echo '<label for="_jewelry_certificate">' . esc_html__( 'Certificate', 'autuskey-jewelry-manager' ) . '</label>';
        echo '<input type="button" class="button" id="upload_certificate_button" value="' . esc_attr__( 'Upload Certificate', 'autuskey-jewelry-manager' ) . '" />';
        echo '<input type="hidden" id="_jewelry_certificate" name="_jewelry_certificate" value="' . esc_attr( get_post_meta( $post->ID, '_jewelry_certificate', true ) ) . '" />';
        echo '<span id="certificate_filename"></span>';
        echo '</p>';

        echo '</div>';
        echo '</div>'; // End certification tab

        echo '</div>'; // End tabs content
        echo '</div>'; // End tabs wrapper

        // Close the jewelry fields container
        echo '</div>'; // End jewelry-fields-container
    }

    /**
     * Save jewelry fields
     */
    public function autuskey_jlm_save_jewelry_fields( $post_id ) {
        // Security checks
        if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        $fields = array(
            '_is_jewelry_product',
            '_jewelry_metal_type',
            '_jewelry_purity',
            '_jewelry_gross_weight',
            '_jewelry_stone_weight',
            '_jewelry_net_weight',
            '_jewelry_making_charge_type',
            '_jewelry_making_charge_value',
            '_jewelry_has_stone',
            '_jewelry_stone_type',
            '_jewelry_is_certified',
            '_jewelry_certificate'
        );

        foreach ( $fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                $value = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
                
                // Handle checkbox fields
                if ( $field === '_is_jewelry_product' || $field === '_jewelry_has_stone' || $field === '_jewelry_is_certified' ) {
                    $value = $value === 'yes' ? 'yes' : '';
                }
                
                // Sanitize numeric fields
                if ( in_array( $field, array( '_jewelry_gross_weight', '_jewelry_stone_weight', '_jewelry_making_charge_value' ) ) ) {
                    $value = is_numeric( $value ) ? floatval( $value ) : 0;
                }
                
                update_post_meta( $post_id, $field, $value );
            } else {
                // For checkboxes, if not set, they should be empty
                if ( $field === '_is_jewelry_product' || $field === '_jewelry_has_stone' || $field === '_jewelry_is_certified' ) {
                    update_post_meta( $post_id, $field, '' );
                }
            }
        }

        // Calculate net weight
        $gross_weight = floatval( get_post_meta( $post_id, '_jewelry_gross_weight', true ) );
        $stone_weight = floatval( get_post_meta( $post_id, '_jewelry_stone_weight', true ) );
        $net_weight = max( 0, $gross_weight - $stone_weight );
        update_post_meta( $post_id, '_jewelry_net_weight', $net_weight );
    }

    /**
     * Enqueue admin scripts
     */
    public function autuskey_jlm_enqueue_admin_scripts( $hook ) {
        global $post;

        if ( $hook === 'post-new.php' || $hook === 'post.php' ) {
            if ( 'product' === $post->post_type ) {
                wp_enqueue_media();
                wp_enqueue_script( 'autuskey-wjm-admin', AUTUSKEY_JLM_PLUGIN_URL . 'admin/js/admin.js', array( 'jquery' ), AUTUSKEY_JLM_VERSION, true );
                wp_enqueue_style( 'autuskey-wjm-admin', AUTUSKEY_JLM_PLUGIN_URL . 'admin/css/admin.css', array(), AUTUSKEY_JLM_VERSION );
                wp_localize_script( 'autuskey-wjm-admin', 'autuskey_jlm_admin', array(
                    'purity_options' => get_option( 'autuskey_jlm_purity_options', array() ),
                    'upload_title' => __( 'Select Certificate', 'autuskey-jewelry-manager' ),
                    'upload_button' => __( 'Use this file', 'autuskey-jewelry-manager' ),
                    'nonce' => wp_create_nonce( 'autuskey_jlm_nonce' )
                ) );
            }
        }
    }
}
