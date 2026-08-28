# LAURA — Full-Stack E-Commerce Website

A complete, production-ready women's fashion e-commerce site built with vanilla **HTML/CSS/JavaScript**, traditional **server-rendered PHP**, and **MySQL**. Inspired by Shein's fast-fashion UX, styled in a bold pink/black palette. Built to run on free PHP hosting (InfinityFree, 000webhost, InfinityFree, or any standard Apache+PHP+MySQL host).

---

## 1. What's Included

- **Storefront**: homepage, product listing with filters/sort/search, product detail with gallery + reviews, cart, checkout (no payment gateway — order summary only), order confirmation & tracking, wishlist.
- **Auth**: registration, login, "remember me", forgot/reset password, customer dashboard (account info, address book, order history).
- **Admin panel**: separate admin login, dashboard with sales analytics, full product CRUD with image upload, order management with status updates.
- **Static pages**: About, Contact (with DB-backed form), FAQ (accordion), Shipping Info, Returns Policy, Terms & Conditions, Privacy Policy, 404.
- **Security**: prepared statements everywhere, CSRF tokens on every form, `password_hash()`/`password_verify()`, hardened session cookies, `.htaccess` protections.

---

## 2. File Structure

```
/laura
├── config/
│   ├── config.php          # site constants, session bootstrap
│   └── database.php        # PDO connection (EDIT YOUR DB CREDENTIALS HERE)
├── includes/
│   ├── functions.php       # helpers: cart logic, formatting, etc.
│   ├── auth.php            # login/session/remember-me logic
│   ├── csrf.php            # CSRF token helpers
│   ├── header.php / footer.php
│   └── product-card.php    # reusable product tile partial
├── admin/
│   ├── includes/admin-header.php / admin-footer.php
│   ├── login.php / logout.php
│   ├── dashboard.php
│   ├── products.php / product-form.php
│   └── orders.php / order-detail.php
├── assets/
│   ├── css/style.css       # storefront design system
│   ├── css/admin.css       # admin panel styles
│   ├── js/main.js          # nav, toasts, search, wishlist, modals
│   ├── js/product.js       # gallery swap
│   ├── js/admin.js         # image upload preview
│   └── images/products/    # placeholder SVG product images
├── index.php, shop.php, product.php, cart.php, checkout.php, ...
├── database.sql            # full schema + 22 sample products
└── .htaccess
```

---

## 3. Local Setup (XAMPP / MAMP / Laragon)

1. Copy the entire `laura/` folder into your server's web root (e.g. `htdocs/laura`).
2. Create a MySQL database (e.g. `laura_ecommerce`) via phpMyAdmin.
3. Import `database.sql` into that database.
4. Open `config/database.php` and set:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'laura_ecommerce');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
5. Visit `http://localhost/laura/index.php` in your browser.

---

## 4. Deploying to Free PHP Hosting (InfinityFree / 000webhost)

1. **Create your hosting account** and a MySQL database from the control panel. Note the **DB host** (often something like `sql200.infinityfree.com`, NOT `localhost`), database name, username, and password.
2. **Import the database**: open phpMyAdmin from your control panel → Import → choose `database.sql`.
3. **Upload files**: use the file manager or FTP (FileZilla) to upload everything inside `laura/` into your `htdocs` / `public_html` folder.
4. **Edit `config/database.php`** with the real host/db/user/pass from step 1.
5. **Set folder permissions**: make sure `assets/images/products/` is writable (usually `755` or `775`) so the admin panel can upload new product images.
6. **Change the demo passwords immediately** (see Security Notes below).
7. Visit your domain — you're live!

> **Note on `mail()`**: free hosts frequently disable or restrict PHP's `mail()` function. The "Forgot Password" flow already accounts for this — if email delivery fails, the reset link is also displayed directly on screen as a demo fallback (clearly labeled). For a real deployment, swap in an SMTP library or a transactional email API.

---

## 5. Demo Accounts

| Role     | Email             | Password      |
|----------|-------------------|---------------|
| Customer | demo@laura.com    | password123   |
| Admin    | admin@laura.com   | password123   |

Admin panel is at `/admin/login.php` (separate from the customer `/login.php`).

**⚠️ Change these passwords (or delete the demo accounts) before sharing your deployed link publicly.** To generate a new password hash, run this PHP snippet anywhere on your server temporarily:
```php
<?php echo password_hash('YourNewPassword123', PASSWORD_DEFAULT);
```
Then update the `password_hash` column for that user directly in phpMyAdmin.

---

## 6. Replacing Placeholder Images

All 22 sample products currently use generated SVG placeholder graphics in `assets/images/products/`. To use real photos:
- Go to **Admin → Products → Edit** on any product and upload new images (JPG/PNG/WEBP/SVG, 5MB max each) — they'll be appended automatically.
- Or replace the files directly in `assets/images/products/` and update the `images` column in the `products` table to match the new filenames.

---

## 7. Key Design Decisions (for your portfolio write-up)

- **PHP sessions, not JWT** — per spec, auth state lives server-side in `$_SESSION`, with a signed selector/validator "remember me" cookie pattern (not a raw token) to resist theft via database leaks.
- **PDO + prepared statements everywhere** — no raw string concatenation of user input into SQL, anywhere in the codebase.
- **CSRF tokens** on every state-changing form, verified via `hash_equals()`.
- **Progressive enhancement on cart/wishlist** — actions work via a normal POST + redirect even with JavaScript disabled; `main.js` intercepts those same forms with `fetch()` for a faster, toast-driven experience when JS is available.
- **No external PHP libraries or Composer dependencies** — keeps it compatible with restrictive free hosting environments that don't allow SSH/Composer.

---

## 8. Known Limitations (intentional, given "no payment integration" scope)

- Checkout does not process real payments — orders are stored as `pending` for admin review, matching the "order summary only" requirement.
- Email sending depends on the host's `mail()` support (see note above).
- Product images are demo SVG placeholders, not real photography.

---

Built as a complete, from-scratch reference implementation — every file is real, working code with no TODO placeholders.
