# TECHHUB — Backend Integration and Database Plan

**Prepared from:** the 13 supplied audit reports and a spot-check of the original `techhub.zip`  
**Plan date:** November 30, 2026  
**Target environment:** PHP + MySQL/MariaDB under XAMPP  
**Scope:** backend implementation and wiring of the existing PHP pages  
**Explicit exclusions:** frontend redesign, framework migration, deployment, and payment-gateway integration

---

## 1. Executive recommendation

Build a **modular, plain-PHP backend using PDO and MySQL/MariaDB**. Keep the existing page structure, CSS, visual style, JavaScript cart, and local image assets. Replace hardcoded arrays and placeholder handlers with database reads and writes, and put authentication, authorization, validation, and transaction handling in shared backend files.

The project does not need React, Laravel, an ORM, or a new frontend. Its existing vanilla PHP setup can support this scope. The important work is establishing one source of truth for users, products, orders, auctions, trades, reviews, and admin actions.

### Verified current state

The source archive contains 133 files: 65 PHP files, 4 CSS files, 1 JavaScript file, and 63 image files. The 63 images consist of 60 product images across 15 product folders and three general site images.

The existing product array in `public/products.php` contains 15 products across Smartphones, Laptops, Tablets, and Cameras. Its product records contain name, category, price, condition, description, icon, image paths, and specifications. **They do not contain seller ownership or a `shop` field.** Do not invent product owners during migration.

`index.php` checks three temporary hardcoded credentials (`user123`, `seller123`, and `admin123`, all using the demo password shown in that file). This is not real authentication: no session is created. `public/signup.php` validates a buyer-style form and redirects to the buyer area but does not save an account. It has no Buyer/Seller role selector.

There is no PDO/MySQLi connection, SQL query, schema, password hash, PHP session, or persistent backend data in the current source. The `$testing = true` checks bypass protection on the buyer, seller, and admin areas. The cart is handled by `includes/cart.js` in browser `localStorage`. Orders, bids, trades, reviews, products, user records, and dashboard values are otherwise hardcoded or placeholders.

### Corrections to the audit reports

The source archive confirms the hardcoded login handler and buyer-only signup form. The final audit's statements that login has no handler and that signup has a Buyer/Seller toggle are inaccurate. The source archive also contains 65 PHP files and 63 image files, not the final report's 60 PHP files and 70 product images. The individual reports are useful for the overall audit, but these source-verified details take precedence.

---

## 2. Boundaries: preserve the existing frontend

The implementation must **not redesign or restyle** any public, buyer, seller, or admin page.

Allowed integration changes:
- Add PHP handlers before page output.
- Replace static arrays with database query results.
- Add or correct form `method`, `action`, input `name`, and hidden ID values.
- Add hidden CSRF fields and server-generated success/error notices in existing notice areas.
- Make existing tabs, filters, buttons, and table rows use real database values.
- Correct links and redirects where the backend requires it.
- Add only the minimum missing form controls needed for a feature, and only with the project owner's approval.

Do not change page layouts, colors, typography, spacing, navigation structure, labels, or existing CSS unless the owner separately approves it.

### Frontend gaps that cannot be solved by backend code alone

- `buyer/checkout.php` is currently a short placeholder and has no checkout form. Creating orders requires at least a functional submit action and any required customer/delivery details. The existing page can retain its styling, but the minimum form content needs approval.
- The forgot-password page is decorative and has no named input or usable POST handler. A working reset also requires a configured email-delivery method.
- `buyer/submit-review.php` is a placeholder. The public review page has the actual review form, but a review must still be restricted to an authenticated eligible buyer.
- Search, sort, and several product filters lack named inputs or a working GET handler. Wiring them requires small form-attribute changes, not a redesign.
- The seller product form has no image-upload control. Do not invent a new upload interface or accept uploads invisibly. New listings need an approved image-input solution or a documented fallback image.

If the owner forbids **all** edits to page markup, not just redesign, these missing interactions cannot be completed. The backend can still be built, but those features must remain explicitly blocked until the owner permits minimal wiring.

---

## 3. Recommended account model

Use one `users` table with one role per account:

