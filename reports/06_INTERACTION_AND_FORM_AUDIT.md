# Phase 6 — Form, Button, and Interaction Audit
**TechHub Forensic Audit**
*Generated: 2026-11-30*

---

## 6.1 Executive Summary

TechHub contains **28 interactive components** (forms, buttons, and JS-driven interactions) across all zones. Of these:
- **3 are FUNCTIONAL** (category filter, cart add/update/remove via JS)
- **1 is PARTIAL** (login — redirects but loses state)
- **20 are STUBS** (validate inputs then display "not available yet")
- **4 are DECORATIVE** (no handler, no action, no connection)

---

## 6.2 Legend

| Status | Meaning |
|---|---|
| ✅ FUNCTIONAL | Form submits, processes, and produces the intended result |
| ⚠️ PARTIAL | Form submits but result is incomplete or state is lost |
| 🔶 STUB | Form validates but discards data with "not available yet" |
| ❌ DECORATIVE | No action, no handler — purely visual |

---

## 6.3 Authentication Forms

### F-01 — Login Form
| Property | Value |
|---|---|
| **File** | `index.php` |
| **Method** | POST |
| **Action** | `index.php` (self) |
| **Input fields** | `email` (text), `password` (password), `next` (hidden) |
| **Required** | email, password |
| **Client-side validation** | None |
| **Server-side validation** | Checks email+password against `$accounts` hardcoded array |
| **PHP handler** | Lines ~18–45 of `index.php` |
| **Data storage** | None — no `session_start()`, no DB |
| **On success** | `header('Location: buyer/home.php')` or seller/admin equivalent |
| **On failure** | Sets `$error = 'Invalid email or password. Try user123 / pass123'` |
| **Status** | ⚠️ PARTIAL — redirects correctly but auth state immediately lost |

> [!CAUTION]
> Error message on line ~25 of `index.php` literally discloses credentials: `'Try user123 / pass123'`
> Placeholder on line ~116 shows `placeholder="Try user123"` in the email input.

---

### F-02 — Registration Form
| Property | Value |
|---|---|
| **File** | `public/signup.php` |
| **Method** | POST |
| **Action** | `signup.php` (self) |
| **Input fields** | `name`, `email`, `password`, `password_confirmation`, `agree` (checkbox), `next` (hidden) |
| **Required** | All except `next` |
| **Client-side validation** | None |
| **Server-side validation** | name ≥ 2 chars; `filter_var($email, FILTER_VALIDATE_EMAIL)`; password ≥ 8 chars; passwords match; agree must be checked |
| **PHP handler** | Present in `signup.php` |
| **Data storage** | None — user is discarded |
| **On success** | `header('Location: buyer/home.php')` |
| **On failure** | Displays specific field-level error messages |
| **Status** | 🔶 STUB — validates correctly but saves nothing |

---

### F-03 — Forgot Password Form
| Property | Value |
|---|---|
| **File** | `public/forgot-password.php` |
| **Method** | None specified on `<form>` tag |
| **Action** | None specified |
| **Input fields** | Email input — **no `name` attribute** |
| **Client-side validation** | None |
| **Server-side validation** | None — no `$_POST` check in file |
| **PHP handler** | None |
| **Status** | ❌ DECORATIVE — input has no `name`, form has no `method` or `action` |

---

## 6.4 Product Browsing Interactions

### F-04 — Category Filter (GET)
| Property | Value |
|---|---|
| **File** | `public/shops.php`, `buyer/shops.php`, `public/categories.php`, `buyer/categories.php` |
| **Method** | GET (anchor links) |
| **Parameters** | `?category=smartphones` etc. |
| **PHP handler** | `$_GET['category']` → filter `$products` array |
| **Data storage** | N/A (read-only filter) |
| **Status** | ✅ FUNCTIONAL |

---

### F-05 — Search Bar
| Property | Value |
|---|---|
| **File** | `public/shops.php`, `buyer/shops.php` |
| **Input** | `<input type="text">` — **no `name` attribute** |
| **Submit button** | Present but form has no `action` |
| **PHP handler** | None |
| **Status** | ❌ DECORATIVE — no name attribute; search query never sent |

---

### F-06 — Sort Dropdown
| Property | Value |
|---|---|
| **File** | `public/shops.php`, `buyer/shops.php` |
| **Input** | `<select>` — **no `name` attribute** |
| **PHP handler** | None |
| **Status** | ❌ DECORATIVE |

