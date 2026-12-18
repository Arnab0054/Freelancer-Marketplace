# Freelancer Marketplace — Web Lab Project

A freelance hiring portal built with **HTML, CSS, JavaScript, PHP (mysqli), and MySQL**.

## Features Implemented

- Secure login and registration using `password_hash()` and `password_verify()`
- Two roles: **Administrator** and **User**
- Job posting, applications, freelancer hiring, job completion, ratings, and reviews
- Automatic **★ Trusted Freelancer** badge after 5 completed jobs
- Portfolio management with image uploads
- Profile management, password changes, and profile picture uploads
- Job search and filtering by keyword, category, and budget
- Admin and User dashboards with statistics
- In-site notifications
- Dark mode toggle
- PDF report export
- CRUD operations for jobs, applications, portfolios, and users
- CSRF protection and XSS-safe output
- Prepared SQL statements to help prevent SQL injection
- Responsive UI for mobile and desktop

## 📸 Project Screenshots

### 1. Homepage
![Homepage](screenshots/homepage.png)

### Login Page
![Login](screenshots/login.png)

### Register Page
![Register](screenshots/register.png)

### User Dashboard
![User Dashboard](screenshots/dashboard.png)

### Admin Dashboard
![Admin Dashboard](screenshots/admin-dashboard.png)

### Admin - Manage Users
![Admin Manage Users](screenshots/admin-manage-users.png)

### Admin - Manage Jobs
![Admin Manage Jobs](screenshots/admin-manage-jobss.png)

### Admin Profile
![Admin Profile](screenshots/admin-profile.png)

### Browse Jobs
![Browse Jobs](screenshots/browse-jobs.png)

### Apply for a Job
![Apply for a Job](screenshots/apply-for-job.png)

## 📁 Folder Structure

```text
freelancer-marketplace/
├── admin/              # Admin panel pages
├── auth/               # Login, registration, logout
├── assets/             # CSS, JavaScript, images
├── config/             # Database configuration
│   └── db.example.php  # Example database configuration
├── includes/           # Shared header, footer, helper functions
├── uploads/            # User profile and portfolio uploads
├── user/               # User dashboard and marketplace pages
├── screenshots/        # Project screenshots
├── database.sql        # Database schema
├── demo_data.sql       # Optional demo data
├── upgrade.sql         # Database upgrade script (if applicable)
├── index.php           # Public landing page
├── dashboard.php       # Dashboard redirect
└── README.md
```

## ⚙️ How to Run (XAMPP / WAMP / Laragon)

### Requirements

- PHP
- MySQL
- Apache Web Server
- XAMPP, WAMP, or Laragon
- Web browser

### Installation Steps

**1. Install XAMPP**

Download and install XAMPP from:

https://www.apachefriends.org/

**2. Copy the project**

Copy the `freelancer-marketplace` folder into your server's web root.

For XAMPP on Windows:

```text
C:\xampp\htdocs\freelancer-marketplace
```

**3. Start Apache and MySQL**

Open the XAMPP Control Panel and start both services.

**4. Create the database**

- Open `http://localhost/phpmyadmin`
- Create or import the database using `database.sql`.
- The database name used by this project is `freelancer_marketplace`.
- Import `demo_data.sql` only if you want the optional demo data.
- Use `upgrade.sql` only when upgrading an existing database that requires those changes.

**5. Configure database connection**

- Open the project's `config` folder.
- Copy `db.example.php` and rename the copy to `db.php`.
- Update the database host, username, password, and database name according to your local MySQL configuration.
- Keep your actual `db.php` private. It is excluded from Git.

**6. Admin Account Setup**

For security reasons, the admin setup script and default admin credentials are not included in this public repository.

Configure an administrator account using a secure local setup process before accessing the admin dashboard.

**7. Open the website**

Visit:

```text
http://localhost/freelancer-marketplace/index.php
```

Register a user account to explore the marketplace features.

## 🚀 PHP Built-in Server (Alternative)

If PHP and MySQL are installed separately, you can try:

```bash
cd freelancer-marketplace
php -S localhost:8000
```

Then visit:

```text
http://localhost:8000/index.php
```

Note: This project uses internal links with the `/freelancer-marketplace/` path. The built-in server may require URL path adjustments. Using XAMPP, WAMP, or Laragon with the exact project folder name is recommended.

## 🧪 Demo Flow

1. Register two user accounts.
2. Login as User A and post a job.
3. Login as User B and apply for that job.
4. Login as User A and review the applications.
5. Hire User B.
6. Mark the job as completed and rate the freelancer.
7. Repeat the process to test the Trusted Freelancer badge.
8. Access the Admin Dashboard with a properly configured administrator account.
9. Explore Manage Users, Manage Jobs, Reports, and PDF export.

## 🔐 Security Notes

- Passwords are hashed using `password_hash()`.
- Password verification uses `password_verify()`.
- SQL queries use prepared statements.
- User-supplied output is escaped using `htmlspecialchars()`.
- State-changing requests include CSRF token validation.
- Database credentials are kept in a private local configuration file.
- Default administrator credentials are not published in this repository.

## 🛠️ Technologies Used

- HTML5
- CSS3
- JavaScript
- PHP
- MySQL
- Bootstrap (if applicable)
- XAMPP

## 👨‍💻 Author

**Arnab**

GitHub: https://github.com/Arnab0054

---

⭐ If you find this project useful, consider giving the repository a star!
