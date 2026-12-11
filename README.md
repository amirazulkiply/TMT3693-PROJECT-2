# KrafBorneo — Member 1 Module (Authentication, Profile & Security)

**Branch:** `feat/m1-auth`  
**Owner:** Member 1 — Muhammad Afiqhaziq Bin Mohd Taufiq (`105145`)  
**Course:** TMT3693 / TMN3223 Web Application Development — Final Assessment  
**Stack:** Plain PHP 8.2+ (MVC, PDO prepared statements), MySQL / MariaDB (InnoDB), plain HTML5, CSS3 & JavaScript (`fetch()` AJAX)

> This branch contains **strictly Member 1's owned full-stack module** (Authentication, Profile, Security, Core MVC Foundation, Database Schema `01_users_auth.sql`, Automated 38-Check Verification Suite, and Architecture Diagram).

## Owned Files & Technical Scope

| Area | Files |
|---|---|
| Registration, sign-in & sign-out | `app/Controllers/AuthController.php`, `app/Views/auth/register.php`, `app/Views/auth/login.php` |
| Member dashboard, profile edit & password change | `app/Controllers/DashboardController.php`, `app/Controllers/ProfileController.php`, `app/Views/dashboard/member.php`, `app/Views/profile/edit.php` |
| Server-side 5-field validation & bcrypt (cost 12) | `app/Services/UserValidator.php` |
| Client-side regex validation, strength meter & `fetch()` login modal | `public/assets/js/auth.js`, `app/Views/layout.php` |
| Role-based access control (RBAC) & sessions | `app/Middleware/AuthMiddleware.php`, `app/Services/Auth.php`, `app/Core/Session.php`, `app/Controllers/PlaceholderController.php` |
| Central CSRF verification & security headers | `app/Core/Csrf.php`, `public/index.php`, `app/bootstrap.php` |
| Brute-force lockout (5 failures → 15-min HTTP 429) | `app/Services/LoginThrottle.php` |
| PDO prepared SQL model & database schema | `app/Models/User.php`, `app/Core/Database.php`, `database/01_users_auth.sql` |
| Core MVC router, views & editorial UI assets | `app/Core/*`, `app/helpers.php`, `app/routes.php`, `app/Views/home.php`, `public/assets/css/style.css`, `public/assets/fonts/*`, `public/assets/img/hero.webp` |
| Seeder, 38-check automated tests & architecture diagram | `database/seed_users.php`, `tests/run_m1_tests.php`, `docs/architecture_m1.png`, `.agents/*` |

## Run Locally & Verify (XAMPP / PHP 8.2+)

1. Start **MySQL** in XAMPP Control Panel.
2. Copy `.env.example` to `.env` (default XAMPP credentials: `DB_USER=root`, empty `DB_PASS`).
3. Create Member 1 tables (`users` & `login_attempts`):
   ```cmd
   mysql -u root < database\01_users_auth.sql
   ```
4. Seed the two lecturer test accounts:
   ```cmd
   php database/seed_users.php
   ```
   - **Administrator:** `admin@krafborneo.test` / `Kraf@Admin2026`
   - **Member:** `member@krafborneo.test` / `Kraf@Sarawak2026`
5. Start the PHP server:
   ```cmd
   php -S 127.0.0.1:8000 -t public public/index.php
   ```
   Open `http://127.0.0.1:8000`.
6. Run all 38 automated Member 1 checks (`F2`, `B1`, `S1`, `S2`, `X-a..X-g`) in a second terminal:
   ```cmd
   php tests/run_m1_tests.php http://127.0.0.1:8000
   ```

## Integration Contract for Members 2–7

- Register routes in `app/routes.php` and place numbered SQL migrations as `database/02_...sql` … `07_...sql`.
- Put `AuthMiddleware::requireLogin()` or `AuthMiddleware::requireRole('admin')` on the first line of every protected controller action (including JSON/AJAX endpoints).
- Include `<?= Csrf::field() ?>` in every POST form and send header `X-CSRF-Token` from `<meta name="csrf-token">` in every `fetch()` mutation request.
- Escape every dynamic HTML output with `e()`, run SQL exclusively through `Database::pdo()->prepare()`, and take `user_id` strictly from `Auth::user()`.
