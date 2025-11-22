# CapitalMetric Backend Test (Laravel)

This is the PHP Laravel backend for the CapitalMetric Backend. It uses **SQLite** for local development and supports transaction management with idempotency, wallets, and users.

---

## Requirements

-   PHP 8.4+
-   Composer
-   SQLite
-   Node.js & npm (optional if using frontend)
-   Git

---

## Setup Instructions

### 1. Clone the repository

```bash
git clone <repository-url>
cd <repository-folder>
```

### 2. Install dependencies

```bash
composer install
```

### 3. Environment setup

Copy the example `.env` file:

```bash
cp .env.example .env
```

### 4. Configure SQLite database

1. **Create an SQLite file** anywhere on your system, e.g.,

```bash
touch /absolute/path/to/database.sqlite
```

2. **Update your `.env` file**:

```env
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database.sqlite
```

> **Important:** SQLite requires an **absolute path**. Relative paths may not work.

### 5. Generate application key

```bash
php artisan key:generate
```

### 6. Run migrations and seeders

```bash
php artisan migrate
php artisan db:seed
```

> This will create all tables (`users`, `wallets`, `transactions`, etc.) and seed sample data if seeders exist.

### 7. Serve the application

```bash
php artisan serve
```

By default, the app will run on `http://127.0.0.1:8000`.

---

## Running Tests

```bash
php artisan test
```

---

## Notes

-   Ensure your SQLite file is **writable** by your web server/PHP process.
-   If you change the SQLite path, update `.env` accordingly and re-run migrations.
-   For production, consider using MySQL or PostgreSQL instead of SQLite.

---

## Contact

For any issues, please open an issue on the repository or contact the maintainer.