- `buyer`: buyer dashboard, cart, orders, bids, trade offers, reviews.
- `seller`: seller dashboard, product/inventory management, seller orders, auctions, trade-offer responses.
- `admin`: protected administration pages.

This matches the current role-specific login destinations and separate buyer/seller interfaces. Do not build an unrequested role-switcher.

**Registration rule:** the existing `public/signup.php` only supports buyer registration, so keep it buyer-only for the first integration. Seller accounts should initially be created through a protected admin-approved process or a CLI-only setup utility. Admin accounts must never be publicly self-registered. Add seller registration only if the owner approves a new form/workflow.

Use the same login page for all roles. After verifying the account, read the stored role and redirect to the correct dashboard. A separate admin login page is not required for access control; the admin pages themselves must enforce the `admin` role.

---

## 4. Database design

Use the SQL file supplied with this plan: **`techhub_schema.sql`**.

### Entity map

```mermaid
erDiagram
    USERS ||--o| SELLER_PROFILES : has
    USERS ||--o{ PRODUCTS : owns
    CATEGORIES ||--o{ PRODUCTS : classifies
    PRODUCTS ||--o{ PRODUCT_IMAGES : has
    PRODUCTS ||--o{ PRODUCT_SPECS : has
    USERS ||--o{ ORDERS : buys
    USERS ||--o{ ORDERS : fulfills
    ORDERS ||--|{ ORDER_ITEMS : contains
    ORDERS ||--o{ ORDER_STATUS_HISTORY : tracks
    PRODUCTS ||--o{ ORDER_ITEMS : references
    PRODUCTS ||--o{ AUCTIONS : auctioned
    AUCTIONS ||--o{ BIDS : receives
    USERS ||--o{ BIDS : places
    PRODUCTS ||--o{ TRADE_LISTINGS : offered
    TRADE_LISTINGS ||--o{ TRADE_OFFERS : receives
    USERS ||--o{ TRADE_OFFERS : submits
    PRODUCTS ||--o{ REVIEWS : receives
    USERS ||--o{ REVIEWS : writes
    USERS ||--o{ ACTIVITY_LOGS : performs
```

### Tables and responsibilities

| Table | Purpose |
|---|---|
| `users` | Buyer, seller, and admin identities; password hashes; account status; contact details |
| `seller_profiles` | Seller shop name, description, and seller contact information |
| `categories` | Four initial product categories and future categories |
| `products` | Product listing, owner, category, condition, price, stock, moderation status |
| `product_images` | Ordered local image paths for each listing |
| `product_specs` | Product specifications as label/value rows |
| `orders` | One order per seller for a buyer; order status and amount snapshots |
| `order_items` | Items and price/name snapshots at the time the order was placed |
| `order_status_history` | Who changed an order status, when, and why |
| `auctions` | Auction listing, start/end timestamps, status, winner |
| `bids` | Immutable bid history |
| `trade_listings` | Seller's item offered for item-for-item exchange |
| `trade_offers` | Buyer-submitted offered-item description, message, and response status |
| `reviews` | Buyer rating/review and moderation state |
| `activity_logs` | Auditable admin and important marketplace actions |
| `password_reset_tokens` | Hashed, expiring password reset tokens; usable once email delivery is configured |

There is deliberately **no payment table or gateway integration** in this scope. The existing cart can remain in `localStorage`, so a server-side cart table is not required for the first version.

### Important database rules

1. Use InnoDB and `utf8mb4`.
2. Use PDO prepared statements for every query. Never concatenate user input into SQL.
3. Use `DECIMAL(12,2)` for stored display/order/bid amounts. Do not use PHP floating-point arithmetic to calculate totals.
4. Keep a product-name, condition, and unit-price snapshot in `order_items`, so old orders remain readable if a product changes or is removed.
5. Keep bid rows immutable. A buyer's “update bid” action should submit a new higher bid, not overwrite the old bid record.
6. Keep product `seller_id` nullable only for the original unassigned catalog records. Every new seller-created product must have an authenticated seller owner.
7. Do not create fake users, fake orders, fake bids, fake trade offers, or fake reviews from the report's sample rows. Those are examples, not real transaction records.
8. Store dates as `DATETIME` in the database and compare them on the server. Do not store strings such as “in 2 days”.
9. All account, product, auction, trade, and order status changes must be validated against allowed transitions in PHP services as well as reflected in the database.
10. The trade schema contains no cash top-up, payment, or price-difference field. Trading remains item-for-item.