---

### F-07 — Price Filter
| Property | Value |
|---|---|
| **File** | `public/shops.php`, `buyer/shops.php` |
| **Inputs** | Min price, max price — **no `name` attributes** |
| **Apply button** | Present but unwired |
| **Status** | ❌ DECORATIVE |

---

### F-08 — Condition Checkboxes
| Property | Value |
|---|---|
| **File** | `public/shops.php`, `buyer/shops.php` |
| **Inputs** | Checkboxes (New, Like New, etc.) — **no `name` attributes** |
| **PHP handler** | None |
| **Status** | ❌ DECORATIVE |

---

## 6.5 Cart Interactions (JavaScript / localStorage)

> [!NOTE]
> All cart interactions are handled by `includes/cart.js` via event delegation. No server calls are made. Data persists in `localStorage` key `techhubBuyerCartV1`.

### F-09 — Add to Cart Button
| Property | Value |
|---|---|
| **File** | Product cards in `buyer/shops.php`, `buyer/product-details.php`, `buyer/categories.php` |
| **Trigger** | `data-cart-add` attribute on button |
| **Data attributes** | `data-product-id`, `data-product-name`, `data-product-price`, `data-product-image` |
| **Handler** | `cart.js` — event listener on `document`, reads `data-*` attributes |
| **Storage** | `localStorage.setItem('techhubBuyerCartV1', ...)` |
| **Status** | ✅ FUNCTIONAL (JS/localStorage) |

---

### F-10 — Cart Quantity Controls
| Property | Value |
|---|---|
| **File** | `buyer/cart.php` (rendered by cart.js) |
| **Trigger** | `data-cart-quantity="increase"` / `data-cart-quantity="decrease"` |
| **Handler** | `cart.js` — updates quantity in localStorage, re-renders |
| **Status** | ✅ FUNCTIONAL (JS/localStorage) |

---

### F-11 — Cart Remove Button
| Property | Value |
|---|---|
| **File** | Cart sidebar/page (rendered by cart.js) |
| **Trigger** | `data-cart-remove` attribute |
| **Handler** | `cart.js` — removes item from localStorage |
| **Status** | ✅ FUNCTIONAL (JS/localStorage) |

---

### F-12 — Checkout Button
| Property | Value |
|---|---|
| **File** | `buyer/cart.php` |
| **Element** | `<button type="button" data-checkout>` |
| **Handler** | `cart.js` — checks if cart empty, shows `checkoutMessage` |
| **Message** | `"Checkout is not available yet."` |
| **Server call** | None |
| **Status** | 🔶 STUB |

---

## 6.6 Bidding Forms

### F-13 — Place Bid Form
| Property | Value |
|---|---|
| **File** | `buyer/place-bid.php` |
| **Method** | POST |
| **Input fields** | `id` (hidden, auction id), `amount` (number) |
| **Required** | id, amount |
| **Client-side validation** | None |
| **Server-side validation** | `amount >= $auction['currentPrice'] + 100`; `($amount % 100) === 0` (₱100 increments) |
| **PHP handler** | Present — validates then sets `$submitted = true` |
| **Data storage** | None — `$submitted` is display flag only |
| **On success** | Shows "Your bid has been submitted! (Bid updates are currently unavailable.)" |
| **On failure** | Shows specific validation error messages |
| **Status** | 🔶 STUB — validation logic complete, storage not implemented |

---

### F-14 — Update Bid Form (Manage Bidding)
| Property | Value |
|---|---|
| **File** | `buyer/manage-bidding.php` |
| **Method** | POST |
| **Input fields** | `id` (hidden), `amount` (number) |
| **Server-side validation** | Same increment checks as F-13 |
| **PHP handler** | Present |
| **Data storage** | None |
| **Response** | "Bid updates are currently unavailable." |
| **Status** | 🔶 STUB |

---

## 6.7 Trading Forms

### F-15 — Make Trade Offer Form
| Property | Value |
|---|---|
| **File** | `buyer/make-trade-offer.php` |
| **Method** | POST |
| **Input fields** | `id` (hidden, trade listing id), `offer_product` (text), `message` (textarea) |
| **Server-side validation** | Checks `offer_product` and `message` are non-empty |
| **PHP handler** | Present |
| **Data storage** | None |
| **Response** | "Trade offers are not available yet." |
| **Status** | 🔶 STUB |

