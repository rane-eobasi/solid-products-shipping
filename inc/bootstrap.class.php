<?php
require_once SPSP_DIR . 'inc/util.class.php';

// -----------------------------------------------------------------------------
// Core plugin class
// -----------------------------------------------------------------------------

final class SPSP_Plugin {
    private static $instance = null;

    public static function instance() : self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Initialize shipping method
        add_action( 'woocommerce_shipping_init', function() {
            require_once SPSP_DIR . 'inc/shipping.class.php';
        } );

        // Register shipping method
        add_filter( 'woocommerce_shipping_methods', [ $this, 'register_method' ] );

        // Helpful frontend notices (CO & MO placeholder)
        add_action( 'woocommerce_before_cart', [ $this, 'maybe_add_frontend_notices' ] );

        // Ensure notices only added once
        add_filter( 'woocommerce_add_message', [ $this, 'flag_notice_added' ] );
        add_filter( 'woocommerce_add_notice', [ $this, 'flag_notice_added' ], 10, 2 );
    }

    // ------------------------------------------------------------------
    // Shipping method registration
    // ------------------------------------------------------------------
    public function register_method( array $methods ) : array {
        $methods['spsp_master'] = 'SPSP_Master_Shipping_Method';
        return $methods;
    }

    // ------------------------------------------------------------------
    // Frontend notices for special cases
    // ------------------------------------------------------------------
    private $notice_already_added = false;

    public function flag_notice_added( $message, $type = 'success' ) {
        $this->notice_already_added = true;
        return $message;
    }

    public function maybe_add_frontend_notices() : void {
        if ( is_admin() && ! wp_doing_ajax() ) {
            return;
        }

        $cart = WC()->cart;
        
        if ( ! $cart ) {
            return;
        }

        $has_co = false;
        
        foreach ( $cart->get_cart() as $item ) {
            $carrier = SPSP_Util::get_item_carrier( $item );
            if ( 'CO' === $carrier ) {
                $has_co = true;
                break;
            }
        }

        if ( $has_co ) {
            // Directly output the notice using WooCommerce classes
            echo '<div class="woocommerce-info">';
            echo __( "As your cart contains a 'collection only' item, this entire order is now Click & Collect only. Please arrange collection from our premises at your convenience.", 'spsp' );
            echo '</div>';
        }
    }
}