### Legacy product migration

Seed the 15 current products from `public/products.php` into `products`, `product_images`, and `product_specs`.

- Preserve their existing keys (`a`, `b`, `c`, `laptop-a`, etc.) as `products.slug`. This allows existing `?id=a` style URLs to remain usable while database rows have numeric primary keys.
- Map the category labels to the four seeded category rows.
- Copy the 60 existing image paths as-is; do not move or rename the image files.
- Copy specifications into `product_specs`.
- Mark imported rows as `is_legacy_catalog_item = 1`.
- Set their `seller_id` to `NULL` because the source records do not identify an owner.
- Keep the seeded products visible only according to the approved catalog policy. They must not appear as editable inventory, auctionable stock, or seller-owned listings until an admin assigns a real owner.
- Do not infer shop names: the source product array does not contain a `shop` field.

The seed process must be repeatable without duplicating products. Use the unique `slug` and update-or-skip behavior deliberately.

---

## 5. Recommended PHP backend structure

Keep the existing `includes/config.php` URL helpers, but do not turn it into a file containing credentials and all application logic.

```text
techhub/
├── index.php
├── auth/
│   └── logout.php
├── config/
│   ├── database.example.php
│   └── database.local.php       # local-only; excluded from version control
├── database/
│   └── schema.sql
├── scripts/
│   ├── create-account.php       # CLI-only account provisioning
│   └── seed-legacy-products.php
├── includes/
│   ├── config.php               # existing URL helpers
│   ├── bootstrap.php            # session + common initialization
│   ├── db.php                   # PDO connection
│   ├── auth.php                 # login/register/logout/current user
│   ├── guards.php               # requireLogin/requireRole
│   ├── csrf.php                 # token generation/validation
│   ├── validation.php           # shared input validation
│   ├── flash.php                # one-time success/error messages
│   └── services/
│       ├── product-service.php
│       ├── order-service.php
│       ├── auction-service.php
│       ├── trade-service.php
│       ├── review-service.php
│       └── admin-service.php
├── public/
├── buyer/
├── seller/
└── admin/
```

The service files should expose small functions such as `getActiveProducts()`, `getProductBySlug()`, `createProduct()`, `createOrdersFromCart()`, `placeBid()`, `finalizeExpiredAuctions()`, `submitTradeOffer()`, `respondToTradeOffer()`, `submitReview()`, and `moderateReview()`.

Do not create a large custom framework. Each page should:
1. load the shared bootstrap;
2. enforce the required role if protected;
3. handle POST requests before output;
4. call a service function;
5. fetch the data needed for display;
6. render the existing HTML structure.

Use Post/Redirect/Get after successful writes to prevent accidental repeat submissions.

---

## 6. Authentication and security foundation

### Database connection

- Create one PDO connection in `includes/db.php`.
- Read credentials from a local configuration file or environment variables. Keep the real local config out of Git and out of the delivered public files.
- Set `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`, and disable emulated prepared statements where supported.
- Use an explicit `utf8mb4` connection character set.
- Fail safely: show a generic unavailable message to users and log technical details privately.

### Sessions

- Start sessions in the shared bootstrap before any HTML output.
- Enable strict session mode.
- Set session cookies `HttpOnly`, `SameSite=Lax`, and `Secure` when the app is served over HTTPS.
- Regenerate the session ID after successful login.
- Store only the minimum identity values in the session (`user_id`, role, and related security metadata). Fetch current user state from the database when authorization-sensitive actions occur.
- On logout, clear session data, expire the session cookie, and call `session_destroy()`.

### Authentication

- Replace the hardcoded demo credential comparisons in `index.php` with a database lookup by normalized email.
- Store passwords with `password_hash($password, PASSWORD_DEFAULT)` and verify with `password_verify()`.
- Never print sample credentials in errors, HTML, or logs.
- Reject suspended or pending accounts according to the chosen account policy.
- Keep `next` redirects restricted to an allowlist of internal paths. Do not accept arbitrary URLs.

