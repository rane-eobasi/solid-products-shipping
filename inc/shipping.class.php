<?php

// -----------------------------------------------------------------------------
// Shipping method (master switchboard)
// -----------------------------------------------------------------------------
class SPSP_Master_Shipping_Method extends WC_Shipping_Method {
    public function __construct( $instance_id = 0 ) {
        $this->id                 = 'spsp_master';
        $this->instance_id        = absint( $instance_id );
        $this->method_title       = __( 'Solid Products Shipping', 'spsp' );
        $this->method_description = __( 'Selects carrier based on product data (CO, PO, PF, MO) and applies the appropriate rate for the whole cart.', 'spsp' );
        $this->supports           = [ 'shipping-zones', 'instance-settings' ];
        $this->enabled            = 'yes';
        $this->title              = __('Solid Products Shipping');

        $this->init();
    }

    public function init() : void {
        $this->init_form_fields();
        $this->init_settings();

        add_action( 'woocommerce_update_options_shipping_' . $this->id, [ $this, 'process_admin_options' ] );
    }

    public function init_form_fields() : void {
        $this->form_fields = [
            'title' => [
                'title'       => __( 'Method Title', 'spsp' ),
                'type'        => 'text',
                'description' => __( 'Shown at checkout.', 'spsp' ),
                'default'     => __( 'Shipping', 'spsp' ),
            ],
        ];
    }

    public function is_available( $package ) : bool {
        if ( ! parent::is_available( $package ) ) {
            return false;
        }

        return true;
    }

    public function calculate_shipping( $package = [] ) : void {
        $carrier = SPSP_Util::determine_cart_carrier( $package );

        switch ( $carrier ) {
            case 'CO':
                $this->add_rate([
                    'id'    => $this->id . ':co',
                    'label' => __( 'Click & Collect', 'spsp' ),
                    'cost'  => 0,
                    'meta_data' => [ 'carrier' => 'CO' ],
                ]);
                return;

            case 'PO':
                $this->add_post_office_rates( $package );
                return;

            case 'PF':
                $this->add_parcel_force_rates( $package );
                return;

            case 'MO':
            default:
                $this->add_montgomery_placeholder_rate( $package );
                return;
        }
    }

    // ------------------------------------------------------------------
    // Carrier calculators
    // ------------------------------------------------------------------
    private function add_post_office_rates( array $package ) : void {
        $kg = SPSP_Util::get_cart_weight_kg( $package );

        // PO spec (under 20 kg). If > 20 kg, escalate to PF as a safe fallback.
        if ( $kg <= 1 ) {
            $cost = 9.05;
        } elseif ( $kg <= 5 ) {
            $cost = 15.0;
        } elseif ( $kg <= 10 ) {
            $cost = 20.0;
        } elseif ( $kg <= 20 ) {
            $cost = 24.95;
        } else {
            // Escalate to PF
            $this->add_parcel_force_rates( $package );
            return;
        }

        $this->add_rate([
            'id'    => $this->id . ':po',
            'label' => __( 'Post Office', 'spsp' ),
            'cost'  => $cost,
            'meta_data' => [ 'carrier' => 'PO', 'weight_kg' => $kg ],
        ]);
    }

    private function add_parcel_force_rates( array $package ) : void {
        $base = 19.95;
        $insurance = (float) get_option( 'spsp_pf_insurance_cost', '5' );
        $insurance = (float) apply_filters( 'spsp_pf_insurance_cost', $insurance, $package );

        // Two explicit options keeps UX simple without custom checkout fields
        $this->add_rate([
            'id'    => $this->id . ':pf',
            'label' => __( 'Parcel Force', 'spsp' ),
            'cost'  => $base,
            'meta_data' => [ 'carrier' => 'PF', 'insured' => false ],
        ]);

        $this->add_rate([
            'id'    => $this->id . ':pf_ins',
            'label' => sprintf( /* translators: %s: insurance cost */ __( 'Parcel Force + Insurance (+£%s)', 'spsp' ), wc_format_decimal( $insurance, 2 ) ),
            'cost'  => $base + $insurance,
            'meta_data' => [ 'carrier' => 'PF', 'insured' => true, 'insurance_cost' => $insurance ],
        ]);
    }

    private function add_montgomery_placeholder_rate( array $package ) : void {
        // Placeholder until final tariff/logic is agreed with Montgomery
        $label = __( 'Montgomery Distribution — Rate to be confirmed', 'spsp' );
        $this->add_rate([
            'id'    => $this->id . ':mo_tbc',
            'label' => $label,
            'cost'  => 0,
            'meta_data' => [ 'carrier' => 'MO', 'provisional' => true ],
        ]);

        // Gentle notice to set expectation (one-time per request)
        if ( ! is_admin() && ! wp_doing_ajax() ) {
            wc_add_notice( __( 'Montgomery shipping will be confirmed after checkout. We\'ll contact you if an adjustment is required.', 'spsp' ), 'notice' );
        }
    }
}
