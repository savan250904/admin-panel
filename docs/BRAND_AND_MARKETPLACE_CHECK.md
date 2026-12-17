# Brand, Domain, Trademark & Marketplace Eligibility Report

**Prepared For:** WhiteSparkSoft  
**Working Project Name:** `RetailNexa`  
**Verification Date:** 17 December 2026  

---

## 1. Domain & Brand Conflict Check for `RetailNexa`

**Finding: HIGH COLLISION RISK — Do NOT launch commercially under `RetailNexa` without legal clearance or renaming.**

Observed checks performed on 17 December 2026:
1. **`retailnexa.com` (ACTIVE CONFLICT):**
   - Verisign RDAP returned `HTTP 200` (domain actively registered).
   - DNS `A` records resolve (`185.158.133.1`, `2.57.91.91`).
   - Hosts **Retail Nexa**, marketing retail intelligence, real-time stock control, demand forecasting, supplier analytics, and shrinkage control in the exact same retail/inventory software category.
2. **`retailnexa.in` (ACTIVE CONFLICT):**
   - DNS `A` record resolves (`2.57.91.91`).
3. **`retailnexa.online` (ACTIVE CONFLICT):**
   - DNS resolves and hosts **RetailNexa POS** (Universal POS Technologies), marketing POS, inventory, credit sales, and retail dashboards.
4. **Corporate Registry Conflict:**
   - UK Companies House lists **Retail Nexa Ltd**.

### Actionable Recommendation
Keep `RetailNexa` strictly as the **internal working project name** during the Option A prototype interviews (centralized in `config/retailnexa.php` and `.env`). Before purchasing domains, registering trademarks, or submitting to Codester, choose a clean name.

**Initial DNS & Verisign `.com` RDAP Checks on Unregistered Candidates (Checked 17 Dec 2026):**
| Candidate Name | `.com` RDAP Status | `.in` DNS Status | Notes / Existing Overlap Check |
| :--- | :--- | :--- | :--- |
| `WhiteSparkPOS` | `HTTP 404` (No `.com` RDAP match found) | No DNS A record | Aligns directly with vendor `WhiteSparkSoft`; verify registrar checkout before buying |
| `KhaataSpark` | `HTTP 404` (No `.com` RDAP match found) | No DNS A record | Strong India SMB recall; avoid confusion with `KhaataPOS` |
| `BillVeda` | `HTTP 404` (No `.com` RDAP match found) | No DNS A record | Clean Indian billing brand; verify registrar & IP India |

### Mandatory Trademark Verification Steps (Before Finalizing Brand)
1. Search [IP India Trademark Public Search](https://ipindiaonline.gov.in/tmrpublicsearch/) under **Class 9** (software), **Class 35** (retail/business management), and **Class 42** (SaaS/software design) using Wordmark + Phonetic matching.
2. Verify exact registrar availability (`.com` and `.in`) at an accredited registrar (`registry.in` / ICANN registrar) before finalizing.

---

## 2. Marketplace Eligibility & AI-Content Policy Verification

| Channel | Current Status | AI-Content & Licensing Policy | Recommended Action |
| :--- | :--- | :--- | :--- |
| **Direct B2B India (Retailers & Agencies)** | **Eligible (Primary Channel)** | Full ownership by WhiteSparkSoft; lawful GST/commercial invoicing & written EULA/pilot terms required | **Prioritize first:** run 10 retailer + 3 agency interviews using the Option A prototype; target ₹2,999+ pilot licenses + paid setup/support |
| **Codester** | **Conditionally Eligible (Secondary)** | Free author signup, non-exclusive, 70% author share (30% fee), manual code/doc review. Requires 100% ownership/redistribution rights, full test coverage, clean folder packaging, and complete documentation. Unedited AI dumps fail review. | Prepare clean, thoroughly tested, human-reviewed Laravel package & docs; verify personal Codester author account & payout setup before submission |
| **Envato / CodeCanyon** | **NOT Viable / Excluded** | New author applications are paused with Theme/Code excluded from reopening. **Prohibits selling AI-generated material as the primary component of final download files.** | **Do not target or depend on CodeCanyon.** |
| **Gumroad (Optional Backup)** | **Conditionally Eligible** | 10% + \$0.50 direct fee (30% Discover). India creators receive INR local bank payouts only (\$100 min, Tuesday payouts, KYC/ID verification). | Only consider if selling global digital licenses alongside direct India sales. |

---

## 3. Third-Party Dependency License Compliance (Verified)

All dependencies installed in `composer.json` and `package.json` were checked for commercial distribution compatibility:
- `laravel/framework` (`v13.48.0`) — **MIT**
- `livewire/livewire` (`v4.4.13`) — **MIT**
- `barryvdh/laravel-dompdf` (`v3.1.2`) — **MIT**
- `dompdf/dompdf` (`v3.1.6`) — **LGPL v2.1** (commercial use permitted as library dependency; include LGPL notice & preserve unmodified library separation; avoids GPL copyleft issues of `mpdf`)
- `picqer/php-barcode-generator` (`v3.4.0`) — **LGPL-3.0-or-later** (zero external deps, commercial usage permitted; include LGPL-3.0 notice)
- `tailwindcss` (`^4.0.0`) & `chart.js` (`^4.6.3`) — **MIT**
- **Assets Policy:** All icons/illustrations/logos in the prototype are custom inline SVGs or MIT-licensed Lucide/Heroicon paths — zero scraped or copyrighted third-party images.