### Authorization

Implement:
- `requireLogin()`
- `requireRole('buyer')`
- `requireRole('seller')`
- `requireRole('admin')`
- Ownership checks such as “this product belongs to the logged-in seller” and “this order belongs to this buyer/seller”.

Remove every `$testing = true` bypass. Never rely on hiding navigation links as authorization. Check access on every protected PHP request and every write operation.

### CSRF and input handling

- Add a per-session CSRF token to every POST form, including login, signup, account updates, cart checkout, seller operations, and admin actions.
- Validate the token on the server before processing any POST.
- Validate IDs, enums, amounts, lengths, quantities, and ownership on the server. Client-side validation is only a convenience.
- Escape dynamic HTML with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Use POST for state-changing actions. Do not perform accept/reject, moderation, logout, or delete actions through GET links.
- Add safe response headers (`X-Content-Type-Options`, `X-Frame-Options` or an equivalent CSP `frame-ancestors`, and a suitable referrer policy).
- Add basic login throttling. Do not expose whether an email address exists in public login/reset responses.

---

## 7. Feature-by-feature integration

### A. Public browsing, search, and product details

**Pages:** `public/home.php`, `public/shops.php`, `public/categories.php`, `public/product-details.php`, and buyer equivalents.

- Read active products from `products`, joined with `categories`, `product_images`, and seller profile data when available.
- Preserve the current product-card and detail-page HTML. Replace `$products` array loops with database result loops.
- Keep the existing `id` query parameter compatible by interpreting its value as the product `slug`.
- Implement category, search, sort, min/max price, and condition filtering with validated GET parameters.
- Add `name` attributes to existing search/filter controls where missing. Use an allowlist for sort columns/directions; never put raw `$_GET` values into `ORDER BY`.
- Public visitors can view only active products. Sellers see their own listings in seller pages. Admins can view all statuses.

### B. Seller product listing and inventory

**Pages:** `seller/products.php`, `seller/product-details.php`, `seller/inventory.php`.

- Replace hardcoded products with a query restricted to the logged-in seller.
- Use the existing add/edit product form to insert or update the seller's own listing.
- A newly created listing should be `pending` until an admin approves it. Existing seller edits may return to pending if the owner wants re-moderation.
- Validate that the submitted category exists and is active, price is positive, condition is in the accepted list, and stock is a non-negative integer.
- Only the owning seller may edit a product or update its stock.
- Store specifications in `product_specs`.
- Use `products.stock_quantity` for the current inventory form.
- Do not allow an ordinary seller to edit one of the 15 owner-unassigned legacy products.
- The current form has no image upload input. Keep existing local image paths for migrated products. New image uploads are a separate approved scope; do not accept arbitrary paths from POST.

### C. Cart and checkout

**Page:** `buyer/cart.php`, `buyer/checkout.php`; script: `includes/cart.js`.

Keep `includes/cart.js` and the `techhubBuyerCartV1` localStorage behavior for the first version. No `cart_items` table is required.

At checkout:
1. The browser submits only product slugs/IDs and quantities from the cart.
2. The server fetches every product from the database.
3. Reject missing, inactive, unassigned/unavailable, or out-of-stock products.
4. Ignore browser-supplied product names, seller IDs, and prices. The database is authoritative.
5. Recalculate prices and totals on the server.
6. Group cart items by seller and create one order per seller.
7. Insert each order and its order items in a database transaction.
8. Decrement stock within the same transaction, using guarded updates so stock cannot become negative.
9. Write an initial `order_status_history` record.
10. Commit only if every item/order group succeeds. Otherwise roll back the entire checkout.
11. Clear the browser cart only after the server confirms success.

**Payment boundary:** this checkout records a marketplace order only. It must not collect payment details, call a payment gateway, claim that money was charged, or label order totals as collected revenue. The displayed product prices can be stored as order-value snapshots for the project's workflow and reporting.

### D. Orders and status tracking

**Pages:** `buyer/orders.php`, `seller/orders.php`, `admin/orders.php`.

