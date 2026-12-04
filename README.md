# PPTI Academic Platform

Internal academic administration web application for managing PPTI students, lecturers, course records, grades, and audit trails.

> Looking for a walkthrough with annotated screenshots? See the **[User Guide (EN)](docs/USER_GUIDE.md)** or download the **[Panduan Pengguna PDF (ID)](docs/Panduan_Pengguna_PPTI_Academic_Platform.pdf)**.

## Features

- **Students**
  - Searchable directory with multi-select filters (batch, status, GPA range) and dynamic status summary counts (`Active`, `Graduated`, `Inactive`, `Dropout`).
  - Detailed student profiles with academic history, semester & cumulative GPA, status reasons, graduation date, and graduation honors (`Cum Laude`, `Magna Cum Laude`, `Summa Cum Laude`).
  - Individual and bulk profile photo uploads, plus selectable CSV exports.
- **Lecturers**
  - Searchable directory with multi-batch assignments, JJA, latest education, job start date, and `Active` / `Inactive` status reasons.
  - Lecturer profiles featuring IKADQ KPI averages and a linked course history table, plus profile photo management and CSV exports.
- **Course Records**
  - Manage course offerings across academic periods, batches, and lecturers, including enrolled students, grades, in-record student search, and CSV exports.
- **Input Data & CSV Import**
  - Manual creation forms alongside a preview-and-commit CSV importer (with downloadable templates) for students, lecturers, courses, course records, grades, and lecturer performance.
- **Audit Logs**
  - Tracks create, update, delete, and photo changes across records with filtering, search, and CSV export.
- **Admin Account Management**
  - Authenticated admin dashboard with password, display name, and profile photo settings, plus an Artisan command for provisioning new admins.

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13
- **Frontend:** Blade, Tailwind CSS v4, Vite, Vanilla JS
- **Database:** MySQL (or SQLite for local development / testing)
- **Tooling:** PHPUnit 12, Laravel Pint

## Getting Started

### Prerequisites

- PHP 8.3 or higher
- Composer
- Node.js & npm
- MySQL or SQLite

### Installation

1. Clone the repository and install dependencies:

   ```bash
   composer install
   npm install
   ```

2. Create your environment file and generate an application key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Configure your database connection in `.env`, then run migrations (and optionally seed sample data):

   ```bash
   php artisan migrate
   # Optional sample data:
   php artisan db:seed
   ```

4. Create an admin account:

   ```bash
   php artisan admin:create
   ```

5. Build frontend assets or start the local development server:

   ```bash
   npm run build
   # Or run Laravel + Vite together in development:
   composer run dev
   ```

## Testing & Formatting

Run the test suite (uses SQLite in-memory database):

```bash
php artisan test
```

Format PHP code with Laravel Pint:

```bash
vendor/bin/pint
```
