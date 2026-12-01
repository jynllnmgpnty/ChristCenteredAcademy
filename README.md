# Christ Centered Academy of Lipa City Inc. (CCA) — Web Application & Portal System

![Laravel 12](https://img.shields.io/badge/Laravel-12.0-FF2D20?style=for-the-badge&logo=laravel)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php)
![Supabase PostgreSQL](https://img.shields.io/badge/Supabase-PostgreSQL-3ECF8E?style=for-the-badge&logo=supabase)
![Render](https://img.shields.io/badge/Render-Docker%20Deploy-46E3B7?style=for-the-badge&logo=render)
![Vite](https://img.shields.io/badge/Vite-7.0-646CFF?style=for-the-badge&logo=vite)
![Tailwind CSS v4](https://img.shields.io/badge/Tailwind-v4.0-06B6D4?style=for-the-badge&logo=tailwindcss)

---

## About the System

The **Christ Centered Academy of Lipa City Inc. (CCA) Portal System** is an all-in-one web platform built for **Christ Centered Academy of Lipa City Inc.** (Lipa City, Batangas, Philippines).

The system unifies a public marketing website, dynamic Content Management System (CMS), School Information System (SIS), Learning Management System (LMS), Financial Ledger, Document Request Desk, AI Assistant Chatbot, and multi-portal access for **Administrators**, **Teachers**, **Students**, and **Parents**.

### Key System Highlights & Features

* **Public Website & CMS:** Interactive landing pages (Home, About Us, Programs, Admissions, Contact, Announcements) powered by an in-app Content Management System (CMS).
* **AI Assistant Chatbot:** Public-facing query assistant answering visitor questions regarding tuition, schedules, admissions, and school policies, with query logging and sentiment tracking.
* **Student Information System (SIS):** Student records, grade level tracking, parent-student relationships, and bulk Excel/CSV import capabilities (`StudentsImport`).
* **Teacher Portal & Grade Encoding Engine:** Grade encoding (Q1–Q4) with automated final mark computation, Excel grade sheet export/import (`GradesImport`), and online assignment management.
* **Student Portal:** Centralized view for enrolled classes, quarterly gradebook, timetables, homework uploads, statement of account, and online document requests.
* **Parent Portal:** Multi-child academic progress tracking, report card downloads, financial payment records, direct messaging with teachers, and feedback submission with sentiment analysis.
* **Finance & Billing Engine (`FinanceEngine`):** Tuition fee breakdowns, payment processing, student ledger tracking, payment receipts, and collection analytics.
* **Document Request Desk:** Service desk processing student & parent requests for Form 137, Report Cards, Good Moral Certificates, and Certificates of Enrollment.
* **Executive Analytics & Audit Trails:** Dashboards displaying population metrics, revenue performance, parent feedback sentiment trends, and audit logs (`AuditLogger`).

---

## Technology Stack

* **Backend Framework:** [Laravel 12.0](https://laravel.com/) (PHP 8.3+)
* **Database Engine:** [Supabase](https://supabase.com/) (Managed PostgreSQL)
* **Cloud Hosting:** [Render](https://render.com/) (Docker Web Service via `Dockerfile` & `render.yaml`)
* **Frontend Assets & Styling:** [Vite 7](https://vitejs.dev/), [Tailwind CSS v4](https://tailwindcss.com/), Blade Templates, [iziToast](https://izitoast.marcelodolza.com/)
* **Spreadsheet Processing:** `maatwebsite/excel` (Excel/CSV Data Import & Export)

---

## Local Development Setup

### Prerequisites

1. **Git**
2. **PHP >= 8.2** (with `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `curl`, `gd`, `zip`, `bcmath`, `gmp`, `intl` extensions enabled)
3. **PostgreSQL / Supabase** (a Supabase project database or local PostgreSQL instance)
4. **Composer**
5. **Node.js >= 18.0** & **npm**

### Step 1: Install Dependencies

```bash
composer install
npm install
```

### Step 2: Configure Environment & Supabase PostgreSQL

```bash
cp .env.example .env
php artisan key:generate
```

Open `.env` and configure your Supabase PostgreSQL connection (either via `DB_URL` or discrete credentials):

```env
DB_CONNECTION=pgsql
DB_URL="postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:5432/postgres?sslmode=require"
DB_SSLMODE=require
```

> **Note:** Use Supabase's **Session Pooler** URI (port `5432`) for IPv4 compatibility and full PostgreSQL native prepared-statement support.

### Step 3: Run Migrations & Seed Demo Data

```bash
php artisan migrate:fresh --seed
```

### Step 4: Start the Development Server

```bash
composer run dev
```

Or in separate terminals:

```bash
php artisan serve
npm run dev
```

Visit `http://127.0.0.1:8000`.

---

## Deploying to Render with Supabase

This repository includes a production `Dockerfile`, `docker/entrypoint.sh`, and `render.yaml` Blueprint for Render.

1. **Create a Supabase Project:**
   - In Supabase, go to **Connect** (or **Project Settings → Database**) and copy the PostgreSQL connection string (`URI`).
   - Use the **Session Pooler** URI (port `5432`) with `?sslmode=require` (recommended for IPv4 compatibility and full PostgreSQL native prepared-statement support).
2. **Deploy on Render:**
   - Connect your GitHub repository in Render as a **Blueprint** (`render.yaml`) or **Web Service (Docker)**.
   - Set the required environment variables in Render:
     - `APP_KEY` — generate locally with `php artisan key:generate --show`
     - `APP_URL` — your Render service URL (e.g. `https://christ-centered-academy.onrender.com`)
     - `DB_URL` — your Supabase PostgreSQL connection string
     - Optional integration keys: `GEMINI_API_KEY`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`
3. **Database Migrations & Seeding:**
   - With `RUN_MIGRATIONS_ON_BOOT=true` (configured in `render.yaml`), migrations run automatically on container startup.
   - To seed initial accounts/CMS data after the first deploy, run `php artisan db:seed --force` from the Render Shell.

---

## Default Demo Login Credentials

After running `php artisan migrate:fresh --seed`:

| Portal Role | Email Address | Default Password | Access URL |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@ccalipacity.edu.ph` | `password` | `/login` |
| **Teacher** | `ana.reyes@ccalipacity.edu.ph` | `password` | `/login` |
| **Student** | `student@ccalipacity.edu.ph` | `password` | `/login` |
| **Parent** | `parent@ccalipacity.edu.ph` | `password` | `/login` |

---

## Useful Commands

* **One-Click Setup:** `composer run setup`
* **Run Tests:** `php artisan test`
* **Build Production Assets:** `npm run build`
* **Clear Caches:** `php artisan optimize:clear`

---
*Maintained by Christ Centered Academy of Lipa City Inc.*
