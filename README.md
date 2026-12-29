# Liquor Master Portal

Centralized liquor catalog service for multiple client websites, with UPC/GTIN-based product lookup, API account validity/expiry checks, and API request logging.

## Project status and scope
- Repository: `liquor-Master-Portal`
- Current phase: backend/admin portal and API.
- Frontend: not in current scope; directory and route separation should be prepared for later.
- Admin HTML template: `html template/Admin-panel` (inspect before integration).
- Laravel application: `master-laravel/` (Laravel 13, PHP 8.3 or newer). Run all `composer`, `php artisan` and `npm` commands from that folder.
- Task checklist and progress: [`TODO.md`](TODO.md).

## Claude project files
Keep these documentation files at the repository root:

```text
liquor-Master-Portal/
├── CLAUDE.md
├── KNOWLEDGE_BASE.md
├── README.md
├── TODO.md
├── html template/
│   └── Admin-panel/                 # Supplied template source; do not modify
└── master-laravel/                  # Laravel application
```

- `CLAUDE.md` — instructions Claude must follow while working in this repository.
- `KNOWLEDGE_BASE.md` — project requirements, schema baseline, seed reference data, and unresolved decisions.
- `README.md` — human-facing project overview and setup/development guide.
- `TODO.md` — central development checklist, updated in every development session.

## Required application file destinations

```text
master-laravel/
├── app/
│   └── Http/
│       └── Controllers/
│           ├── Backend/             # Admin portal controllers
│           └── Frontend/            # Future frontend controllers (not current scope)
├── resources/
│   └── views/
│       ├── backend/                 # Admin portal Blade views
│       └── frontend/                # Future frontend Blade views (not current scope)
├── routes/
│   ├── portal.php                   # Admin portal routes
│   ├── frontend.php                 # Future frontend routes
│   └── api.php                      # API routes (or dedicated API file if needed)
└── database/
    ├── migrations/                  # Schema migrations
    └── seeders/                     # Department, category, brand, product and demo seeders
```

The supplied template source stays in `html template/Admin-panel/` at the repository root. The route files are registered in `master-laravel/bootstrap/app.php`:

| File | URL prefix | Route names | Middleware |
|---|---|---|---|
| `routes/portal.php` | `/admin` | `portal.*` | `web` |
| `routes/frontend.php` | none | `frontend.*` | `web` |
| `routes/api.php` | `/api` | set with the API contract | `api` |

## Main requirements
1. Catalog resources: departments, categories, brands, product families, product items, barcodes, and product item metadata.
2. API retrieval: product, brand, department, and category, each supporting single, multiple, and all retrieval modes.
3. Product API data includes family/item details, department, category, brand, and relevant images.
4. Multiple client/site API accounts with validity and expiry enforcement.
5. API request logging.
6. Spatie Media Library for centralized multi-image management on product families and product items.
7. Spatie Laravel Permission with roles: Super Admin, Admin, Staff.
8. Cache is configurable from the portal and disabled by default.
9. Database timestamps stored in UTC; portal timezone stored in DB and defaults to `America/Chicago`.
10. MySQL tables use InnoDB.

## Local setup
Requirements: PHP 8.3 or newer with the `pdo_mysql` and `pdo_sqlite` extensions, Composer 2, Node.js 22, and MySQL 8. Tests use an in-memory SQLite database.

1. Create an empty MySQL database, for example:

   ```sql
   CREATE DATABASE liquor_master_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Install the application:

   ```bash
   cd master-laravel
   composer install
   cp .env.example .env
   php artisan key:generate
   npm install
   npm run build
   ```

3. Set `DB_USERNAME` and `DB_PASSWORD` in `master-laravel/.env`. Never commit this file.
4. Create the tables and start the application:

   ```bash
   php artisan migrate
   php artisan db:seed
   php artisan portal:create-super-admin
   php artisan serve
   ```

   `db:seed` creates the roles. `portal:create-super-admin` asks for a name, email and password; there is no default account. Sign in at http://localhost:8000/admin. The health check is at `/up`.
5. Password reset emails are written to `storage/logs/laravel.log` until the `MAIL_*` values in `.env` point to a mail server. Reset links use `APP_URL`.

Run `npm run build` again after changing files in `resources/css` or `resources/js`, or keep `npm run dev` running while you work.

## Admin portal pages

| URL | Page | Access |
|---|---|---|
| `/admin/login` | Sign-in page | Guests |
| `/admin/forgot-password` | Request a password reset link | Guests |
| `/admin` | Dashboard | Signed-in users |
| `/admin/profile` | Own name and password | Signed-in users |
| `/admin/users` | Users and roles | `users.manage` (Super Admin) |
| `/admin/users/sign-ins` | Sign-in log | `users.manage` (Super Admin) |
| `/admin/preview` | Component samples | `APP_ENV=local` only |
| `/admin/preview/dashboard` | Dashboard without signing in | `APP_ENV=local` only |

- Styles and scripts: `resources/css/backend.css`, `resources/js/backend.js`.
- Reusable Blade components: `resources/views/backend/components/`, used as `<x-backend::name>`.
- Side menu and logo: `config/portal.php`. Set `PORTAL_LOGO` in `.env` to use another image from `public/`.

## Development commands
Run these from `master-laravel/`:

```bash
php artisan about
php artisan route:list
php artisan migrate:status
php artisan test
vendor/bin/pint --test
```

Do not run destructive commands such as `migrate:fresh`, `db:wipe`, or production seeding against a live database without explicit approval and a verified backup.

## Important source note
`ProductSeeder.php` has been supplied separately and is not in the application yet. It uses classes, a table and columns that `KNOWLEDGE_BASE.md` does not define. See module 23 in [`TODO.md`](TODO.md) before using it.

## Documentation
See:
- [`CLAUDE.md`](CLAUDE.md)
- [`KNOWLEDGE_BASE.md`](KNOWLEDGE_BASE.md)
- [`TODO.md`](TODO.md)
