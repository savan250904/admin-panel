# RetailNexa – Implementation Plan

**Working Title:** RetailNexa – POS, Inventory & Business Management System by WhiteSparkSoft  
**Strategy:** Option A — Clickable Prototype First, STOP Gate Before Full Development

---

## Phase 0: Validation & Runtime Readiness (Completed)
- [x] Verify marketplace eligibility & AI-content policies (CodeCanyon excluded due to paused intake + AI download prohibition; Codester + Direct B2B India prioritized).
- [x] Check domain & trademark conflicts for `RetailNexa` (conflict detected — documented in [docs/BRAND_AND_MARKETPLACE_CHECK.md](docs/BRAND_AND_MARKETPLACE_CHECK.md); `RetailNexa` kept strictly as working name via config).
- [x] Upgrade isolated local development runtime to **PHP 8.4.28** and **MySQL 8.4.9 LTS** (port `3307`) without altering global PHP `8.2.12` or XAMPP projects.
- [x] Scaffold **Laravel 13**, **Livewire v4**, **Tailwind CSS v4**, **Chart.js**, **DomPDF** (LGPL v2.1), **Picqer Barcode** (LGPL v3), and **Laravel Boost**.

## Phase 1: Option A Clickable POS Prototype (Current Deliverable)
1. **Documentation & Customer Validation Kit:**
   - `ARCHITECTURE.md`, `DATABASE_SCHEMA.md`, `IMPLEMENTATION_PLAN.md`
   - `docs/BRAND_AND_MARKETPLACE_CHECK.md`
   - `docs/CUSTOMER_VALIDATION.md` (10 retailer + 3 agency interview guide, demo script, pilot tracker)
2. **Core Database & Seeders (MySQL 8.4 LTS):**
   - Migrations & models for businesses, 2 Indian branches (Ahmedabad GJ & Mumbai MH), RBAC roles/permissions, units (GST UQCs), tax rates (GST 0/5/12/18/28%), categories, brands, products, variants, barcodes, stock balances, stock ledger, customers, registers, shifts, cash movements, invoice sequences, sales, sale items, payments, settings, audit logs.
   - Deterministic demo seeder with realistic Indian retail/wholesale SKU catalog, multi-branch stock, open/closed shift history, and past 14 days of invoices so dashboards & reports display genuine database totals.
3. **Domain Services & Security:**
   - `TaxCalculatorService` (`bcmath` precision, exclusive/inclusive/exempt, CGST+SGST vs IGST Place of Supply).
   - `StockLedgerService` (atomic stock balance + append-only signed ledger + weighted-average cost).
   - `FinalizeSaleService` (DB transaction, idempotency key, deterministic `lockForUpdate()`, shift check, atomic invoice sequence).
   - `EnsureBranchScope` middleware & Policies preventing cross-branch IDOR and unauthorized actions.
   - `SafeCsvExporter` neutralizing spreadsheet formula injection.
4. **Responsive Prototype UI:**
   - Authenticated login with optional prototype role quick-fill (`APP_DEMO_MODE=true`).
   - Live Dashboard (Branch filter, Date range filter, Net Sales, Gross Profit, Low Stock Alerts, Shift Status, Chart.js trend, Top Products, Recent Invoices).
   - Keyboard-first POS Billing Terminal (`F1–F10`, barcode scanner Enter capture, hold/resume carts, Cash/Card/UPI/Split tender, 80mm thermal & A4 GST print previews).
   - Products & Inventory (Product CRUD, Barcode SVG preview, Stock Ledger, Manual Stock Adjustment, Low Stock view, CSV export).
   - Sales History & Reports Hub (Daily sales, Product summary, Stock Valuation, Cash Shift reconciliation, CSV exports).
5. **Automated Test Suite:**
   - Unit & Feature tests executed against MySQL 8.4 (`retailnexa_test`): tax math, weighted-average cost, checkout transaction & idempotency, negative stock blocking, branch isolation, RBAC enforcement, CSV formula escaping, Livewire POS/Product/Report flows.

---

## HARD STOP GATE (Required Before Phase 2)
Full V1 development **MUST NOT** begin until the owner completes:
1. **10 Retailer Interviews + 3 Agency Interviews** using [docs/CUSTOMER_VALIDATION.md](docs/CUSTOMER_VALIDATION.md).
2. **2 Paid Pilot Commitments** (or explicit owner sign-off revising scope/pricing).
3. **Final Brand Decision & Domain/Trademark Registration** replacing working name `RetailNexa`.

---

## Phase 2: Full Commercial V1 (Unlocked Only After Validation Gate)
- Browser-based Shared-Hosting & VPS Installer with permanent lock (`storage/app/installed.lock`).
- Full Purchases, GRN, Supplier Invoices, Purchase Returns & Aging.
- Full Sales Returns & GST Credit Notes (`sale_returns`).
- Inter-Branch Stock Transfers (`draft -> dispatched -> received`) & Physical Stock Counts.
- Expenses Module & P&L reconciliation.
- Staff/Role Management UI, Password Reset, Admin 2FA, Settings & Backup/Restore CLI/UI.
- Load benchmark (10k products, 100k sales, 5 branches, 10 concurrent cashiers), security audit report, production ZIP packaging, Codester metadata, and isolated live demo deployment.
