# RetailNexa – Database Schema Blueprint

**Database Engine:** MySQL `8.4 LTS` (`utf8mb4`, `utf8mb4_unicode_ci`, strict SQL mode, UTC timezone)  
**Precision Standard:** Quantities `DECIMAL(18,4)`, Monetary values `DECIMAL(18,2)`, Tax/percentage rates `DECIMAL(9,4)`

---

## 1. Implementation Coverage Map

- **Active in Option A Prototype:** Tables implemented, migrated, seeded, and exercised by live features and automated PHPUnit tests.
- **Reserved for Phase 2 (Full V1):** Tables specified from Master Plan Section G to be implemented after customer validation gate approval.

---

## 2. Core Organization & Access Control (Active in Prototype)

### `businesses`
- `id` (PK), `name`, `legal_name`, `gstin` (nullable, 15 chars), `state_code` (2 chars, e.g. `24`), `state_name`, `currency_code` (`INR`), `currency_symbol` (`₹`), `timezone` (`Asia/Kolkata`), `tax_mode` (`exclusive` | `inclusive` | `exempt`), `allow_negative_stock` (boolean default `false`), `timestamps`.

### `branches`
- `id` (PK), `business_id` (FK -> `businesses`), `code` (unique per business), `name`, `phone`, `email`, `address`, `city`, `state_code`, `state_name`, `gstin` (nullable branch override), `invoice_prefix`, `is_active` (boolean), `timestamps`.
- Index: `(business_id, is_active)`.

### `users`
- `id` (PK), `business_id` (FK -> `businesses`), `name`, `email` (unique), `phone` (nullable), `password`, `is_active` (boolean), `last_login_at`, `remember_token`, `timestamps`.

### `roles`, `permissions`, `role_user`, `permission_role`, `branch_user`
- `roles`: `id`, `slug` (unique: `owner`, `manager`, `cashier`, `stock_clerk`, `accountant`), `name`, `description`.
- `permissions`: `id`, `slug` (unique, e.g. `pos.sell`, `products.manage`, `inventory.adjust`, `reports.view`, `reports.export`, `branches.switch_any`), `name`, `group_name`.
- `role_user`: `(role_id, user_id)` unique pivot.
- `permission_role`: `(permission_id, role_id)` unique pivot.
- `branch_user`: `(branch_id, user_id)` unique pivot + `is_default` boolean.

---

## 3. Catalog & Taxation (Active in Prototype)

### `categories` & `brands` & `units`
- `categories`: `id`, `business_id` (FK), `name`, `slug`, `parent_id` (nullable self-FK), `is_active`, `timestamps`.
- `brands`: `id`, `business_id` (FK), `name`, `is_active`, `timestamps`.
- `units`: `id`, `business_id` (FK), `name` (e.g. `Pieces`), `short_name` (`PCS`), `uqc_code` (India GST UQC: `PCS`, `BOX`, `KGS`, `LTR`, `MTR`, `PAC`), `allow_decimal` (boolean), `timestamps`.

### `tax_rates` & `product_tax_rates`
- `tax_rates`: `id`, `business_id` (FK), `name` (e.g. `GST 18%`, `GST 5%`, `GST 0%`), `rate` (`DECIMAL(9,4)`), `cgst_ratio` (`DECIMAL(9,4)` default `50.0000`), `sgst_ratio` (`DECIMAL(9,4)` default `50.0000`), `igst_ratio` (`DECIMAL(9,4)` default `100.0000`), `is_exempt` (boolean), `is_active` (boolean), `timestamps`.
- `product_tax_rates`: `(product_id, tax_rate_id)` pivot (prototype primarily uses `products.tax_rate_id` FK plus pivot readiness).