- Buyer page: query only orders where `buyer_id` equals the logged-in user.
- Seller page: query only orders where `seller_id` equals the logged-in seller.
- Admin page: query all orders with filters.
- Join `order_items` to show product names and quantities.
- Retain the existing order-status tracker and map it to database statuses: `placed → processing → shipped → delivered`; allow `cancelled` only through an authorized cancellation path.
- Seller updates must be limited to that seller's orders and valid forward transitions.
- Admin can perform permitted overrides, with a required reason stored in status history/activity logs.
- When an order is cancelled, restore stock exactly once. The cancellation service must lock the order row and verify that it was not already cancelled.

### E. Bidding / auctions

**Pages:** `seller/create-bidding.php`, `seller/bidding.php`, `seller/manage-bids.php`, `seller/winning-bids.php`, `buyer/bidding.php`, `buyer/place-bid.php`, `buyer/manage-bidding.php`, `buyer/my-bids.php`, `admin/bidding.php`, and the public browsing page.

**Creation and activation**
- The seller may create an auction only for a product they own and that is eligible for auction.
- Replace the hardcoded product whitelist in `seller/create-bidding.php` (`a`, `laptop-a`, `tablet-a`, `camera-a`) with a database query for that seller's eligible products.
- Store `starting_bid`, `current_bid`, `starts_at`, and `ends_at` as database values.
- Use the submitted duration to calculate `ends_at` on the server. Reject invalid or unreasonable durations.
- New auctions should be `pending` until admin approval/activation, unless the owner explicitly chooses auto-activation.
- Admin may activate, pause, resume, or close an auction. Record every admin action.

**Bid rules**
- Only authenticated buyers may bid.
- The auction must be active and not expired.
- The seller who owns the auction cannot bid on it.
- A bid must be at least the current bid plus ₱100 and follow the existing ₱100 increment rule.
- Perform bid validation and insertion in a transaction. Lock the auction row (`SELECT ... FOR UPDATE`), re-read the current bid, validate again, insert a new `bids` row, and update `auctions.current_bid`.
- Treat “update my bid” as a new bid record so the history remains immutable.
- Do not trust the current bid amount submitted by the browser.

**Closing and winner selection**
- Store real `ends_at` values and compare them using server time.
- Before rendering or accepting bids, call `finalizeExpiredAuctions()` for due active auctions.
- The finalizer locks each due auction, selects the highest valid bid (with deterministic tie-breaking by earliest bid), records the winner and winning amount, and marks it `ended`. No bids means `ended_no_bids`.
- If an auction is paused, it cannot accept bids. On resume, extend `ends_at` by the paused duration so the remaining time is preserved.
- An optional scheduled task can run the finalizer regularly, but the system must still finalize on page/action requests so XAMPP does not depend on cron.

### F. Item-for-item trading

**Pages:** `public/manage-trading.php`, `buyer/trading.php`, `buyer/make-trade-offer.php`, `buyer/my-trades.php`, `buyer/manage-trading.php`, `seller/trading.php`, `admin/trading.php`.

- A seller creates an open trade listing for one of their products and describes what they are looking for.
- A buyer submits an offered-item description and optional message.
- Preserve the item-for-item rule. There are no cash top-ups or payment fields.
- For the first version, the offer can remain a free-text description because the existing UI has no buyer-owned inventory picker. Make it clear in the backend/data model that this is a declared offer, not verified ownership.
- Reject offers from the listing's own seller and reject offers against closed/paused listings.
- The seller may accept or reject offers only for their own listing.
- Accepting an offer must happen in a transaction: lock listing and offer rows, confirm both are still open/pending, mark the selected offer accepted, close the listing, and mark other pending offers rejected/closed.
- The admin may monitor, suspend, or close listings/offers. Admin actions must be logged.
- If the owner later requires proof of item ownership, add a buyer-owned inventory/product-selection workflow as a separate feature. The existing source has no such ownership system.

### G. Reviews

**Pages:** `public/reviews.php`, `public/submit-review.php`, `buyer/reviews.php`, `buyer/submit-review.php`, `admin/reviews.php`.

