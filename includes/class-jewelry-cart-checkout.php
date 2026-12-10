<?php
/**
 * Class for handling jewelry cart and checkout integration
 *
 * @package Autuskey_Jewelry_Manager
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage jewelry plugin functionality.
 */
class Autuskey_JLM_Cart_Checkout {

	/**
	 * Register integration hooks.
	 */
	public function __construct() {
		add_filter( 'woocommerce_get_item_data', array( $this, 'autuskey_jlm_display_jewelry_meta_in_cart' ), 10, 2 );

		// Order hooks.
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'autuskey_jlm_add_jewelry_info_to_order' ), 10, 3 );
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'autuskey_jlm_format_order_item_meta_key' ), 10, 2 );

		// Order display hooks for order received page and emails.
		add_action( 'woocommerce_order_item_meta_start', array( $this, 'autuskey_jlm_display_jewelry_info_in_order' ), 10, 4 );
	}

	/**
	 * Add jewelry information to order line items
	 *
	 * @param WC_Order_Item_Product $item Order line item.
	 * @param string                $cart_item_key Cart item key.
	 * @param array                 $values Cart item values.
	 */
	public function autuskey_jlm_add_jewelry_info_to_order( $item, $cart_item_key, $values ) {
		$product_id = $values['product_id'];

		// Check if product is marked as jewelry product.
		$is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );

		if ( empty( $is_jewelry_product ) || 'yes' !== $is_jewelry_product ) {
			return;
		}

		// Get jewelry meta data.
		$jewelry_meta = $this->autuskey_jlm_get_jewelry_meta_for_order( $product_id );

		foreach ( $jewelry_meta as $key => $value ) {
			if ( ! empty( $value ) ) {
				$item->add_meta_data( $key, $value );
			}
		}
	}

	/**
	 * Format order item meta keys for display
	 *
	 * @param string $display_key Current display label.
	 * @param object $meta Metadata entry.
	 */
	public function autuskey_jlm_format_order_item_meta_key( $display_key, $meta ) {
		$jewelry_keys = array(
			'_jewelry_metal_type'     => __( 'Metal Type', 'autuskey-jewelry-manager' ),
			'_jewelry_purity'         => __( 'Purity', 'autuskey-jewelry-manager' ),
			'_jewelry_gross_weight'   => __( 'Gross Weight', 'autuskey-jewelry-manager' ),
			'_jewelry_stone_weight'   => __( 'Stone Weight', 'autuskey-jewelry-manager' ),
			'_jewelry_net_weight'     => __( 'Net Metal Weight', 'autuskey-jewelry-manager' ),
			'_jewelry_stone_type'     => __( 'Stone Type', 'autuskey-jewelry-manager' ),
			'_jewelry_making_charges' => __( 'Making Charges', 'autuskey-jewelry-manager' ),
			'_jewelry_is_certified'   => __( 'Certified', 'autuskey-jewelry-manager' ),
		);

		if ( isset( $jewelry_keys[ $meta->key ] ) ) {
			return $jewelry_keys[ $meta->key ];
		}

		return $display_key;
	}

	/**
	 * Get jewelry meta data for order
	 *
	 * @param int $product_id Product ID.
	 */
	private function autuskey_jlm_get_jewelry_meta_for_order( $product_id ) {
		$meta_data = array();

		// Metal Type.
		$metal_type = get_post_meta( $product_id, '_jewelry_metal_type', true );
		if ( $metal_type ) {
			$metal_types                      = get_option( 'autuskey_jlm_metal_types', array() );
			$metal_display                    = isset( $metal_types[ $metal_type ] ) ? $metal_types[ $metal_type ] : $metal_type;
			$meta_data['_jewelry_metal_type'] = $metal_display;
		}

		// Purity.
		$purity = get_post_meta( $product_id, '_jewelry_purity', true );
		if ( $purity ) {
			$meta_data['_jewelry_purity'] = $purity;
		}

		// Weights.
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

		// Stone Type.
		$has_stone  = get_post_meta( $product_id, '_jewelry_has_stone', true );
		$stone_type = get_post_meta( $product_id, '_jewelry_stone_type', true );
		if ( $has_stone && $stone_type ) {
			$meta_data['_jewelry_stone_type'] = $stone_type;
		}

		// Making Charges.
		$charge              = Autuskey_JLM_Pricing::get_charge( $product_id );
		$making_charge_value = $charge['value'];
		$making_charge_type  = $charge['type'];
		if ( $making_charge_value ) {
			if ( 'percentage' === $making_charge_type ) {
				$meta_data['_jewelry_making_charges'] = esc_html( $making_charge_value ) . '%';
			} else {
				$meta_data['_jewelry_making_charges'] = wp_strip_all_tags( wc_price( $making_charge_value ) );
			}
		}

		// Certification.
		$is_certified = get_post_meta( $product_id, '_jewelry_is_certified', true );
		if ( $is_certified ) {
			$meta_data['_jewelry_is_certified'] = __( 'Yes', 'autuskey-jewelry-manager' );
		}

		return $meta_data;
	}

	/**
	 * Display jewelry meta directly in cart using WooCommerce meta system
	 *
	 * @param array $item_data Existing cart display data.
	 * @param array $cart_item Cart item data.
	 */
	public function autuskey_jlm_display_jewelry_meta_in_cart( $item_data, $cart_item ) {
		$product_id = $cart_item['product_id'];

		// Check if product is marked as jewelry product.
		$is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );

		if ( 'yes' === $is_jewelry_product ) {
			$jewelry_meta = $this->autuskey_jlm_get_jewelry_meta_for_order( $product_id );

			foreach ( $jewelry_meta as $key => $value ) {
				if ( ! empty( $value ) ) {
					$item_data[] = array(
						'key'   => $this->autuskey_jlm_format_order_item_meta_key( $key, (object) array( 'key' => $key ) ),
						'value' => $value,
					);
				}
			}
		}

		return $item_data;
	}

	/**
	 * Display jewelry information in order (order received page and emails)
	 *
	 * @param int                   $item_id Order item ID.
	 * @param WC_Order_Item_Product $item Order line item.
	 * @param WC_Order              $order Order object.
	 * @param bool                  $plain_text Whether the email is plain text.
	 */
	public function autuskey_jlm_display_jewelry_info_in_order( $item_id, $item, $order, $plain_text = false ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			return;
		}
		$keys  = array( 'metal_type', 'purity', 'gross_weight', 'stone_weight', 'net_weight', 'stone_type', 'making_charges', 'is_certified' );
		$lines = array();
		foreach ( $keys as $key ) {
			$meta_key = '_jewelry_' . $key;
			$value    = $item->get_meta( $meta_key, true );
			if ( '' === $value ) {
				continue;
			}
			$label   = $this->autuskey_jlm_format_order_item_meta_key( $meta_key, (object) array( 'key' => $meta_key ) );
			$lines[] = $label . ': ' . wp_strip_all_tags( $value );
		}
		if ( $lines ) {
			if ( $plain_text ) {
				echo "\n" . esc_html( implode( "\n", $lines ) ) . "\n";
			} else {
				echo '<div class="jewelry-info-order">' . esc_html( implode( ' | ', $lines ) ) . '</div>';
			}
		}
	}
}
