# 10 — SECURITY AND CODE QUALITY AUDIT

---

> [!CAUTION]
> This is an inspection-only report. No changes have been made to any source file.

---

## Security Findings

### CRITICAL

#### C-01 — Admin Panel Has Zero Access Control
**File:** Every file in `admin/`  
**Evidence:**
```php
// admin/dashboard.php, admin/users.php, etc. — all files:
$testing = true;
if (!$testing) { header('Location: ' . url('index.php')); exit; }
```
`$testing = true` permanently disables the redirect. Any person who discovers or guesses any `admin/*.php` URL gets full unrestricted access to the entire admin panel, including user data, product moderation, order management, bid/trade control, and report views.

**Impact:** Complete admin compromise. No session, no password, no IP restriction stands between an attacker and the admin interface.

**Classification:** CRITICAL

---

#### C-02 — Buyer and Seller Pages Also Completely Unprotected
**Files:** All `buyer/*.php`, all `seller/*.php`  
**Evidence:**
```php
// buyer/cart.php, buyer/bidding.php, seller/dashboard.php, etc.
$testing = true;
if (!$testing) { header('Location: ' . url('index.php')); exit; }
```
Same bypass. No session check, no role check. Any user can access any buyer or seller page by direct URL.

**Impact:** When real user data is added, any visitor can access any user's orders, bids, trades, and account information.

**Classification:** CRITICAL

---

#### C-03 — No Session Infrastructure Exists
**Evidence:** `grep session_start` returns zero results across the entire project.  
No `session_start()` exists anywhere. No `$_SESSION` variables are set or read. No session regeneration, no session fixation protection, no session timeout.

**Impact:** When authentication is implemented, session management must be built from scratch. Any premature DB integration without sessions would have no way to identify the current user.

**Classification:** CRITICAL (for future backend readiness)

---

#### C-04 — No CSRF Protection
**Evidence:** No CSRF token generation, no token validation, no nonce in any form.  
Forms that POST (place-bid, make-trade-offer, create-bidding, seller orders, admin controls) have no CSRF protection.

**Impact:** When these forms are connected to a live backend, they will be vulnerable to cross-site request forgery attacks.

**Classification:** CRITICAL (future risk)

---

### HIGH

#### H-01 — No Password Hashing Infrastructure
**Evidence:** `grep password_hash` returns zero results. `grep md5` returns zero results. `grep sha1` returns zero results.  
No password handling code exists anywhere in the project. `public/signup.php` collects a password field but discards it — no storage.

**Impact:** If passwords are naively added to a future backend without `password_hash()`/`password_verify()`, they will be stored insecurely.

**Classification:** HIGH (structural gap)

---

#### H-02 — No Input Sanitization for Future DB Queries
**Evidence:** No `mysqli_real_escape_string()`, no PDO prepared statements, no parameterized queries exist.  
Current code does not interact with a DB, so there is no current SQL injection risk. However, there is also no established pattern of safe DB usage for developers to follow.

**Impact:** Future backend developers working from this codebase may add queries without prepared statements if no DB helper layer is established.

**Classification:** HIGH (architectural risk)

---

#### H-03 — Buyer `$myTradeItems` are Freetext Strings
**File:** `includes/marketplace-data.php`  
**Evidence:**
```php
$myTradeItems = ['iPhone 13', 'Sony Alpha a6400', ...];
```
When the trade offer form is submitted, `$_POST['offered_item']` is a user-submitted string from this list. No cross-reference to actual owned products exists. If a future backend accepts freetext item names without verification, buyers could claim to own products they do not.

**Classification:** HIGH (data integrity risk)

---

### MEDIUM

#### M-01 — `buyer/cart.php` Requires `public/products.php` via Direct Path
**File:** `buyer/cart.php` line 5  
**Evidence:**
```php
require '../public/products.php';
```
This creates a cross-directory dependency. `products.php` is not a pure include file — it outputs nothing but defines `$products`. If `products.php` is ever moved or its path changes, `cart.php` and anything else requiring it will break silently.

**Classification:** MEDIUM

---

#### M-02 — `config.php` Uses `$_SERVER['SCRIPT_NAME']` for Base URL
**File:** `includes/config.php`  
**Evidence:**
```php
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseDirectory = preg_replace('~/(public|buyer|seller|admin)$~', '', $scriptDirectory);
define('BASE_URL', rtrim($baseDirectory, '/') . '/');
```
This relies on `SCRIPT_NAME` being correct. On certain server configurations (proxies, URL rewriting, CLI contexts), `SCRIPT_NAME` may not reflect the actual URL. No fallback.

