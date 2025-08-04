<?php
/**
 * Class for handling jewelry cart and checkout integration
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Autuskey_JLM_Cart_Checkout {

    public function __construct() {
        // Price calculation hooks - these handle making charges
        add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'autuskey_jlm_update_cart_item_prices' ) );
        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'autuskey_jlm_add_jewelry_cart_item_data' ), 10, 3 );
        add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'autuskey_jlm_get_cart_item_from_session' ), 10, 3 );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'autuskey_jlm_before_calculate_totals' ), 10, 1 );
        add_filter( 'woocommerce_add_cart_item', array( $this, 'autuskey_jlm_add_cart_item' ), 10, 2 );

        // Primary jewelry info display hooks - use only the most reliable ones
        add_filter( 'woocommerce_get_item_data', array( $this, 'autuskey_jlm_display_jewelry_meta_in_cart' ), 10, 2 );
        add_action( 'woocommerce_after_cart_item_name', array( $this, 'autuskey_jlm_display_cart_item_jewelry_meta_action' ), 10, 2 );
        
        // Order hooks
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'autuskey_jlm_add_jewelry_info_to_order' ), 10, 4 );
        add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'autuskey_jlm_format_order_item_meta_key' ), 10, 3 );
        
        // Order display hooks for order received page and emails
        add_action( 'woocommerce_order_item_meta_start', array( $this, 'autuskey_jlm_display_jewelry_info_in_order' ), 10, 3 );
        add_action( 'woocommerce_order_item_meta_end', array( $this, 'autuskey_jlm_display_jewelry_info_after_order_meta' ), 10, 3 );
        add_filter( 'woocommerce_display_item_meta', array( $this, 'autuskey_jlm_customize_order_item_meta_display' ), 10, 3 );
    }

    /**
     * Add jewelry information to order line items
     */
    public function autuskey_jlm_add_jewelry_info_to_order( $item, $cart_item_key, $values, $order ) {
        $product_id = $values['product_id'];
        
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
            return;
        }
        
        // Get jewelry meta data
        $jewelry_meta = $this->autuskey_jlm_get_jewelry_meta_for_order( $product_id );
        
        foreach ( $jewelry_meta as $key => $value ) {
            if ( ! empty( $value ) ) {
                $item->add_meta_data( $key, $value );
            }
        }
        
        // Ensure the order item price reflects the updated price from cart
        if ( isset( $values['jewelry_making_charge'] ) ) {
            $product = $values['data'];
            $updated_price = $product->get_price();
            $item->set_subtotal( $updated_price );
            $item->set_total( $updated_price );
        }
    }

    /**
     * Format order item meta keys for display
     */
    public function autuskey_jlm_format_order_item_meta_key( $display_key, $meta, $item ) {
        $jewelry_keys = array(
            '_jewelry_metal_type' => __( 'Metal Type', 'autuskey-jewelry-manager' ),
            '_jewelry_purity' => __( 'Purity', 'autuskey-jewelry-manager' ),
            '_jewelry_gross_weight' => __( 'Gross Weight', 'autuskey-jewelry-manager' ),
            '_jewelry_stone_weight' => __( 'Stone Weight', 'autuskey-jewelry-manager' ),
            '_jewelry_net_weight' => __( 'Net Metal Weight', 'autuskey-jewelry-manager' ),
            '_jewelry_stone_type' => __( 'Stone Type', 'autuskey-jewelry-manager' ),
            '_jewelry_making_charges' => __( 'Making Charges', 'autuskey-jewelry-manager' ),
            '_jewelry_is_certified' => __( 'Certified', 'autuskey-jewelry-manager' )
        );

        if ( isset( $jewelry_keys[ $meta->key ] ) ) {
            return $jewelry_keys[ $meta->key ];
        }

        return $display_key;
    }

    /**
     * Handle cart item when added to cart
     */
    public function autuskey_jlm_add_cart_item( $cart_item, $cart_item_key ) {
        $product_id = $cart_item['product_id'];
        
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
            return $cart_item;
        }
        
        $making_charge_value = get_post_meta( $product_id, '_jewelry_making_charge_value', true );
        
        if ( $making_charge_value ) {
            $cart_item['jewelry_making_charge'] = $making_charge_value;
            $cart_item['jewelry_making_charge_type'] = get_post_meta( $product_id, '_jewelry_making_charge_type', true );
            $this->autuskey_jlm_update_cart_item_price( $cart_item );
        }
        
        return $cart_item;
    }

    /**
     * Add jewelry-specific data to cart item
     */
    public function autuskey_jlm_add_jewelry_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
            return $cart_item_data;
        }
        
        $making_charge_value = get_post_meta( $product_id, '_jewelry_making_charge_value', true );
        
        if ( $making_charge_value ) {
            $cart_item_data['jewelry_making_charge'] = $making_charge_value;
            $cart_item_data['jewelry_making_charge_type'] = get_post_meta( $product_id, '_jewelry_making_charge_type', true );
        }
        
        return $cart_item_data;
    }

    /**
     * Get cart item from session and modify price
     */
    public function autuskey_jlm_get_cart_item_from_session( $item, $values, $key ) {
        if ( isset( $values['jewelry_making_charge'] ) ) {
            $item['jewelry_making_charge'] = $values['jewelry_making_charge'];
            $item['jewelry_making_charge_type'] = $values['jewelry_making_charge_type'];
            $this->autuskey_jlm_update_cart_item_price( $item );
        }
        
        return $item;
    }

    /**
     * Update cart item prices before calculating totals
     */
    public function autuskey_jlm_before_calculate_totals( $cart_obj ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        foreach ( $cart_obj->get_cart() as $cart_item_key => $cart_item ) {
            $this->autuskey_jlm_update_cart_item_price( $cart_item );
        }
    }

    /**
     * Update cart item prices when cart is loaded
     */
    public function autuskey_jlm_update_cart_item_prices() {
        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            $this->autuskey_jlm_update_cart_item_price( $cart_item );
        }
    }

    /**
     * Update individual cart item price with making charges
     */
    private function autuskey_jlm_update_cart_item_price( &$cart_item ) {
        if ( ! isset( $cart_item['jewelry_making_charge'] ) ) {
            return;
        }
        
        $product = $cart_item['data'];
        $base_price = $product->get_regular_price();
        $making_charge_value = $cart_item['jewelry_making_charge'];
        $making_charge_type = isset( $cart_item['jewelry_making_charge_type'] ) ? $cart_item['jewelry_making_charge_type'] : 'fixed';
        
        $making_charge_amount = 0;
        if ( $making_charge_type === 'percentage' ) {
            $making_charge_amount = ( $base_price * $making_charge_value ) / 100;
        } else {
            $making_charge_amount = $making_charge_value;
        }
        
        $total_price = $base_price + $making_charge_amount;
        
        // Set the new price
        $product->set_price( $total_price );
    }

    /**
     * Get jewelry summary for cart display
     */
    private function autuskey_jlm_get_jewelry_summary( $product_id ) {
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
            return '';
        }
        
        $metal_type = get_post_meta( $product_id, '_jewelry_metal_type', true );
        $purity = get_post_meta( $product_id, '_jewelry_purity', true );
        $gross_weight = get_post_meta( $product_id, '_jewelry_gross_weight', true );
        $stone_weight = get_post_meta( $product_id, '_jewelry_stone_weight', true );
        $net_weight = get_post_meta( $product_id, '_jewelry_net_weight', true );
        $has_stone = get_post_meta( $product_id, '_jewelry_has_stone', true );
        $stone_type = get_post_meta( $product_id, '_jewelry_stone_type', true );
        $is_certified = get_post_meta( $product_id, '_jewelry_is_certified', true );
        $making_charge_value = get_post_meta( $product_id, '_jewelry_making_charge_value', true );
        $making_charge_type = get_post_meta( $product_id, '_jewelry_making_charge_type', true );

        $info_parts = array();

        // Get metal types for display
        $metal_types = get_option( 'autuskey_jlm_metal_types', array(
            'gold' => __( 'Gold', 'autuskey-jewelry-manager' ),
            'silver' => __( 'Silver', 'autuskey-jewelry-manager' ),
            'platinum' => __( 'Platinum', 'autuskey-jewelry-manager' ),
            'palladium' => __( 'Palladium', 'autuskey-jewelry-manager' )
        ) );
        
        $metal_display = isset( $metal_types[ $metal_type ] ) ? $metal_types[ $metal_type ] : $metal_type;

        if ( $metal_display && $purity ) {
            $info_parts[] = '<strong>' . esc_html( $metal_display ) . ' ' . esc_html( $purity ) . '</strong>';
        } elseif ( $metal_display ) {
            $info_parts[] = '<strong>' . esc_html( $metal_display ) . '</strong>';
        }

        if ( $gross_weight ) {
            $info_parts[] = __( 'Weight:', 'autuskey-jewelry-manager' ) . ' ' . number_format( floatval( $gross_weight ), 2 ) . 'g';
        }

        if ( $has_stone && $stone_type ) {
            $info_parts[] = __( 'Stone:', 'autuskey-jewelry-manager' ) . ' ' . esc_html( $stone_type );
        }

        if ( $stone_weight ) {
            $info_parts[] = __( 'Stone Wt:', 'autuskey-jewelry-manager' ) . ' ' . number_format( floatval( $stone_weight ), 2 ) . 'g';
        }

        if ( $net_weight ) {
            $info_parts[] = __( 'Net Metal:', 'autuskey-jewelry-manager' ) . ' ' . number_format( floatval( $net_weight ), 2 ) . 'g';
        }

        if ( $making_charge_value ) {
            if ( $making_charge_type === 'percentage' ) {
                $info_parts[] = __( 'Making Charge:', 'autuskey-jewelry-manager' ) . ' ' . number_format( floatval( $making_charge_value ), 2 ) . '%';
            } else {
                $info_parts[] = __( 'Making Charge:', 'autuskey-jewelry-manager' ) . ' ' . wp_strip_all_tags( wc_price( $making_charge_value ) );
            }
        }

        if ( $is_certified ) {
            $info_parts[] = '<span style="color: #28a745;">✓ ' . __( 'Certified', 'autuskey-jewelry-manager' ) . '</span>';
        }

        if ( ! empty( $info_parts ) ) {
            return '<div style="margin-top: 5px; font-size: 12px; color: #666; line-height: 1.4;">' . implode( ' | ', $info_parts ) . '</div>';
        }

        return '';
    }

    /**
     * Get jewelry meta data for order
     */
    private function autuskey_jlm_get_jewelry_meta_for_order( $product_id ) {
        $meta_data = array();

        // Metal Type
        $metal_type = get_post_meta( $product_id, '_jewelry_metal_type', true );
        if ( $metal_type ) {
            $metal_types = get_option( 'autuskey_jlm_metal_types', array() );
            $metal_display = isset( $metal_types[ $metal_type ] ) ? $metal_types[ $metal_type ] : $metal_type;
            $meta_data['_jewelry_metal_type'] = esc_html( $metal_display );
        }

        // Purity
        $purity = get_post_meta( $product_id, '_jewelry_purity', true );
        if ( $purity ) {
            $meta_data['_jewelry_purity'] = esc_html( $purity );
        }

        // Weights
        $gross_weight = get_post_meta( $product_id, '_jewelry_gross_weight', true );
        if ( $gross_weight ) {
            $meta_data['_jewelry_gross_weight'] = number_format( $gross_weight, 2 ) . ' ' . __( 'grams', 'autuskey-jewelry-manager' );
        }

        $stone_weight = get_post_meta( $product_id, '_jewelry_stone_weight', true );
        if ( $stone_weight ) {
            $meta_data['_jewelry_stone_weight'] = number_format( $stone_weight, 2 ) . ' ' . __( 'grams', 'autuskey-jewelry-manager' );
        }

        $net_weight = get_post_meta( $product_id, '_jewelry_net_weight', true );
        if ( $net_weight ) {
            $meta_data['_jewelry_net_weight'] = number_format( $net_weight, 2 ) . ' ' . __( 'grams', 'autuskey-jewelry-manager' );
        }

        // Stone Type
        $has_stone = get_post_meta( $product_id, '_jewelry_has_stone', true );
        $stone_type = get_post_meta( $product_id, '_jewelry_stone_type', true );
        if ( $has_stone && $stone_type ) {
            $meta_data['_jewelry_stone_type'] = esc_html( $stone_type );
        }

        // Making Charges
        $making_charge_value = get_post_meta( $product_id, '_jewelry_making_charge_value', true );
        $making_charge_type = get_post_meta( $product_id, '_jewelry_making_charge_type', true );
        if ( $making_charge_value ) {
            if ( $making_charge_type === 'percentage' ) {
                $meta_data['_jewelry_making_charges'] = esc_html( $making_charge_value ) . '%';
            } else {
                $meta_data['_jewelry_making_charges'] = wp_strip_all_tags( wc_price( $making_charge_value ) );
            }
        }

        // Certification
        $is_certified = get_post_meta( $product_id, '_jewelry_is_certified', true );
        if ( $is_certified ) {
            $meta_data['_jewelry_is_certified'] = __( 'Yes', 'autuskey-jewelry-manager' );
        }

        return $meta_data;
    }

    /**
     * Display jewelry meta in cart after item name (action hook)
     */
    public function autuskey_jlm_display_cart_item_jewelry_meta_action( $cart_item, $cart_item_key ) {
        $product_id = $cart_item['product_id'];
        
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
            return;
        }
        
        $jewelry_info = $this->autuskey_jlm_get_jewelry_summary( $product_id );
        
        if ( $jewelry_info ) {
            echo '<div class="jewelry-cart-info">' . wp_kses_post( $jewelry_info ) . '</div>';
        }
    }

    /**
     * Display jewelry meta directly in cart using WooCommerce meta system
     */
    public function autuskey_jlm_display_jewelry_meta_in_cart( $item_data, $cart_item ) {
        $product_id = $cart_item['product_id'];
        
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( $is_jewelry_product === 'yes' ) {
            $jewelry_meta = $this->autuskey_jlm_get_jewelry_meta_for_cart( $product_id );
            
            foreach ( $jewelry_meta as $key => $value ) {
                if ( ! empty( $value ) ) {
                    $item_data[] = array(
                        'key'   => $key,
                        'value' => $value,
                    );
                }
            }
        }
        
        return $item_data;
    }

    /**
     * Get jewelry meta for cart display (simplified version)
     */
    private function autuskey_jlm_get_jewelry_meta_for_cart( $product_id ) {
        $meta_data = array();

        $metal_type = get_post_meta( $product_id, '_jewelry_metal_type', true );
        $purity = get_post_meta( $product_id, '_jewelry_purity', true );
        
        if ( $metal_type || $purity ) {
            $metal_types = get_option( 'autuskey_jlm_metal_types', array() );
            $metal_display = isset( $metal_types[ $metal_type ] ) ? $metal_types[ $metal_type ] : $metal_type;
            
            if ( $metal_display && $purity ) {
                $meta_data[ __( 'Metal', 'autuskey-jewelry-manager' ) ] = $metal_display . ' ' . $purity;
            } elseif ( $metal_display ) {
                $meta_data[ __( 'Metal', 'autuskey-jewelry-manager' ) ] = $metal_display;
            }
        }

        $gross_weight = get_post_meta( $product_id, '_jewelry_gross_weight', true );
        if ( $gross_weight ) {
            $meta_data[ __( 'Weight', 'autuskey-jewelry-manager' ) ] = number_format( $gross_weight, 2 ) . 'g';
        }

        $has_stone = get_post_meta( $product_id, '_jewelry_has_stone', true );
        $stone_type = get_post_meta( $product_id, '_jewelry_stone_type', true );
        if ( $has_stone && $stone_type ) {
            $meta_data[ __( 'Stone', 'autuskey-jewelry-manager' ) ] = $stone_type;
        }

        return $meta_data;
    }

    /**
     * Display jewelry information in order (order received page and emails)
     */
    public function autuskey_jlm_display_jewelry_info_in_order( $item_id, $item, $order ) {
        // Only process line items (products)
        if ( ! $item instanceof WC_Order_Item_Product ) {
            return;
        }

        $product_id = $item->get_product_id();
        
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
            return;
        }

        // Get jewelry info display
        $jewelry_info = $this->autuskey_jlm_get_jewelry_summary( $product_id );
        
        if ( ! empty( $jewelry_info ) ) {
            echo '<div class="jewelry-info-order">' . wp_kses_post( $jewelry_info ) . '</div>';
        }
    }

    /**
     * Display jewelry information after order meta (alternative hook)
     */
    public function autuskey_jlm_display_jewelry_info_after_order_meta( $item_id, $item, $order ) {
        // This can be used as a fallback or for additional styling
        // For now, we'll keep it minimal to avoid duplication
        return;
    }

    /**
     * Customize order item meta display for jewelry products
     */
    public function autuskey_jlm_customize_order_item_meta_display( $html, $item, $args ) {
        // Only process line items (products)
        if ( ! $item instanceof WC_Order_Item_Product ) {
            return $html;
        }

        $product_id = $item->get_product_id();
        
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
            return $html;
        }

        // Add jewelry-specific styling or modifications if needed
        if ( ! empty( $html ) ) {
            $html = '<div class="jewelry-meta-display">' . $html . '</div>';
        }

        return $html;
    }

}