---

### F-16 — Seller Accept/Reject Trade Form
| Property | Value |
|---|---|
| **File** | `seller/trading.php` |
| **Method** | POST |
| **Input fields** | `id` (hidden), `action` (hidden: accept\|reject) |
| **Server-side validation** | Checks id exists in `$sellerTradeOffers` array |
| **PHP handler** | Present |
| **Data storage** | None |
| **Response** | "Trade decisions are not available yet." |
| **Status** | 🔶 STUB |

---

## 6.8 Account Forms

### F-17 — Buyer Account Profile Form
| Property | Value |
|---|---|
| **File** | `buyer/account.php` |
| **Method** | None on `<form>` tag |
| **Action** | None on `<form>` tag |
| **Input fields** | name, email, phone, address |
| **JS intercept** | Save button has `addEventListener('click', ...)` → prevents default → shows notice |
| **Response** | "Profile updates are currently unavailable." |
| **Status** | 🔶 STUB (JS-intercepted) |

---

### F-18 — Seller Account Form
| Property | Value |
|---|---|
| **File** | `seller/account.php` |
| **Method** | POST |
| **Input fields** | shop_name, email, phone |
| **PHP handler** | Present |
| **Data storage** | None |
| **Response** | "Profile updates are not available yet." |
| **Status** | 🔶 STUB |

---

## 6.9 Seller Management Forms

### F-19 — Seller Edit Product Form
| Property | Value |
|---|---|
| **File** | `seller/products.php` |
| **Method** | POST |
| **Input fields** | `product_name`, `category`, `price`, `condition`, `usage_details`, `description`, `spec_feature[]`, `specification[]` |
| **Required** | All primary fields |
| **Client-side validation** | None |
| **Server-side validation** | Validates all fields non-empty; price > 0; condition in whitelist |
| **PHP handler** | Present |
| **Data storage** | None |
| **Response** | `$saveNotice = 'Product changes are not available yet.'` |
| **Status** | 🔶 STUB |

---

### F-20 — Seller Create Bidding Listing Form
| Property | Value |
|---|---|
| **File** | `seller/create-bidding.php` |
| **Method** | POST (INFERRED from file existence) |
| **Status** | 🔶 STUB (INFERRED — full read not in prior context, consistent with all seller forms) |

---

### F-21 — Seller Inventory Update Form
| Property | Value |
|---|---|
| **File** | `seller/inventory.php` |
| **Method** | POST |
| **Input fields** | `product_id` (hidden), `stock` (number, ≥ 0) |
| **Server-side validation** | `is_numeric($stock) && intval($stock) >= 0` |
| **PHP handler** | Present |
| **Data storage** | None |
| **Response** | "Stock updates are not available yet." |
| **Status** | 🔶 STUB |

---

### F-22 — Seller Order Status Update Form
| Property | Value |
|---|---|
| **File** | `seller/orders.php` |
| **Method** | POST |
| **Input fields** | `order_id` (hidden), `status` (select: pending/processing/shipped/delivered) |
| **Server-side validation** | Checks order_id present, status in whitelist |
| **PHP handler** | Present |
| **Data storage** | None |
| **Response** | "Order status updates are not available yet." |
| **Status** | 🔶 STUB |

---

## 6.10 Review Submission

### F-23 — Public Review Submission
| Property | Value |
|---|---|
| **File** | `public/submit-review.php` |
| **Form** | None — page is a text notice only |
| **Response** | "Review submission is not available yet." |
| **Status** | ❌ DECORATIVE — no form exists |

---

### F-24 — Buyer Review Submission
| Property | Value |
|---|---|
| **File** | `buyer/reviews.php` |
| **CSS trigger** | `#submit-review:target` pseudo-class shows panel |
| **Form** | None functional inside target section |
| **Status** | ❌ DECORATIVE |

---

## 6.11 Admin Forms

All admin forms follow an identical pattern:

