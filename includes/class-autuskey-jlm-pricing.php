<?php
/**
 * Shared jewelry pricing.
 *
 * @package Autuskey_Jewelry_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Apply making charges without mutating stored product prices.
 */
class Autuskey_JLM_Pricing {
	/**
	 * Register price filters.
	 */
	public function __construct() {
		foreach ( array( 'price', 'regular_price', 'sale_price' ) as $property ) {
			add_filter( 'woocommerce_product_get_' . $property, array( $this, 'filter_price' ), 10, 2 );
			add_filter( 'woocommerce_product_variation_get_' . $property, array( $this, 'filter_price' ), 10, 2 );
			add_filter( 'woocommerce_variation_prices_' . $property, array( $this, 'filter_price' ), 10, 2 );
		}
		add_filter( 'woocommerce_get_variation_prices_hash', array( $this, 'price_hash' ), 10, 2 );
	}

	/**
	 * Resolve custom charges or explicitly selected store defaults.
	 *
	 * @param int $product_id Parent product ID.
	 * @return array
	 */
	public static function get_charge( $product_id ) {
		$type  = get_post_meta( $product_id, '_jewelry_making_charge_type', true );
		$value = get_post_meta( $product_id, '_jewelry_making_charge_value', true );
		if ( 'default' === $type ) {
			$type  = get_option( 'autuskey_jlm_making_charge_type', 'fixed' );
			$value = get_option( 'autuskey_jlm_making_charge_value', 50 );
		}
		return array(
			'type'  => 'percentage' === $type ? 'percentage' : 'fixed',
			'value' => is_numeric( $value ) && is_finite( (float) $value ) ? max( 0, (float) $value ) : 0,
		);
	}

	/**
	 * Calculate a charge in the same tax basis as the product price.
	 *
	 * @param float $base Base product price.
	 * @param array $charge Charge settings.
	 * @return float
	 */
	public static function amount( $base, $charge ) {
		return 'percentage' === $charge['type'] ? (float) $base * $charge['value'] / 100 : $charge['value'];
	}

	/**
	 * Filter view prices; WooCommerce edit-context prices remain unchanged.
	 *
	 * @param string|float $price Unmodified price.
	 * @param WC_Product   $product Product object.
	 * @return string|float
	 */
	public function filter_price( $price, $product ) {
		if ( '' === $price || ! is_numeric( $price ) || ! $product->is_type( array( 'simple', 'variation' ) ) ) {
			return $price;
		}
		$product_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		if ( 'yes' !== get_post_meta( $product_id, '_is_jewelry_product', true ) ) {
			return $price;
		}
		return (float) $price + self::amount( $price, self::get_charge( $product_id ) );
	}

	/**
	 * Include charge settings in WooCommerce's variation price cache key.
	 *
	 * @param array      $hash Existing hash data.
	 * @param WC_Product $product Variable product.
	 * @return array
	 */
	public function price_hash( $hash, $product ) {
		$hash['autuskey_jlm'] = array(
			get_post_meta( $product->get_id(), '_is_jewelry_product', true ),
			self::get_charge( $product->get_id() ),
		);
		return $hash;
	}
}
