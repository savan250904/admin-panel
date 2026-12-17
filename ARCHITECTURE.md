# RetailNexa – System Architecture & Security Blueprint

**Working Product Name:** RetailNexa – POS, Inventory & Business Management System by WhiteSparkSoft  
**Current Stage:** Option A — Clickable Prototype (Customer Validation Gate Active)  
**Target Stack:** Laravel 13 (`v13.48+`), PHP `8.4` (minimum `8.3+`), MySQL `8.4 LTS`, Livewire `v4.4+`, Tailwind CSS `v4`, Alpine.js (bundled with Livewire v4), Chart.js `v4`, Vite `v8`  

> **Notice on Brand & Licensing:** `RetailNexa` is currently configured as the **working project name** via `config/retailnexa.php` and `.env` (`APP_NAME`). See [docs/BRAND_AND_MARKETPLACE_CHECK.md](docs/BRAND_AND_MARKETPLACE_CHECK.md) for verified domain conflicts (`retailnexa.com`, `retailnexa.in`, `retailnexa.online`) before finalizing branding prior to commercial launch.

---

## 1. Scope Separation: Prototype (Current) vs. Full V1 (Post-Validation)

Per Section A of the Master Plan, full development is gated behind real customer validation (10 retailer interviews, 3 agency interviews, and 2 paid pilot commitments).

| Capability Area | Option A Clickable Prototype (Implemented) | Full Commercial V1 (Gated Behind Validation) |
| :--- | :--- | :--- |
| **Runtime & Isolation** | Laravel 13 + PHP 8.4 + MySQL 8.4 LTS (isolated `bin/` wrappers on port `3307`) | Shared hosting & VPS installer, Apache/Nginx production deployment |
| **Auth & RBAC** | Role-based auth (`owner`, `manager`, `cashier`, `stock_clerk`, `accountant`), deny-by-default permissions, branch scoping middleware, demo role switcher (`APP_DEMO_MODE`) | Password reset emails, optional 2FA/MFA for admins, full staff management CRUD |
| **Multi-Branch Context** | Branch switcher enforced server-side (`EnsureBranchScope`), 2 seeded branches (`Ahmedabad - GJ` & `Mumbai - MH`) | Full branch CRUD, inter-branch stock transfers (`draft -> dispatched -> received` + in-transit) |
| **POS Terminal** | Keyboard-first checkout (`F1–F10`, `Esc`), barcode/SKU search, open/close cash shift, hold/resume carts, Cash/Card/UPI/Split tender recording, 80mm & A4 browser print | Hardware ESC/POS local bridge evaluation, full customer ledger/credit aging, sales returns & credit notes |
| **Inventory & Products** | Product/variant CRUD, SKU/barcode generation, branch stock balances, atomic stock ledger (`stock_movements`), stock adjustment, low-stock alerts | Bulk CSV import preview with row error handling, purchase orders/GRN, supplier aging, physical stock counts |
| **Tax & India GST** | Exclusive/inclusive/exempt modes, CGST+SGST (intra-state) vs IGST (inter-state via Place of Supply), HSN/SAC codes, GSTIN capture, `bcmath` decimal math | CA-reviewed GST summary exports, credit-note tax adjustments (explicitly no automatic e-invoice/GSTR filing in V1) |
| **Reports & Exports** | Real DB KPIs, Chart.js sales trends, Daily/Period Sales, Product/Category summary, Stock Valuation, Shift Reconciliation, formula-safe CSV + PDF receipt | Expenses P&L integration, supplier/customer dues aging, branch comparison matrix, queued large exports |

---

## 2. Directory & Application Structure

```text
app/
├── Actions/                  # Single-purpose discrete actions (if needed alongside Services)
├── Http/
│   ├── Controllers/          # Thin HTTP controllers (Auth, Print/PDF, CSV Exports)
│   ├── Middleware/
│   │   └── EnsureBranchScope.php
│   └── Requests/             # FormRequest validation classes
├── Livewire/
│   ├── Auth/                 # Login component
│   ├── Dashboard/            # Live KPI & Chart.js dashboard
│   ├── Pos/                  # Keyboard-first POS Terminal & Shift modal
│   ├── Products/             # Catalog CRUD & barcode label preview
│   ├── Inventory/            # Branch stock balances, adjustments & ledger
│   ├── Sales/                # Invoice history & detail view
│   └── Reports/              # Operational reports & exports
├── Models/                   # Eloquent models with strict casts & branch scopes
├── Policies/                 # Authorization policies (ProductPolicy, SalePolicy, etc.)
└── Services/
    ├── Inventory/            # StockLedgerService (weighted average cost + atomic movements)
    ├── Payments/             # Shift & recorded payment handling
    ├── Reports/              # OperationalReportService + SafeCsvExporter
    ├── Sales/                # FinalizeSaleService (locks, idempotency, invoice sequence)
    └── Tax/                  # TaxCalculatorService (bcmath, Exclusive/Inclusive, CGST/SGST/IGST)
```

