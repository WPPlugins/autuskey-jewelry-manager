<?php
/**
 * Bulk editing and WooCommerce product CSV integration.
 *
 * @package Autuskey_Jewelry_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Manage jewelry catalog updates using the product editor's validation. */
class Autuskey_JLM_Catalog {
	/** Register native WooCommerce integrations. */
	public function __construct() {
		add_action( 'woocommerce_product_bulk_edit_end', array( $this, 'bulk_fields' ) );
		add_action( 'woocommerce_product_bulk_edit_save', array( $this, 'bulk_save' ) );
		add_action( 'admin_notices', array( $this, 'bulk_notices' ) );
		add_filter( 'woocommerce_product_export_column_names', array( $this, 'columns' ) );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'columns' ) );
		add_filter( 'woocommerce_csv_product_import_mapping_options', array( $this, 'columns' ) );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( $this, 'mapping' ) );
		add_filter( 'woocommerce_product_import_pre_insert_product_object', array( $this, 'import_product' ), 10, 2 );
		add_filter( 'woocommerce_product_export_product_column_regular_price', array( $this, 'export_base_price' ), 10, 3 );
		add_filter( 'woocommerce_product_export_product_column_sale_price', array( $this, 'export_base_price' ), 10, 3 );
		foreach ( $this->columns( array() ) as $key => $label ) {
			add_filter( 'woocommerce_product_export_product_column_' . $key, array( $this, 'export_value' ), 10, 3 );
		}
	}

	/**
	 * Export stored prices so importing does not apply making charges twice.
	 *
	 * @param mixed      $value Original value.
	 * @param WC_Product $product Product being exported.
	 * @param string     $column Price property.
	 * @return string
	 */
	public function export_base_price( $value, $product, $column ) {
		$id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		$context = 'yes' === get_post_meta( $id, '_is_jewelry_product', true ) ? 'edit' : 'view';
		return wc_format_localized_price( $product->{'get_' . $column}( $context ) );
	}

	/**
	 * CSV field names also identify the underlying metadata (prefixed by _).
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function columns( $columns ) {
		return array_merge(
			$columns,
			array(
				'is_jewelry_product'          => __( 'Jewelry enabled', 'autuskey-jewelry-manager' ),
				'jewelry_metal_type'          => __( 'Jewelry metal', 'autuskey-jewelry-manager' ),
				'jewelry_purity'              => __( 'Jewelry purity', 'autuskey-jewelry-manager' ),
				'jewelry_gross_weight'        => __( 'Jewelry gross weight (g)', 'autuskey-jewelry-manager' ),
				'jewelry_stone_weight'        => __( 'Jewelry stone weight (g)', 'autuskey-jewelry-manager' ),
				'jewelry_has_stone'           => __( 'Jewelry has stone', 'autuskey-jewelry-manager' ),
				'jewelry_stone_type'          => __( 'Jewelry stone type', 'autuskey-jewelry-manager' ),
				'jewelry_making_charge_type'  => __( 'Jewelry making charge type', 'autuskey-jewelry-manager' ),
				'jewelry_making_charge_value' => __( 'Jewelry making charge value', 'autuskey-jewelry-manager' ),
			)
		);
	}

	/**
	 * Automatically map exported headers and stable machine names.
	 *
	 * @param array $mapping Existing mapping.
	 * @return array
	 */
	public function mapping( $mapping ) {
		foreach ( $this->columns( array() ) as $key => $label ) {
			$mapping[ $label ] = $key;
			$mapping[ $key ]   = $key;
		}
		return $mapping;
	}

	/**
	 * Export parent product details only; variations inherit jewelry metadata.
	 *
	 * @param mixed      $value Original value.
	 * @param WC_Product $product Product being exported.
	 * @param string     $column Column key.
	 * @return string
	 */
	public function export_value( $value, $product, $column ) {
		if ( $product->is_type( 'variation' ) ) {
			return '';
		}
		$value = $product->get_meta( '_' . $column, true );
		if ( in_array( $column, array( 'is_jewelry_product', 'jewelry_has_stone' ), true ) ) {
			return 'yes' === $value ? 'yes' : 'no';
		}
		return $value;
	}

	/**
	 * Merge partial updates with existing metadata, then validate atomically.
	 *
	 * @param WC_Product $product Target product.
	 * @param array      $changes Metadata updates.
	 * @return array Validated metadata.
	 */
	public function prepare_details( $product, $changes ) {
		$data = array();
		$keys = array_merge( array_keys( $this->columns( array() ) ), array( 'jewelry_is_certified', 'jewelry_certificate' ) );
		foreach ( $keys as $key ) {
			$data[ '_' . $key ] = $product->get_meta( '_' . $key, true );
		}
		if ( '' === $data['_jewelry_making_charge_type'] ) {
			$data['_jewelry_making_charge_type'] = 'fixed';
		}
		return Autuskey_JLM_Product_Fields::validate_details( array_replace( $data, $changes ) );
	}

	/**
	 * Validate before WooCommerce persists the row. Exceptions appear in its import log.
	 * Blank cells and omitted columns preserve existing jewelry values.
	 *
	 * @param WC_Product $product Product being imported.
	 * @param array      $row Parsed CSV row.
	 * @return WC_Product
	 * @throws InvalidArgumentException For invalid jewelry values.
	 */
	public function import_product( $product, $row ) {
		$changes = array();
		foreach ( $this->columns( array() ) as $key => $label ) {
			if ( array_key_exists( $key, $row ) && '' !== $row[ $key ] ) {
				if ( ! is_scalar( $row[ $key ] ) ) {
					throw new InvalidArgumentException( __( 'Jewelry fields must contain single values.', 'autuskey-jewelry-manager' ) );
				}
				$value = trim( (string) $row[ $key ] );
				if ( '' === $value ) {
					continue;
				}
				if ( in_array( $key, array( 'is_jewelry_product', 'jewelry_has_stone' ), true ) ) {
					$value = strtolower( $value );
					if ( ! in_array( $value, array( 'yes', 'no', '1', '0' ), true ) ) {
						throw new InvalidArgumentException( __( 'Jewelry enabled and has stone must be yes/no or 1/0.', 'autuskey-jewelry-manager' ) );
					}
					$value = in_array( $value, array( 'yes', '1' ), true ) ? 'yes' : '';
				}
				$changes[ '_' . $key ] = $value;
			}
		}
		if ( ! $changes ) {
			return $product;
		}
		if ( $product->is_type( 'variation' ) ) {
			throw new InvalidArgumentException( __( 'Import jewelry details on the parent product, not its variations.', 'autuskey-jewelry-manager' ) );
		}
		$enabled = $changes['_is_jewelry_product'] ?? $product->get_meta( '_is_jewelry_product', true );
		if ( 'yes' !== $enabled ) {
			// A non-jewelry export can contain old details. Disabling preserves them.
			if ( array_key_exists( '_is_jewelry_product', $changes ) ) {
				$product->update_meta_data( '_is_jewelry_product', '' );
				return $product;
			}
			throw new InvalidArgumentException( __( 'Set Jewelry enabled to yes to import jewelry details.', 'autuskey-jewelry-manager' ) );
		}
		foreach ( $this->prepare_details( $product, $changes ) as $key => $value ) {
			$product->update_meta_data( $key, $value );
		}
		return $product;
	}

	/** Render controls inside WooCommerce's native bulk editor. */
	public function bulk_fields() {
		wp_nonce_field( 'autuskey_jlm_bulk_edit', 'autuskey_jlm_bulk_nonce', false );
		echo '<div class="inline-edit-group"><h4>' . esc_html__( 'Jewelry details', 'autuskey-jewelry-manager' ) . '</h4>';
		echo '<p>' . esc_html__( 'Applies to existing jewelry products. Blank values keep existing details. Choose a matching metal and purity.', 'autuskey-jewelry-manager' ) . '</p>';
		$purities = array();
		foreach ( get_option( 'autuskey_jlm_purity_options', array() ) as $values ) {
			foreach ( $values as $value ) {
				$purities[ $value ] = $value;
			}
		}
		$selects = array(
			'jewelry_metal_type'         => get_option( 'autuskey_jlm_metal_types', array() ),
			'jewelry_purity'             => $purities,
			'jewelry_making_charge_type' => array(
				'default'    => __( 'Use store default', 'autuskey-jewelry-manager' ),
				'fixed'      => __( 'Fixed', 'autuskey-jewelry-manager' ),
				'percentage' => __( 'Percentage', 'autuskey-jewelry-manager' ),
			),
		);
		$labels = $this->columns( array() );
		foreach ( $selects as $key => $options ) {
			echo '<label><span class="title">' . esc_html( $labels[ $key ] ) . '</span><select name="autuskey_jlm_bulk[' . esc_attr( $key ) . ']">';
			echo '<option value="">' . esc_html__( 'Keep existing value', 'autuskey-jewelry-manager' ) . '</option>';
			foreach ( $options as $value => $label ) {
				echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
			}
			echo '</select></label>';
		}
		echo '<label><span class="title">' . esc_html( $labels['jewelry_making_charge_value'] ) . '</span><input type="number" min="0" step="any" name="autuskey_jlm_bulk[jewelry_making_charge_value]" placeholder="' . esc_attr__( 'Keep existing value', 'autuskey-jewelry-manager' ) . '" /></label></div>';
	}

	/**
	 * Save validated jewelry details after the native bulk action.
	 *
	 * @param WC_Product $product Product being edited.
	 */
	public function bulk_save( $product ) {
		if ( ! isset( $_REQUEST['autuskey_jlm_bulk_nonce'] ) || ! is_scalar( $_REQUEST['autuskey_jlm_bulk_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['autuskey_jlm_bulk_nonce'] ) ), 'autuskey_jlm_bulk_edit' ) || ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		if ( $product->is_type( 'variation' ) || 'yes' !== $product->get_meta( '_is_jewelry_product', true ) ) {
			return;
		}
		$input = isset( $_REQUEST['autuskey_jlm_bulk'] ) && is_array( $_REQUEST['autuskey_jlm_bulk'] ) ? wp_unslash( $_REQUEST['autuskey_jlm_bulk'] ) : array();
		$changes = array();
		foreach ( array( 'jewelry_metal_type', 'jewelry_purity', 'jewelry_making_charge_type', 'jewelry_making_charge_value' ) as $key ) {
			if ( isset( $input[ $key ] ) && '' !== $input[ $key ] ) {
				$changes[ '_' . $key ] = $input[ $key ];
			}
		}
		if ( ! $changes ) {
			return;
		}
		try {
			$data = $this->prepare_details( $product, $changes );
		} catch ( InvalidArgumentException $exception ) {
			$key = 'autuskey_jlm_bulk_errors_' . get_current_user_id();
			$errors = get_transient( $key );
			$errors = is_array( $errors ) ? $errors : array();
			$errors[ $product->get_id() ] = $exception->getMessage();
			set_transient( $key, $errors, 300 );
			return;
		}
		foreach ( $data as $key => $value ) {
			$product->update_meta_data( $key, $value );
		}
		$product->save_meta_data();
		wc_delete_product_transients( $product->get_id() );
	}

	/** Display failed product IDs after the bulk editor redirects. */
	public function bulk_notices() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-product' !== $screen->id ) {
			return;
		}
		$key = 'autuskey_jlm_bulk_errors_' . get_current_user_id();
		$errors = get_transient( $key );
		if ( ! is_array( $errors ) || ! $errors ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Jewelry details were not updated for these products. Other bulk product changes may still have been saved.', 'autuskey-jewelry-manager' ) . '</p><ul>';
		foreach ( $errors as $id => $message ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $id ) ) . '">#' . esc_html( $id ) . '</a>: ' . esc_html( $message ) . '</li>';
		}
		echo '</ul></div>';
	}
}
