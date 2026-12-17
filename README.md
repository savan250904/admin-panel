# RetailNexa – POS, Inventory & Business Management System by WhiteSparkSoft

**Stage:** Option A Clickable Prototype (STOP Gate Active Before Full Commercial V1)  
**Stack:** Laravel 13 (`v13.48`), PHP `8.4`, MySQL `8.4 LTS`, Livewire `v4`, Tailwind CSS `v4`, Alpine.js, Chart.js, Vite `v8`, DomPDF (`LGPL v2.1`), Picqer Barcode (`LGPL v3`)

> **Important Brand & Validation Notice:**  
> `RetailNexa` is currently the **working project name** for customer validation interviews. Confirmed domain/trademark collisions (`retailnexa.com`, `retailnexa.in`, `retailnexa.online`) are documented in [docs/BRAND_AND_MARKETPLACE_CHECK.md](docs/BRAND_AND_MARKETPLACE_CHECK.md). Full V1 development is gated behind [docs/CUSTOMER_VALIDATION.md](docs/CUSTOMER_VALIDATION.md).

---

## Prototype Modules Implemented (Real MySQL 8.4 Database)
- **Authentication, RBAC & Branch Scope:** Role-based permissions (`owner`, `manager`, `cashier`, `stock_clerk`, `accountant`), login rate limiting, session regeneration, and server-enforced branch switching (`Ahmedabad Main Store – GJ` & `Mumbai Satellite Store – MH`).
- **Executive Dashboard (`/dashboard`):** Real-time Net Sales (excl. tax), Estimated Gross Profit (historical cost snapshots), Transactions, Low/Out-of-Stock Alerts, Register Shift status, Chart.js revenue/profit trend, Top Products, and Recent Invoices.
- **Keyboard-First POS Terminal (`/pos`):** Barcode/SKU scanner capture (`F1`), category filtering, quantity & item/bill discounts (`F4`), Exclusive/Inclusive/Exempt GST + automatic CGST+SGST vs IGST Place of Supply (`bcmath` arithmetic), Hold/Resume Carts (`F8`), Open/Close Cash Register Shift with drawer variance, Cash/Card/UPI/Split tender recording, transactional checkout with deterministic `lockForUpdate()` row locks & UUID idempotency, and 80mm / A4 / PDF invoices.
- **Products & Barcodes (`/products`):** Catalog CRUD, HSN/SAC & UQC units, GST rate assignment, SVG Code128 barcode label preview, and formula-safe CSV export.
- **Inventory & Ledger (`/inventory`):** Branch stock balances, weighted-average cost updates, manual stock adjustments, and append-only `stock_movements` audit ledger.
- **Sales & Operational Reports (`/sales`, `/reports`):** Invoice detail, 80mm & A4 browser print + DomPDF download, Sales & Tax Summary, Product Performance, Stock Valuation, Cash Shift Reconciliation, and formula-safe CSV exports.

---

## Local Development Setup (Isolated PHP 8.4 & MySQL 8.4)

To preserve existing global PHP `8.2.12` / XAMPP projects on this workstation, RetailNexa uses isolated wrappers in `bin/`:

1. Start isolated MySQL `8.4.9 LTS` (port `3307`):
   ```powershell
   .\bin\mysql84-start.ps1
   ```
2. Run migrations & demo seeders:
   ```powershell
   .\bin\artisan.ps1 migrate:fresh --seed
   ```
3. Build frontend assets (if modifying JS/CSS):
   ```powershell
   npm run build
   ```
4. Start the local Laravel server:
   ```powershell
   .\bin\artisan.ps1 serve --port=8000
   ```
   Open `http://127.0.0.1:8000` in your browser.

5. Run the automated PHPUnit test suite against `retailnexa_test` (MySQL 8.4):
   ```powershell
   .\bin\artisan.ps1 test
   ```

---

## Prototype Demo Credentials (`APP_DEMO_MODE=true` only)

| Role | Email | Branch Access | Password |
| :--- | :--- | :--- | :--- |
| Owner | `owner@retailnexa.demo` | All Branches (`GJ` & `MH`) | `RetailNexa@2026` |
| Branch Manager | `manager@retailnexa.demo` | Ahmedabad Main Store (`GJ`) | `RetailNexa@2026` |
| POS Cashier | `cashier@retailnexa.demo` | Ahmedabad Main Store (`GJ`) | `RetailNexa@2026` |
| Stock Clerk | `clerk@retailnexa.demo` | Ahmedabad Main Store (`GJ`) | `RetailNexa@2026` |
| Accountant | `accountant@retailnexa.demo` | All Branches (Read-Only + Reports) | `RetailNexa@2026` |

---

## Documentation Index
- [ARCHITECTURE.md](ARCHITECTURE.md) — Modular architecture, decimal math, concurrency & security model
- [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) — Complete 35+ table V1 blueprint & active prototype tables
- [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) — Milestones & STOP gate before Phase 2
- [docs/BRAND_AND_MARKETPLACE_CHECK.md](docs/BRAND_AND_MARKETPLACE_CHECK.md) — Brand/domain collision report, marketplace eligibility & third-party licenses
- [docs/CUSTOMER_VALIDATION.md](docs/CUSTOMER_VALIDATION.md) — 10-retailer + 3-agency interview kit, demo script & pilot commitment tracker
