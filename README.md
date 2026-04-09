# CypherX IT Solutions — Full Stack Web Application

A complete business management system built with PHP 8.2 and PostgreSQL 16, integrated with M-Pesa Daraja API for payments.

## Tech Stack
- Backend: PHP 8.2, PostgreSQL 16
- Auth: JWT (firebase/php-jwt v7)
- Email: PHPMailer + Gmail SMTP
- Payments: M-Pesa Daraja API (STK Push)
- PDF: DomPDF
- Frontend: Vanilla HTML/CSS/JS

## Features
- 12-page frontend website
- Admin dashboard (18 pages) with revenue charts
- Client portal (12 pages) with M-Pesa payments
- REST API with JWT authentication
- Invoice PDF generation
- Email notifications + password reset
- File upload and download
- CSRF, brute force protection, session hardening

## Quick Setup
1. Clone the repo
2. Run: composer install
3. Copy .env.example to .env and fill in your values
4. Create PostgreSQL database: createdb cypherx
5. Run migrations: php database/migrate.php
6. Start server: php -S localhost:8080 router.php

## Project Structure
- public/admin     Admin dashboard pages
- public/portal    Client portal pages
- public/api       M-Pesa callback handler
- src/             PHP controllers, services, config
- views/           Layout templates
- database/        Migrations and seeder
- uploads/         User uploaded files

## Default Credentials (after seeding)
Admin: cyphervans@gmail.com / CypherX@Admin2025!
Change immediately after first login.

## License
Private — CypherX IT Solutions 2025

## Screenshots

### Homepage
![Homepage](screenshots/homepage.png)

### Admin Dashboard
![Admin Dashboard](screenshots/admin-dashboard.png)

### Admin Invoices
![Admin Invoices](screenshots/admin-invoices.png)

### Client Portal
![Client Portal](screenshots/client-portal.png)

### Portal Invoices
![Portal Invoices](screenshots/portal-invoices.png)

### Invoice PDF
![Invoice PDF](screenshots/invoice-pdf.png)

### Login Page
![Login Page](screenshots/login-page.png)
