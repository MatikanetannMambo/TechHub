# 12 — BACKEND IMPLEMENTATION PLAN

---

## 1. Existing Functionality That Can Be Reused As-Is

| Component | File(s) | Reuse Status |
|-----------|---------|-------------|
| Product catalog array | `public/products.php` | Migrate data to DB; keep file as seed script |
| `url()` BASE_URL helper | `includes/config.php` | Keep and extend with DB credentials |
| `buyer_destination()` allowlist | `includes/config.php` | Keep — already built for safe redirects |
| Cart localStorage logic | `includes/cart.js` | Keep entirely; add server sync endpoint later |
| Bid amount validation (PHP) | `buyer/place-bid.php` | Extract to service function; logic is correct |
| Trade offer form validation | `buyer/make-trade-offer.php` | Extract to service function |
| Review form validation | `public/submit-review.php` | Extract to service function |
| All HTML/CSS/JS frontend | All PHP templates | Keep all markup; wire to real PHP handlers |
| `htmlspecialchars()` output escaping | All template files | Already correct — maintain pattern |
| Admin layout system | `admin-layout.php` / `admin-layout-end.php` | Keep architecture; add auth check at top |
| Buyer header/nav | `includes/buyer-header.php` | Keep; add session-based user display |
| Seller layout | Inline in seller pages | Extract to `includes/seller-layout.php` |

---

## 2. Existing Functionality That Needs Repair Before Reuse

| Component | Problem | Required Fix |
|-----------|---------|-------------|
| All `$testing = true` bypasses | Disables all auth guards | Remove flag; implement real session checks |
| `buyer/cart.php` requires `../public/products.php` | Cross-directory path | Use `require_once __DIR__ . '/../public/products.php'` or centralize |
| "Log out" links | No session destruction | Replace with `/auth/logout.php` that calls `session_destroy()` |
| Seller sidebar (11 copies) | No shared PHP include | Extract to `includes/seller-layout.php` |
| `includes/marketplace-data.php` | Contains hardcoded demo data | Replace arrays with DB query functions |

---

## 3. Features Requiring Complete Backend Implementation

| Feature | Current State | Work Required |
|---------|-------------|--------------|
| User registration | Form exists, no storage | DB insert + password_hash |
| User login | Form exists, no validation | DB query + password_verify + session |
| Session management | Does not exist | session_start, regeneration, destruction |
| Role-based access control | Does not exist | Session role check on every protected page |
| Product persistence | PHP array | DB table + CRUD PHP |
| Inventory / stock tracking | Placeholder form | DB column + update handler |
| Shopping cart (server-side) | localStorage only | Optional: session or DB cart sync |
| Checkout / payment | Placeholder | Payment gateway integration |
| Order creation | Placeholder | DB insert on checkout |
| Order status updates | Placeholder | DB update + seller/admin handlers |
| Auction creation | Placeholder form | DB insert |
| Bid submission | Form + validation | DB insert + highest-bid query |
| Auction timing | Static strings | DB `end_time` + server-side comparison |
| Winner determination | Does not exist | Query highest bid at close time |
| Trade offer submission | Placeholder form | DB insert |
| Trade acceptance/rejection | Placeholder form | DB update |
| Review submission | Validates but doesn't store | DB insert after purchase verification |
| Review moderation | Placeholder form | DB status update |
| Admin authentication | Does not exist | Separate admin credential check + session |
| Dashboard KPIs | Hardcoded | DB aggregate queries (COUNT, SUM) |
| Reports | Hardcoded | DB queries grouped by date |
| User management | Hardcoded 3 users | Query from users table |

---

## 4. Required Database Tables

### Core Tables

