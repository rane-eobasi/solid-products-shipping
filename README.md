# Solid Products Shipping

**Version:** 0.1.0
**Author:** Rane Digital
**Requires WooCommerce:** 6.0+
**Tested up to WooCommerce:** 9.1
**Requires PHP:** 7.4+

---

## Description

Solid Products Shipping is a WooCommerce plugin that dynamically selects a single carrier for the entire cart based on product/variation metadata and applies the correct rate. It currently supports Post Office (PO), Parcel Force (PF) and a provisional Montgomery (MO) flow, with Click & Collect (CO) taking absolute precedence.

> **Note:** The settings page has been removed. Most configuration is now controlled by **constants** (see below). Filters remain available for customization.

---

## Plugin Structure

| Path                      | Purpose                                                                                               |
| ------------------------- | ----------------------------------------------------------------------------------------------------- |
| `rane-sp-shipping.php`    | Main plugin bootstrap; defines constants and loads classes.                                           |
| `inc/bootstrap.class.php` | Core plugin class: boot sequence, hook wiring, shipping method registration, frontend notices.        |
| `inc/shipping.class.php`  | Implements the `SPSP_Master_Shipping_Method` with rate calculation for PO/PF and placeholder MO.      |
| `inc/util.class.php`      | Utility helpers (carrier resolution from product/variation, cart weight aggregation, precedence map). |

---

## Requirements

* **WordPress** 6.2+
* **WooCommerce** 6.0+
* **PHP** 7.4+
* **Advanced Custom Fields (ACF)** *(optional but recommended)* for storing the carrier code per product/variation. If ACF is unavailable, the plugin will fall back to `get_post_meta()` using the same meta key.

---

## Configuration (Constants)

Define these in `rane-sp-shipping.php` (or via `wp-config.php`) **before** the plugin boots.

| Constant                 | Type   | Default               | Description                                                                                   |
| ------------------------ | ------ | --------------------- | --------------------------------------------------------------------------------------------- |
| `SPSP_VERSION`           | string | `"0.1.0"`             | Plugin version.                                                                               |
| `SPSP_FILE`              | string | *(auto)*              | Absolute path to main plugin file.                                                            |
| `SPSP_DIR`               | string | *(auto)*              | Absolute path to plugin directory.                                                            |
| `SPSP_DEV_MODE`          | bool   | `true`                | Enables development/test behaviors (e.g., gating).                                            |
| `SPSP_TEST_MODE`         | bool   | `true`                | If true, show shipping rates **only** to allowed roles.                                       |
| `SPSP_ALLOWED_ROLES`     | array  | `[ 'administrator' ]` | Roles allowed to see rates in test mode.                                                      |
| `SPSP_CARRIER_ACF_KEY`   | string | `'carrier'`           | ACF/meta key storing the carrier code on products/variations. Accepts `PO`, `PF`, `MO`, `CO`. |
| `SPSP_PF_INSURANCE_COST` | float  | `5.0`                 | Additional cost for **PF + Insurance** option.                                                |

**Example:**

```php
// rane-sp-shipping.php (top of file)
if ( ! defined( 'SPSP_VERSION' ) ) define( 'SPSP_VERSION', '0.1.0' );
if ( ! defined( 'SPSP_DEV_MODE' ) ) define( 'SPSP_DEV_MODE', true );
if ( ! defined( 'SPSP_TEST_MODE' ) ) define( 'SPSP_TEST_MODE', true );
if ( ! defined( 'SPSP_ALLOWED_ROLES' ) ) define( 'SPSP_ALLOWED_ROLES', [ 'administrator' ] );
if ( ! defined( 'SPSP_CARRIER_ACF_KEY' ) ) define( 'SPSP_CARRIER_ACF_KEY', 'carrier' );
if ( ! defined( 'SPSP_PF_INSURANCE_COST' ) ) define( 'SPSP_PF_INSURANCE_COST', 5.0 );
```

---

## How It Works

### Carrier source

* Each line item’s **variation** (if present) is inspected first for a `SPSP_CARRIER_ACF_KEY` value; if empty, the parent **product** is checked.
* The carrier code must be one of: `PO`, `PF`, `MO`, `CO`.

### Precedence (cart-wide)

`CO` → `MO` → `PF` → `PO`

> If multiple items specify different carriers, the **highest** in precedence dictates the carrier for the entire cart. Any `CO` item forces **Click & Collect only** and displays a clear notice to the customer.

### Rates (current)

* **Post Office (PO)** — by total cart weight (kg):

  * `0–1 kg` → **£9.05**
  * `1–5 kg` → **£15.00**
  * `5–10 kg` → **£20.00**
  * `10–20 kg` → **£24.95**
  * `> 20 kg` → escalates to PF as a safe fallback
* **Parcel Force (PF)** — flat **£19.95**

  * Optional **PF + Insurance** adds `SPSP_PF_INSURANCE_COST` (default **£5.00**)
* **Montgomery (MO)** — **placeholder** rate/notice pending final tariff & rules.

---

## Usage

1. **Assign carrier codes** on products/variations via ACF (field name from `SPSP_CARRIER_ACF_KEY`, default `carrier`) or native meta.
2. **Add the shipping method** to your zones:
   *WooCommerce → Settings → Shipping → Shipping zones → Add method →* **Solid Products Shipping**.
3. **(Optional) Test gate**: Keep `SPSP_TEST_MODE` true during live testing; only `SPSP_ALLOWED_ROLES` will see the rates.
4. **Publish**: Set `SPSP_TEST_MODE` to false to expose rates to all customers.

---

## Filters (still available)

* `spsp_product_carrier_meta_key` — Override the meta key used to read the carrier (if not using the constant).
* `spsp_carrier_priority` — Customize precedence mapping.
* `spsp_default_carrier_for_unset` — Decide default when a product lacks a code *(default: `PF`).*
* `spsp_testing_allowed` — Programmatic control of the test-mode gate.
* `spsp_pf_insurance_cost` — Override PF insurance amount at runtime.

**Examples:**

```php
add_filter( 'spsp_default_carrier_for_unset', fn( $default, $cart_item ) => 'PF', 10, 2 );
add_filter( 'spsp_pf_insurance_cost', fn( $cost, $package ) => 7.50, 10, 2 );
```

---

## Development Notes

* Hooks used early in the lifecycle: `plugins_loaded` (bootstrap), followed by shipping method registration.
* No settings page. Operational behavior should be controlled by constants or filters.
* Consider adding a CLI command or admin report to surface products missing carrier codes.

---

## Roadmap

* Implement Montgomery calculator (pallet/volume, postcode zoning, surcharges).
* Add per-destination logic (NI/ROI/UK/Dublin) if/when confirmed.
* Optional per-product override to force/forbid insurance.
* Reporting tooling for missing/invalid carrier codes.

---

## License

This project is licensed under the **MIT License**. See the `LICENSE` file for details.

---

## Changelog

### 0.1.0

* Core scaffolding with cart-wide carrier resolution and PO/PF rate logic.
* Test-mode gate via constants, frontend CO notice, MO placeholder.