---

## 3. Core Transactional & Domain Guarantees

### 3.1 Decimal Money & Tax Precision (`bcmath`)
All monetary, quantity, and tax calculations use PHP `bcmath` string arithmetic (or scaled integers) — **never IEEE 754 floating-point math**:
- Quantities: `DECIMAL(18,4)` (`scale = 4`)
- Money values: `DECIMAL(18,2)` (`scale = 2`, half-up rounding at final line/invoice level)
- Tax rates: `DECIMAL(9,4)` (`scale = 4`)

**Exclusive Tax Example (Master Plan Section M):**
- `2 × ₹100.00 = ₹200.00` line gross
- Less `₹20.00` discount = `₹180.00` taxable value
- At `18%` GST:
  - **Intra-state (Place of Supply == Branch State):** `CGST 9% = ₹16.20`, `SGST 9% = ₹16.20`, Total Tax = `₹32.40`
  - **Inter-state (Place of Supply != Branch State):** `IGST 18% = ₹32.40`, Total Tax = `₹32.40`
- Grand Total = `₹212.40`

**Inclusive Tax Calculation:**
- For net line amount `₹212.40` at `18%` tax-inclusive:
  - `taxable = round(212.40 / 1.18, 2) = ₹180.00`
  - `tax = 212.40 - 180.00 = ₹32.40` (split 50/50 CGST/SGST or 100% IGST, assigning rounding remainder safely so `taxable + tax === line_total`).

### 3.2 Concurrency-Safe Checkout (`FinalizeSaleService`)
Every POS checkout executes inside `DB::transaction(..., attempts: 3)`:
1. **Idempotency Guard:** Client submits a UUID `idempotency_key`. Duplicate submission with an already-posted `idempotency_key` returns the existing `Sale` immediately without re-deducting stock or generating a second invoice.
2. **Shift Requirement:** Verifies an `open` shift exists for the active register/branch.
3. **Server-Side Price & Tax Recalculation:** Client-supplied prices, tax amounts, and totals are **ignored**; the server loads authoritative `ProductVariant` prices, branch stock, and `TaxRate` rules.
4. **Deterministic Row Locking:** Requested `product_variant_id`s are sorted in ascending numeric order before calling `lockForUpdate()` on `stock_balances` to prevent lock-order deadlocks under concurrent cashiers.
5. **Negative Stock Guard:** When `allow_negative_stock` is false (default), insufficient branch stock aborts the transaction cleanly with a user-visible validation error.
6. **Atomic Sequence & Ledger:** Increments `invoice_sequences` (`lockForUpdate()`), creates `sales` + `sale_items` (snapshotting product name, SKU, HSN, unit price, unit cost snapshot, discount, CGST/SGST/IGST), inserts `payments`, inserts `cash_movements` for cash tenders, decrements `stock_balances`, and appends signed `stock_movements`.

### 3.3 Security & Access Control
- **Deny by default:** All operational routes require `auth` + permission checks via Laravel Gates/Policies.
- **Branch Isolation (`EnsureBranchScope`):** Stores active branch ID in session. Non-owner users are constrained to their `branch_user` assignments; passing an unauthorized `branch_id` throws `403 Forbidden`.
- **No Raw Card Storage:** Card and UPI payments are recorded tender confirmations only (`method`, `amount`, `reference_code`). Card PAN/CVV fields are never requested or stored.
- **CSV Formula Injection Protection:** Exported CSV cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r` are prefixed with `'` before serialization.
- **Offline Assets:** Tailwind CSS v4 and Chart.js are bundled via Vite into `public/build/` with zero runtime CDN calls.

---

## 4. Timezone & Localization Strategy
- Database timestamps (`created_at`, `updated_at`, `sold_at`, `opened_at`, `closed_at`) are stored in **UTC** (`config('app.timezone') = 'UTC'`).
- UI formatting renders dates in the business/branch timezone (default `Asia/Kolkata`).
- Currency symbol and code are driven by `businesses` / `settings` (default `₹` / `INR`), never hardcoded in calculations.