**Classification:** MEDIUM

---

#### M-03 — No Content Security Policy Headers
No CSP, X-Frame-Options, X-Content-Type-Options, or other security headers are set anywhere.

**Classification:** MEDIUM

---

#### M-04 — "Log Out" Does Not Destroy a Session
**Files:** `buyer-header.php`, `seller/` topbars, `admin-layout.php`  
**Evidence:** All "Log out" links simply navigate to `url('index.php')`. No `session_destroy()`. No cookie clearing. When sessions are implemented, this pattern must change.

**Classification:** MEDIUM

---

#### M-05 — `public/submit-review.php` Validates but Doesn't Persist
**Evidence:**
```php
if (!$error) {
    $submitted = true;
    // No DB insert
}
```
The form correctly validates product, rating, and review length. However, `$submitted = true` triggers a "submitted" UI state without any storage. A user thinks their review was submitted; it was not.

**Classification:** MEDIUM (user experience deception, though unintentional)

---

### LOW

#### L-01 — Inline `<style>` Duplication
Approximately 15–20 buyer pages each contain a `<style>` block with duplicated CSS rules (`.header`, `.nav`, `.footer`, `.wrapper`, `.btn-*`). These are largely identical across files.

**Impact:** Maintenance burden. A design change requires editing every file.

**Classification:** LOW

---

#### L-02 — Seller Sidebar is Duplicated Inline
All 11 seller pages embed the same sidebar HTML inline rather than using a PHP include equivalent to `buyer-header.php`. `seller-layout.css` is shared but the HTML is not.

**Classification:** LOW

---

#### L-03 — Dead `$testing` Variable Pattern
All protected pages use `$testing = true` with a blocked redirect. This is a development scaffolding pattern that should be removed before production deployment. The variable name `$testing` could confuse future developers about whether a testing framework is in use.

**Classification:** LOW

---

#### L-04 — `buyer_destination()` Function is Unused by Auth
**File:** `includes/config.php`  
**Evidence:**
```php
function buyer_destination($destination) {
    $allowedDestinations = ['buyer/home.php', 'buyer/cart.php', ...];
    ...
}
```
This allowlist function for validating redirect destinations exists in `config.php` but is not called by any page (since no auth redirect logic is active due to `$testing = true`). It represents a forward-thinking design but is currently dead code.

**Classification:** LOW

---

#### L-05 — `category-hero.jpg` May Be Unused
Both `assets/category-hero.jpg` (98 KB) and `assets/category-hero-v2.jpg` (1.1 MB) exist. The v1 may be superseded but was not confirmed unused without checking all references.

**Classification:** LOW / INFORMATIONAL

---

### INFORMATIONAL

#### I-01 — `htmlspecialchars()` Is Used Consistently
**CONFIRMED:** Every `echo` of PHP variable data in templates uses `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`. No raw `echo $_GET` or `echo $_POST` was found anywhere. XSS risk from output is currently low.

#### I-02 — No File Upload Functionality
No `$_FILES`, no `move_uploaded_file()`, no upload input exists. No file upload attack surface currently.

#### I-03 — No External API Calls
No `curl`, `file_get_contents()` with remote URLs, no payment gateway integrations, no webhook endpoints exist.

#### I-04 — Error Reporting Likely Default
No explicit `error_reporting()` or `ini_set('display_errors')` calls. If XAMPP defaults are used in development (errors visible), switching to production without suppressing errors could expose stack traces.

---

## Code Quality Summary

| Issue | Classification | Count |
|-------|--------------|-------|
| Zero access control on all protected pages | CRITICAL | 3 areas |
| No session infrastructure | CRITICAL | — |
| No CSRF protection | CRITICAL | — |
| No password infrastructure | HIGH | — |
| No DB query safety patterns | HIGH | — |
| Freetext offered items in trading | HIGH | — |
| Cross-directory require path | MEDIUM | 2 |
| Missing security headers | MEDIUM | — |
| Logout doesn't destroy session | MEDIUM | — |
| Duplicate inline CSS | LOW | ~20 files |
| Seller sidebar not componentized | LOW | 11 files |
| `$testing` scaffolding flag | LOW | 30+ files |
| Dead `buyer_destination()` calls | LOW | — |
| `htmlspecialchars` usage | ✅ Consistent | — |
| External dependencies | ✅ None | — |
| SQL injection (current) | ✅ Not applicable (no DB) | — |
