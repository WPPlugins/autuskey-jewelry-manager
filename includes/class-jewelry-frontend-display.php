<?php
/**
 * Class for handling jewelry frontend display
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Autuskey_JLM_Frontend_Display {

    public function __construct() {
        add_action( 'woocommerce_single_product_summary', array( $this, 'autuskey_jlm_display_jewelry_details' ), 25 );
        add_action( 'wp_enqueue_scripts', array( $this, 'autuskey_jlm_enqueue_frontend_scripts' ) );
        add_filter( 'woocommerce_get_price_html', array( $this, 'autuskey_jlm_modify_price_display' ), 10, 2 );
    }

    /**
     * Display jewelry details on product page
     */
    public function autuskey_jlm_display_jewelry_details() {
        global $product;

        if ( ! $product ) {
            return;
        }

        $product_id = $product->get_id();
        
        // Check if product is marked as jewelry product
        $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
        
        if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
            return;
        }

        $this->autuskey_jlm_render_jewelry_details_section( $product_id );
    }

    /**
     * Render jewelry details section
     */
    private function autuskey_jlm_render_jewelry_details_section( $product_id ) {
        // Get all jewelry data
        $metal_type = get_post_meta( $product_id, '_jewelry_metal_type', true );
        $purity = get_post_meta( $product_id, '_jewelry_purity', true );
        $gross_weight = get_post_meta( $product_id, '_jewelry_gross_weight', true );
        $stone_weight = get_post_meta( $product_id, '_jewelry_stone_weight', true );
        $net_weight = get_post_meta( $product_id, '_jewelry_net_weight', true );
        $making_charge_type = get_post_meta( $product_id, '_jewelry_making_charge_type', true );
        $making_charge_value = get_post_meta( $product_id, '_jewelry_making_charge_value', true );
        $has_stone = get_post_meta( $product_id, '_jewelry_has_stone', true );
        $stone_type = get_post_meta( $product_id, '_jewelry_stone_type', true );
        $is_certified = get_post_meta( $product_id, '_jewelry_is_certified', true );
        $certificate = get_post_meta( $product_id, '_jewelry_certificate', true );

        // Get metal types for display
        $metal_types = get_option( 'autuskey_jlm_metal_types', array() );
        $metal_display = isset( $metal_types[ $metal_type ] ) ? $metal_types[ $metal_type ] : $metal_type;

        ?>
        <div class="jewelry-details-section">
            <h3><?php esc_html_e( 'Jewelry Specifications', 'autuskey-jewelry-manager' ); ?></h3>
            
            <div class="jewelry-details-grid">
                <?php if ( $metal_type ) : ?>
                <div class="jewelry-detail-item">
                    <span class="jewelry-label"><?php esc_html_e( 'Metal Type:', 'autuskey-jewelry-manager' ); ?></span>
                    <span class="jewelry-value"><?php echo esc_html( $metal_display ); ?></span>
                </div>
                <?php endif; ?>

                <?php if ( $purity ) : ?>
                <div class="jewelry-detail-item">
                    <span class="jewelry-label"><?php esc_html_e( 'Purity:', 'autuskey-jewelry-manager' ); ?></span>
                    <span class="jewelry-value"><?php echo esc_html( $purity ); ?></span>
                </div>
                <?php endif; ?>

                <?php if ( $gross_weight ) : ?>
                <div class="jewelry-detail-item">
                    <span class="jewelry-label"><?php esc_html_e( 'Gross Weight:', 'autuskey-jewelry-manager' ); ?></span>
                    <span class="jewelry-value"><?php echo esc_html( number_format( $gross_weight, 2 ) ); ?> <?php esc_html_e( 'grams', 'autuskey-jewelry-manager' ); ?></span>
                </div>
                <?php endif; ?>

                <?php if ( $stone_weight ) : ?>
                <div class="jewelry-detail-item">
                    <span class="jewelry-label"><?php esc_html_e( 'Stone Weight:', 'autuskey-jewelry-manager' ); ?></span>
                    <span class="jewelry-value"><?php echo esc_html( number_format( $stone_weight, 2 ) ); ?> <?php esc_html_e( 'grams', 'autuskey-jewelry-manager' ); ?></span>
                </div>
                <?php endif; ?>

                <?php if ( $net_weight ) : ?>
                <div class="jewelry-detail-item">
                    <span class="jewelry-label"><?php esc_html_e( 'Net Metal Weight:', 'autuskey-jewelry-manager' ); ?></span>
                    <span class="jewelry-value"><?php echo esc_html( number_format( $net_weight, 2 ) ); ?> <?php esc_html_e( 'grams', 'autuskey-jewelry-manager' ); ?></span>
                </div>
                <?php endif; ?>

                <?php if ( $has_stone && $stone_type ) : ?>
                <div class="jewelry-detail-item">
                    <span class="jewelry-label"><?php esc_html_e( 'Stone Type:', 'autuskey-jewelry-manager' ); ?></span>
                    <span class="jewelry-value"><?php echo esc_html( $stone_type ); ?></span>
                </div>
                <?php endif; ?>
            </div>

            <?php if ( $making_charge_value ) : ?>
            <div class="jewelry-making-charges">
                <h4><?php esc_html_e( 'Price Breakdown', 'autuskey-jewelry-manager' ); ?></h4>
                <?php $this->autuskey_jlm_display_price_breakdown( $product_id ); ?>
            </div>
            <?php endif; ?>

            <?php if ( $is_certified ) : ?>
            <div class="jewelry-certification">
                <div class="certification-badge">
                    <span class="certified-icon">🏅</span>
                    <span class="certified-text"><?php esc_html_e( 'Certified/Hallmarked', 'autuskey-jewelry-manager' ); ?></span>
                </div>
                
                <?php if ( $certificate ) : ?>
                <div class="certificate-download">
                    <a href="<?php echo esc_url( wp_get_attachment_url( $certificate ) ); ?>" target="_blank" class="certificate-link">
                        📄 <?php esc_html_e( 'View Certificate', 'autuskey-jewelry-manager' ); ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Display price breakdown
     */
    private function autuskey_jlm_display_price_breakdown( $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return;
        }

        $base_price = $product->get_regular_price();
        $making_charge_type = get_post_meta( $product_id, '_jewelry_making_charge_type', true );
        $making_charge_value = get_post_meta( $product_id, '_jewelry_making_charge_value', true );

        if ( ! $making_charge_value ) {
            return;
        }

        $making_charge_amount = 0;
        if ( $making_charge_type === 'percentage' ) {
            $making_charge_amount = ( $base_price * $making_charge_value ) / 100;
        } else {
            $making_charge_amount = $making_charge_value;
        }

        $total_price = $base_price + $making_charge_amount;

        ?>
        <div class="price-breakdown">
            <div class="price-item">
                <span class="price-label"><?php esc_html_e( 'Base Price:', 'autuskey-jewelry-manager' ); ?></span>
                <span class="price-value"><?php echo wp_kses_post( wc_price( $base_price ) ); ?></span>
            </div>
            <div class="price-item">
                <span class="price-label">
                    <?php esc_html_e( 'Making Charges:', 'autuskey-jewelry-manager' ); ?>
                    <?php if ( $making_charge_type === 'percentage' ) : ?>
                        (<?php echo esc_html( $making_charge_value ); ?>%)
                    <?php endif; ?>
                </span>
                <span class="price-value"><?php echo wp_kses_post( wc_price( $making_charge_amount ) ); ?></span>
            </div>
            <div class="price-item total-price">
                <span class="price-label"><?php esc_html_e( 'Total Price:', 'autuskey-jewelry-manager' ); ?></span>
                <span class="price-value"><?php echo wp_kses_post( wc_price( $total_price ) ); ?></span>
            </div>
        </div>
        <?php
    }

    /**
     * Modify price display to include making charges
     */
    public function autuskey_jlm_modify_price_display( $price, $product ) {
        if ( ! is_admin() && $product ) {
            $product_id = $product->get_id();
            
            // Check if product is marked as jewelry product
            $is_jewelry_product = get_post_meta( $product_id, '_is_jewelry_product', true );
            
            if ( empty( $is_jewelry_product ) || $is_jewelry_product !== 'yes' ) {
                return $price;
            }
            
            $making_charge_value = get_post_meta( $product_id, '_jewelry_making_charge_value', true );
            
            if ( $making_charge_value ) {
                $making_charge_type = get_post_meta( $product_id, '_jewelry_making_charge_type', true );
                $base_price = $product->get_regular_price();
                
                $making_charge_amount = 0;
                if ( $making_charge_type === 'percentage' ) {
                    $making_charge_amount = ( $base_price * $making_charge_value ) / 100;
                } else {
                    $making_charge_amount = $making_charge_value;
                }
                
                $total_price = $base_price + $making_charge_amount;
                return wp_kses_post( wc_price( $total_price ) );
            }
        }
        
        return $price;
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function autuskey_jlm_enqueue_frontend_scripts() {
        if ( is_product() || is_shop() || is_product_category() || is_product_tag() || is_cart() || is_checkout() || is_account_page() ) {
            // Add timestamp for cache busting during development
            $version = AUTUSKEY_JLM_VERSION . '.' . filemtime( AUTUSKEY_JLM_PLUGIN_DIR . 'public/css/frontend.css' );
            wp_enqueue_style( 'autuskey-wjm-frontend', AUTUSKEY_JLM_PLUGIN_URL . 'public/css/frontend.css', array(), $version );
        }
    }
}
