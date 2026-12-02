# Phase 2 — Application Entry Points and Page Routing

**Audit Date:** 2026-11-30

---

## Actual Application Entry Point

The **single authenticated entry point** is `index.php` at the project root. All buyer/seller/admin interfaces are accessed via redirects from that file. Public pages in `public/` can be accessed directly without authentication (no server-side guard).

---

## Routing Architecture Overview

TechHub has **four distinct interface zones**:

| Zone | Base Path | Access Control | Navigation System |
|---|---|---|---|
| Public | `public/` | None (open access) | Inline per-page nav |
| Buyer | `buyer/` | `$testing = true` bypass | `buyer-header.php` shared nav |
| Seller | `seller/` | `$testing = true` bypass | Sidebar nav (inline per page) |
| Admin | `admin/` | `$testing = true` bypass | `admin-layout.php` sidebar nav |

---

## Page Routing Table

### Authentication / Entry Pages

| File Path | Page Purpose | Entry Point | Dependencies | Forms | GET Params | POST Params | Redirects | Data Source | Status |
|---|---|---|---|---|---|---|---|---|---|
| `index.php` | Sign-in / Login | YES (root) | `includes/config.php`, `includes/social-media-links.php` | Login form | `next` | `email`, `password`, `next` | → `buyer/home.php`, `seller/dashboard.php`, `admin/dashboard.php` | Hardcoded creds | ⚠️ FAKE LOGIN |
| `public/signup.php` | User registration | No | `includes/config.php`, `includes/social-media-links.php` | Registration form | `next` | `name`, `email`, `password`, `password_confirmation`, `agree`, `next` | → `buyer/home.php` | None (not saved) | ⚠️ STUB |
| `public/forgot-password.php` | Password reset | No | `includes/config.php`, `includes/social-media-links.php` | Reset form (no method) | None | None | None | None | ⚠️ STUB |

### Public Pages (`public/`)

| File Path | Page Purpose | Entry Point | Dependencies | Forms | GET Params | POST Params | Redirects | Data Source | Status |
|---|---|---|---|---|---|---|---|---|---|
| `public/home.php` | Public homepage | No | `includes/config.php`, `includes/social-media-links.php` | None | None | None | None | None | ✅ Static |
| `public/shops.php` | Product listing + filter | No | `includes/config.php`, `public/products.php`, `includes/social-media-links.php` | None (search not wired) | `category` | None | None | `$products` array | ✅ Functional (read-only) |
| `public/product-details.php` | Product detail view | No | `includes/config.php`, `public/products.php` | None directly | `id` | None | → `index.php` (Add to Cart requires login) | `$products[$id]` | ✅ Functional (read-only) |
| `public/categories.php` | Category browser | No | `includes/config.php`, `public/products.php` | None | `category` | None | None | `$products` array | ✅ Functional |
| `public/manage-bidding.php` | Public bidding listings | No | `includes/config.php`, `includes/marketplace-data.php` | None | None | None | → `index.php?next=...` (actions) | Hardcoded arrays | ⚠️ Static/simulated |
| `public/manage-trading.php` | Public trading listings | No | `includes/config.php`, `includes/marketplace-data.php` | None | None | None | → `index.php?next=...` (actions) | Hardcoded arrays | ⚠️ Static/simulated |
| `public/reviews.php` | Public reviews list | No | `includes/config.php`, `includes/social-media-links.php` | None | None | None | None | Hardcoded HTML | ⚠️ Static |
| `public/submit-review.php` | Review submission | No | `includes/config.php`, `includes/social-media-links.php` | None (message only) | None | None | None | None | ❌ STUB |
| `public/about.php` | About page | No | `includes/config.php` | None | None | None | None | Static HTML | ✅ Static |
| `public/contact.php` | Contact page | No | `includes/config.php` | None | None | None | None | Static HTML | ✅ Static |
| `public/privacy.php` | Privacy policy | No | `includes/config.php` | None | None | None | None | Static HTML | ✅ Static |
| `public/terms.php` | Terms of service | No | `includes/config.php` | None | None | None | None | Static HTML | ✅ Static |

