<?php
/**
 * Plugin Name: Yesterdays Once More Volumetric Shipping
 * Description: Custom WooCommerce shipping method using volumetric calculations and a static CSV.
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) exit;

// Initialize the shipping method
add_action('woocommerce_shipping_init', 'yom_init_shipping_class');

function yom_init_shipping_class() {
    class WC_YOM_Volumetric_Shipping extends WC_Shipping_Method {

        public function __construct() {
            $this->id                 = 'yom_volumetric_shipping';
            $this->method_title       = __('YOM Volumetric Shipping');
            $this->method_description = __('Volumetric-based shipping using a fixed CSV rate table.');
            $this->enabled            = 'yes';
            $this->title              = __('Shipping');
            $this->init();
        }

        public function init() {
            $this->init_form_fields();
            $this->init_settings();
            add_action('woocommerce_update_options_shipping_' . $this->id, [$this, 'process_admin_options']);
        }

        public function init_form_fields() {
            $this->form_fields = []; // No admin fields needed
        }

        public function calculate_shipping($package = []) {
            // Load CSV rates
            $csv_path = plugin_dir_path(__FILE__) . 'rates.csv';
            if (!file_exists($csv_path)) return;

            $rows = array_map('str_getcsv', file($csv_path));
            $header = array_map('trim', array_shift($rows));
            $rate_table = [];

            foreach ($rows as $row) {
                $data = array_combine($header, array_map('trim', $row));
                $csv_zone = $data['Zone'];
                $csv_weight = (int) ceil((float) $data['Weight (kg)']);
                $csv_price = (float) $data['Price (£)'];
                $rate_table[$csv_zone][$csv_weight] = $csv_price;
            }

            $country = $package['destination']['country'];
            $zone = $this->get_shipping_zone($country);

            // Calculate total volumetric weight
            $total_weight = 0;
            foreach ($package['contents'] as $item) {
                $product = $item['data'];
                $qty = $item['quantity'];

                $w = (float) $product->get_weight();
                $l = (float) $product->get_length();
                $h = (float) $product->get_height();
                $d = (float) $product->get_width();

                if ($l <= 0 || $h <= 0 || $d <= 0) continue;

                $vol = ($l * $h * $d) / 5000;
                $chargeable = max($w, $vol);
                $total_weight += $chargeable * $qty;
            }

            $total_weight = ceil($total_weight);

            // Determine shipping cost
            $shipping_cost = null;
            $display_label = '';

            if (isset($rate_table[$zone][$total_weight]) && $rate_table[$zone][$total_weight] > 0) {
                // Match found in CSV
                $shipping_cost = $rate_table[$zone][$total_weight];
                $display_zone = str_replace(' +10%', '', $zone);
                $display_label = "Courier Delivery – $display_zone";
            } elseif ($total_weight > 30) {
                // Heavy fallback for items over 30kg
                $shipping_cost = 25.25 + (($total_weight - 30) * 0.97);
                $display_label = "Courier Delivery – Heavy Item (Estimate)";
            } else {
                // No valid shipping found
                $shipping_cost = 0;
                $display_label = "Contact us for shipping quote";
            }

            // Return final rate
            $rate = array(
                'id'        => $this->id,
                'label'     => $display_label,
                'cost'      => $shipping_cost,
                'calc_tax'  => 'per_order',
            );

            $this->add_rate($rate);
        }

        private function get_shipping_zone($country) {
            $zones = [
                'United Kingdom +10%'         => ['GB'],
                'Ireland & CI +10%'           => ['IE'],
                'Benelux +10%'                => ['BE', 'NL', 'LU'],
                'France, Germany, etc. +10%'  => ['FR', 'DE', 'AT', 'CH'],
                'Rest of Europe +10%'         => ['IT', 'ES', 'SE', 'NO', 'FI', 'DK'],
                'USA & Canada +10%'           => ['US', 'CA'],
                'Rest of World +10%'          => [], // fallback for other countries
            ];

            foreach ($zones as $zone => $countries) {
                if (in_array($country, $countries)) return $zone;
            }

            return 'Rest of World +10%';
        }

        private function get_readable_zone_label($zone_slug, $country) {
            $labels = [
                'United Kingdom +10%'        => 'United Kingdom',
                'Ireland & CI +10%'          => 'Ireland',
                'Benelux +10%'               => 'Benelux',
                'France, Germany, etc. +10%' => 'Western Europe',
                'Rest of Europe +10%'        => 'Europe',
                'USA & Canada +10%'          => 'North America',
                'Rest of World +10%'         => 'International',
            ];

            return $labels[$zone_slug] ?? $country;
        }
    }
}

// Register the shipping method
add_filter('woocommerce_shipping_methods', 'yom_add_shipping_method');
function yom_add_shipping_method($methods) {
    $methods['yom_volumetric_shipping'] = 'WC_YOM_Volumetric_Shipping';
    return $methods;
}

/**
 * Disable payment gateways if only "Contact us for shipping quote" is available.
 * Show warning message at checkout.
 */

// Show warning at checkout page
add_action('woocommerce_checkout_before_customer_details', 'yom_show_shipping_quote_notice');
function yom_show_shipping_quote_notice() {
    $packages = WC()->shipping()->get_packages();
    foreach ($packages as $package) {
        foreach ($package['rates'] as $rate) {
            if ($rate->label === 'Contact us for shipping quote') {
                wc_print_notice(__('Please contact us for a shipping quote before completing your purchase.'), 'error');
                return;
            }
        }
    }
}

// Block payment gateways if no valid shipping rate
add_filter('woocommerce_available_payment_gateways', 'yom_disable_payment_gateways_when_no_shipping');
function yom_disable_payment_gateways_when_no_shipping($available_gateways) {
    if (is_admin() && !defined('DOING_AJAX')) {
        return $available_gateways;
    }

    $packages = WC()->shipping()->get_packages();
    foreach ($packages as $package) {
        foreach ($package['rates'] as $rate) {
            if ($rate->label === 'Contact us for shipping quote') {
                return []; // Disable all gateways
            }
        }
    }

    return $available_gateways;
}
?>