```sql
-- Users (single table, role-based)
CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(255) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,  -- bcrypt via password_hash()
    full_name   VARCHAR(100) NOT NULL,
    role        ENUM('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
    status      ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products
CREATE TABLE products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug        VARCHAR(50) NOT NULL UNIQUE,  -- matches existing asset dirs
    seller_id   INT UNSIGNED NOT NULL REFERENCES users(id),
    name        VARCHAR(150) NOT NULL,
    category    VARCHAR(50) NOT NULL,
    condition_  VARCHAR(50) NOT NULL,
    price       INT UNSIGNED NOT NULL,  -- in centavos or whole PHP pesos
    description TEXT,
    specs       JSON,
    status      ENUM('active','pending','delisted') DEFAULT 'active',
    stock       INT UNSIGNED DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Product Images
CREATE TABLE product_images (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL REFERENCES products(id),
    path        VARCHAR(255) NOT NULL,
    sort_order  TINYINT UNSIGNED DEFAULT 0
);

-- Orders
CREATE TABLE orders (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id    INT UNSIGNED NOT NULL REFERENCES users(id),
    seller_id   INT UNSIGNED NOT NULL REFERENCES users(id),
    product_id  INT UNSIGNED NOT NULL REFERENCES products(id),
    quantity    INT UNSIGNED NOT NULL DEFAULT 1,
    total       INT UNSIGNED NOT NULL,
    status      ENUM('placed','processing','shipped','delivered','cancelled') DEFAULT 'placed',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Auctions
CREATE TABLE auctions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id      INT UNSIGNED NOT NULL REFERENCES products(id),
    seller_id       INT UNSIGNED NOT NULL REFERENCES users(id),
    starting_bid    INT UNSIGNED NOT NULL,
    current_bid     INT UNSIGNED NOT NULL,
    ends_at         DATETIME NOT NULL,
    status          ENUM('active','paused','closed','won') DEFAULT 'active',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bids
CREATE TABLE bids (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    auction_id  INT UNSIGNED NOT NULL REFERENCES auctions(id),
    buyer_id    INT UNSIGNED NOT NULL REFERENCES users(id),
    amount      INT UNSIGNED NOT NULL,
    placed_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Trade Listings
CREATE TABLE trade_listings (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id      INT UNSIGNED NOT NULL REFERENCES products(id),
    seller_id       INT UNSIGNED NOT NULL REFERENCES users(id),
    looking_for     VARCHAR(255) NOT NULL,
    status          ENUM('open','closed') DEFAULT 'open',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Trade Offers
CREATE TABLE trade_offers (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trade_listing_id    INT UNSIGNED NOT NULL REFERENCES trade_listings(id),
    buyer_id            INT UNSIGNED NOT NULL REFERENCES users(id),
    offered_product_id  INT UNSIGNED REFERENCES products(id),  -- NULL if freetext
    offered_item_text   VARCHAR(255),  -- for freetext offers
    message             TEXT,
    status              ENUM('pending','accepted','rejected') DEFAULT 'pending',
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Reviews
CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL REFERENCES products(id),
    buyer_id    INT UNSIGNED NOT NULL REFERENCES users(id),
    order_id    INT UNSIGNED REFERENCES orders(id),  -- for purchase verification
    rating      TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    body        TEXT NOT NULL,
    status      ENUM('published','pending','removed') DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_review_per_order (order_id, buyer_id)  -- prevent duplicates
);

-- Cart (optional server-side)
CREATE TABLE cart_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id    INT UNSIGNED NOT NULL REFERENCES users(id),
    product_id  INT UNSIGNED NOT NULL REFERENCES products(id),
    quantity    INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY one_entry_per_product (buyer_id, product_id)
);
```

---

## 5. Required PHP Services and Helpers

| Service | File (suggested) | Responsibility |
|---------|-----------------|----------------|
| DB connection | `includes/db.php` | PDO singleton, prepared statement helper |
| Auth service | `includes/auth.php` | login(), logout(), register(), getCurrentUser() |
| Session guard | `includes/guard.php` | requireRole('buyer'/'seller'/'admin') |
| Product service | `includes/products.php` | getProduct(), listProducts(), createProduct() |
| Order service | `includes/orders.php` | createOrder(), updateStatus(), getOrdersForBuyer() |
| Auction service | `includes/auctions.php` | createAuction(), placeBid(), closeAuction() |
| Trade service | `includes/trades.php` | createListing(), submitOffer(), respondToOffer() |
| Review service | `includes/reviews.php` | submitReview(), moderateReview() |
| CSRF helper | `includes/csrf.php` | generateToken(), validateToken() |

