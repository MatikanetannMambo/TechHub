# Phase 4 — Authentication and Account Architecture

**Audit Date:** 2026-11-30

---

## 1. Login System

### Implementation Status: CONFIRMED — Hardcoded credentials, no database

**File:** `index.php` lines 8–26

```php
if ($email === 'user123' && $password === 'pass123') {
    header('Location: ' . url($next ?: 'buyer/home.php'));
    exit;
} elseif ($email === 'seller123' && $password === 'pass123') {
    header('Location: ' . url('seller/dashboard.php'));
    exit;
} elseif ($email === 'admin123' && $password === 'pass123') {
    header('Location: ' . url('admin/dashboard.php'));
    exit;
} else {
    $error = 'Invalid email or password. Try user123 / pass123';
}
```

**Findings:**
- Three hardcoded role-based credentials embedded directly in `index.php`
- Credentials are literally printed in the error message: `'Try user123 / pass123'`
- Login field is labeled "Email address (or username)" but accepts the string `user123` — not an email
- Placeholder text in the input field literally says "Try user123" (line 116)
- **No session is created** — `session_start()` is never called in any file in the entire project
- After redirect, there is no session token, no cookie, and no server-side state proving the user is authenticated

---

## 2. Session Management

### Implementation Status: CONFIRMED ABSENT — No sessions exist anywhere

| Check | Result |
|---|---|
| `session_start()` calls | **0 found** across all 54 PHP files |
| `$_SESSION` variable usage | **0 found** anywhere |
| PHP cookie-based auth | **0 found** |
| JWT or token auth | **0 found** |

**Critical conclusion:** After logging in via `index.php`, the user is redirected to `buyer/home.php` or `seller/dashboard.php`, but there is **absolutely no mechanism** proving they are authenticated. Any user can type any URL directly (e.g., `buyer/home.php`) and reach it without logging in at all.

---

## 3. Authorization Guards

### Implementation Status: CONFIRMED — Bypassed via `$testing = true`

Every protected page contains the following pattern at the top:

```php
$testing = true;
if (!$testing) { header('Location: ' . url('index.php')); exit; }
```

This means:
- **ALL buyer pages**, **ALL seller pages**, and **ALL admin pages** are publicly accessible with no authentication
- The redirect to `index.php` would only fire if `$testing` were manually changed to `false`
- There is no session check, no token check, no IP check — just this `$testing` boolean

**Files with `$testing = true` bypass:**

| File | Line |
|---|---|
| `buyer/home.php` | 2 |
| `buyer/cart.php` | 2 |
| `buyer/orders.php` | 2 |
| `buyer/account.php` | 2 |
| `buyer/manage-bidding.php` | 2 |
| `buyer/manage-trading.php` | 2 |
| `buyer/place-bid.php` | 2 |
| `buyer/make-trade-offer.php` | 2 |
| `buyer/bidding.php` | — (no guard at all) |
| `seller/dashboard.php` | 2 |
| `seller/products.php` | 2 |
| `seller/inventory.php` | 2 |
| `seller/orders.php` | 2 |
| `seller/account.php` | 2 |
| `admin/dashboard.php` | 3 |
| `admin/users.php` | 3 |
| `admin/products.php` | 3 |
| `admin/orders.php` | 3 |
| `admin/bidding.php` | 4 |
| `admin/trading.php` | 4 |
| `admin/reviews.php` | 3 |
| `admin/reports.php` | 3 |

**Pages with NO auth guard at all** (accessible entirely freely):
- `buyer/checkout.php`, `buyer/submit-review.php`, `buyer/reviews.php`, `buyer/contact.php`, `buyer/privacy.php`, `buyer/terms.php`, `buyer/information.php`

---

## 4. Registration

### Implementation Status: CONFIRMED STUB — Validation exists, no data storage

**File:** `public/signup.php` lines 8–23

```php
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    $error = 'Enter your name, a valid email address, and a password.';
} elseif ($password !== $passwordConfirmation) {
    $error = 'The password confirmation does not match.';
} elseif (!isset($_POST['agree'])) {
    $error = 'Please agree to the Terms of Service...';
} else {
    header('Location: ' . url($next ?: 'buyer/home.php'));
    exit;
}
```

**Findings:**
- Input validation exists and correctly checks: name presence, email format, password presence, password match, terms agreement
- After passing validation, the user is immediately redirected to the buyer area — **no account is created, no data is stored**
- The page itself displays a note: "Registration is not available yet. Continuing will take you to the buyer area."
- Registering does not differentiate between buyer and seller roles — both use same form, both redirect to buyer area

---

## 5. Forgot Password

### Implementation Status: CONFIRMED STUB — No backend

**File:** `public/forgot-password.php`

- Form input exists but has **no `name` attribute, no `method` attribute, no `action` attribute**
- Button has no `type="submit"` and no event handler
- No PHP POST handler exists
- Entirely decorative UI

---

## 6. Buyer/Seller/Admin Account Architecture

### Architecture Conclusion: (C) SEPARATE INTERFACES WITH INCOMPLETE/UNCLEAR ARCHITECTURE

**Evidence:**

| Characteristic | Buyer | Seller | Admin |
|---|---|---|---|
| Login credential | `user123` / `pass123` | `seller123` / `pass123` | `admin123` / `pass123` |
| Redirect destination | `buyer/home.php` | `seller/dashboard.php` | `admin/dashboard.php` |
| Session/Role enforcement | None | None | None |
| Shared account? | No | No | No |
| DB-backed? | No | No | No |
| Profile data | Hardcoded `$user` array in `buyer/account.php` | Hardcoded in `seller/account.php` | N/A |
| Can switch roles? | No mechanism | No mechanism | N/A |

**Key Ambiguity:**
- The login prompt says "Email address (or username)" but uses usernames (`user123`, `seller123`, `admin123`), suggesting the final design intends email-based login
- Buyer and seller appear to be **completely separate accounts** (not dual-role) — there is no shared user identity
- The admin is a third completely separate identity
- The signup form (`public/signup.php`) creates buyer-only accounts — there is **no seller registration path visible**

---

## 7. Summary Assessment

| Component | Status | Severity |
|---|---|---|
| Login form UI | EXISTS | — |
| Login validation | Hardcoded credentials only | CRITICAL |
| Session management | ABSENT | CRITICAL |
| Authorization on protected pages | ABSENT (bypassed) | CRITICAL |
| Registration | Stub (validates but doesn't save) | CRITICAL |
| Password hashing | None used | CRITICAL |
| Forgot password | Decorative stub | HIGH |
| Role-based access | Hardcoded redirect only | CRITICAL |
| Buyer/seller separation | Architecture planned, unimplemented | HIGH |

> [!CAUTION]
> There is **zero security** protecting any page. Any URL can be accessed by anyone without authentication. All credentials are hardcoded and printed in error messages.
