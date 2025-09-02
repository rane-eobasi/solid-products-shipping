// -----------------------------------------------------------------------------
// Developer notes
// -----------------------------------------------------------------------------
/*
Usage & Notes:

1) Product Data → (custom field) Carrier Code:
   - Meta key defaults to `carrier` and must be one of: PO | PF | MO | CO.
   - You can change the meta key under Settings → Solid Products Shipping.

2) Add the method to zones:
   - WooCommerce → Settings → Shipping → Shipping zones → Add method → "Solid Products Shipping".
   - Remove/disable legacy Weight Based / Pallet methods for testing.

3) Live testing gate:
   - Settings → Solid Products Shipping: leave Test Mode enabled to restrict visibility to selected roles (default: Administrator).
   - Filter hook `spsp_testing_allowed` lets you grant access by custom logic (email/user ID/etc.).

4) Carrier precedence (cart-wide): CO > MO > PF > PO.
   - Matches example where PF outranks PO. Any CO item forces Click & Collect only and shows a clear notice.

5) Rates implemented now:
   - PO (Post Office): by cart weight (kg) — 0–1 £9.05; 1–5 £15; 5–10 £20; 10–20 £24.95. If >20 kg, we fall back to PF.
   - PF (Parcel Force): £19.95 plus an explicit "+ Insurance" option adding the configurable insurance fee (default £5).
   - MO (Montgomery): placeholder rate (0.00) with a notice; replace when final tariff is known.

6) Filters for customization:
   - `spsp_product_carrier_meta_key` (string): override meta key name.
   - `spsp_carrier_priority` (array): override precedence map.
   - `spsp_default_carrier_for_unset` (string): decide default when a product lacks a carrier code (default: PF).
   - `spsp_testing_allowed` (bool): gate visibility in Test Mode.
   - `spsp_pf_insurance_cost` (float): override insurance add-on.

7) TODO (next iterations):
   - Build Montgomery calculator (pallet/volume matrix, postcode zones, surcharges).
   - Add per-destination logic (NI/ROI/UK/Dublin) once SP confirms requirements.
   - Optional: expose a per-product override to force insurance or forbid it.
   - Optional: admin report flagging products without carrier codes.
*/