- Public visitors can read published reviews.
- Only authenticated buyers can submit a review.
- Recommended eligibility: the buyer must own an order item whose order status is `delivered`.
- Allow one review per order item. Validate rating 1–5 and a reasonable text length.
- New reviews enter `pending` status. Admin can publish, hide, or reject them.
- Product detail pages can calculate average rating and review count from published reviews.
- Do not display the current hardcoded reviews as real database reviews. If retained for visual demonstration, label them as sample content and keep them outside the production review table.
- Route the existing public form through authentication and purchase verification; do not accept anonymous reviews.

### H. Buyer and seller account pages

**Pages:** `buyer/account.php`, `seller/account.php`.

- Read account details from `users`; read shop fields from `seller_profiles`.
- Convert the buyer's JavaScript-only save action to a normal CSRF-protected POST while preserving its current visual form.
- Seller profile updates may change only the current seller's profile.
- Email changes must check uniqueness and should require re-authentication or a verification step if email verification is implemented.
- Never let users change their own role or status through profile forms.

### I. Administration and dashboard reporting

**Pages:** all `admin/*.php`.

- Protect every page using `requireRole('admin')`.
- Replace mock arrays/HTML numbers with database queries.
- `admin/users.php`: list/filter users; suspend/reactivate with audit log. Do not provide a public path to create admins.
- `admin/products.php`: approve, reject, delist, and assign unowned legacy catalog items to a confirmed seller.
- `admin/orders.php`: view all orders and perform authorized status overrides with reasons.
- `admin/bidding.php`: activate, pause, resume, or close auctions.
- `admin/trading.php`: view and moderate listings/offers.
- `admin/reviews.php`: moderate pending reviews.
- `admin/dashboard.php`: show actual counts for users, buyers, sellers, active products, pending listings, open auctions, pending trades, and placed orders.
- `admin/reports.php`: aggregate orders by period and status. Because no payment is collected, label any total as **recorded order value**, not collected sales or revenue.
- Write important actions to `activity_logs`; use the log to replace the hardcoded activity feed.

---

## 8. Page-to-backend integration map

| Existing location | Backend work |
|---|---|
| `index.php` | DB login, password verification, session creation, role redirect, generic errors |
| `public/signup.php` | Buyer insert, duplicate-email handling, password hashing, auto-login or login redirect |
| `public/forgot-password.php` | Token request and reset flow only after email delivery is configured |
| `public/products.php` | Keep temporarily as legacy seed source; stop using it as the live catalog after DB migration |
| `public/shops.php`, `public/categories.php`, `public/product-details.php` | Public active-product queries and GET filters |
| `buyer/shops.php`, `buyer/categories.php`, `buyer/product-details.php` | Same catalog queries plus buyer-only cart actions |
| `includes/cart.js`, `buyer/cart.php` | Keep localStorage cart; submit slugs/quantities to server at checkout |
| `buyer/checkout.php` | Currently no form; needs approved minimum order-placement form/handler |
| `buyer/orders.php` | Query orders by current buyer |
| `seller/products.php` | Seller-owned product list, create/edit handler |
| `seller/inventory.php` | Seller-owned stock updates |
| `seller/orders.php` | Seller's orders and valid status updates |
| `seller/create-bidding.php`, `seller/bidding.php`, `seller/manage-bids.php`, `seller/winning-bids.php` | Auction create/list/manage/winner queries |
| `buyer/bidding.php`, `buyer/place-bid.php`, `buyer/manage-bidding.php`, `buyer/my-bids.php` | Auction list, bid insert, bidder history |
| `buyer/trading.php`, `buyer/make-trade-offer.php`, `buyer/my-trades.php`, `buyer/manage-trading.php` | Trade listing/offer queries and buyer history |
| `seller/trading.php` | Seller-owned incoming offers and accept/reject |
| `public/manage-bidding.php`, `public/manage-trading.php` | Public read-only active listings |
| `public/submit-review.php`, `buyer/submit-review.php`, `buyer/reviews.php` | Authenticated review submission and review list |
| `admin/*.php` | Admin guards, real lists, moderation/actions, aggregates, activity logs |
| `includes/marketplace-data.php` | Retire after all its arrays have been replaced by database queries |
| `includes/config.php` | Keep URL helpers; do not store DB passwords here |
| `includes/buyer-header.php`, seller nav, `includes/admin-layout.php` | Show current user/shop where the existing layout already has a suitable slot; change logout to a real POST logout |

