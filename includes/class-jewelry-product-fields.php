<?php
/**
 * Class for handling jewelry product fields in admin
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
class Autuskey_JLM_Product_Fields {

	/**
	 * Register integration hooks.
	 */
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

		// Master checkbox to enable/disable jewelry features.
		woocommerce_wp_checkbox(
			array(
				'id'          => '_is_jewelry_product',
				'label'       => __( 'This is a jewelry product', 'autuskey-jewelry-manager' ),
				'desc_tip'    => true,
				'description' => __( 'Check this box to enable jewelry-specific fields and features for this product.', 'autuskey-jewelry-manager' ),
			)
		);

		echo '</div>';

		// Container for all jewelry fields (will be shown/hidden based on checkbox).
		echo '<div id="jewelry-fields-container" style="display: none;">';

		// Add tabbed interface.
		echo '<div class="jewelry-tabs-wrapper">';

		// Tab navigation.
		echo '<ul class="jewelry-tabs-nav">';
		echo '<li><a href="#jewelry-tab-metal" class="jewelry-tab-link active" data-tab="metal">' . esc_html__( 'Metal Details', 'autuskey-jewelry-manager' ) . '</a></li>';
		echo '<li><a href="#jewelry-tab-weight" class="jewelry-tab-link" data-tab="weight">' . esc_html__( 'Weight Details', 'autuskey-jewelry-manager' ) . '</a></li>';
		echo '<li><a href="#jewelry-tab-making" class="jewelry-tab-link" data-tab="making">' . esc_html__( 'Making Charges', 'autuskey-jewelry-manager' ) . '</a></li>';
		echo '<li><a href="#jewelry-tab-stone" class="jewelry-tab-link" data-tab="stone">' . esc_html__( 'Stone Details', 'autuskey-jewelry-manager' ) . '</a></li>';
		echo '<li><a href="#jewelry-tab-certification" class="jewelry-tab-link" data-tab="certification">' . esc_html__( 'Certification', 'autuskey-jewelry-manager' ) . '</a></li>';
		echo '</ul>';

		// Tab content containers.
		echo '<div class="jewelry-tabs-content">';

		// Metal Details Tab.
		echo '<div id="jewelry-tab-metal" class="jewelry-tab-panel active" data-tab-title="' . esc_attr__( 'Metal Details', 'autuskey-jewelry-manager' ) . '">';
		echo '<div class="options_group">';

		// Metal Type.
		$metal_types = get_option( 'autuskey_jlm_metal_types', array() );
		woocommerce_wp_select(
			array(
				'id'          => '_jewelry_metal_type',
				'label'       => __( 'Metal Type', 'autuskey-jewelry-manager' ),
				'options'     => array_merge( array( '' => __( 'Select Metal', 'autuskey-jewelry-manager' ) ), $metal_types ),
				'desc_tip'    => true,
				'description' => __( 'Select the metal type for this jewelry item.', 'autuskey-jewelry-manager' ),
			)
		);

		// Purity.
		$saved_purity = get_post_meta( $post->ID, '_jewelry_purity', true );
		woocommerce_wp_select(
			array(
				'id'                => '_jewelry_purity',
				'label'             => __( 'Purity', 'autuskey-jewelry-manager' ),
				'options'           => array( '' => __( 'Select Purity', 'autuskey-jewelry-manager' ) ),
				'desc_tip'          => true,
				'description'       => __( 'Select the purity level for this jewelry item.', 'autuskey-jewelry-manager' ),
				'custom_attributes' => array(
					'data-saved-value' => $saved_purity,
				),
			)
		);

		echo '</div>';
		echo '</div>'; // End metal tab.

		// Weight Details Tab.
		echo '<div id="jewelry-tab-weight" class="jewelry-tab-panel" data-tab-title="' . esc_attr__( 'Weight Details', 'autuskey-jewelry-manager' ) . '">';
		echo '<div class="options_group">';

		// Gross Weight.
		woocommerce_wp_text_input(
			array(
				'id'                => '_jewelry_gross_weight',
				'label'             => __( 'Gross Weight (grams)', 'autuskey-jewelry-manager' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => '0.01',
					'min'  => '0',
				),
				'desc_tip'          => true,
				'description'       => __( 'Enter the gross weight of the jewelry item in grams.', 'autuskey-jewelry-manager' ),
			)
		);

		// Net Metal Weight (calculated).
		woocommerce_wp_text_input(
			array(
				'id'                => '_jewelry_net_weight',
				'label'             => __( 'Net Metal Weight (grams)', 'autuskey-jewelry-manager' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'step'     => '0.01',
					'min'      => '0',
					'readonly' => 'readonly',
				),
				'desc_tip'          => true,
				'description'       => __( 'Net metal weight (Gross Weight - Stone Weight). This is calculated automatically.', 'autuskey-jewelry-manager' ),
			)
		);

		echo '</div>';
		echo '</div>'; // End weight tab.

		// Making Charges Tab.
		echo '<div id="jewelry-tab-making" class="jewelry-tab-panel" data-tab-title="' . esc_attr__( 'Making Charges', 'autuskey-jewelry-manager' ) . '">';
		echo '<div class="options_group">';

		// Making Charge Type.
		$charge_type = get_post_meta( $post->ID, '_jewelry_making_charge_type', true );
		woocommerce_wp_select(
			array(
				'id'          => '_jewelry_making_charge_type',
				'value'       => '' !== $charge_type ? $charge_type : 'fixed',
				'label'       => __( 'Making Charge Type', 'autuskey-jewelry-manager' ),
				'options'     => array(
					'default'    => __( 'Use store default', 'autuskey-jewelry-manager' ),
					'fixed'      => __( 'Fixed Amount', 'autuskey-jewelry-manager' ),
					'percentage' => __( 'Percentage', 'autuskey-jewelry-manager' ),
				),
				'desc_tip'    => true,
				'description' => __( 'Use store defaults or set a custom charge. A custom value of zero means no charge.', 'autuskey-jewelry-manager' ),
			)
		);

		// Making Charge Value.
		woocommerce_wp_text_input(
			array(
				'id'                => '_jewelry_making_charge_value',
				'label'             => __( 'Making Charge Value', 'autuskey-jewelry-manager' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => '0.01',
					'min'  => '0',
				),
				'desc_tip'          => true,
				'description'       => __( 'Enter the making charge value (amount or percentage).', 'autuskey-jewelry-manager' ),
			)
		);

		echo '<p class="form-field"><span id="jewelry-charge-preview" aria-live="polite"></span></p>';

		echo '</div>';
		echo '</div>'; // End making charges tab.

		// Stone Details Tab.
		echo '<div id="jewelry-tab-stone" class="jewelry-tab-panel" data-tab-title="' . esc_attr__( 'Stone Details', 'autuskey-jewelry-manager' ) . '">';
		echo '<div class="options_group">';

		// Has Stone.
		woocommerce_wp_checkbox(
			array(
				'id'          => '_jewelry_has_stone',
				'label'       => __( 'Has Stone?', 'autuskey-jewelry-manager' ),
				'desc_tip'    => true,
				'description' => __( 'Check if this jewelry item contains stones.', 'autuskey-jewelry-manager' ),
			)
		);

		// Stone Type.
		woocommerce_wp_text_input(
			array(
				'id'          => '_jewelry_stone_type',
				'label'       => __( 'Stone Type', 'autuskey-jewelry-manager' ),
				'desc_tip'    => true,
				'description' => __( 'Enter the type of stone (e.g., Diamond, Ruby, Emerald).', 'autuskey-jewelry-manager' ),
			)
		);

		// Stone Weight.
		woocommerce_wp_text_input(
			array(
				'id'                => '_jewelry_stone_weight',
				'label'             => __( 'Stone Weight (grams)', 'autuskey-jewelry-manager' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => '0.01',
					'min'  => '0',
				),
				'desc_tip'          => true,
				'description'       => __( 'Enter the weight of stones in grams. Net metal weight will be calculated automatically.', 'autuskey-jewelry-manager' ),
			)
		);

		echo '</div>';
		echo '</div>'; // End stone tab.

		// Certification Tab.
		echo '<div id="jewelry-tab-certification" class="jewelry-tab-panel" data-tab-title="' . esc_attr__( 'Certification', 'autuskey-jewelry-manager' ) . '">';
		echo '<div class="options_group">';

		// Is Certified.
		woocommerce_wp_checkbox(
			array(
				'id'          => '_jewelry_is_certified',
				'label'       => __( 'Certified/Hallmarked', 'autuskey-jewelry-manager' ),
				'desc_tip'    => true,
				'description' => __( 'Check if this jewelry item is certified or hallmarked.', 'autuskey-jewelry-manager' ),
			)
		);

		// Certificate Upload.
		echo '<p class="form-field _jewelry_certificate_field">';
		echo '<label for="_jewelry_certificate">' . esc_html__( 'Certificate', 'autuskey-jewelry-manager' ) . '</label>';
		echo '<input type="button" class="button" id="upload_certificate_button" value="' . esc_attr__( 'Upload Certificate', 'autuskey-jewelry-manager' ) . '" />';
		echo '<input type="hidden" id="_jewelry_certificate" name="_jewelry_certificate" value="' . esc_attr( get_post_meta( $post->ID, '_jewelry_certificate', true ) ) . '" />';
		echo '<span id="certificate_filename"></span>';
		echo '</p>';

		echo '</div>';
		echo '</div>'; // End certification tab.

		echo '</div>'; // End tabs content.
		echo '</div>'; // End tabs wrapper.

		// Close the jewelry fields container.
		echo '</div>'; // End jewelry-fields-container.
	}

	/**
	 * Save jewelry fields
	 *
	 * @param int $post_id Product ID.
	 */
	public function autuskey_jlm_save_jewelry_fields( $post_id ) {
		// Security checks.
		if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST['_is_jewelry_product'] ) ) {
			update_post_meta( $post_id, '_is_jewelry_product', '' );
			return;
		}

		try {
			$data = self::validate_details( wp_unslash( $_POST ) );
		} catch ( InvalidArgumentException $exception ) {
			WC_Admin_Meta_Boxes::add_error( $exception->getMessage() );
			WC_Admin_Meta_Boxes::add_error( __( 'Jewelry details were not saved. Correct the fields and update the product again.', 'autuskey-jewelry-manager' ) );
			return;
		}
		foreach ( $data as $field => $value ) {
			update_post_meta( $post_id, $field, $value );
		}
		wc_delete_product_transients( $post_id );
	}

	/**
	 * Validate complete jewelry details before any metadata is written.
	 *
	 * @param array $input Unslashed field values.
	 * @return array Normalized metadata, including calculated net weight.
	 * @throws InvalidArgumentException When jewelry details are invalid.
	 */
	public static function validate_details( $input ) {
		$fields = array( '_jewelry_metal_type', '_jewelry_purity', '_jewelry_gross_weight', '_jewelry_stone_weight', '_jewelry_making_charge_type', '_jewelry_making_charge_value', '_jewelry_has_stone', '_jewelry_stone_type', '_jewelry_is_certified', '_jewelry_certificate' );
		$data   = array();
		$errors = array();
		foreach ( $fields as $field ) {
			if ( isset( $input[ $field ] ) && ! is_scalar( $input[ $field ] ) ) {
				$errors[] = __( 'Jewelry fields must contain single values.', 'autuskey-jewelry-manager' );
			}
			$data[ $field ] = isset( $input[ $field ] ) && is_scalar( $input[ $field ] ) ? sanitize_text_field( $input[ $field ] ) : '';
		}
		foreach ( array( '_jewelry_gross_weight', '_jewelry_stone_weight', '_jewelry_making_charge_value' ) as $field ) {
			$value = $data[ $field ];
			if ( '' !== $value && ( ! is_numeric( $value ) || ! is_finite( (float) $value ) || (float) $value < 0 ) ) {
				$errors[] = __( 'Weights and making charges must be non-negative numbers.', 'autuskey-jewelry-manager' );
			}
			$data[ $field ] = '' === $value ? 0 : (float) $value;
		}
		if ( $data['_jewelry_stone_weight'] > $data['_jewelry_gross_weight'] ) {
			$errors[] = __( 'Stone weight cannot exceed gross weight.', 'autuskey-jewelry-manager' );
		}
		$metals   = get_option( 'autuskey_jlm_metal_types', array() );
		$purities = get_option( 'autuskey_jlm_purity_options', array() );
		$metal    = $data['_jewelry_metal_type'];
		if ( ! isset( $metals[ $metal ] ) || ! in_array( $data['_jewelry_purity'], isset( $purities[ $metal ] ) ? $purities[ $metal ] : array(), true ) ) {
			$errors[] = __( 'Select a valid metal and matching purity.', 'autuskey-jewelry-manager' );
		}
		if ( ! in_array( $data['_jewelry_making_charge_type'], array( 'default', 'fixed', 'percentage' ), true ) ) {
			$errors[] = __( 'Select a valid making charge type.', 'autuskey-jewelry-manager' );
		}
		foreach ( array( '_jewelry_has_stone', '_jewelry_is_certified' ) as $field ) {
			$data[ $field ] = 'yes' === $data[ $field ] ? 'yes' : '';
		}
		if ( 'yes' === $data['_jewelry_has_stone'] && '' === $data['_jewelry_stone_type'] ) {
			$errors[] = __( 'Enter a stone type for jewelry containing stones.', 'autuskey-jewelry-manager' );
		}
		$certificate = $data['_jewelry_certificate'];
		if ( '' !== $certificate && '0' !== $certificate && ( ! ctype_digit( $certificate ) || ! self::is_valid_certificate( (int) $certificate ) ) ) {
			$errors[] = __( 'Select an accessible image or PDF attachment for the certificate.', 'autuskey-jewelry-manager' );
		}
		if ( $errors ) {
			throw new InvalidArgumentException( implode( ' ', array_unique( $errors ) ) );
		}
		$data['_jewelry_certificate'] = $certificate ? absint( $certificate ) : '';
		$data['_jewelry_net_weight']  = $data['_jewelry_gross_weight'] - $data['_jewelry_stone_weight'];
		$data['_is_jewelry_product']  = 'yes';
		return $data;
	}

	/**
	 * Validate certificate attachments before saving or returning their titles.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	public static function is_valid_certificate( $attachment_id ) {
		$mime = get_post_mime_type( $attachment_id );
		return 'attachment' === get_post_type( $attachment_id )
			&& current_user_can( 'read_post', $attachment_id )
			&& ( 'application/pdf' === $mime || ( is_string( $mime ) && 0 === strpos( $mime, 'image/' ) ) );
	}

	/**
	 * Enqueue admin scripts
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function autuskey_jlm_enqueue_admin_scripts( $hook ) {
		global $post;

		if ( 'post-new.php' === $hook || 'post.php' === $hook ) {
			if ( $post && 'product' === $post->post_type ) {
				wp_enqueue_media();
				wp_enqueue_script( 'autuskey-wjm-admin', AUTUSKEY_JLM_PLUGIN_URL . 'admin/js/admin.js', array( 'jquery' ), AUTUSKEY_JLM_VERSION, true );
				wp_enqueue_style( 'autuskey-wjm-admin', AUTUSKEY_JLM_PLUGIN_URL . 'admin/css/admin.css', array(), AUTUSKEY_JLM_VERSION );
				wp_localize_script(
					'autuskey-wjm-admin',
					'autuskey_jlm_admin',
					array(
						'purity_options'    => get_option( 'autuskey_jlm_purity_options', array() ),
						'upload_title'      => __( 'Select Certificate', 'autuskey-jewelry-manager' ),
						'upload_button'     => __( 'Use this file', 'autuskey-jewelry-manager' ),
						'nonce'             => wp_create_nonce( 'autuskey_jlm_nonce' ),
						'default_type'      => get_option( 'autuskey_jlm_making_charge_type', 'fixed' ),
						'default_value'     => get_option( 'autuskey_jlm_making_charge_value', 50 ),
						'preview_label'     => __( 'Estimated unit price before tax display adjustments:', 'autuskey-jewelry-manager' ),
						'variation_preview' => __( 'Making charges apply to each variation price.', 'autuskey-jewelry-manager' ),
						'remove_label'      => __( 'Remove', 'autuskey-jewelry-manager' ),
						'certificate_label' => __( 'Certificate uploaded', 'autuskey-jewelry-manager' ),
					)
				);
			}
		}
	}
}