### `products` & `product_variants` & `product_barcodes`
- `products`: `id`, `business_id` (FK), `category_id` (FK nullable), `brand_id` (FK nullable), `unit_id` (FK), `tax_rate_id` (FK nullable), `name`, `sku` (unique per business), `hsn_sac_code` (nullable, 4–8 digits), `description` (nullable), `image_path` (nullable), `is_service` (boolean default `false`), `is_active` (boolean default `true`), `timestamps`, `softDeletes`.
- `product_variants`: `id`, `product_id` (FK), `business_id` (FK), `name` (e.g. `Standard`, `500ml`, `Size M`), `sku` (unique per business), `barcode` (unique per business, nullable), `cost_price` (`DECIMAL(18,2)`), `retail_price` (`DECIMAL(18,2)`), `wholesale_price` (`DECIMAL(18,2)` nullable), `reorder_threshold` (`DECIMAL(18,4)` default `5.0000`), `is_active` (boolean), `timestamps`.
- `product_barcodes`: `id`, `business_id` (FK), `product_variant_id` (FK), `barcode` (unique per business), `symbology` (`CODE128` | `EAN13`), `is_primary` (boolean), `timestamps`.

---

## 4. Inventory Ledger (Active in Prototype)

### `stock_balances`
- `id` (PK), `business_id` (FK), `branch_id` (FK), `product_variant_id` (FK), `quantity` (`DECIMAL(18,4)` default `0`), `avg_cost` (`DECIMAL(18,2)` default `0`), `updated_at`.
- Unique: `(branch_id, product_variant_id)`.
- Index: `(branch_id, quantity)`.

### `stock_movements` (Append-Only Ledger)
- `id` (PK), `business_id` (FK), `branch_id` (FK), `product_variant_id` (FK), `user_id` (FK nullable), `movement_type` (`opening`, `sale`, `adjustment_in`, `adjustment_out`, `sale_return`, `purchase_in`, `transfer_out`, `transfer_in`), `quantity_delta` (`DECIMAL(18,4)` signed), `balance_after` (`DECIMAL(18,4)`), `unit_cost` (`DECIMAL(18,2)`), `source_type` (string nullable), `source_id` (unsignedBigInteger nullable), `notes` (nullable), `occurred_at` (timestamp UTC).
- Indexes: `(branch_id, product_variant_id, occurred_at)`, `(source_type, source_id)`.

---

## 5. Customers, Registers, Shifts & Sales (Active in Prototype)

### `customers`
- `id` (PK), `business_id` (FK), `name`, `phone` (indexed), `email` (nullable), `gstin` (nullable), `state_code` (nullable, 2 chars for Place of Supply), `state_name` (nullable), `address` (nullable), `is_walk_in` (boolean default `false`), `is_active` (boolean default `true`), `timestamps`.

### `registers`, `shifts`, `cash_movements`
- `registers`: `id`, `business_id` (FK), `branch_id` (FK), `name`, `code`, `is_active`, `timestamps`.
- `shifts`: `id`, `business_id` (FK), `branch_id` (FK), `register_id` (FK), `user_id` (FK), `status` (`open` | `closed`), `opening_cash` (`DECIMAL(18,2)`), `expected_cash` (`DECIMAL(18,2)` nullable), `counted_cash` (`DECIMAL(18,2)` nullable), `variance` (`DECIMAL(18,2)` nullable), `opening_notes` (nullable), `closing_notes` (nullable), `opened_at`, `closed_at` (nullable), `timestamps`.
- `cash_movements`: `id`, `shift_id` (FK), `branch_id` (FK), `user_id` (FK), `type` (`opening`, `sale_cash`, `refund_cash`, `cash_in`, `cash_out`), `amount` (`DECIMAL(18,2)` signed), `reference_type`, `reference_id`, `notes`, `occurred_at`.

### `invoice_sequences`
- `id` (PK), `business_id` (FK), `branch_id` (FK), `series_key` (`INV`), `fiscal_year` (`2026-27`), `prefix` (`RNX-AMD-`), `last_number` (unsignedBigInteger), `timestamps`.
- Unique: `(branch_id, series_key, fiscal_year)`.

