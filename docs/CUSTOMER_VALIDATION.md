# RetailNexa – Customer Validation & Pilot Kit (Section A Gate)

**Objective:** Validate real market demand, pricing, hardware needs, and GST workflows with **10 Indian Retailers** and **3 Software/IT Agencies**, and secure **2 Paid Pilot Commitments** before investing in full V1 development.

---

## 1. Validation Gate Exit Criteria (Must Pass Before Phase 2)

- [ ] **10 Retailer Interviews Completed** across at least 2 store formats (e.g., Grocery/Kirana, Apparel/Footwear, Electronics/Accessories, Pharmacy/General Retail).
- [ ] **3 Agency / Freelance Implementer Interviews Completed** (agencies serving local Indian SMBs).
- [ ] **2 Paid Pilot Commitments Secured** (written confirmation + advance/pilot fee, e.g., ₹2,999 pilot license or agency white-label setup commitment).
- [ ] **Final Brand Name & Domain Verified** (IP India Class 9/42 check + `.com`/`.in` purchased).
- [ ] **Top Feature & Hardware Assumptions Validated** (e.g., whether offline queue, batch/expiry, or thermal ESC/POS bridge is a must-have vs nice-to-have for V1).

---

## 2. 10-Minute Clickable Prototype Demo Script

Use the seeded prototype running locally (`php84 artisan serve` or isolated staging demo):

1. **Multi-Role & Multi-Branch Entry (1 min):**
   - Show Login screen with role-scoped access (`Owner`, `Branch Manager`, `Cashier`).
   - Switch between **Ahmedabad Store (GJ - 24)** and **Mumbai Store (MH - 27)** as Owner to demonstrate branch-isolated KPIs.
2. **Executive Dashboard (1.5 min):**
   - Show live Net Sales, Gross Profit (from cost snapshots), Low Stock Alerts, Open Shift Drawer Balance, and 7-day Sales Trend chart.
3. **Keyboard-First POS Checkout (3.5 min):**
   - Open register shift (`₹2,000` opening float).
   - Press `F1` to scan/search barcode (`8901001000011`) — watch instant cart add.
   - Apply item or bill discount, pick a registered **Maharashtra B2B Customer** from Ahmedabad branch to show **automatic IGST (18%) vs CGST+SGST (9%+9%)** calculation, and toggle Exclusive vs Inclusive GST mode.
   - Hold a cart (`F8`), start another cart, and resume the held cart.
   - Complete a **Split Payment (Cash + UPI)** and show **80mm Thermal Receipt** + **A4 GST Tax Invoice** print preview.
4. **Inventory & Atomic Stock Ledger (2 min):**
   - Show how the sale immediately deducted branch stock and wrote an immutable entry in **Stock Movements**.
   - Perform an authorized stock adjustment (`+10 units`) and export formula-safe CSV.
5. **Sales & Operational Reports (2 min):**
   - Open Daily Sales Summary, Product Performance, Stock Valuation, and Cash Shift Reconciliation (close shift and verify expected vs counted cash variance).

---

## 3. Retailer Interview Guide (Target: 10 Retailers)

Ask open-ended questions first before pitching features:

1. **Current Setup:** *"What do you use today for billing and stock tracking (paper, Excel, Vyapar, Tally, Marg, custom POS)?"*
2. **Biggest Daily Pain:** *"What takes the most time or causes the most mistakes at the counter or during evening cash tally?"*
3. **Hardware & Counter Flow:** *"Do you use a USB barcode scanner, 80mm thermal printer, or A4 laser printer? Does your counter depend on keyboard shortcuts or mouse/touch?"*
4. **Inventory & Shrinkage:** *"How often does physical stock mismatch what your system shows? Do you need negative stock blocked or allowed?"*
5. **GST & Tax Needs:** *"Do you sell B2B with customer GSTIN, inter-state (IGST), or mostly B2C? Do you have an accountant review your invoices?"*
6. **Multi-Branch / Remote Access:** *"Do you have more than one store/godown, or want to check live branch sales from your phone/home?"*
7. **Deployment & Hosting Preference:** *"Would you run this on your own shared hosting/cloud server, a local shop PC, or pay someone to install and maintain it?"*
8. **Willingness to Pay (Pricing Validation):**
   - *"If this solves your billing speed and stock tracking, would you pay ₹2,999 one-time for the self-hosted license, or ₹4,999 including installation + 3 months support?"*
   - *"If we onboard your store as a paid pilot next month with priority setup, what is the one missing feature that would prevent you from switching?"*

---

## 4. Agency / Freelancer Interview Guide (Target: 3 Agencies)

1. *"When retail/wholesale clients ask for a custom Laravel POS & inventory system, what do you typically deliver or build on?"*
2. *"Which CodeCanyon/open-source PHP scripts fail in production for your clients (bugs, float rounding errors, unreadable code, shared-hosting issues, lack of GST)?"*
3. *"What price point works for a clean, modular Laravel 13 commercial codebase (`$39` single-client vs `$149` multi-client agency license)?"*
4. *"Would having comprehensive PHPUnit tests, clean service classes, and no encrypted/obfuscated files persuade you to standardize on this for client deployments?"*

---

## 5. Validation Tracker Log

| # | Type (Retailer/Agency) | Business / City | Current Software | Key Pain Points | Hardware / GST Needs | Hosting Pref | Willingness to Pay | Pilot Commitment? |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 2 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 3 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 4 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 5 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 6 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 7 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 8 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 9 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 10 | Retailer | | | | | | | [ ] Yes / [ ] No |
| 11 | Agency | | | | | | | [ ] Yes / [ ] No |
| 12 | Agency | | | | | | | [ ] Yes / [ ] No |
| 13 | Agency | | | | | | | [ ] Yes / [ ] No |

### Decision Summary After Interviews
- **Total Paid Pilots Secured:** `___ / 2 required`
- **Top 3 Requested Missing Features:** `1) ___  2) ___  3) ___`
- **Confirmed Pricing Tier:** `___`
- **Approved Final Brand Name:** `___`
- **Owner Sign-Off to Enter Phase 2 (Full V1):** `Date / Signature`
