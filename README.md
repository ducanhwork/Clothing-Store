# Clothing Store (PHP + MySQL)

A small ecommerce demo built with vanilla PHP, MySQL and HTML/CSS. It supports email verification, password reset, role-based access (user/admin), shopping cart and COD checkout, VNPay return handler, and a lightweight admin dashboard.

## Tech stack

- PHP 8 (XAMPP on Windows is fine)
- MySQL/MariaDB
- PHPMailer (SMTP over Gmail App Password)
- Plain HTML/CSS (no framework)

## Project URL

- Default base URL is defined as `http://localhost/project_thuc_tap/` (see `BASE_URL` in PHP files).

## Features

- User
  - Register with email verification (token) and login
  - Forgot password via email (HMAC token + expiry)
  - Browse products, add to cart, COD checkout, view orders and order details
- Admin
  - Dedicated dashboard `admin.php` (admin is redirected here after login)
  - Product management (CRUD): `admin_products.php`
  - Order management (status updates): `admin_orders.php`
  - User management (create user, change role, activate/deactivate): `admin_users.php`
  - Admin is blocked from checkout (management only)
- VNPay return handler (`vnpay_return.php`) updates order status and stores transaction id

## Quick start (Windows + XAMPP)

1. Install dependencies

- Install XAMPP (Apache + MySQL/MariaDB)
- Install Composer (https://getcomposer.org/)
- Install PHPMailer inside the project directory:

```bash
composer require phpmailer/phpmailer
```

2. Database

- Create database `clothing_store`
- Import your schema (phpMyAdmin → Import). Ensure tables: `users`, `user_verifications`, `products`, `orders`, `order_details`, `coupons`, `settings`.
- Foreign keys: `orders.user_id -> users.id`, `order_details.order_id -> orders.id`, `order_details.product_id -> products.id`

3. SMTP (email)

- Open `mail_config.php` and set:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);           // or 465 with 'ssl'
define('SMTP_ENCRYPTION', 'tls');   // 'tls' or 'ssl'
define('SMTP_USERNAME', 'your@gmail.com');
define('SMTP_PASSWORD', 'APP_PASSWORD_16_CHARS');
define('SMTP_FROM_EMAIL', 'your@gmail.com');
define('SMTP_FROM_NAME', 'Your Shop');
```

- Gmail requires 2‑Step Verification + App passwords: https://myaccount.google.com/apppasswords
- If Gmail blocks a new device, visit: https://accounts.google.com/DisplayUnlockCaptcha
- On XAMPP, enable `openssl` and `mbstring` in `php.ini` if needed.

4. Run

- Start Apache + MySQL
- Open `http://localhost/project_thuc_tap/`
- Register a user, verify by email, then login
- To promote an account to admin, set `role='admin'` in table `users`

## Important pages / files

- Public
  - `index.php` (home, search, pagination, add to cart)
  - `product_details.php` (product view)
  - `cart.php` (view/update cart)
  - `checkout.php` (COD checkout, user only)
  - `orders.php`, `order_details.php` (user orders)
  - `register.php`, `verify.php`, `login.php`, `simple_forgot_password.php` (auth flows)
  - `vnpay_return.php` (VNPay return handler)
- Admin
  - `admin.php` (dashboard + logout)
  - `admin_products.php`, `admin_orders.php`, `admin_users.php`
- Email config
  - `mail_config.php`

## Behavior & rules

- Admin login redirects to `admin.php` and cannot checkout (buttons hidden/blocked)
- Users must verify email to login
- Forgot password uses signed token (HMAC + expiry). Debug logs: `mail_error.log`
- Orders
  - `orders.order_id` is a public-facing number (generated as 5000 + id)
  - `vnpay_return.php` maps `vnp_TxnRef` (public id) back to `orders.id`

## Troubleshooting

- Gmail 535 authentication error → regenerate App Password; ensure TLS/SSL and port set; run DisplayUnlockCaptcha
- No emails → check `mail_error.log`; enable `openssl` & `mbstring` in `php.ini`
- Session/login issues → clear browser cookies; ensure `session.save_path` is writable

## Security notes (to improve)

- Migrate all queries to prepared statements (parameter binding)
- Add CSRF tokens for all POST forms (login, checkout, admin)
- Separate secrets into environment variables (e.g., `.env`) and never commit
- Add audit logs for admin updates and order lifecycle

## License

Internal demo. Use at your own risk.
