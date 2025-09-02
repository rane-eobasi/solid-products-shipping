<?php

// -----------------------------------------------------------------------------
// Utility helpers
// -----------------------------------------------------------------------------
final class SPSP_Util {
    /**
     * Priority map for carriers (higher number = higher precedence for the whole cart).
     * CO overrides all; Montgomery outranks PF & PO; PF outranks PO.
     */
    public static function carrier_priority_map() : array {
        $map = [
            'PO' => 70,
            'PF' => 80,
            'MO' => 90,
            'CO' => 100,
        ];
        /** Allow customization */
        return apply_filters( 'spsp_carrier_priority', $map );
    }

    /** Return the carrier code for a cart line item: PO | PF | MO | CO. */
    public static function get_item_carrier( array $cart_item ) : string {
        $meta_key = SPSP_CARRIER_ACF_KEY;

        $variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;
        $product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;

        $code = '';
        if ( $variation_id ) {
            $code = get_field( $meta_key, $variation_id );
        }

        if ( ! $code && $product_id ) {
            $code = get_field( $meta_key, $product_id );
        }

        $code = strtoupper( trim( (string) $code ) );
        if ( ! in_array( $code, [ 'PO', 'PF', 'MO', 'CO' ], true ) ) {
            /**
             * If no carrier is set, assume PF as a safe default (parcel) rather than PO (weight-tiered) or MO (pallet).
             * This can be filtered if needed.
             */
            $code = apply_filters( 'spsp_default_carrier_for_unset', 'PF', $cart_item );
        }

        return $code;
    }

    /** Determine the single carrier for the entire cart based on precedence. */
    public static function determine_cart_carrier( array $package ) : string {
        $priority_map = self::carrier_priority_map();
        $winner       = 'PF';
        $winner_score = -INF;

        $contents = $package['contents'] ?? [];
        foreach ( $contents as $item ) {
            $carrier = self::get_item_carrier( $item );
            $score   = $priority_map[ $carrier ] ?? 0;
            if ( $score > $winner_score ) {
                $winner       = $carrier;
                $winner_score = $score;
            }
        }
        return $winner;
    }

    /** Get total cart weight (kg), normalized via WooCommerce helper. */
    public static function get_cart_weight_kg( array $package ) : float {
        $weight = 0.0;
        $contents = $package['contents'] ?? [];
        foreach ( $contents as $item ) {
            $prod    = $item['data'] ?? null;
            $qty     = isset( $item['quantity'] ) ? (float) $item['quantity'] : 1.0;
            $item_w  = $prod instanceof WC_Product ? (float) $prod->get_weight() : 0.0;
            $weight += ( $item_w * $qty );
        }
        // Normalize to kg based on store unit setting
        $weight = (float) wc_get_weight( $weight, 'kg' );
        return max( 0.0, round( $weight, 3 ) );
    }
}