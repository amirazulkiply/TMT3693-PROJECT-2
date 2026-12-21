# TMT3693 / TMN3223 Web Application Development — Final Assessment

## Project: KrafBorneo — Sarawak Heritage Craft & Souvenir Online Store

A mock online store selling authentic Sarawak crafts (Pua Kumbu textiles, ethnic beadwork, rattan/bemban weavings, Borneo wood carvings, Sarawak pottery & corporate gift boxes), continuing Group 6's Project 1 Business Plan. Built with **plain PHP 8.2+ (MVC)**, **MySQL/MariaDB (InnoDB + PDO prepared statements)**, and **plain HTML5, CSS3 & JavaScript (`fetch()` AJAX)**.

### 7-Member Equal Full-Stack Module Distribution

| Member | Git Branch | Module & Ownership | Status |
|---|---|---|---|
| **Member 1** — Muhammad Afiqhaziq (`105145`) | `feat/m1-auth` | Auth, Profile & Security (`AuthController`, `ProfileController`, `AuthMiddleware`, `UserValidator`, `LoginThrottle`, `users` & `login_attempts`) | **100% Complete (41/41 Checks Passed)** |
| **Member 2 — Anastasia Jyntang (`103315`)** | `feat/m2-catalog` | Catalog, Multi-Filter Search & Pagination (`categories`, `products`, `tags`, `product_tags`) | **100% Complete** |
| **Member 3** | `feat/m3-cart-ajax` | Interactive Cart & Student-Written `fetch()` AJAX (`carts`, `cart_items`, `cart_ajax.js`) | Planned |
| **Member 4** — Evalinda Miun (`104077`) | `feat/m4-checkout` | Atomic Checkout (`SELECT ... FOR UPDATE`), Shipping Tiers & 5+2 Server Business Rules (`orders`, `order_items`) | In Progress |
| **Member 5** | `feat/m5-admin-crud` | Admin Product/Category CRUD, Secure Image Upload & `audit_logs` | Planned |
| **Member 6** — Dayangku Siti Nurfatihah (`103835`)| `feat/m6-analytics` | Live Admin Analytics Dashboard, SQL Aggregates & 3 Chart.js Charts + 2 AJAX Filters | Planned |
| **Member 7** - Siti Nur Amira Binti Zulkiply (`107599`)| `feat/m7-orders-receipt` | Order State Machine, Printable Receipt, Email Logger, Audit Explorer & HTTPS Deployment | Planned |

### Member 1 (`feat/m1-auth`) — Complete Module Map

| Area | Files |
|---|---|
| Registration, login, logout | `app/Controllers/AuthController.php`, `app/Views/auth/register.php`, `app/Views/auth/login.php` |
| Profile edit & password change | `app/Controllers/ProfileController.php`, `app/Views/profile/edit.php` |
| Server-side 5-field rules, Malaysian mobile normalisation (`012-876 5432` -> `0128765432`) & bcrypt | `app/Services/UserValidator.php` |
| Client rules, strength meter, Show/Hide password button & `fetch()` login modal | `public/assets/js/auth.js`, `public/assets/css/style.css`, `app/Views/layout.php` |
| RBAC & session management | `app/Middleware/AuthMiddleware.php`, `app/Services/Auth.php`, `app/Core/Session.php` |
| Central CSRF & security headers | `app/Core/Csrf.php`, `public/index.php`, `app/bootstrap.php` |
| Brute-force lockout (5 fails / 15 min) | `app/Services/LoginThrottle.php`, table `login_attempts` |
| PDO prepared SQL & schema | `app/Models/User.php`, `app/Core/Database.php`, `database/01_users_auth.sql` |
| Protected placeholder routes | `app/Controllers/PlaceholderController.php`, `app/Views/dashboard/placeholder.php` |
| Seeder, automated tests & diagram | `database/seed_users.php`, `tests/run_m1_tests.php`, `docs/architecture_m1.png` |

### Member 2 ( `feat/m2-catalog` ) — Complete Module Map

| Area | Files |
| --- | --- |
| Product catalog listing & pagination | `app/Controllers/CatalogController.php`, `app/Views/catalog/index.php` |
| Multi-filter search & sorting engine | `app/Services/SearchService.php` |
| Single product detail view & tags | `app/Controllers/CatalogController.php`, `app/Views/catalog/show.php` |
| Homepage hero, categories & featured crafts | `app/Controllers/HomeController.php`, `app/Views/home.php` |
| Catalog & homepage CSP-compliant styling | `public/assets/css/catalog.css`, `app/Views/layout.php` |
| Catalog routes & navigation links | `app/routes.php` |
| Categories, products, tags & `.webp` seed mapping | `database/02_catalog_seed.sql`, `public/assets/img/product-01.webp` .. `product-20.webp` |

