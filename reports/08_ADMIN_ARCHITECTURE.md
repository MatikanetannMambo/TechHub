# 08 — ADMIN ARCHITECTURE

---

## Overview

The admin section comprises 8 PHP files inside `admin/`. It uses a shared layout system distinct from buyer and seller layouts. All pages follow the same structural pattern.

---

## Access Control

### Authentication — CONFIRMED: None

**Every admin page contains:**
```php
require '../includes/config.php';
$testing = true;
if (!$testing) { header('Location: ' . url('index.php')); exit; }
```

The `$testing = true` flag **completely bypasses the redirect to `index.php`**. As long as `$testing = true`, any user who navigates directly to any `admin/*.php` URL gains full access to the admin interface.

**No login form exists for admin.** No `admin/login.php` file exists. No session check. No role verification. No password check of any kind.

**CONFIRMED: Admin is fully unprotected. Direct URL access grants complete admin panel access.**

---

## Shared Layout System

### `includes/admin-layout.php`
- Defines `$adminPages` array with all 8 nav links
- Outputs the full admin shell: `<div class="admin-shell">`, masthead with logo + "Log out → Home" link, sidebar nav with active state driven by `$activeAdminPage` variable
- Opens `<main class="admin-content">` — left open for content
- Each admin page sets `$activeAdminPage = 'pagename'` before including this file

### `includes/admin-layout-end.php`
- Closes `</main>`, renders admin footer (Privacy, Contact, Reviews, About sections), closes shell divs
- Also includes `includes/social-media-links.php`

### `includes/admin-layout.css`
- Shared stylesheet for all admin pages (11.8 KB)

**"Log out" link** goes to `url('index.php')` — not a session destroyer. No `session_destroy()` anywhere. CONFIRMED.

---

## Admin Pages — Full Inventory

### `admin/dashboard.php`
**Purpose:** Main dashboard with KPI tiles and activity feed.

**Data:**
- Sales: ₱48,320 (+12.4%) — **hardcoded HTML**
- Users: 3,841 (Buyers: 2,514, Sellers: 1,327) — **hardcoded HTML**
- Products: 1,206 Active, 36 Pending, 59 Delisted — **hardcoded HTML**
- Activity feed: 4 hardcoded rows (one product, one order, one bid, one trade)

**Status:** CONFIRMED placeholder. Zero real data.

---

### `admin/users.php`
**Purpose:** Manage buyer and seller accounts.

**Data:**
```php
$users = [
    ['id' => 'juan', 'name' => 'Juan Dela Cruz', 'email' => 'juan@example.com', 'type' => 'Buyer', ...],
    ['id' => 'seller', 'name' => 'TechnoHub Pro', 'email' => 'seller@techhub.com', 'type' => 'Seller', ...],
    ['id' => 'maria', 'name' => 'Maria Santos', 'email' => 'maria@example.com', 'type' => 'Buyer', ...],
];
$activityLogs = [...]; // 3 hardcoded entries
```
**Filtering:** Tabs for Buyers / Sellers / Activity logs filter the same `$users` array by `type` field.

**Actions:** "View account →" links with `?user=juan` etc. When a user is selected, displays: *"Example account information is shown. User management actions are not available yet."*

**Notice shown on page:** *"Account changes are not connected to a backend and are not saved."*

**Status:** CONFIRMED placeholder.

---

### `admin/products.php`
**Purpose:** Approve, reject, and delist product listings.

**Data:** Hardcoded `$productNames` array with 3 products. `$productStatuses` hardcoded per product ('Approved', 'Pending review', 'Approved').

**Views:** All listings / Pending review / Categories (3 tabs via `?view=` GET param)

**Actions:** Status update form selects Approved / Pending review / Rejected. POST handler: *"Product status updates are not available yet."*

**Notice shown:** *"Example listings are shown. Product moderation actions are not available yet."*

**Status:** CONFIRMED placeholder.

---

### `admin/orders.php`
**Purpose:** Review and update order status.

