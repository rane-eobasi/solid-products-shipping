<?php
/**
* Plugin Name: Solid Products Shipping
* Description: WooCommerce shipping controller for Solid Products. Selects a single carrier for the entire cart based on product/variation metadata (CO, PO, PF, MO) and applies the correct rates. Includes a test-mode gate (show only to allowed roles) and scaffolding for future Montgomery logic.
* Version: 0.1.0
* Author: Rane Digital
* Author URI: https://makeitrane.com/
* Requires at least: 6.2
* Requires PHP: 7.4
* WC requires at least: 6.0
* WC tested up to: 9.1
* Text Domain: spsp
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------
if ( ! defined( 'SPSP_VERSION' ) ) {
    define( 'SPSP_VERSION', '0.1.0' );
}

if ( ! defined( 'SPSP_FILE' ) ) {
    define( 'SPSP_FILE', __FILE__ );
}

if ( ! defined( 'SPSP_DIR' ) ) {
    define( 'SPSP_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'SPSP_DEV_MODE' ) ) {
    define( 'SPSP_DEV_MODE', true );
}

if ( ! defined( 'SPSP_CARRIER_ACF_KEY' ) ) {
    define( 'SPSP_CARRIER_ACF_KEY', 'carrier' );
}

// -----------------------------------------------------------------------------
// Bootstrap
// -----------------------------------------------------------------------------

add_action( 'plugins_loaded', function () {
    if( SPSP_DEV_MODE ) {
        $user = wp_get_current_user();

        if ( ! in_array( 'administrator', (array) $user->roles, true ) ) {

            if ( ! defined( 'SPSP_SANDBOX_MODE' ) ) {
                define( 'SPSP_SANDBOX_MODE', true );
            }

            return;
        }
    }

    // Include core classes
    require_once SPSP_DIR . 'inc/bootstrap.class.php';
    
    // Basic WooCommerce guard
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'Solid Products Shipping requires WooCommerce to be active.', 'spsp' ) . '</p></div>';
        } );
        return;
    }

    SPSP_Plugin::instance();
} );
