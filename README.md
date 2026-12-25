CampusCare

A PHP 8 and MySQL/MariaDB campus complaint management system that allows students to submit, track, and receive updates on campus issues while administrators manage departments, categories, statuses, and notifications.

Live Demo: https://campuscare-demo.infinityfree.io/public/index.php

Repository: https://github.com/bshanto-02/campuscare

Features

Student Portal (student/): Register, log in, submit complaints with file attachments, view status updates, and receive notifications.

Admin Dashboard (admin/): Review and triage complaints across departments and categories, update complaint statuses, and post responses.

Security: PDO prepared statements, password_hash() authentication, session-based access control, and CSRF token protection.

Notifications & Audit Trail: Tracks status history (complaint_updates) and notifies users (notifications) on complaint progress.

Tech Stack

Backend: PHP 8+ (PDO)

Database: MySQL / MariaDB (InnoDB, utf8mb4_unicode_ci)

Frontend: HTML, CSS (assets/style.css)

Hosting: InfinityFree (Free Shared Hosting)

CI/CD: GitHub Actions (SamKirkland/FTP-Deploy-Action via FTPS)

Project Structure

campuscare/
├── admin/             # Admin dashboard & management pages
├── assets/            # Stylesheets and static assets
├── config/
│   └── db.php         # Database connection (excluded from GitHub Actions deploy)
├── includes/
│   └── auth.php       # Auth helpers, session handling, CSRF, base_url()
├── public/            # Entry points (index.php, login.php, register.php)
├── sql/
│   └── campuscare_db.sql
├── student/           # Student dashboard & complaint submission
├── uploads/           # Complaint attachments (protected & excluded from deploy)
└── .github/
    └── workflows/
        └── deploy.yml # Automated FTPS deployment to InfinityFree


Database Schema

The database contains 7 InnoDB tables:

departments

categories

users

complaints

complaint_attachments

complaint_updates

notifications

Local Setup (XAMPP)

Clone the repository into your XAMPP htdocs/ folder:

git clone https://github.com/bshanto-02/campuscare.git


Start Apache and MySQL in the XAMPP Control Panel.

Open phpMyAdmin (http://localhost/phpmyadmin) and import sql/campuscare_db.sql.

Update config/db.php with your local credentials (127.0.0.1, database campuscare_db, user root, password "").

Ensure base_url() in includes/auth.php returns '/campuscare/' . ltrim($path, '/').

Open http://localhost/campuscare/public/index.php in your browser.

Live Deployment (InfinityFree + GitHub Actions)

1. Database Setup

Create your MySQL database in InfinityFree Control Panel (prefixed as if0_43776556_campuscare_db).

Open phpMyAdmin for that database and import the schema without CREATE DATABASE or USE statements.

Update config/db.php locally with your assigned MySQL host (sql304.infinityfree.com), database name, username (if0_43776556), and hosting account password, then upload it manually to htdocs/config/db.php via File Manager.

Security Note: Never commit your real config/db.php password to a public GitHub repository. Keep it excluded in .github/workflows/deploy.yml.

2. GitHub Secrets

In Settings -> Secrets and variables -> Actions, add:

Secret Name

Value

FTP_HOST

ftpupload.net

FTP_USERNAME

Your InfinityFree FTP username

FTP_PASSWORD

Your InfinityFree FTP password

3. Routing Configuration

Since files are deployed directly to htdocs/, ensure base_url() in includes/auth.php returns '/' . ltrim($path, '/').

4. Auto-Deploy

Every push to main triggers .github/workflows/deploy.yml, syncing repository files to ./htdocs/ over FTPS while excluding .git/, config/db.php, sql/, and uploads/.

Default Admin Account

Email: admin@campuscare.edu.bd

Password: Generate and update the hash before production use:

php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT) . PHP_EOL;"


License

This project is open for educational and academic use.