---

## 6. Required Security Infrastructure

| Component | Priority |
|-----------|---------|
| Replace `$testing = true` with session guards | CRITICAL — first task |
| Implement `session_start()` in `config.php` | CRITICAL |
| Add CSRF token to all POST forms | CRITICAL |
| Create separate admin login | CRITICAL |
| Use `password_hash()` for registration | CRITICAL |
| Use PDO prepared statements exclusively | HIGH |
| Add HTTP security headers | MEDIUM |
| Implement session regeneration on login | HIGH |
| Add rate limiting to login endpoint | MEDIUM |

---

## 7. Frontend Components That Connect Directly

| Component | Readiness |
|-----------|----------|
| All HTML forms — inputs, names, methods already defined | ✅ Ready to wire |
| Bid validation logic in `place-bid.php` | ✅ Extract and reuse |
| Trade offer validation | ✅ Extract and reuse |
| Review form validation in `public/submit-review.php` | ✅ Extract and reuse |
| `cart.js` localStorage cart | ✅ Keep; add sync endpoint |
| All page templates — HTML/CSS | ✅ No changes needed |
| Admin layout system | ✅ Ready; add auth check |
| Buyer header/footer includes | ✅ Ready; add `$currentUser` display |
| Product image assets | ✅ All present and correct |

---

## 8. Frontend Components With Integration Limitations

| Component | Limitation |
|-----------|-----------|
| Seller sidebar (duplicated 11×) | Must be extracted to include before it can dynamically show seller name |
| `buyer/reviews.php` hardcoded reviews | Must be replaced with PHP loop over DB query |
| `buyer/orders.php` hardcoded order array | Replace with query; tracker steps must map to DB status enum |
| Admin dashboard KPI tiles | Replace with aggregate queries; CSS bar chart heights must be computed |
| `buyer/checkout.php` | Currently a stub — needs full checkout flow build |
| `includes/marketplace-data.php` | Must be replaced entirely with DB query functions |

---

## 9. Potential Architectural Conflicts

1. **Single vs dual account model:** The existing UI shows separate buyer and seller dashboards but no mechanism to switch roles or be both. A decision is needed: one account with a role, or one account that can be both.

2. **Cart localStorage vs server:** When login is added, localStorage cart items belong to no user identity. A sync strategy is needed (merge on login, or move to server-side cart).

3. **Trade offered items:** Currently freetext strings. Future backend must decide: only catalog products, or allow any described item?

4. **`public/products.php` dual-use:** Currently both a data source (included by other files) and a standalone public page. After DB integration, the include and the page need to be separated.

---

## 10. Recommended Implementation Sequence

| Priority | Phase | Tasks |
|---------|-------|-------|
| 1 | Security Foundation | Create `db.php`, `auth.php`, `guard.php`. Implement `session_start()` in `config.php`. Remove `$testing = true`. Add CSRF helper. |
| 2 | Database Setup | Create all tables. Seed `products` table from `public/products.php` data. |
| 3 | Authentication | Implement buyer/seller registration, login, logout, session guards. |
| 4 | Products | Connect product listing and detail pages to DB. Seller product creation. |
| 5 | Inventory | Connect `seller/inventory.php` to DB stock column. |
| 6 | Cart & Checkout | Implement server-side order creation on checkout. Payment gateway TBD. |
| 7 | Orders | Connect buyer and seller order pages to `orders` table. Status updates. |
| 8 | Bidding | Auctions table, create-auction handler, bid submission, real-time close logic. |
| 9 | Trading | Trade listings table, offer submission, accept/reject handlers. |
| 10 | Reviews | Review submission with order verification. Admin moderation. |
| 11 | Admin | Admin-specific login. Wire all admin pages to live DB queries. |
| 12 | Reporting | Implement aggregate queries for dashboard KPIs and reports. |
