# Phase 5 — Database and Data Flow Investigation
**TechHub Forensic Audit**
*Generated: 2026-11-30*

---

## 5.1 Executive Summary

> [!CAUTION]
> TechHub has **zero database infrastructure**. No PDO, no MySQLi, no SQL statements, no `.sql` schema files, no `.env` files, and no database credentials exist anywhere in the project. All application data is sourced from hardcoded PHP arrays. Every data-write path terminates in a stub notice. The application is a **UI prototype only**.

---

## 5.2 Database Infrastructure Search Results

The following patterns were searched across all 54 PHP files in `c:\xampp\htdocs\techhub`:

| Pattern | Occurrences | Files |
|---|---|---|
| `PDO` | **0** | — |
| `new PDO` | **0** | — |
| `mysqli` | **0** | — |
| `mysqli_connect` | **0** | — |
| `mysql_connect` | **0** | — |
| `pg_connect` | **0** | — |
| `sqlite_open` | **0** | — |
| `SELECT` | **0** | — |
| `INSERT` | **0** | — |
| `UPDATE` | **0** | — |
| `DELETE` | **0** | — |
| `CREATE TABLE` | **0** | — |
| `password_hash` | **0** | — |
| `password_verify` | **0** | — |
| `session_start` | **0** | — |
| `$_SESSION` | **0** | — |

**Status: CONFIRMED — No database connection or query exists anywhere in the project.**

---

## 5.3 Configuration File Analysis

### `includes/config.php` (Lines 1–41)

```php
// CONFIRMED: No database credentials present
// File contains only:
define('BASE_URL', 'http://localhost/techhub');   // Line ~5
function url($path, $v = true) { ... }            // Line ~8 — cache-busting URL helper
function buyer_destination($destination, $bid_id = null, $trade_id = null) { ... }  // Line ~20
```

**CONFIRMED:** `includes/config.php` contains **no** `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, or any database constants. Its sole purpose is URL generation and buyer navigation whitelisting.

### File Search for Credential Patterns

| File Pattern | Result |
|---|---|
| `.env` | **Not found** anywhere in project |
| `.env.example` | **Not found** |
| `database.php` | **Not found** |
| `db.php` | **Not found** |
| `connection.php` | **Not found** |
| `*.sql` | **Not found** — no schema dump files |
| `config.ini` | **Not found** |
| `settings.php` | **Not found** |

---

## 5.4 Data Sources Per Module

### 5.4.1 Product Data

| Property | Value |
|---|---|
| **Source file** | `public/products.php` |
| **Type** | PHP array literal |
| **Products** | 15 items (hardcoded) |
| **Categories** | Smartphones (6), Laptops (3), Tablets (3), Cameras (3) |
| **Data fields** | name, category, price, condition, description, icon, images[], specifications[] |
| **Writable?** | No — read-only array |
| **DB-backed?** | No |

```php
// public/products.php — Lines 1–259
$products = [
    'a' => ['name' => 'Nova X12', 'category' => 'smartphones', 'price' => 32990, ...],
    'b' => ['name' => 'Galaxy Pro S', 'category' => 'smartphones', 'price' => 45990, ...],
    // ... 13 more entries
];
```

**Data flow:**
```
UI (shops.php / product-details.php)
  → require_once 'products.php'
  → Filter $products by $_GET['category']
  → Render HTML
  → [NO DB READ]
```

### 5.4.2 Bidding & Trading Data

**Source:** `includes/marketplace-data.php` (Lines 1–55)
Itself requires `public/products.php` at line 3.

| Variable | Contents |
|---|---|
| `$availableBids` | Array of 5 auction items (hardcoded) |
| `$myBids` | Array of 3 bids buyer has placed (hardcoded) |
| `$availableTrades` | Array of 3 trade listings (hardcoded) |
| `$myTrades` | Array of 3 buyer's trade offers (hardcoded) |
| `$sellerAuctions` | Array of 3 seller's auctions (hardcoded) |
| `$sellerBidHistory` | Associative array keyed by product ID |
| `$sellerTradeOffers` | Array of 3 offers (IDs: trade-001, trade-002, trade-003) |

**Data flow:**
```
UI (buyer/manage-bidding.php, buyer/manage-trading.php, etc.)
  → require_once 'includes/marketplace-data.php'
  → require_once 'public/products.php' (chain)
  → Render from PHP variables
  → [NO DB READ]