### `sales`, `sale_items`, `payments`
- `sales`: `id` (PK), `business_id` (FK), `branch_id` (FK), `register_id` (FK nullable), `shift_id` (FK nullable), `customer_id` (FK nullable), `user_id` (FK), `invoice_number` (nullable while `held`, unique per business when posted), `idempotency_key` (unique nullable), `status` (`held` | `completed` | `voided`), `tax_mode` (`exclusive` | `inclusive` | `exempt`), `place_of_supply_state_code` (2 chars), `is_interstate` (boolean), `subtotal` (`DECIMAL(18,2)`), `discount_total` (`DECIMAL(18,2)`), `taxable_total` (`DECIMAL(18,2)`), `cgst_total` (`DECIMAL(18,2)`), `sgst_total` (`DECIMAL(18,2)`), `igst_total` (`DECIMAL(18,2)`), `tax_total` (`DECIMAL(18,2)`), `grand_total` (`DECIMAL(18,2)`), `paid_total` (`DECIMAL(18,2)`), `change_due` (`DECIMAL(18,2)`), `notes` (nullable), `sold_at` (timestamp UTC nullable), `timestamps`.
  - Indexes: `(branch_id, status, sold_at)`, `(business_id, invoice_number)`.
- `sale_items`: `id` (PK), `sale_id` (FK), `product_variant_id` (FK), `product_name_snapshot`, `variant_name_snapshot`, `sku_snapshot`, `hsn_sac_snapshot` (nullable), `unit_short_snapshot`, `quantity` (`DECIMAL(18,4)`), `unit_price` (`DECIMAL(18,2)`), `unit_cost_snapshot` (`DECIMAL(18,2)`), `discount_type` (`fixed` | `percent`), `discount_value` (`DECIMAL(18,2)`), `discount_amount` (`DECIMAL(18,2)`), `tax_rate_snapshot` (`DECIMAL(9,4)`), `taxable_amount` (`DECIMAL(18,2)`), `cgst_amount` (`DECIMAL(18,2)`), `sgst_amount` (`DECIMAL(18,2)`), `igst_amount` (`DECIMAL(18,2)`), `tax_amount` (`DECIMAL(18,2)`), `line_total` (`DECIMAL(18,2)`), `timestamps`.
- `payments`: `id` (PK), `business_id` (FK), `branch_id` (FK), `sale_id` (FK), `user_id` (FK), `method` (`cash` | `card` | `upi` | `bank_transfer`), `amount` (`DECIMAL(18,2)`), `tendered_amount` (`DECIMAL(18,2)`), `reference_code` (nullable), `paid_at` (timestamp UTC), `timestamps`.

### `settings` & `audit_logs`
- `settings`: `id`, `business_id` (FK), `branch_id` (FK nullable), `key`, `value` (json/text), `timestamps`, unique `(business_id, branch_id, key)`.
- `audit_logs`: `id`, `business_id` (FK), `branch_id` (FK nullable), `user_id` (FK nullable), `action`, `auditable_type`, `auditable_id`, `old_values` (json nullable), `new_values` (json nullable), `ip_address`, `user_agent`, `created_at`.

---

## 6. Reserved for Phase 2 (Post-Validation V1 Expansion)

To be implemented only after passing the Section A customer demand & pilot validation gate:
- **Suppliers & Purchasing:** `suppliers`, `purchases`, `purchase_items`, `purchase_returns`, `purchase_return_items`
- **Sales Returns & Credit Notes:** `sale_returns`, `sale_return_items` (referencing `sale_items`, enforcing cumulative return `<= sold`)
- **Multi-Branch Stock Transfers:** `transfers`, `transfer_items` (`draft -> dispatched -> received` with in-transit tracking)
- **Physical Stock Counts:** `stock_counts`, `stock_count_items`
- **Operational Expenses:** `expense_categories`, `expenses`
- **Web Installer State:** File/DB lock flag (`storage/app/installed.lock`) after browser installation wizard