---

## 9. Implementation phases and completion gates

### Phase 0 — Safety and baseline
- Make a full copy/backup of the original project.
- Keep the original frontend files and assets unchanged as the visual baseline.
- Record PHP and MySQL/MariaDB versions from XAMPP.
- Identify every `$testing = true` and all hardcoded data arrays.
- Do not begin with a redesign or bulk rewrite.

**Gate:** original project can still be restored; baseline page screenshots and paths are documented.

### Phase 1 — Database and shared foundation
- Import `techhub_schema.sql`.
- Add local database configuration, `db.php`, `bootstrap.php`, `csrf.php`, `guards.php`, validation and flash helpers.
- Test PDO connectivity and a prepared `SELECT 1`.
- Configure session cookie settings.

**Gate:** database connection works; no credentials are committed; CSRF token round-trip works.

### Phase 2 — Authentication and access control
- Implement buyer registration.
- Implement login against `users`.
- Hash/verify passwords.
- Create sessions and role-specific guards.
- Build logout that destroys the session.
- Remove `$testing = true` bypasses.
- Provision the first admin and seller through a CLI-only utility or approved secure setup process.

**Gate:** buyer cannot open seller/admin URLs; seller cannot open buyer/admin-only actions; unauthenticated visitors cannot open protected pages; suspended users are rejected.

### Phase 3 — Product catalog migration
- Seed categories.
- Import all 15 legacy products, 60 existing product image paths, and their specifications.
- Preserve original slugs for URL compatibility.
- Keep old products unassigned until their sellers are confirmed.
- Switch public/buyer catalog pages to DB reads.
- Implement search, category, price, condition, and sort filters.

**Gate:** product totals and details match the original catalog; images load; no duplicate products after running the seed twice.

### Phase 4 — Seller products and inventory
- Query seller-owned products only.
- Wire existing create/edit forms.
- Wire stock updates.
- Add moderation status and admin approval.
- Do not give sellers access to unassigned legacy products.

**Gate:** seller A cannot view/edit seller B's product by changing a URL or POST value; admin can moderate listings.

### Phase 5 — Cart, checkout, and orders
- Keep browser cart logic.
- Add minimum approved checkout form controls if needed.
- Revalidate every cart line against the database.
- Create per-seller orders and order items in one transaction.
- Decrement stock safely.
- Connect buyer, seller, and admin order pages.
- Add status history and cancellation stock restoration.

**Gate:** altered browser prices are ignored; out-of-stock items fail safely; multi-seller cart produces correctly grouped orders; buyer/seller see only their own order scope; no payment is collected.

### Phase 6 — Auctions and bids
- Seller creates an auction for their own eligible product.
- Admin activates/pauses/resumes/closes.
- Buyers place bids using transactional row locking.
- Replace bid updates with new bid records.
- Implement expiry finalization and winner selection.

**Gate:** no self-bidding; no expired/paused bids; two nearly simultaneous bids cannot overwrite each other; winning bid is reproducible from bid history.

### Phase 7 — Trading
- Seller creates item-for-item listings.
- Buyer submits free-text offer descriptions.
- Seller accepts/rejects their own listing's offers.
- Acceptance closes the listing and resolves other pending offers.
- Admin moderation and history.

**Gate:** no cash top-up exists; seller cannot respond to another seller's listing; only one offer can be accepted.

### Phase 8 — Reviews
- Require delivered order eligibility.
- Enforce one review per order item.
- Add moderation.
- Replace static review cards with published review queries.

**Gate:** a non-buyer or a buyer without a delivered order cannot submit a review; duplicate review is blocked; hidden/rejected reviews are not public.

### Phase 9 — Administration and reporting
- Wire all eight admin pages.
- Add activity logging.
- Replace fake dashboard numbers with aggregate queries.
- Label totals as recorded order value, not revenue.

**Gate:** no admin page is reachable without admin role; moderation and status actions persist; dashboard totals reconcile with the underlying rows.

### Phase 10 — Final QA and handoff
- Run the test matrix below.
- Check every public, buyer, seller, and admin page.
- Check direct URL access, invalid IDs, duplicate POSTs, and back-button behavior.
- Confirm no hardcoded demo credentials or operational mock arrays remain.
- Deliver the full project folder, schema, seed/migration script, setup instructions, test accounts, and known limitations.

