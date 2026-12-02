# Phase 3 — PHP Include and Dependency Analysis

**Audit Date:** 2026-11-30

---

## Include/Require Inventory

All `include`, `include_once`, `require`, and `require_once` calls found in the project:

### `includes/config.php`
- Required by: **every PHP page** in the project
- Contains: `url()` helper function, `buyer_destination()` helper
- Internally requires: `includes/marketplace-data.php` (conditionally, via `buyer_destination()` only when validating bid/trade redirect targets)

### `includes/marketplace-data.php`
- Requires: `../public/products.php` (line 2: `require_once __DIR__ . '/../public/products.php';`)
- Required by: `buyer/manage-bidding.php`, `buyer/manage-trading.php`, `buyer/place-bid.php`, `buyer/make-trade-offer.php`, `buyer/bidding.php`, `buyer/my-bids.php`, `buyer/trading.php`, `buyer/my-trades.php`, `admin/bidding.php`, `admin/trading.php`, `includes/config.php` (conditionally)
- Contains: Hardcoded arrays: `$availableBids`, `$myBids`, `$availableTrades`, `$myTrades`, `$sellerAuctions`, `$sellerBidHistory`, `$sellerTradeOffers`

### `public/products.php`
- Required by: `includes/marketplace-data.php` (via require_once), `public/shops.php`, `public/product-details.php`, `public/categories.php`, `buyer/shops.php`, `buyer/product-details.php`, `buyer/categories.php`, `buyer/cart.php`, `seller/products.php`, `seller/product-details.php`, `seller/inventory.php`, `admin/bidding.php` (transitively through marketplace-data)
- **NOTE:** This file is a pure data file (PHP array `$products`) but lives in `public/` — it is directly web-accessible and would return a blank page if hit directly in a browser.

### `includes/buyer-header.php`
- Included by: all buyer pages
- Internally includes: `includes/social-media-links.php` (via `__DIR__ . '/social-media-links.php'`)
- Outputs: HTML header + nav, loads `cart.js` via `<script>` tag

### `includes/buyer-footer.php`
- Included by: all buyer pages
- Internally includes: `includes/social-media-links.php`
- Outputs: HTML footer

### `includes/admin-layout.php`
- Included by: all admin pages (8 files)
- Requires: `$activeAdminPage` variable to be set by the calling page (implicit contract)
- Outputs: admin sidebar, header, opens `<div class="admin-main">`

### `includes/admin-layout-end.php`
- Included by: all admin pages
- Outputs: closes layout divs, renders admin footer
- Internally includes: `includes/social-media-links.php`

### `includes/seller-footer.php`
- Included by: all seller pages
- Internally includes: `includes/social-media-links.php`

### `includes/social-media-links.php`
- Included by: `buyer-footer.php`, `admin-layout-end.php`, `seller-footer.php`, and all public pages (inline include)
- Pure HTML output: Facebook, Instagram, TikTok links (all `href="#"`)

---

## Complete Include Dependency Map

```
index.php
  └── require includes/config.php
        └── [conditional] require_once includes/marketplace-data.php
              └── require_once public/products.php

public/*.php
  ├── require ../includes/config.php
  └── include __DIR__ . '/../includes/social-media-links.php'

buyer/*.php
  ├── require ../includes/config.php
  ├── [some] require ../includes/marketplace-data.php
  │         └── require_once public/products.php
  ├── [some] require ../public/products.php  (direct, separate from marketplace-data chain)
  ├── include ../includes/buyer-header.php
  │         └── include includes/social-media-links.php
  └── include ../includes/buyer-footer.php
              └── include includes/social-media-links.php

seller/*.php
  ├── require ../includes/config.php
  ├── [some] require ../public/products.php
  ├── [inline sidebar nav HTML — no shared seller header include]
  └── include ../includes/seller-footer.php
              └── include includes/social-media-links.php

admin/*.php
  ├── require ../includes/config.php
  ├── [some] require ../includes/marketplace-data.php
  │         └── require_once public/products.php
  ├── include ../includes/admin-layout.php
  └── include ../includes/admin-layout-end.php
              └── include includes/social-media-links.php
```

---

## Dependency Graph (Mermaid)

```mermaid
graph TD
    A[index.php] --> C[includes/config.php]
    C -->|conditional| M[includes/marketplace-data.php]
    M --> P[public/products.php]

    PUB[public/*.php] --> C
    PUB --> SML[includes/social-media-links.php]

    BUY[buyer/*.php] --> C
    BUY -->|some| M
    BUY -->|some| P
    BUY --> BH[includes/buyer-header.php]
    BUY --> BF[includes/buyer-footer.php]
    BH --> SML
    BF --> SML

    SEL[seller/*.php] --> C
    SEL -->|some| P
    SEL --> SF[includes/seller-footer.php]
    SF --> SML

    ADM[admin/*.php] --> C
    ADM -->|some| M
    ADM --> AL[includes/admin-layout.php]
    ADM --> ALE[includes/admin-layout-end.php]
    ALE --> SML
```

---

## Circular Dependency Analysis

| Finding | Assessment |
|---|---|
| `includes/config.php` → `includes/marketplace-data.php` → `public/products.php` | CONFIRMED — config conditionally loads marketplace-data, which requires products. No true circular loop exists because config uses `require_once` |
| `buyer/cart.php` requires `../public/products.php` DIRECTLY AND also could load it again via marketplace-data (if marketplace-data were included) | Potential double-load — mitigated because `buyer/cart.php` does NOT include `marketplace-data.php` |
| `public/products.php` is used as a data source by `includes/marketplace-data.php` (via `require_once`) but also directly required by many other pages | The `require_once` in marketplace-data.php prevents double execution when other pages also directly require `products.php` before including marketplace-data |

**Conclusion:** No true circular dependencies. The `require_once` protection prevents double execution. However, the architecture is fragile:
- `public/products.php` is a data file masquerading as a web page (accessible via browser).
- Seller pages embed their entire navigation inline — no shared seller header include exists (unlike buyer which uses `buyer-header.php`).

---

## Broken / Missing Path Analysis

| Path | File | Status |
|---|---|---|
| `includes/seller-layout.css` | Loaded by `seller/dashboard.php` etc. | ✅ File exists |
| `includes/buyer-header.css` | Loaded by buyer pages | ✅ File exists |
| `includes/admin-layout.css` | Loaded by admin pages | ✅ File exists |
| `includes/site-typography.css` | Loaded by public pages | ✅ File exists |
| `includes/cart.js` | Loaded by `buyer-header.php` | ✅ File exists |
| `buyer/information.php` | Linked in `buyer-footer.php` | ✅ File exists |
| `public/about.php` | Linked in public footers | ✅ File exists |

**No broken include paths found.** All referenced files exist on disk.

---

## Redundant / Anomalous Includes

| Issue | Location | Detail |
|---|---|---|
| Seller nav duplicated inline | Every `seller/*.php` | No shared seller-header.php; sidebar HTML repeated in each file |
| `social-media-links.php` included 3 ways | Via footer includes + direct inline `include` in public pages | Functionally equivalent but redundant path styles |
| `public/products.php` directly accessible | Browser can hit `public/products.php` | Returns blank page — not dangerous but architecturally impure |
