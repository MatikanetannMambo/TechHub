# 07 — MARKETPLACE MODULE ANALYSIS

---

## A. Product Management

### Source of Truth
Products are defined exclusively in `public/products.php` as a PHP associative array `$products`. No database table exists.

**Product structure (CONFIRMED from `public/products.php`):**
```php
$products = [
  'a' => [
    'name'      => string,
    'category'  => string,
    'condition' => string,  // e.g. "Used – Good"
    'price'     => int,
    'images'    => [string, string, string, string],  // relative asset paths
    'shop'      => string,
    'description' => string,
    'specs'     => array,
    'reviews'   => array of hardcoded review objects,
  ],
  ...
]
```

**Confirmed product slugs:** `a`, `b`, `c`, `d`, `e`, `f`, `laptop-a`, `laptop-b`, `laptop-c`, `camera-a`, `camera-b`, `camera-c`, `tablet-a`, `tablet-b`, `tablet-c`

**Categories represented:** Smartphones, Laptops, Cameras, Tablets (CONFIRMED).

**Shops:** Hardcoded shop names per product (e.g. "TechnoHub Pro"). No `shops` table or separate shop entity exists.

**Images:** Stored in `assets/products/<slug>/1.jpg` through `4.jpg` or `.png`. Real image files confirmed present.

**Inventory:** `seller/inventory.php` loads `$products` from `public/products.php` and iterates them into `$inventoryItems` with `'stock' => null`. Stock is never set, stored, or retrieved. The stock update form validates input but then returns: *"Stock updates are not available yet. No changes were saved."* — **CONFIRMED placeholder.**

---

## B. Shopping Cart

### Storage Mechanism — CONFIRMED: `localStorage` only

**File:** `includes/cart.js` — IIFE pattern, entire cart logic in vanilla JS.

**Storage key:** `techhubBuyerCartV1` in `window.localStorage`

**Cart data format:**
```json
{ "product-id": quantity }
```

**How products are added:**
- `[data-cart-add]` button click intercepted by global click listener
- Reads product id from `data-product-id`, quantity from `data-quantity-selector` node or defaults to 1
- Calls `readCart()` → increments qty → `saveCart()`
- Displays status message — no server contact

**Quantity changes:** `[data-cart-quantity="increase/decrease"]` buttons, re-render via `renderCart()` — localStorage only.

**Cart rendering (`buyer/cart.php`):**
- PHP builds `$cartCatalog` from `$products` array and embeds as JSON in `<script id="cart-product-catalog" type="application/json">`
- `cart.js` reads that JSON as the product catalog
- Cart items are rendered from localStorage against catalog
- **No server-side session, no DB** — CONFIRMED

**Cart persistence:** Survives browser session via localStorage. No server-side cart.

**Checkout (`buyer/checkout.php`):**
- Hardcoded message: *"Checkout is not available yet. Your cart is saved, and you can continue browsing."*
- Also hardcoded in `cart.js` as `checkoutMessage`
- No form, no POST, no payment gateway — **CONFIRMED placeholder**

**Testing bypass:**
```php
// buyer/cart.php line 2
$testing = true;
if (!$testing) { header('Location: ' . url('index.php')); exit; }
```
Both `cart.php` and `checkout.php` use `$testing = true` to bypass auth redirect.

---

## C. Orders

### Buyer Orders (`buyer/orders.php`)
```php
$orders = [
  ['code' => 'Order A', 'items' => 2, 'date' => 'Apr 12, 2025', 'total' => 19900, 'status' => 'Placed'],
  ['code' => 'Order B', ...],
  ['code' => 'Order C', ...],
  ['code' => 'Order D', ...],
];
```
**100% hardcoded PHP array** — CONFIRMED. No DB query. Order status tracker shown with CSS steps (Placed → Processing → Shipped → Delivered). No write operation.

### Seller Orders (`seller/orders.php`)
```php
$orders = [
  'ORD-001' => ['buyer' => 'Juan Dela Cruz', 'seller' => 'TechnoHub Pro', 'product' => 'Nova X12', ...],
  ...
];
```
Hardcoded array. Status update form POSTs to same page but handler returns: *"Order status updates are not available yet. No changes were saved."* — **CONFIRMED placeholder**.

### Admin Orders (`admin/orders.php`)
Identical hardcoded orders array. Same placeholder response on POST.

**Key finding:** Buyer `$orders` and seller `$orders` use different data structures and different record identifiers. They are **not linked**. Neither reads from the other.

---

## D. Bidding System

### Data Source — `includes/marketplace-data.php`
All bidding data is hardcoded PHP arrays:

```php
$availableBids = [         // 5 items - for buyer browsing
    ['id' => 'a', 'current' => 18900, 'closes' => 'in 2 days', 'bids' => 14],
    ...
];
$myBids = [                // 3 items - buyer's placed bids (hardcoded)
    ['id' => 'f', 'myBid' => 15000, 'current' => 18900, 'status' => 'Active'],
    ...
];
$sellerAuctions = [        // 3 items - seller's created auctions
    ['id' => 'a', 'startingBid' => 15000, 'highestBid' => 18900, 'closes' => 'in 2 days', 'status' => 'Active'],
    ...
];
$sellerBidHistory = [      // per-auction arrays of bids with buyer names and amounts
    'a' => [['buyer' => 'Juan Dela Cruz', 'amount' => 18900, ...], ...],
    ...
];
```

### Buyer Bidding Pages

| File | Status |
|------|--------|
| `buyer/bidding.php` | Displays `$availableBids` and `$myBids` from hardcoded data. Navigation only. |
| `buyer/place-bid.php` | Has real bid validation (amount ≥ current + 100, in ₱100 increments). POST handler runs but replies: *"Bid submission is currently unavailable. No bid was placed."* |
| `buyer/my-bids.php` | Reads `$myBids` from hardcoded data. Display only. |
| `buyer/manage-bidding.php` | Shows manage/update form with validation. POST returns: *"Bid updates are currently unavailable. Your changes have not been saved."* |