```

### 5.4.3 Order Data

**Source:** Inline hardcoded arrays within individual page files.

| File | Variable | Contents |
|---|---|---|
| `buyer/orders.php` | `$orders` | 4 orders: Status = Placed/Processing/Shipped/Delivered |
| `seller/orders.php` | inline | 2 orders: ORD-1001 Pending, ORD-1002 Shipped |
| `admin/orders.php` | inline | 2 orders: ORD-1001, ORD-1002 |

**No shared order data source.** Buyer sees 4 orders; seller and admin see 2 different ones — data is inconsistent by design (all mocked independently).

### 5.4.4 User Data

| File | Variable | Contents |
|---|---|---|
| `buyer/account.php` | `$user` | `['name' => 'Juan Dela Cruz', 'email' => 'juan@example.com', 'phone' => '+63 917...', 'address' => 'Quezon City']` |
| `seller/account.php` | inline | Hardcoded field values in form HTML |
| `admin/users.php` | inline | 3 hardcoded user rows in HTML table |
| `index.php` | local var | `$accounts` array: 3 credentials checked in sequence |

**No shared user data source across roles.** Each zone defines its own mock user independently.

### 5.4.5 Review Data

| File | Contents |
|---|---|
| `public/reviews.php` | 4 hardcoded review cards (Juan D., Maria S., Alex R., Kim P.) |
| `buyer/reviews.php` | Similar hardcoded display |
| `admin/reviews.php` | 2 hardcoded rows |

### 5.4.6 Admin Dashboard Data

**Source:** `admin/dashboard.php` — all inline PHP variables.

```php
$totalSales = 48320;    // Hardcoded
$totalUsers = 3841;     // Hardcoded
$totalBuyers = 2514;    // Hardcoded
$totalSellers = 1327;   // Hardcoded
$totalProducts = 1206;  // Hardcoded
```

---

## 5.5 Data Flow Traces Per Feature

### Authentication

```
UI: index.php login form
  → POST: email, password, next
  → PHP: check against hardcoded $accounts array
  → Match: set $loggedInRole = 'buyer'|'seller'|'admin'
  → header('Location: buyer/home.php') [or seller/dashboard, admin/dashboard]
  → [NO SESSION WRITTEN — session_start() never called]
  → [NO DB LOOKUP]
  → Break: auth state is immediately lost after redirect
```

**Chain status:** ❌ BROKEN — no persistent auth state.

### Registration

```
UI: public/signup.php form
  → POST: name, email, password, password_confirmation, agree, next
  → PHP: validate fields (name ≥ 2 chars, email format, password ≥ 8, match, agree checked)
  → Validation passes: header('Location: buyer/home.php')
  → [NO DB INSERT — user is discarded]
  → [NO SESSION]
```

**Chain status:** ❌ BROKEN — user data is discarded on success.

### Product Listing

```
UI: public/shops.php or buyer/shops.php
  → GET: category (optional)
  → PHP: require products.php → filter $products array
  → Render product cards
  → [NO DB READ]
```

**Chain status:** ✅ FUNCTIONAL (read-only, no backend needed for static display)

### Product Detail

```
UI: public/product-details.php or buyer/product-details.php
  → GET: id (product key)
  → PHP: require products.php → $products[$id]
  → Render detail page
  → [NO DB READ]
```

**Chain status:** ✅ FUNCTIONAL (read-only)

### Add to Cart

```
UI: Product card button (data-cart-add attribute)
  → JS: cart.js event delegation (data-cart-add)
  → JS: readCart() from localStorage key 'techhubBuyerCartV1'
  → JS: add/update item in cart object
  → JS: saveCart() → localStorage.setItem(...)
  → JS: updateCartCount() → update badge in header
  → [NO SERVER CALL — 100% client-side]
```

**Chain status:** ✅ FUNCTIONAL (JS/localStorage only — no server persistence)

### Checkout

```
UI: buyer/cart.php → checkout button (data-checkout)
  → JS: cart.js checks cart not empty
  → JS: show checkoutMessage = "Checkout is not available yet."
  → [CHAIN TERMINATES — no form submission, no server call]
```

**Chain status:** ❌ BROKEN — stub only.

### Place Bid

```
UI: buyer/place-bid.php form
  → POST: id (auction id), amount
  → PHP: validate amount ≥ currentPrice + 100, in ₱100 increments
  → Validation passes: $submitted = true
  → Display: "Bid placed successfully! (Bid updates are currently unavailable.)"
  → [NO DB INSERT]
```

**Chain status:** ❌ BROKEN — validation works, storage does not.

### Manage Bid (Update Bid)

```
UI: buyer/manage-bidding.php form
  → POST: id, amount
  → PHP: validate amount
  → Display: "Bid updates are currently unavailable."
  → [NO DB UPDATE]
```

**Chain status:** ❌ BROKEN — stub.

### Make Trade Offer

```
UI: buyer/make-trade-offer.php form
  → POST: id, offer_product, message
  → PHP: validate fields present
  → Display: "Trade offers are not available yet."
  → [NO DB INSERT]
