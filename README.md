# Freelancer Marketplace — WEB Lab Project

A simple freelance hiring portal built with **HTML, CSS, JavaScript, PHP (mysqli) and MySQL**.

## Features implemented
- Secure login & registration (`password_hash()` / `password_verify()`)
- Two roles: **Administrator** and **User** (a "User" can act as both a client who posts jobs and a freelancer who applies to jobs)
- Post jobs, apply to jobs, hire a freelancer, mark job completed, rate & review
- Automatic **★ Trusted Freelancer** badge after 5 completed jobs
- Portfolio management (add/edit/delete with image upload)
- Profile management (edit info, change password, upload profile picture)
- Search & filter (keyword, category, budget range) using prepared statements
- Dashboards with statistics for both Admin and User
- In-site notifications (bell dropdown + full inbox page)
- Dark mode toggle (saved in browser)
- Export platform report as PDF (print-to-PDF ready page)
- CRUD everywhere: jobs, applications, portfolio, users (admin), etc.
- CSRF protection, XSS-safe output (`htmlspecialchars` via `clean()`), prepared statements everywhere
- Responsive UI (mobile hamburger menu, responsive grids)

## 📸 Project Screenshots

### Homepage
![Homepage](screenshots/homepage.png)

### Login Page
![Login](screenshots/login.png)

### Register Page
![Register](screenshots/register.png)

### User Dashboard
![User Dashboard](screenshots/dashboard.png)

### Admin Dashboard
![Admin Dashboard](screenshots/admin-dashboard.png)

## Folder structure
```
freelancer-marketplace/
├── admin/            → admin panel pages
├── auth/              → login, register, logout
├── assets/            → css, js, images
├── config/db.php      → database connection
├── includes/          → shared header, footer, functions.php (helpers)
├── uploads/           → uploaded profile pictures & portfolio images
├── user/              → user-side pages (dashboard, jobs, portfolio, etc.)
├── database.sql       → database schema
├── setup_admin.php    → run ONCE to create default admin login
├── index.php          → public job browsing / landing page
└── dashboard.php       → redirects to admin or user dashboard
```

## How to run (XAMPP / WAMP / Laragon)

1. **Install a local server stack** if you don't have one: XAMPP (https://www.apachefriends.org) works on Windows/Mac/Linux.
2. **Copy the project folder** `freelancer-marketplace` into your server's web root:
   - XAMPP (Windows): `C:\xampp\htdocs\freelancer-marketplace`
   - XAMPP (Mac/Linux): `/Applications/XAMPP/htdocs/freelancer-marketplace` or `/opt/lampp/htdocs/freelancer-marketplace`
   - Laragon: `C:\laragon\www\freelancer-marketplace`
3. **Start Apache and MySQL** from the XAMPP/WAMP control panel.
4. **Create the database**:
   - Open `http://localhost/phpmyadmin`
   - Click **Import** → choose the `database.sql` file from the project → click **Go**.
   - This creates the `freelancer_marketplace` database with all tables.
5. **Check DB credentials** in `config/db.php` (defaults are `root` / empty password, which matches XAMPP's default — change only if your MySQL uses a different username/password).
6. **Create the default admin account** by visiting once in your browser:
   ```
   http://localhost/freelancer-marketplace/setup_admin.php
   ```
   This safely creates the admin login (email: `admin@fm.com`, password: `Admin@123`) with a properly hashed password.
   **Delete `setup_admin.php` after running it once**, for security.
7. **Open the website**:
   ```
   http://localhost/freelancer-marketplace/index.php
   ```
8. **Login as admin** using `admin@fm.com` / `Admin@123`, or click **Register** to create a normal user account.

## How to run with PHP's built-in server (no XAMPP)
If you have PHP and MySQL installed separately:
```bash
cd freelancer-marketplace
php -S localhost:8000
```
Then visit `http://localhost:8000/index.php`.
⚠️ Because internal links use the path `/freelancer-marketplace/...`, you'll get 404s with this method unless you also
run it from a folder mapped that way, or do a find-and-replace of `/freelancer-marketplace/` with an empty string across
the project. **Using XAMPP/WAMP/Laragon with the exact folder name `freelancer-marketplace` in htdocs is the easiest and
recommended option** — no path changes needed.

## Demo flow to test everything
1. Register two accounts (User A and User B).
2. Login as User A → Post a Job.
3. Login as User B → Browse Jobs → open the job → Apply with a proposal & bid.
4. Login as User A → My Jobs → View Applications → Hire User B.
5. Login as User A → My Jobs → Mark as Completed → Rate User B.
6. Repeat hiring/completing 5 times with User B as the freelancer to see the **★ Trusted Freelancer** badge unlock automatically.
7. Login as admin → check Admin Dashboard, Manage Users, Manage Jobs, Reports → Export as PDF.

## Notes
- All passwords are hashed with `password_hash()` (bcrypt) — never stored in plain text.
- All SQL queries use **prepared statements** (mysqli) to prevent SQL injection.
- All user-supplied output is escaped with `htmlspecialchars()` to prevent XSS.
- Every state-changing link/form includes a CSRF token check.
- The `admin` role lives in the same `users` table (a `role` column) rather than a separate `admin` table — a common,
  simpler design for small projects with only two roles. This can be split into a separate table later if required.