### Seller Bidding Pages

| File | Status |
|------|--------|
| `seller/bidding.php` | Displays `$sellerAuctions` from hardcoded data. |
| `seller/create-bidding.php` | Full form with product select, starting bid, duration. Validates on POST but returns: *"Auction creation is not available yet. No auction was created."* |
| `seller/manage-bids.php` | Shows bid history from `$sellerBidHistory`. End auction POST returns placeholder. |
| `seller/winning-bids.php` | Displays winning bid summary from hardcoded data. |

### Admin Bidding (`admin/bidding.php`)
Displays `$sellerAuctions`. Status update form POSTs but returns: *"Auction status updates are not available yet."*

### Public Bidding (`public/manage-bidding.php`)
Similar to buyer version, uses hardcoded data.

**CONFIRMED: Zero auction data persists. No DB interaction exists anywhere in the bidding module.**

---

## E. Trading System

### Data Source — `includes/marketplace-data.php`
```php
$availableTrades = [
    ['id' => 'tablet-c', 'lookingFor' => 'Smartphone or laptop', 'owner' => 'tech_trader01'],
    ...
];
$myTrades = [
    ['id' => 'f', 'offered' => 'iPhone 13', 'status' => 'Pending'],
    ...
];
$sellerTradeOffers = [
    ['id' => 'trade-001', 'yourProduct' => 'a', 'offeredProduct' => 'tablet-a', 'buyer' => 'Juan Dela Cruz', 'status' => 'Pending', 'message' => '...'],
    ...
];
$myTradeItems = [...];  // buyer's own items as strings — not tied to any product catalog entry
```

### Trade Mechanism — CONFIRMED item-for-item (not monetary)
Trade offers specify:
- Target product (seller's listing)
- Offered product (buyer selects from `$myTradeItems` — freetext strings, not product IDs)
- Optional message

### Buyer Trading Pages

| File | Status |
|------|--------|
| `buyer/trading.php` | Displays `$availableTrades` and `$myTrades`. Navigation only. |
| `buyer/make-trade-offer.php` | Full form with trade select + offered item select. Validates on POST. Returns: *"Trade offer submission is currently unavailable. Your offer was not sent."* |
| `buyer/my-trades.php` | Shows `$myTrades`. Display only. |
| `buyer/manage-trading.php` | Manage interface with accept/reject. POST returns: *"Trade offer updates are not available yet."* |

### Seller Trading (`seller/trading.php`)
Has accept/reject POST logic that mutates `$sellerTradeOffers[$index]['status']` **in memory only** (PHP array). Returns: *"Trade offer updates are not available yet. No changes were saved."*

### Admin Trading (`admin/trading.php`)
Same pattern — hardcoded data, placeholder POST response.

### Public Trading (`public/manage-trading.php`)
Identical to buyer version, different context.

**CONFIRMED: No trade data persists. Offered items are freetext strings — not cross-referenced to `$products`.**

---

## F. Reviews

### Buyer Reviews (`buyer/reviews.php`)
Displays 4 hardcoded review articles directly in HTML markup:
```html
<article class="review-card">
  <span class="reviewer">Juan D.</span>
  <span class="stars">★★★★★</span>
  <p class="review-text">Smooth transaction...</p>
  <p class="review-meta">Nova X12 · 3 days ago</p>
</article>
```
No PHP loop over dynamic data. Pure static HTML. **CONFIRMED.**

### Buyer Submit Review (`buyer/submit-review.php`)
Displays: *"Review submission is not available yet. This page cannot accept or save a review."*
No form present. **CONFIRMED placeholder — no form at all.**

### Public Reviews (`public/reviews.php`)
Similar static review cards. Accepts no POST.

### Public Submit Review (`public/submit-review.php`)
Has an actual HTML form with:
- `product` select (loops `$products`)
- `rating` radio (1–5 stars)
- `review` textarea
- Submits to `public/submit-review.php` via POST

**PHP handler** (`public/submit-review.php`):
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validates: product, rating (1-5), review (10-2000 chars)
    if (!$error) {
        $submitted = true;
        // No DB insert — $submitted just shows success notice
    }
}
```
Validation runs. On success shows: *"Your review has been submitted."* but nothing is stored. **CONFIRMED: validates but does not persist.**

### Admin Reviews (`admin/reviews.php`)
```php
$reviews = [
    'review-001' => ['reviewer' => 'Juan Dela Cruz', 'product' => 'Nova X12', 'rating' => '★★★★★', 'body' => '...', 'status' => 'Published'],
    'review-002' => ['reviewer' => 'Maria Santos', 'product' => 'Vertex Book 14', ...],
];
```
Hardcoded. Moderation form returns: *"Review moderation is not available yet."*

**Review eligibility:** No purchase verification implemented. No duplicate protection. No rating calculation. No actual moderation pipeline. All **CONFIRMED not implemented.**

---

## Summary Table

| Module | Data Source | Write Operations | Backend Status |
|--------|-------------|-----------------|----------------|
| Products | PHP array in `public/products.php` | None | Static |
| Cart | Browser localStorage | None (server) | JS-only |
| Checkout | None | None | Placeholder |
| Orders | Hardcoded PHP arrays | None (placeholder) | Placeholder |
| Bidding | Hardcoded PHP arrays | None (placeholder) | Placeholder |
| Trading | Hardcoded PHP arrays | None (placeholder) | Placeholder |
| Reviews | Static HTML / PHP arrays | None | Placeholder |
| Inventory | Loaded from `$products`, stock=null | None | Placeholder |