**Gate:** all agreed features pass; any incomplete feature is listed honestly in the handoff report.

---

## 10. Minimum QA test matrix

| Test | Expected result |
|---|---|
| Register buyer with valid details | One buyer row created with a password hash |
| Register duplicate email | Friendly error; no duplicate row |
| Login with wrong password | Generic error; no session |
| Login with buyer/seller/admin account | Correct role-specific redirect |
| Open protected page while logged out | Redirect/deny |
| Buyer manually opens admin/seller URL | Denied |
| Seller manually edits a product owned by another seller | Denied |
| Public catalog loads | Only active listings |
| Search/filter/sort | Correct result set; invalid sort falls back safely |
| Add products to cart and refresh | Existing localStorage behavior remains |
| Change cart price in browser devtools | Server ignores altered price |
| Checkout with inactive/out-of-stock product | Entire order transaction fails safely |
| Multi-seller checkout | One order per seller, correct buyer grouping |
| Seller updates another seller's order | Denied |
| Cancel order twice | Stock restored once only |
| Create auction with another seller's product | Denied |
| Bid below minimum or wrong increment | Rejected |
| Seller bids on own auction | Rejected |
| Bid after expiration | Rejected; auction finalized |
| Expired auction with bids | Highest bid wins deterministically |
| Expired auction without bids | Marked ended with no winner |
| Trade offer on own listing | Rejected |
| Accept one trade offer | Listing closes; other pending offers cannot be accepted |
| Trade submission with cash top-up | No such field/logic accepted |
| Review without delivered order | Rejected |
| Duplicate review | Rejected |
| Admin moderates review/listing | Status persists and action is logged |
| Non-admin opens admin page | Denied |
| CSRF token missing/invalid | POST rejected |
| SQL special characters in search/forms | No SQL injection; values safely handled |
| Dynamic text containing HTML | Rendered escaped, not executed |

---

## 11. Decisions to confirm with the project owner

These are the only major business-rule decisions that should block final implementation details:

1. **Role model:** recommended one role per account. Confirm whether a person may need both buyer and seller access under one login.
2. **Seller onboarding:** the current signup form creates buyer accounts only. Confirm whether sellers will be created by an admin for this version or whether a new seller registration UI is authorized.
3. **Legacy product ownership:** the original 15 products have no seller IDs. Confirm which real seller, if any, owns each item. Until confirmed, keep them as unassigned catalog items.
4. **Trade offer format:** recommended first version is a buyer-entered item description, clearly treated as unverified. Confirm whether the owner wants a real buyer inventory system instead.
5. **Order fulfillment:** confirm whether the demo represents delivery, pickup, or simply an order request. The checkout UI currently has no address/fulfillment form.
6. **New listing images:** the existing seller product form has no image input. Confirm whether new uploads are required, or whether the current version can use a default image/approved static assets.
7. **Auction moderation:** recommended seller creates → admin activates → system closes at `ends_at`. Confirm whether seller-created auctions should start immediately or wait for admin activation.
8. **Review eligibility:** recommended only after a delivered order. Confirm if that is acceptable.

No payment gateway is included. Order totals are stored only as marketplace record snapshots for the school project; they are not charges or collected revenue.

---

## 12. Handoff requirements

The final handoff should include:
- complete updated TechHub folder;
- `database/schema.sql`;
- repeatable category/product migration script;
- secure CLI account-provisioning script;
- local DB configuration example (without real passwords);
- setup guide for XAMPP/phpMyAdmin;
- role-based test accounts and instructions, with passwords shared separately;
- feature-by-feature QA results;
- list of any owner decisions still unresolved;
- list of remaining features that require future frontend approval, such as seller registration, password-reset email delivery, or image uploads.

### Implementation rule for the coding agent

Treat the current frontend as a protected design baseline. Do not redesign, replace, or reorganize visual components. Work in small phases, make a backup first, and report every file changed. Do not mark a feature complete until its database write, authorization, error handling, and end-to-end test all pass. Never seed report examples as real transaction data. Never invent seller ownership. Never add payment processing.
