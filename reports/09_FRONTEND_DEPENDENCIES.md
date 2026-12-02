# 09 — FRONTEND AND ASSET DEPENDENCIES

---

## CSS Architecture

### Stylesheet Inventory

| File | Size | Used By | Purpose |
|------|------|---------|---------|
| `includes/buyer-header.css` | 6.5 KB | All buyer pages + public/signup, public pages | Buyer header, nav, footer layout |
| `includes/admin-layout.css` | 11.8 KB | All 8 admin pages | Complete admin shell layout |
| `includes/seller-layout.css` | 3.4 KB | All 11 seller pages | Seller sidebar + topbar layout |
| `includes/site-typography.css` | 7.0 KB | Public pages (about, categories, contact, forgot-password, manage-bidding, manage-trading, privacy, product-details, reviews, shops, signup, submit-review, terms) | Base font, typography, shared component classes |

### CSS Loading Pattern
Every PHP page loads its stylesheet via:
```php
<link rel="stylesheet" href="<?php echo htmlspecialchars(url('includes/buyer-header.css'), ENT_QUOTES, 'UTF-8'); ?>">
```
The `url()` function in `config.php` appends a cache-busting version query string using `filemtime()` for the 4 recognized CSS/JS asset paths.

### Inline CSS
Almost every PHP page contains a `<style>` block with page-specific CSS. These are not separated into external files. This is consistent across buyer, public, and some seller pages. Admin pages rely entirely on `admin-layout.css` with minimal inline styles.

### No External CSS CDNs
**CONFIRMED: Zero external CSS dependencies.** No Bootstrap, Tailwind, Materialize, FontAwesome, or any CDN is referenced anywhere in the project. All styling is hand-written.

---

## JavaScript Architecture

### Script Inventory

| File | Size | Used By | Purpose |
|------|------|---------|---------|
| `includes/cart.js` | 9.6 KB | All buyer pages (via `buyer-header.php`) | Cart CRUD in localStorage, cart count badge, checkout gate |

### How cart.js is loaded
`includes/buyer-header.php` injects:
```html
<script src="<?php echo htmlspecialchars(url('includes/cart.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
```
This means **every buyer page** loads `cart.js`. The script initializes on DOMContentLoaded (via IIFE), reads localStorage, and updates the cart count badge in the nav.

### Inline JavaScript
No inline `<script>` blocks with significant logic were found in buyer pages. The only JS is `cart.js` via `buyer-header.php`.

Public, seller, and admin pages have **no JavaScript files** at all. No inline scripts found in seller or admin pages.

### No External JavaScript CDNs
**CONFIRMED: Zero external JS dependencies.** No jQuery, Vue, React, Alpine.js, or any JS framework is used.

---

## Image and Asset References

### Asset Directory Structure
```
assets/
├── category-hero-v2.jpg    (1.1 MB) — used on buyer/categories.php hero banner
├── category-hero.jpg       (98 KB)  — may be duplicate/older version
├── techhub-logo.jpg        (51 KB)  — referenced in public pages
└── products/
    ├── a/      1.jpg + 2–4.png
    ├── b/      1.jpg + 2–4.png
    ├── c/      1.jpg + 2–4.png
    ├── d/      1.jpg + 2–4.png
    ├── e/      1.jpg + 2–4.png
    ├── f/      1.jpg + 2–4.png
    ├── camera-a/  1–4.jpg
    ├── camera-b/  1–4.jpg
    ├── camera-c/  1–4.jpg
    ├── laptop-a/  1–4.jpg
    ├── laptop-b/  1–4.jpg
    ├── laptop-c/  1–4.jpg
    ├── tablet-a/  1.jpg + 2–4.png
    ├── tablet-b/  1.jpg + 2–4.png
    └── tablet-c/  1.jpg + 2–4.png
```

All 15 product slugs in `$products` have matching image directories. All 4 image slots per product are populated. **No broken product image references** — CONFIRMED.

**Potential duplicate:** `category-hero.jpg` (98 KB) vs `category-hero-v2.jpg` (1.1 MB). The v2 version is significantly larger. Only one is actively used per page; the other may be unused.

### Image Reference Pattern in PHP
```php
// From public/products.php:
'images' => [
    'assets/products/a/1.jpg',
    'assets/products/a/2.png',
    ...
]
// In templates:
<img src="<?php echo htmlspecialchars(url($product['images'][0]), ENT_QUOTES, 'UTF-8'); ?>">
```
All paths are relative to the project root and go through `url()` which prepends `BASE_URL`.

---

## Font References

**No external font CDNs** (no Google Fonts, Adobe Fonts, etc.) — CONFIRMED.

Font stack in CSS:
```css
font-family: Arial, Helvetica, sans-serif;
```
System fonts only. `site-typography.css` sets this as the global body font. Same stack repeated inline in buyer/seller page `<style>` blocks.

---

## Styling Consistency Analysis

### Three Distinct Visual Systems

| Area | Header/Nav | Color scheme | Layout approach |
|------|-----------|-------------|----------------|
| Buyer/Public | `buyer-header.php` horizontal top nav | Dark green (#1f3d2b), amber (#f0a500), warm grey bg | Full-width header + content wrapper |
| Seller | Inline sidebar + topbar, no shared PHP header | Same green palette | Sidebar layout (220px fixed) |
| Admin | `admin-layout.php` sidebar + masthead | Same green palette | Two-column with wider sidebar |

### Potential Issues
1. **Seller pages embed their own sidebar HTML inline** — it is not a shared PHP include. If the seller nav changes, all 11 seller PHP files must be updated individually.
2. **Inline `<style>` blocks** are repeated across buyer pages with many duplicate rules (`.header`, `.nav`, `.footer`, `.wrapper`). This creates maintenance overhead.
3. `includes/buyer-header.css` controls the shared buyer chrome but each page also re-declares much of the same CSS inline — the two can conflict.
4. `site-typography.css` is inconsistently loaded — some public pages load it, others do not.

---

## Dynamically Generated HTML

The only dynamic HTML generation is:
- PHP loops over `$products`, `$availableBids`, `$myBids`, `$orders`, etc. to render table rows and cards
- `cart.js` builds cart item DOM entirely via JS using `document.createElement()`
- Product image paths and URLs use `url()` for BASE_URL resolution

No server-side templating engine. No Smarty, Twig, or Blade. Pure PHP + HTML.

---

## Missing or Broken Assets

| Issue | File | Classification |
|-------|------|---------------|
| Potential unused image | `assets/category-hero.jpg` | INFERRED — check active references |
| No favicon | None found in project | INFORMATIONAL |
| No og:image or meta social tags | Most pages | INFORMATIONAL |

---

## Summary

| Category | Verdict |
|----------|---------|
| External CSS CDNs | None |
| External JS CDNs | None |
| External fonts | None |
| Total JS files | 1 (`cart.js`) |
| Total CSS files | 4 (all local) |
| Broken image refs | None confirmed |
| Framework dependencies | None — zero frameworks |
| Frontend portability | Excellent — fully self-contained |