```

**Chain status:** ❌ BROKEN — stub.

### Seller Accept/Reject Trade

```
UI: seller/trading.php form
  → POST: id, action (accept|reject)
  → PHP: validate id in $sellerTradeOffers array
  → Display: "Trade decisions are not available yet."
  → [NO DB UPDATE]
```

**Chain status:** ❌ BROKEN — stub.

### Submit Review

```
UI: public/submit-review.php or buyer/reviews.php #submit-review section
  → No functional form exists
  → Display: "Review submission is not available yet."
  → [NO FORM ACTION — no POST handler]
```

**Chain status:** ❌ BROKEN — no form at all.

### Seller Product Edit

```
UI: seller/products.php form
  → POST: product_name, category, price, condition, usage_details, description, spec_feature[], specification[]
  → PHP: validate all fields
  → Validation passes: $saveNotice = 'Product changes are not available yet.'
  → [NO DB UPDATE]
```

**Chain status:** ❌ BROKEN — stub.

### Seller Inventory Update

```
UI: seller/inventory.php form
  → POST: product_id, stock (integer ≥ 0)
  → PHP: validate stock is numeric and non-negative
  → Display: "Stock updates are not available yet."
  → [NO DB UPDATE]
```

**Chain status:** ❌ BROKEN — stub.

### Admin Operations (All)

```
UI: admin/*.php forms
  → POST: entity_id + status_field
  → PHP: validate fields present
  → Display: "[Operation] is not available yet. No changes were saved."
  → [NO DB OPERATION — consistent pattern across all 6 admin pages]
```

**Chain status:** ❌ BROKEN — all stub.

---

## 5.6 Data Consistency Analysis

| Data Type | Buyer View | Seller View | Admin View | Consistent? |
|---|---|---|---|---|
| Orders | 4 (A/B/C/D) | 2 (ORD-1001/1002) | 2 (ORD-1001/1002) | ❌ No |
| Products | 15 (all) | 15 (all from products.php) | 3 (hardcoded subset) | ❌ No |
| Users | 1 (Juan) | 1 (seller) | 3 (fake list) | ❌ No |
| Bids | 5 available, 3 mine | 3 auctions | uses marketplace-data | ⚠️ Partial |
| Trades | 3 available, 3 mine | 3 offers | uses marketplace-data | ⚠️ Partial |
| Reviews | 4 cards | (not applicable) | 2 rows | ❌ No |

**CONFIRMED:** No data is consistent across roles — each zone maintains its own independent mock dataset.

---

## 5.7 Proposed Database Architecture (For Reference)

> [!NOTE]
> This is a recommended future schema based on observed UI features. No schema currently exists in the project.

### Minimum Required Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `users` | All registered users | id, name, email, password_hash, role (buyer/seller/admin), status, created_at |
| `seller_profiles` | Extended seller info | user_id, shop_name, description, rating |
| `categories` | Product categories | id, slug, name |
| `products` | Product listings | id, seller_id, category_id, name, price, condition, description, status |
| `product_images` | Product gallery images | id, product_id, image_path, sort_order |
| `product_specs` | Product specifications | id, product_id, label, value |
| `inventory` | Stock levels | product_id, quantity, updated_at |
| `cart_items` | Server-side cart | id, user_id, product_id, quantity |
| `orders` | Customer orders | id, buyer_id, total_amount, status, created_at |
| `order_items` | Line items per order | id, order_id, product_id, quantity, unit_price |
| `auctions` | Bidding listings | id, product_id, seller_id, start_price, current_price, end_at, status |
| `bids` | Individual bids placed | id, auction_id, buyer_id, amount, placed_at |
| `trade_listings` | Items offered for trade | id, product_id, seller_id, description, status |
| `trade_offers` | Buyer trade offers | id, listing_id, buyer_id, offered_product, message, status |
| `reviews` | Product/seller reviews | id, reviewer_id, product_id, seller_id, rating, body, status |
| `sessions` | PHP session storage | id, user_id, token, expires_at |

---

## 5.8 Summary

| Aspect | Status |
|---|---|
| Database engine | ❌ Not configured |
| Database credentials | ❌ None found |
| DB schema / .sql files | ❌ None found |
| ORM or query builder | ❌ None |
| PDO / MySQLi | ❌ Zero occurrences |
| Session infrastructure | ❌ Zero `session_start()` calls |
| Data reads | ⚠️ Static PHP arrays only |
| Data writes | ❌ All stub — data discarded |
| Persistent storage | ⚠️ localStorage (cart only) |
| Cross-role data consistency | ❌ None |

**Conclusion (CONFIRMED):** TechHub is a fully static UI prototype. No data persists beyond a single page load (except cart in browser localStorage). The application requires complete database infrastructure before any feature can be considered functional.