**Data:**
```php
$orders = [
    'ORD-1001' => ['buyer' => 'Juan Dela Cruz', 'seller' => 'TechnoHub Pro', 'product' => 'Nova X12', 'date' => 'Apr 12, 2025', 'total' => '₱18,500', 'status' => 'Pending'],
    'ORD-1002' => ['buyer' => 'Maria Santos', 'seller' => 'TechnoHub Pro', 'product' => 'Vertex Book 14', 'date' => 'Apr 10, 2025', 'total' => '₱28,500', 'status' => 'Shipped'],
];
```

**Actions:** Status select (Pending / Processing / Shipped / Delivered). POST: *"Order status updates are not available yet."*

**Notice shown:** *"Example order records are shown. Payment and fulfillment updates are not available yet."*

**Status:** CONFIRMED placeholder.

---

### `admin/bidding.php`
**Purpose:** Monitor and manage auction events.

**Data:** Uses `$sellerAuctions` and `$sellerBidHistory` from `includes/marketplace-data.php`.

**Actions:** Auction status select (Active / Paused / Closed / Won). POST: *"Auction status updates are not available yet."*

**Bid history panel:** Shows bidder name and amount per auction from `$sellerBidHistory`.

**Notice shown:** *"Auction management actions are not available yet. Status changes will not be saved."*

**Status:** CONFIRMED placeholder, but loads real marketplace-data.php arrays.

---

### `admin/trading.php`
**Purpose:** Monitor and moderate trade offers.

**Data:** Uses `$sellerTradeOffers` from `includes/marketplace-data.php`.

**Actions:** Accept/Reject trade offer. POST: *"Trade management actions are not available yet."*

**Notice shown:** *"Trade management actions are not available yet."*

**Status:** CONFIRMED placeholder.

---

### `admin/reviews.php`
**Purpose:** Moderate buyer reviews.

**Data:**
```php
$reviews = [
    'review-001' => ['reviewer' => 'Juan Dela Cruz', 'product' => 'Nova X12', 'rating' => '★★★★★', 'body' => '...', 'status' => 'Published'],
    'review-002' => ['reviewer' => 'Maria Santos', 'product' => 'Vertex Book 14', 'rating' => '★★★★☆', 'body' => '...', 'status' => 'Pending review'],
];
```

**Actions:** Status select (Published / Pending review / Removed). POST: *"Review moderation is not available yet."*

**Reports section:** 2 hardcoded report rows in a table.

**Status:** CONFIRMED placeholder.

---

### `admin/reports.php`
**Purpose:** Sales and marketplace activity overview.

**Data:**
- Example sales: ₱128,500 (hardcoded)
- Example orders: 24 (hardcoded)
- Sales table: 2 hardcoded rows (April 2025: 5 orders ₱75,000; March 2025: 4 orders ₱53,500)
- Marketplace table: 2 hardcoded rows

**Notice shown:** *"Example totals are shown and do not represent live transactions."*

**Status:** CONFIRMED completely static. No calculation from any data source.

---

## Admin Summary

| Aspect | Finding | Classification |
|--------|---------|----------------|
| Login page | Does not exist | CONFIRMED |
| Access control | None — `$testing = true` bypasses all redirects | CONFIRMED |
| Credentials | None hardcoded, none checked | CONFIRMED |
| Session handling | None — no `session_start()` in admin files | CONFIRMED |
| Dashboard values | All hardcoded HTML strings | CONFIRMED |
| User management | Hardcoded 3-user array, no backend | CONFIRMED |
| Product moderation | Hardcoded 3-product array, no backend | CONFIRMED |
| Order management | Hardcoded 2-order array, no backend | CONFIRMED |
| Bidding management | From `marketplace-data.php` arrays, no backend | CONFIRMED |
| Trading management | From `marketplace-data.php` arrays, no backend | CONFIRMED |
| Review moderation | Hardcoded 2-review array, no backend | CONFIRMED |
| Reports | Fully hardcoded, no calculation | CONFIRMED |
| Action logging | Does not exist | CONFIRMED |
| "Log out" | Navigates to `index.php` — no session destruction | CONFIRMED |

**CRITICAL FINDING:** The admin panel has **zero security**. Any person who discovers the URL `techhub/admin/dashboard.php` has full access to every admin page. This must be addressed before any real data is stored.