### Buyer Pages (`buyer/`)

| File Path | Page Purpose | Auth Guard | Dependencies | Forms | GET Params | POST Params | Redirects | Data Source | Status |
|---|---|---|---|---|---|---|---|---|---|
| `buyer/home.php` | Buyer dashboard | `$testing=true` | `includes/config.php`, `buyer-header.php`, `buyer-footer.php` | None | None | None | None | None | ⚠️ BYPASSED |
| `buyer/shops.php` | Product listing | `$testing=true` | config, products.php, buyer-header/footer | Search form (GET) | `q`, `category` | None | None | `$products` array | ⚠️ Partial |
| `buyer/product-details.php` | Product details + Add to Cart | `$testing=true` | config, products.php, buyer-header/footer, cart.js | None (JS triggers) | `id` | None | None | `$products[$id]` | ⚠️ Cart JS only |
| `buyer/cart.php` | Shopping cart | `$testing=true` | config, products.php, buyer-header/footer, cart.js | None (JS controls) | None | None | None | localStorage | ⚠️ JS only |
| `buyer/checkout.php` | Checkout | None | config, buyer-header/footer | None | None | None | None | None | ❌ STUB |
| `buyer/orders.php` | Order list | `$testing=true` | config, buyer-header/footer | None | None | None | None | Hardcoded array | ⚠️ Simulated |
| `buyer/account.php` | Buyer profile | `$testing=true` | config, buyer-header/footer | Profile form (no method) | `view` | None | None | Hardcoded `$user` | ❌ JS stub |
| `buyer/manage-bidding.php` | Bidding management | `$testing=true` | config, marketplace-data.php, buyer-header/footer | Update bid form | `view`, `id` | `id`, `amount` | None | Hardcoded arrays | ⚠️ Simulated |
| `buyer/manage-trading.php` | Trading management | `$testing=true` | config, marketplace-data.php, buyer-header/footer | None | `id` | None | None | Hardcoded arrays | ⚠️ Simulated |
| `buyer/place-bid.php` | Place bid form | `$testing=true` | config, marketplace-data.php, buyer-header/footer | Bid form | `id` | `id`, `amount` | None | Hardcoded `$availableBids` | ⚠️ Simulated |
| `buyer/make-trade-offer.php` | Make trade offer | `$testing=true` | config, marketplace-data.php, buyer-header/footer | Trade offer form | `id` | `id`, `offer_product`, `message` | None | Hardcoded `$availableTrades` | ⚠️ Simulated |
| `buyer/bidding.php` | Bidding overview | `$testing=true` | config, marketplace-data.php, buyer-header/footer | None | None | None | None | Hardcoded arrays | ⚠️ Simulated |
| `buyer/my-bids.php` | My bid history | `$testing=true` | config, marketplace-data.php, buyer-header/footer | None | None | None | None | `$myBids` hardcoded | ⚠️ Simulated |
| `buyer/trading.php` | Trading overview | `$testing=true` | config, marketplace-data.php, buyer-header/footer | None | None | None | None | Hardcoded arrays | ⚠️ Simulated |
| `buyer/my-trades.php` | My trade history | `$testing=true` | config, marketplace-data.php, buyer-header/footer | None | None | None | None | `$myTrades` hardcoded | ⚠️ Simulated |
| `buyer/reviews.php` | Reviews list | None | config, buyer-header/footer | None | None | None | None | Hardcoded HTML | ⚠️ Static |
| `buyer/submit-review.php` | Review submission | None | config, buyer-header/footer | None (notice only) | None | None | None | None | ❌ STUB |
| `buyer/categories.php` | Category browser | `$testing=true` | config, products.php, buyer-header/footer | None | `category` | None | None | `$products` | ⚠️ Partial |
| `buyer/contact.php` | Contact | None | config, buyer-header/footer | None | None | None | None | Static | ✅ Static |
| `buyer/privacy.php` | Privacy policy | None | config, buyer-header/footer | None | None | None | None | Static | ✅ Static |
| `buyer/terms.php` | Terms | None | config, buyer-header/footer | None | None | None | None | Static | ✅ Static |
| `buyer/information.php` | About/information | None | config, buyer-header/footer | None | None | None | None | Static | ✅ Static |

