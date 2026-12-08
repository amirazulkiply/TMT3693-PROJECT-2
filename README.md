# TMT3693 / TMN3223 Web Application Development — Final Assessment

## Project: KrafBorneo — Sarawak Heritage Craft & Souvenir Online Store

A mock online store selling authentic Sarawak crafts (Pua Kumbu textiles, ethnic beadwork, rattan/bemban weavings, Borneo wood carvings, Sarawak pottery & corporate gift boxes), continuing Group 6's Project 1 Business Plan. Built with **plain PHP 8.2+ (MVC)**, **MySQL/MariaDB (InnoDB + PDO prepared statements)**, and **plain HTML5, CSS3 & JavaScript (Fetch/AJAX)**.

### 7-Member Equal Full-Stack Module Distribution

| Member | Git Branch | Module & Ownership | Status |
|---|---|---|---|
| **Member 1** — Muhammad Afiqhaziq (105145) | `feat/m1-auth` | Auth, Profile & Security (`AuthController`, `ProfileController`, `AuthMiddleware`, `UserValidator`, `users` & `login_attempts`) | **In Progress (~55%)** |
| **Member 2** | `feat/m2-catalog` | Catalog, Multi-Filter Search & Pagination (`categories`, `products`, `tags`, `product_tags`) | Planned |
| **Member 3** | `feat/m3-cart-ajax` | Interactive Cart & Student-Written `fetch()` AJAX (`carts`, `cart_items`, `cart_ajax.js`) | Planned |
| **Member 4** | `feat/m4-checkout` | Atomic Checkout (`SELECT ... FOR UPDATE`), Shipping Tiers & 5+2 Server Business Rules (`orders`, `order_items`) | Planned |
| **Member 5** | `feat/m5-admin-crud` | Admin Product/Category CRUD, Secure Image Upload & `audit_logs` | Planned |
| **Member 6** | `feat/m6-analytics` | Live Admin Analytics Dashboard, SQL Aggregates & 3 Chart.js Charts + 2 AJAX Filters | Planned |
| **Member 7** | `feat/m7-orders-receipt` | Order State Machine, Printable Receipt, Email Logger, Audit Explorer & HTTPS Deployment | Planned |

### Member 1 (`feat/m1-auth`) Progress Checklist (~55% Complete)

**Completed (Part 1 — Commits 1–8):**
- [x] Antigravity IDE security & code-style rules (`.agents/rules/*`) and viva/test workflows (`.agents/workflows/*`)
- [x] Normalized SQL schema `database/01_users_auth.sql` (`users` with lowercase email & 5-digit postcode constraints + `login_attempts`)
- [x] Core MVC stack (`app/Core/Config`, `Database` PDO real prepared statements, `Request`, `Response`, `Router`, `View`, `app/bootstrap.php` CSP & security headers)
- [x] Strict Session handler (`KBSESSID`, `HttpOnly`, `SameSite=Lax`, idle timeout) & central CSRF check on every POST (`public/index.php`)
- [x] Server-side 5-field `UserValidator` + bcrypt cost-12 password hashing + `User` PDO model
- [x] `Auth` service, `AuthMiddleware` RBAC guards, Registration + Form Login/Logout controllers & responsive KrafBorneo views
- [x] Client-side regex validation & live password strength meter (`public/assets/js/auth.js`)

**Remaining (Part 2 — Next Session):**
- [ ] `app/Services/LoginThrottle.php` (5 failed attempts -> 15-minute HTTP 429 lockout)
- [ ] `ProfileController::update()` & `ProfileController::changePassword()` POST handlers + full `views/profile/edit.php`
- [ ] `fetch('/login')` AJAX `<dialog>` modal in `layout.php` & `public/assets/js/auth.js`
- [ ] `PlaceholderController` RBAC probes (`/admin/*`, `/checkout`)
- [ ] `database/seed_users.php` & `tests/run_m1_tests.php` (38 automated checks + screenshots for F2, B1, S1, S2)

### Run Locally (XAMPP / PHP 8.2+)

1. Copy `.env.example` to `.env` (default XAMPP credentials: `root`, empty password).
2. Import Member 1 tables in MySQL/phpMyAdmin:
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root < database\01_users_auth.sql
   ```
3. Start the PHP built-in server:
   ```powershell
   C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
   ```
4. Open `http://localhost:8000` (and `/register`, `/login`).
