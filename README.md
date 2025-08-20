# Clothing Store (PHP + MySQL)

A small ecommerce system built with vanilla PHP, MySQL and HTML/CSS. It supports email verification, password reset, role-based access (user/admin), shopping cart and COD checkout, VNPay return handler, and a lightweight admin dashboard.

## 1) Tech stack

- PHP 8 (XAMPP on Windows is fine)
- MySQL/MariaDB
- PHPMailer (SMTP via Gmail App Password)
- Plain HTML/CSS (no framework)

Default base URL is `http://localhost/project_thuc_tap/` (see `BASE_URL` constants).

## 2) Architecture overview

- Session-based authentication (no framework)
- PHPMailer for outbound emails; debug written to `mail_error.log` when sending fails
- VNPay return endpoint updates order status and stores transaction id
- Role-based access:
  - User: browse, add to cart, checkout, view orders, profile
  - Admin: redirects to dashboard after login; cannot checkout; can manage products, orders, users

## 3) Features

- Authentication
  - Register with email verification token (`user_verifications`), confirm via link
  - Login; blocks when email not verified
  - Forgot password (HMAC token with expiry; sends email)
- Catalog & cart
  - Search + pagination on `index.php`
  - Session cart (size/color/quantity)
- Checkout
  - COD checkout (`checkout.php`) for users only; admins are blocked
  - Saves `orders` and `order_details`; public order code `orders.order_id = 5000 + id`
- Orders
  - `orders.php` (listing), `order_details.php` (line items and totals)
- Admin
  - `admin.php` dashboard with links + logout
  - `admin_products.php` (CRUD), `admin_orders.php` (status updates), `admin_users.php` (create, change role, activate/deactivate)

## 4) Folder structure (key files)

- index.php, product_details.php, cart.php, checkout.php
- register.php, verify.php, login.php, simple_forgot_password.php
- orders.php, order_details.php
- vnpay_return.php
- admin.php, admin_products.php, admin_orders.php, admin_users.php
- profile.php (user info + change password)
- mail_config.php (SMTP settings)
- images/product/\* (product images)

## 5) Database schema (essentials)

- users
  - id INT PK, username, email (unique), password (bcrypt), role ENUM('user','admin'), created_at TIMESTAMP
  - optional columns: email_verified TINYINT(1) default 0, active TINYINT(1) default 1
- user_verifications
  - id PK, user_id FK→users.id, token VARCHAR(128) UNIQUE, expires_at DATETIME, verified_at DATETIME NULL, created_at
- products
  - id PK, name, price DECIMAL(10,2), image, category, color, size, product_details TEXT
- orders
  - id PK (internal), order_id INT UNIQUE (public code), order_date DATE, user_id FK, customer_name, customer_email, customer_address, total DECIMAL(10,2), status VARCHAR/ENUM, vnpay_transaction_id VARCHAR(64) NULL
- order_details
  - id PK, order_id FK→orders.id, product_id FK→products.id, quantity INT, price DECIMAL(10,2), name, image
- coupons
  - coupon_id PK, CODE VARCHAR, discount INT, expiry_date DATE
- settings
  - setting_id PK, vnpay_tmncode, vnpay_hashsecret, vnpay_url, zalo_chat_url

Relationships:

- orders.user_id → users.id
- order_details.order_id → orders.id
- order_details.product_id → products.id

## 6) Setup guide (Windows + XAMPP)

1. Install XAMPP (Apache + MySQL) and Composer
2. Clone/copy source into `C:\xampp\htdocs\project_thuc_tap`
3. Install PHPMailer in the project directory
   - composer require phpmailer/phpmailer
4. Create DB `clothing_store` and import your schema via phpMyAdmin
5. Configure SMTP in `mail_config.php` (Gmail App Password) and enable `openssl`, `mbstring` in `php.ini`
6. Start Apache + MySQL → open `http://localhost/project_thuc_tap/`

Admin account: set a user row `role='admin'` directly in `users`.

## 7) Email flows

- Registration: generates random token (bin2hex(random_bytes(32))) in `user_verifications`, sends verification link; link valid 24h
- Forgot password: signs `username|exp` with HMAC-SHA256 using `settings.vnpay_hashsecret`, TTL 60 minutes; logs send errors to `mail_error.log`

## 8) VNPay return

- Endpoint `vnpay_return.php` reads `vnp_TxnRef` (public order_id), maps back to `orders.id`, verifies secure hash, updates `orders.status` and `vnpay_transaction_id`, then optionally emails user

## 9) Behavior & rules

- Admin redirects to dashboard after login and is blocked from checkout (buttons hidden/guarded routes)
- Users must verify email to login; otherwise message is shown on `login.php`
- Public order code (`orders.order_id`) is displayed to users; internal `orders.id` is used for joins

## 10) Testing checklist

- Registration → receives verification email → verified → login OK
- Login as admin → redirects to `admin.php`; checkout button hidden/blocked
- Add products to cart → checkout COD → order appears in `orders.php` and details correct
- Forgot password → receives email → can reset with valid token; invalid/expired token blocked
- VNPay sandbox return → `vnpay_transaction_id` saved and status updated

## 11) Troubleshooting

- Gmail 535 error: regenerate App Password; confirm TLS/SSL and port; run DisplayUnlockCaptcha
- No emails: check `mail_error.log`; enable `openssl` & `mbstring`; verify firewall not blocking 587/465
- Sessions not persisting: ensure `session.save_path` writeable; clear browser cookies
- SQL errors in admin tables: verify table/column names match schema above

## 12) Security hardening (recommended)

- Convert all SQL to prepared statements; use least privileges for DB user
- Add CSRF tokens to all POST forms (login, checkout, admin actions)
- Move secrets to environment variables (`.env`) and never commit real credentials
- Add server-side validation for all inputs; add audit log for admin changes

## 13) Roadmap / nice-to-have

- Pagination and filters for admin tables; image upload with validation
- Inventory control; order status workflow with timestamps
- Payment integration end-to-end (create VNPay order request)
- Email templates and queue/retry mechanism

## License

Internal demo. Use at your own risk.