### Seller Pages (`seller/`)

| File Path | Page Purpose | Auth Guard | Key Data | Status |
|---|---|---|---|---|
| `seller/dashboard.php` | Seller home | `$testing=true` | Hardcoded order rows | ⚠️ Simulated |
| `seller/products.php` | Product listing + edit | `$testing=true` | `$products` from products.php | ⚠️ STUB (save disabled) |
| `seller/product-details.php` | Product detail view | `$testing=true` | `$products` array | ⚠️ Simulated |
| `seller/inventory.php` | Stock management | `$testing=true` | `$products` (stock=null) | ⚠️ STUB |
| `seller/orders.php` | Order management | `$testing=true` | Hardcoded orders | ⚠️ STUB |
| `seller/bidding.php` | Bidding overview | `$testing=true` | `$sellerAuctions` hardcoded | ⚠️ Simulated |
| `seller/create-bidding.php` | Create auction | `$testing=true` | None (form only) | ❌ STUB |
| `seller/manage-bids.php` | Bid management | `$testing=true` | `$sellerAuctions` + `$sellerBidHistory` | ⚠️ Simulated |
| `seller/winning-bids.php` | Won auctions | `$testing=true` | Hardcoded | ⚠️ Simulated |
| `seller/trading.php` | Trade management | `$testing=true` | `$sellerTradeOffers` | ⚠️ Simulated (accept/reject POSTs not saved) |
| `seller/account.php` | Seller profile | `$testing=true` | Hardcoded profile values | ⚠️ STUB |

### Admin Pages (`admin/`)

| File Path | Page Purpose | Auth Guard | Key Data | Status |
|---|---|---|---|---|
| `admin/dashboard.php` | Admin home | `$testing=true` | Hardcoded stats (₱48,320, 3,841 users) | ⚠️ All mocked |
| `admin/users.php` | User management | `$testing=true` | Hardcoded 3-user array | ⚠️ Simulated |
| `admin/products.php` | Product moderation | `$testing=true` | Hardcoded 3-product array | ⚠️ STUB |
| `admin/orders.php` | Order tracking | `$testing=true` | Hardcoded 2-order array | ⚠️ STUB |
| `admin/bidding.php` | Auction management | `$testing=true` | `$sellerAuctions` from marketplace-data | ⚠️ Simulated |
| `admin/trading.php` | Trade management | `$testing=true` | `$sellerTradeOffers` from marketplace-data | ⚠️ Simulated |
| `admin/reviews.php` | Review moderation | `$testing=true` | Hardcoded 2-review array | ⚠️ STUB |
| `admin/reports.php` | Reports overview | `$testing=true` | Hardcoded example totals | ⚠️ All mocked |

---

## Navigation Flow Diagrams

### Public → Buyer Transition
```
index.php (login) → email=user123/pass123 → buyer/home.php
                  → email=seller123/pass123 → seller/dashboard.php
                  → email=admin123/pass123 → admin/dashboard.php
```

### Cross-Zone Link Findings
- The login page (`index.php`) links to `buyer/cart.php` without authentication (via nav Cart 🛒 link)
- Public pages link to `public/manage-bidding.php` and `public/manage-trading.php` — these are parallel to buyer equivalents
- Buyer header logout link goes to `index.php` (no session destruction)
- Seller/Admin logout links similarly go to `index.php` (no session)

---

## Status Legend
- ✅ Fully functional (static/presentational)
- ⚠️ Simulated / partially functional / bypassed
- ❌ Stub — incomplete, non-functional