| Form | File | Inputs | Response |
|---|---|---|---|
| F-25 Product Status | `admin/products.php` | `product`, `product_status` | "Product status updates are not available yet." |
| F-26 Order Status | `admin/orders.php` | `order`, `order_status` | "Order status updates are not available yet." |
| F-27 Auction Status | `admin/bidding.php` | `bid`, `auction_status` | "Auction status updates are not available yet." |
| F-28 Trade Status | `admin/trading.php` | `trade`, `trade_status` | "Trade status updates are not available yet." |
| F-29 Review Status | `admin/reviews.php` | `review`, `review_status` | "Review moderation is not available yet." |

**All status: 🔶 STUB**

---

## 6.12 JavaScript Event Listeners Summary

| Listener | File | Trigger | Action |
|---|---|---|---|
| Cart add | `includes/cart.js` | `data-cart-add` | Add to localStorage cart |
| Cart remove | `includes/cart.js` | `data-cart-remove` | Remove from localStorage cart |
| Cart quantity | `includes/cart.js` | `data-cart-quantity` | Update qty in localStorage |
| Checkout | `includes/cart.js` | `data-checkout` | Show stub message |
| Profile save | `buyer/account.php` inline | click on Save button | Show stub notice |
| Bid form | `buyer/place-bid.php` inline | None — standard POST | Server-side PHP |

---

## 6.13 Summary Table

| ID | Form/Interaction | File | Status | Backend Needed |
|---|---|---|---|---|
| F-01 | Login | `index.php` | ⚠️ PARTIAL | Full auth system |
| F-02 | Registration | `public/signup.php` | 🔶 STUB | User table + session |
| F-03 | Forgot Password | `public/forgot-password.php` | ❌ DECORATIVE | Email + token system |
| F-04 | Category Filter | `shops.php` | ✅ FUNCTIONAL | None (DB optional) |
| F-05 | Search Bar | `shops.php` | ❌ DECORATIVE | Search query handler |
| F-06 | Sort Dropdown | `shops.php` | ❌ DECORATIVE | Sort parameter handler |
| F-07 | Price Filter | `shops.php` | ❌ DECORATIVE | Filter query handler |
| F-08 | Condition Filter | `shops.php` | ❌ DECORATIVE | Filter query handler |
| F-09 | Add to Cart | Cart buttons | ✅ FUNCTIONAL | Server cart (optional) |
| F-10 | Cart Qty Controls | `buyer/cart.php` | ✅ FUNCTIONAL | Server cart (optional) |
| F-11 | Cart Remove | Cart sidebar | ✅ FUNCTIONAL | Server cart (optional) |
| F-12 | Checkout | `buyer/cart.php` | 🔶 STUB | Full checkout flow |
| F-13 | Place Bid | `buyer/place-bid.php` | 🔶 STUB | Auctions + bids tables |
| F-14 | Update Bid | `buyer/manage-bidding.php` | 🔶 STUB | Bids table |
| F-15 | Make Trade Offer | `buyer/make-trade-offer.php` | 🔶 STUB | Trade offers table |
| F-16 | Accept/Reject Trade | `seller/trading.php` | 🔶 STUB | Trade offers table |
| F-17 | Buyer Profile | `buyer/account.php` | 🔶 STUB | Users table |
| F-18 | Seller Profile | `seller/account.php` | 🔶 STUB | Users/seller_profiles |
| F-19 | Edit Product | `seller/products.php` | 🔶 STUB | Products table |
| F-20 | Create Auction | `seller/create-bidding.php` | 🔶 STUB | Auctions table |
| F-21 | Inventory Update | `seller/inventory.php` | 🔶 STUB | Inventory table |
| F-22 | Order Status | `seller/orders.php` | 🔶 STUB | Orders table |
| F-23 | Submit Review (pub) | `public/submit-review.php` | ❌ DECORATIVE | Reviews table |
| F-24 | Submit Review (buyer) | `buyer/reviews.php` | ❌ DECORATIVE | Reviews table |
| F-25 | Admin Product Status | `admin/products.php` | 🔶 STUB | Products table |
| F-26 | Admin Order Status | `admin/orders.php` | 🔶 STUB | Orders table |
| F-27 | Admin Auction Status | `admin/bidding.php` | 🔶 STUB | Auctions table |
| F-28 | Admin Trade Status | `admin/trading.php` | 🔶 STUB | Trade listings table |
| F-29 | Admin Review Status | `admin/reviews.php` | 🔶 STUB | Reviews table |

**Totals:** ✅ 4 Functional | ⚠️ 1 Partial | 🔶 20 Stubs | ❌ 4 Decorative
