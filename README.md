# Liquor Master Portal

Centralized liquor catalog service for multiple client websites, with UPC/GTIN-based product lookup, API account validity/expiry checks, and API request logging.

## Project status and scope
- Repository: `liquor-Master-Portal`
- Current phase: backend/admin portal and API.
- Frontend: a Coming Soon page at `/`. The full website is not in current scope.
- Views: Laravel Blade only. No React, Vite, Node.js or asset build step.
- Admin HTML template: `html template/Admin-panel` (inspect before integration).
- Laravel application: `master-laravel/` (Laravel 13, PHP 8.3 or newer). Run all `composer` and `php artisan` commands from that folder.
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
| `routes/portal.php` | `/portal` | `portal.*` | `web` |
| `routes/frontend.php` | none | `frontend.*` | `web` |
| `routes/api.php` | `/api/v1` | `api.v1.*` | `api` (request log, key check, limits of the key) |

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
Requirements: PHP 8.3 or newer with the `pdo_mysql`, `pdo_sqlite`, `gd` (with WebP), `exif` and `fileinfo` extensions, Composer 2, and MySQL 8. Tests use an in-memory SQLite database.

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
   ```

3. Set `DB_USERNAME` and `DB_PASSWORD` in `master-laravel/.env`. Never commit this file.
4. Create the tables and start the application:

   ```bash
   php artisan migrate
   php artisan db:seed
   php artisan storage:link
   php artisan portal:create-super-admin
   php artisan serve
   ```

   `db:seed` creates the roles with their permissions and the initial departments, categories and brands. Running it again adds only what is missing and keeps your changes. For 162 sample products, also run `php artisan db:seed --class=ProductSeeder`; see Sample products below. For sample users, see Sample users below. `portal:create-super-admin` asks for a name, email and password; there is no default account. Sign in at http://localhost:8000/portal. The health check is at `/up`.
   `storage:link` makes uploaded images reachable at `/storage`. Run it once on every server.
5. For images larger than PHP's default of 2 MB, set `upload_max_filesize = 10M`, `post_max_size = 64M` and `memory_limit = 256M` in `php.ini`, then restart PHP. The upload pages show the limit that applies.
6. Password reset emails are written to `storage/logs/laravel.log` until the `MAIL_*` values in `.env` point to a mail server. Reset links use `APP_URL`.

Styles and scripts are plain files in `public/css` and `public/js`. Changes show after a page reload. If you installed an earlier version, you can delete the leftover `node_modules/` and `public/build/` folders.

## Updating a server
The web address must point to `master-laravel/public`, never to a folder above it. Otherwise visitors can open `.env`.

After getting the new code, run in `master-laravel/`:

```bash
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
php artisan optimize
```

`optimize:clear` must come first: with a configuration saved before the update, new settings are missing. Run other commands that an update asks for just before `optimize`. Then use Clear cache on the Settings page.

Keep `APP_KEY` in `.env` the same, and in your backups. It encrypts the API keys that the portal can show. After a change, client websites keep working, but Show key and Copy key no longer work for the keys made before it. To avoid that, put the old value in `APP_PREVIOUS_KEYS` in `.env`. If the old value has leaked, replace the API keys instead.

## Admin portal pages

| URL | Page | Access |
|---|---|---|
| `/portal/login` | Sign-in page | Guests |
| `/portal/forgot-password` | Request a password reset link | Guests |
| `/portal` | Dashboard: catalog numbers, what needs attention, active client websites and newest API requests | Signed-in users; catalog parts need `catalog.view`, website and request parts `clients.manage` (Admin) |
| `/portal/profile` | Own name and password | Signed-in users |
| `/portal/users` | Users and roles | `users.manage` (Super Admin) |
| `/portal/users/sign-ins` | Sign-in logs | `users.manage` (Super Admin) |
| `/portal/departments` | Departments | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/categories` | Categories | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/brands` | Brands and their logos | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/products` | Product families | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/products/{family}` | Product page: content, images and sizes of a product family, saved without a page reload | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/products/{family}/images` | Images of a product family | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/products/{family}/items` | Items (sizes and packs) of a product family | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/products/{family}/items/{item}/barcodes` | Barcodes of an item | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/products/{family}/items/{item}/images` | Images of an item | `catalog.view` to see (Staff), `catalog.manage` to change (Admin) |
| `/portal/search` | Search by name, UPC or GTIN | `catalog.view` (Staff, Admin) |
| `/portal/api-clients` | Client websites and their API keys | `clients.manage` (Admin); only a Super Admin can delete a website or a key |
| `/portal/api-keys` | API keys of all client websites: search by label, filter by status, show and copy keys, edit labels, pause, resume, cancel and delete | `clients.manage` (Admin) |
| `/portal/api-logs` | API request log with filters | `clients.manage` (Admin) |
| `/portal/settings` | Timezone, cache management and automatic cleanup of the sign-in logs | `settings.manage` (Admin) |
| `/portal/preview` | Component samples | `APP_ENV=local` only |
| `/portal/preview/dashboard` | Dashboard without signing in | `APP_ENV=local` only |

- Styles and scripts: `public/css/backend.css`, `public/js/backend.js`, `public/js/product-page.js` on the product page, `public/js/editor.js` for the text editor, `public/js/settings.js` on the Settings page, `public/js/api-keys.js` where API keys are listed, and `public/js/live-list.js` on lists with live search. The Settings page and these lists use jQuery, from `public/js/vendor/`. The Coming Soon page uses `public/css/frontend.css`. Fonts are in `public/fonts/`.
- Live search: departments, categories, brands, product families, client websites, the request log, users and the sign-in log update without a page reload. For a new list, give `<x-backend::filters>` a `suggestions` address, put the rows in a `_results` view inside `<x-backend::list-results>`, and use the `RespondsWithLists` trait with a request class from `app/Http/Requests/Backend/Lists/`.
- Reusable Blade components: `resources/views/backend/components/`, used as `<x-backend::name>`.
- Images and brand logos are in the `media` table. Their smaller versions, which websites get, are in `storage/app/public`. The uploaded originals are in `storage/app/private`, because a photo can contain the location where it was taken. Include both folders in backups. Limits: `images` in `config/portal.php`. Set `MEDIA_DISK` in `.env` to use another public disk from `config/filesystems.php`. That applies to new images only. `MEDIA_ORIGINALS_DISK` is the disk for the originals and must not be public. After an update from a version that kept originals in `storage/app/public`, run `php artisan portal:protect-originals` once.
- Browsers refuse inline scripts and `onclick` attributes on every page (`app/Http/Middleware/SecurityHeaders.php`), so put scripts in `public/js/`. A script, style or font from another website must be added there first.
- A new portal route must be added to `tests/Feature/Portal/RoleAccessTest.php`, which requests every route as every role.
- Side menu and logo: `config/portal.php`. Set `PORTAL_LOGO` in `.env` to use another image from `public/`.

## API for client websites

Read-only, under `/api/v1`. The full contract is in [`KNOWLEDGE_BASE.md`](KNOWLEDGE_BASE.md) section 12.

1. Add the website in the portal under Client websites and create an API key with a label. A key can be paused and resumed later; a paused key gets the error `key_paused` (403).
2. Send the key from the website's own server:

   ```bash
   curl -H "Authorization: Bearer lmp_..." http://localhost:8000/api/v1/products/012345678905
   ```

| Address | Returns |
|---|---|
| `/api/v1/products/{code}` | One product by UPC or GTIN |
| `/api/v1/products` | All products, or several with `?codes=` or `?ids=`. Filters: `department`, `category`, `brand` |
| `/api/v1/brands`, `/api/v1/departments`, `/api/v1/categories` | All records, or several with `?ids=` |
| `/api/v1/brands/{id}`, `/api/v1/departments/{id}`, `/api/v1/categories/{id}` | One record |

- Only published products are sent.
- Limits: requests per minute, hour and day, request timeout and largest payload. The defaults are under Settings, API Rules & Limits; until they are saved, `api.limits` in `config/portal.php` counts. Under API keys, Edit limits gives one key its own limits. Every key is counted separately, also within one website. The counts are in `CACHE_STORE`, so `php artisan cache:clear` starts them again.
- Every request, except those above the limit for wrong keys, is logged in `api_request_logs` and shown in the portal under Request log. The daily cleanup deletes logs older than 90 days. It needs the Laravel scheduler, so add this to the server's cron:

  ```text
  * * * * * cd /path/to/master-laravel && php artisan schedule:run >> /dev/null 2>&1
  ```

## Sign-in log cleanup

Sign-in logs hold email and IP addresses. Under Settings, Automatic log cleanup deletes the ones older than the chosen number of days: every day, every Monday or on the 1st of every month, at a time in the portal timezone. It is off until it is turned on there. The first values are the 1st of every month, 3:30 AM and 365 days (`login_log_cleanup` in `config/portal.php`).

It needs the same cron line as the API request logs above. The Settings page shows the next and last cleanup, and says so when a cleanup did not run. Flush logs deletes all sign-in logs at once; only a Super Admin sees it.

## Cache

API responses can be kept ready, so client websites get them faster. It is off by default. Turn it on in the portal under Settings. Until that is saved, `PORTAL_CACHE_ENABLED` in `.env` counts.

- Keys, access dates and the limits of the key are still checked on every request, and every request is logged.
- A catalog change in the portal clears the cache. A response is kept for 86400 seconds (1 day) at most. Change that under Settings; until it is saved, `cache` in `config/portal.php` counts.
- After a change directly in the database, a change of `APP_URL` or `MEDIA_DISK`, or an update of the application, use Clear cache on the Settings page.
- Responses are kept in `CACHE_STORE`, by default the `cache` table. The scheduler (see the cron line above) deletes expired and cleared ones every hour.

## Timezone

The database always stores UTC. The portal shows dates in the timezone chosen under Settings. Until one is saved, `PORTAL_TIMEZONE` in `.env` counts, by default `America/Chicago`. The start and end dates of client websites follow the same timezone.

Choose Manual UTC Offset for a fixed offset from UTC-12:00 to UTC+14:00. A manual offset does not change for daylight saving time, so a named timezone is better for a place that has it.

## Development commands
Run these from `master-laravel/`:

```bash
php artisan about
php artisan route:list
php artisan migrate:status
php artisan test
vendor/bin/pint --test
composer audit
```

GitHub runs these tests on SQLite and MySQL, the code style check and `composer audit` for every pull request, after every merge and every Monday (`.github/workflows/tests.yml`).

Do not run destructive commands such as `migrate:fresh`, `db:wipe`, or production seeding against a live database without explicit approval and a verified backup.

## Sample products
`php artisan db:seed --class=ProductSeeder` adds 162 product families with 216 items and their barcodes. It adds missing departments, categories and brands first. Running it again adds only what is missing.

- Slugs start with `test-`, descriptions with `[Test data]`, and barcodes with `20`, a range that is never given to real products.
- The products are published, so the API sends them to client websites.
- It is not part of `db:seed`, and it does nothing when `APP_ENV=production`.

## Sample users
`php artisan db:seed --class=UserRoleSeeder` creates the roles with their permissions and adds one user for each role, plus an inactive one:

| Email | Role | Can use |
|---|---|---|
| `superadmin@example.com` | Super Admin | Everything |
| `admin@example.com` | Admin | Catalog, client websites, API keys, request log and settings; cannot delete client websites or API keys, or manage users |
| `staff@example.com` | Staff | Catalog, view only |
| `inactive@example.com` | Staff | Nothing; sign-in is refused |

- The new users share a random password. It is shown once in the terminal, so copy it then. To choose another one, use Users & roles in the portal.
- Running it again adds only users whose email is missing and keeps your changes.
- It is not part of `db:seed`, and it does nothing when `APP_ENV=production`. For a real account, use `php artisan portal:create-super-admin`.

## Documentation
See:
- [`CLAUDE.md`](CLAUDE.md)
- [`KNOWLEDGE_BASE.md`](KNOWLEDGE_BASE.md)
- [`TODO.md`](TODO.md)