### Run Locally & Verify (XAMPP / PHP 8.2+)

1. Start **MySQL** in XAMPP Control Panel.
2. Copy `.env.example` to `.env` (default XAMPP credentials: `root`, empty password, `DB_NAME=krafborneo`).
3. Create all 12 tables (users, login_attempts, categories, products, tags, product_tags, carts, cart_items, orders, order_items, audit_logs, email_notifications) and load the 20-product catalogue:
   ```powershell
   Get-Content database\schema.sql -Raw | C:\xampp\mysql\bin\mysql.exe -u root
   Get-Content database\02_catalog_seed.sql -Raw | C:\xampp\mysql\bin\mysql.exe -u root
   ```
   Both files are safe to run again. `schema.sql` is the single source of truth; the numbered files (`01_users_auth.sql`, `04_orders_checkout.sql`, `02_email_notifications.sql`) create the same tables with the same column types for members who set up module by module.
4. Seed the two lecturer test accounts:
   ```powershell
   C:\xampp\php\php.exe database\seed_users.php
   ```
   - **Administrator:** `admin@krafborneo.test` / `Kraf@Admin2026`
   - **Member:** `member@krafborneo.test` / `Kraf@Sarawak2026`
   *(Change passwords before live production deployment and write final accounts in the submission package.)*
5. Start the site:
   ```powershell
   C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
   ```
   Open `http://localhost:8000`.
6. Run all 41 automated Member 1 security & functional checks (in a second terminal):
   ```powershell
   C:\xampp\php\php.exe tests\run_m1_tests.php http://localhost:8000
   ```

### Store verification and hosting

Run the integration suite only against a **fresh disposable local database** with the sample accounts above. It creates test users, product images, audit entries and simulated orders. Keep it off the hosted store.

```powershell
C:\xampp\php\php.exe tests\run_store_tests.php http://localhost:8000 --disposable
```

- Serve the app at the domain root. Use the existing root and public rewrite files for shared hosting, or point the document root at `public/`.
- Keep the host's existing database credentials. The store uses the 12 tables in `database/schema.sql`. Analytics at `/admin/analytics` reads them directly. No separate SQL views or reimport are required for an existing install with this schema.
- If checkout on the host says "Unable to complete checkout. Please try again.", the host database was built from the older November schema. Open phpMyAdmin, select the store database, and run `database/05_repair_live_orders.sql` in the SQL tab. It only adds the missing order columns and the `email_notifications` table, and it is safe to run again. The exact error is written to `storage/logs/app.log`.
- Give PHP write access to `public/assets/uploads/products/` for new product photos. Keep those files when deploying. The catalogue seed inserts sample filenames without overwriting existing uploads.
- After a push to `main`, check the **Deploy to InfinityFree** run in GitHub Actions. Check the catalogue, bag and checkout on the host before the demo.

### Plugging In Members 2–7

- Add routes in `app/routes.php`, controllers in `app/Controllers/`, views in `app/Views/`, and numbered SQL migrations (`02_...sql` … `07_...sql`).
- Place `AuthMiddleware::requireLogin()` or `AuthMiddleware::requireRole('admin')` on the **first line** of every protected controller action (including `fetch()` JSON endpoints).
- Include `<?= Csrf::field() ?>` in every POST `<form>`, and send header `X-CSRF-Token` from `<meta name="csrf-token">` on every `fetch()` mutation request.
- Escape every HTML value with `e()`, use PDO prepared statements only, and read the active user ID strictly from `Auth::user()`.

### Shared Editorial Design & HTML Templates (`frontend/`)

- **Shared Assets (`public/assets/`):** Local **Instrument Serif** & **DM Sans** fonts (`public/assets/fonts/`, SIL Open Font License 1.1) and all 20 studio WebP craft photos (`public/assets/img/hero.webp`, `product-01.webp` … `product-20.webp`) are ready for every member's PHP views.
- **Standalone HTML Reference Layouts (`frontend/`):** Double-click `frontend/index.html` in any browser (no PHP/XAMPP required) to preview or reuse the exact editorial markup and CSS classes for Catalogue (`catalog.html`, `product.html`), Bag (`cart.html`), Checkout (`checkout.html`), Orders & Receipt (`orders.html`), and Admin Analytics/CRUD (`admin.html`).
