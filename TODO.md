# Liquor Master Portal — TODO

Central development checklist for the whole project. Last updated: 2026-12-31.

## Status key
- `[ ]` Pending
- `[x]` Completed
- `[!]` Blocked
- `[-]` In Progress

## Maintenance rules (mandatory)
1. Check this file before starting a development task.
2. Mark the current task as In Progress.
3. Mark a task Completed immediately after it is successfully finished.
4. Record the completion date.
5. Add relevant implementation notes and file paths.
6. If a task cannot be completed, mark it Blocked and explain why.
7. Add new requirements to the appropriate section.
8. Never mark a task Completed just because code was written. Verify that it works.
9. Keep this list synchronized with actual progress.
10. Do not remove completed tasks; they are project history.

At the end of every development session, update this list and give a brief progress summary.

Application paths are relative to `master-laravel/` unless they start at the repository root.

## 1. GitHub & Project Initialization

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 1.1 | `[x]` | Verify GitHub access and repository | 2026-12-29 | `dev-satvatech/liquor-Master-Portal`, private, default branch `main` |
| 1.2 | `[x]` | Inspect files, branches, commits and template | 2026-12-29 | Before setup: 4 commits on `main`, only `html template/Admin-panel/` present |
| 1.3 | `[x]` | Place `CLAUDE.md`, `KNOWLEDGE_BASE.md`, `README.md` in the root | 2026-12-29 | `CLAUDE.md` was not supplied as a file; created from the project instructions |
| 1.4 | `[x]` | Create `TODO.md` | 2026-12-29 | `TODO.md` |
| 1.5 | `[x]` | Commit the initialization work | 2026-12-29 | Branch `claude/project-thread-awwzx5`, message `Initial Laravel project setup` |
| 1.6 | `[x]` | Push the initialization commit | 2026-12-29 | Owner approved; branch `claude/project-thread-awwzx5`, pull request into `main` |

## 2. Laravel Setup

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 2.1 | `[x]` | Install Laravel in `master-laravel/` | 2026-12-29 | Laravel 13.49.0 on PHP 8.3.6, Composer 2.8.12 |
| 2.2 | `[x]` | Configure application name and `.env` | 2026-12-29 | `master-laravel/.env.example`; `.env` is ignored by Git |
| 2.3 | `[x]` | Verify boot, `about`, `route:list`, tests and code style | 2026-12-29 | `/` and `/up` return 200; 2 default tests pass; Pint passes |
| 2.4 | `[x]` | Verify MySQL connection and default migrations | 2026-12-29 | Checked on a temporary MySQL 8.0.46 in the cloud workspace; all tables InnoDB |
| 2.5 | `[ ]` | Connect the owner's own MySQL database | — | Needs credentials in the owner's local `.env` |
| 2.6 | `[x]` | Add `routes/portal.php`, `routes/frontend.php`, `routes/api.php` | 2026-12-29 | Registered in `bootstrap/app.php`. Portal uses `/portal` and `portal.` route names, API uses `/api`. `routes/web.php` removed; its one route moved to `routes/frontend.php`. Test: `tests/Feature/RouteRegistrationTest.php` |
| 2.7 | `[x]` | Create `Backend`/`Frontend` controller and view folders | 2026-12-29 | `app/Http/Controllers/{Backend,Frontend}`, `resources/views/{backend,frontend}`; empty, held by `.gitkeep` |
| 2.8 | `[x]` | Set MySQL engine to InnoDB and connection timezone to UTC explicitly | 2026-12-29 | `config/database.php`, MySQL and MariaDB. Checked on a temporary MySQL 8.0.46 whose own defaults were MyISAM and UTC-6: tables were InnoDB and the session was UTC. Test: `tests/Unit/DatabaseConfigTest.php` |
| 2.9 | `[x]` | Change the portal URL prefix from `admin` to `portal` | 2026-12-29 | `routes/portal.php`. Route names are unchanged. The old address returns 404. Test: `tests/Feature/RouteRegistrationTest.php` |
| 2.10 | `[x]` | Remove Vite and Node.js; use Blade only | 2026-12-29 | Removed `package.json`, `vite.config.js`, `.npmrc`, `resources/css`, `resources/js`. Layouts load plain files from `public/css` and `public/js` |
| 2.11 | `[x]` | Coming Soon page for the frontend | 2026-12-29 | `resources/views/frontend/coming-soon.blade.php`, `public/css/frontend.css`. Replaces the default Laravel page. Test: `tests/Feature/ComingSoonTest.php` |

## 3. Admin Template Integration

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 3.1 | `[x]` | Inspect the supplied template | 2026-12-29 | 4 pages (login, dashboard, orders, order), one logo, `ADMIN-PANEL-HANDOFF.md` |
| 3.2 | `[-]` | Agree how the template maps to this portal | — | Working version built, waiting for owner confirmation. Menu: Dashboard, Products, Departments, Categories, Brands, Client websites, Request log, Users & roles, Settings (`config/portal.php`). Store orders, POS sync, promotions and storefront pages are left out. Views are in `resources/views/backend/`, as the project rules require |
| 3.3 | `[-]` | Confirm which logo to use | — | `satva-logo.png` is used for now, copied to `public/images/portal-logo.png`; waiting for owner confirmation. Change it with `PORTAL_LOGO` in `.env` or by replacing the file |
| 3.4 | `[x]` | Move shared CSS into one stylesheet | 2026-12-29 | `public/css/backend.css` and `public/js/backend.js`. First built with Vite; plain files since 2.10. The Inter font is served from `public/fonts/`. Template source not changed |
| 3.5 | `[x]` | Build the shared layout (sidebar, top bar, page head) | 2026-12-29 | `resources/views/backend/components/layouts/`, `sidebar`, `topbar`, `page-head`. Menu entries become links when their named route exists. Checked at 1440px and 390px |
| 3.6 | `[x]` | Convert login and dashboard pages to Blade | 2026-12-29 | `resources/views/backend/auth/login.blade.php`, `resources/views/backend/dashboard.blade.php`. The sign-in button stays disabled until 4.1; the dashboard numbers were connected in 3.8. `/portal` requires sign-in |
| 3.7 | `[x]` | Design reusable list, form, alert and pagination components | 2026-12-29 | `<x-backend::...>` in `resources/views/backend/components/`: alert, button, input, select, textarea, checkbox, filters, status, empty, pagination, kpi. Sample page at `/portal/preview`, local only. Tests: `tests/Feature/PortalTemplateTest.php` |
| 3.8 | `[x]` | Connect dashboard numbers and lists | 2026-12-29 | `app/Services/Dashboard.php`, `resources/views/backend/dashboard.blade.php`. Numbers: product families, items, brands and active client websites. The 8 newest API requests, and a "Needs attention" list: expired websites, websites ending within 30 days, product families without images or with an item without a barcode. Each links to the filtered list; new filters `missing` on products and `ending_soon` on client websites. Client websites and requests only for `clients.manage`, so not for Staff. The request log is not counted. Tests: `tests/Feature/Portal/DashboardTest.php` |
| 3.9 | `[x]` | Portal search in the top bar | 2026-12-29 | See 12.3 |
| 3.10 | `[x]` | Live search, suggestions and filters on all lists without a page reload | 2026-12-29 | Owner request. Departments, categories, brands, product families, client websites, request log, users and the sign-in log. `public/js/live-list.js` (jQuery), `RespondsWithLists` trait, `app/Http/Requests/Backend/Lists/`, `_results.blade.php` in each view folder, and a `suggestions` route per list with the same access as the list. New filters: with or without products (departments, categories, brands), logo (brands), working key (client websites), signed in or never (users). Rows per page now also on users and the sign-in log. Request log suggestions come from the newest 5,000 requests. A search in the log without a match reads the whole log: about 1 second with 500,000 rows. Tests: `tests/Feature/Portal/LiveListTest.php` |
| 3.11 | `[x]` | Full-width backend pages | 2026-12-29 | Owner request. `.page` in `public/css/backend.css` has `max-width: 100%`, was 1360px |

## 4. Authentication & User Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 4.1 | `[x]` | Portal login and logout | 2026-12-29 | `LoginController`, `LoginRequest`, `EnsurePortalAccess` middleware. Needs an active account with a portal role. No public sign-up. Tests: `tests/Feature/Portal/LoginTest.php` |
| 4.2 | `[x]` | Login throttling and sign-in log | 2026-12-29 | 5 failed attempts per minute per account and address, 20 per address. Table `login_logs`, page `/portal/users/sign-ins`. Passwords are never logged. Attempts refused by the limit are not logged |
| 4.3 | `[x]` | Forgot and reset password | 2026-12-29 | `/portal/forgot-password`. Links are built from `APP_URL` and last 60 minutes. Checked with the `log` mailer; real delivery needs 4.7. Tests: `tests/Feature/Portal/PasswordTest.php` |
| 4.4 | `[x]` | User list, create, edit, deactivate | 2026-12-29 | `/portal/users`, `UserController`, `UserService`, `UserPolicy`. Users are deactivated, not deleted. Nobody can change their own role or deactivate themselves. Tests: `tests/Feature/Portal/UserManagementTest.php` |
| 4.5 | `[x]` | Profile and password change | 2026-12-29 | `/portal/profile`. A password change signs out other devices. Email is changed by a user manager |
| 4.6 | `[x]` | Create the first Super Admin securely | 2026-12-29 | `php artisan portal:create-super-admin`; the password is only read from a hidden prompt. The default test account was removed from `DatabaseSeeder` |
| 4.7 | `[ ]` | Real mail delivery | — | Needs the owner's mail server settings in `.env`; until then reset emails go to `storage/logs/laravel.log` |
| 4.8 | `[x]` | Decide how long to keep the sign-in log | 2026-12-29 | Chosen in the portal, see 4.9 |
| 4.9 | `[x]` | Automatic cleanup of the sign-in logs | 2026-12-29 | Owner request, follows the owner's screenshot. Card on `/portal/settings`: on or off, how often, time in the portal timezone, days (1 to 3650), next and last cleanup, number of logs. `app/Support/LoginLogCleanup.php`, `app/Enums/CleanupFrequency.php`, `LoginLogCleanupRequest`, options `login_log_cleanup_*`. Off until it is saved. `portal:clean-login-logs` runs every minute and deletes only when a cleanup is due, so a missed one runs later. Same access as the other settings. Flush logs deletes every sign-in log, only for who may see them (`users.manage`), and writes the user id to the application log. Tests: `tests/Feature/Portal/LoginLogCleanupTest.php` |
| 4.10 | `[x]` | Sign-in logs in the side menu | 2026-12-29 | Owner request. Below Users & roles, `config/portal.php`, Super Admin only as before. `active` can now be a list of route names |

## 5. Roles & Permissions

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 5.1 | `[x]` | Install Spatie Laravel Permission | 2026-12-29 | `spatie/laravel-permission` 8.x; migration `2026_12_29_000100_create_permission_tables.php` |
| 5.2 | `[-]` | Propose the permission matrix for approval | — | Owner decided on 2026-12-29: user management (`users.manage`) is Super Admin only. For departments, categories, brands and products, Admin has `catalog.manage` (add, edit, delete) and Staff has `catalog.view`. Admin also has `clients.manage` (client websites and API keys), but only a Super Admin can delete a client website; Staff has no access. Admin also has `settings.manage` (portal settings and clearing the cache); Staff has no access |
| 5.3 | `[-]` | Seed roles and permissions | — | `RoleSeeder` creates the 3 roles, `users.manage`, `catalog.view`, `catalog.manage`, `clients.manage` and `settings.manage`, repeatable, and gives Admin and Staff their access. Existing databases need `php artisan db:seed` again. Rest depends on 5.2 |
| 5.4 | `[-]` | Enforce permissions on portal routes and menus | — | Done for users, sign-in log, departments, categories, brands, product families, product items, barcodes, images, search, client websites, the request log, settings and the side menu (`permission` key in `config/portal.php`). Continue with each new module |

## 6. Database Architecture & Models

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 6.1 | `[x]` | Confirm unique rules for slugs, UPC, GTIN and meta keys | 2026-12-29 | Owner decided on 2026-12-29: one product per UPC/GTIN. Slugs of departments, brands and families are unique; a category path is unique in its department. Meta keys may repeat, because `ProductSeeder.php` repeats `flavor`. Codes without a GTIN may repeat |
| 6.2 | `[x]` | Decide the brand-to-department association | 2026-12-29 | Owner decided: no direct link. A brand connects to a department through its product families |
| 6.3 | `[x]` | Migrations for departments, categories, brands | 2026-12-29 | `database/migrations/2026_12_29_000400` to `000420`. Columns compared with `KNOWLEDGE_BASE.md` on MySQL 8.0. Records in use cannot be deleted |
| 6.4 | `[x]` | Migrations for families, items, barcodes, item meta | 2026-12-29 | `2026_12_29_000440` to `000470`. Deleting an item deletes its barcodes and meta. MySQL refuses meta that is not valid JSON |
| 6.5 | `[x]` | Migration for `options` | 2026-12-29 | `2026_12_29_000480_create_options_table.php` |
| 6.6 | `[x]` | Models with custom keys, timestamps and relationships | 2026-12-29 | `app/Models/`: Department, Category, Brand, ProductFamily, ProductItem, ProductBarcode, ProductItemMeta, Option. `app/Enums/ProductStatus.php`: draft, published |
| 6.7 | `[x]` | Model factories and relationship tests | 2026-12-29 | `database/factories/`, `tests/Feature/CatalogSchemaTest.php` |
| 6.8 | `[x]` | Move product details and metadata from items to families | 2026-12-31 | Owner request. Migrations `2026_12_31_000100` to `000120`: 12 columns and `product_item_meta` (now `product_family_meta`) move, `product_item_web_title` is removed. The copy is checked before anything is removed. Values that differ between the items of a family are kept in `product_item_details_archive`; `php artisan portal:list-changed-details` lists them. See `KNOWLEDGE_BASE.md` 5.8. Tests: `tests/Feature/MoveProductDetailsTest.php` |
| 6.9 | `[ ]` | Decide what `product_family_locked_fields` is for | — | Waiting for the owner. Items never had this column, so it was added empty to the families as JSON. Nothing reads or fills it |

## 7. Department Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 7.1 | `[x]` | List, search and pagination | 2026-12-29 | `/portal/departments`, `DepartmentController`, `resources/views/backend/departments/`. Search by name or slug, status filter, 25 per page |
| 7.2 | `[x]` | Create, edit, activate and sort | 2026-12-29 | `DepartmentRequest`, `DepartmentService`, `DepartmentPolicy`. An empty slug is made from the name (`app/Support/CatalogSlug.php`). `department_key` is the first slug and never changes. |
| 7.3 | `[x]` | Safe delete rules | 2026-12-29 | Refused when categories or product families exist; the database refuses it too |
| 7.4 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Portal/DepartmentManagementTest.php` |
| 7.5 | `[x]` | Drag-and-drop order | 2026-12-29 | `PUT /portal/departments/{department}/position`, `MoveRequest`, `app/Support/SortOrder.php`, `public/js/backend.js` (no library). Works with mouse, touch and arrow keys. A move numbers the list again in steps of 10. Rows move within the page shown. Tests: `tests/Feature/Portal/ListOrderTest.php` |
| 7.6 | `[x]` | Rows per page: 10, 25, 50, 100 or a custom number | 2026-12-29 | `app/Support/PerPage.php`, `<x-backend::per-page>`. Custom from 1 to 500. The choice is kept until sign-out and shared by both lists. Use `<x-backend::pagination per-page>` for new lists |

## 8. Category Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 8.1 | `[x]` | List with department and parent filters | 2026-12-29 | `/portal/categories`, `CategoryController`, `resources/views/backend/categories/`. Subcategories are listed after their parent (`app/Support/CategoryTree.php`). Also search and status filter, 25 per page |
| 8.2 | `[x]` | Create and edit with parent hierarchy | 2026-12-29 | `CategoryRequest`, `CategoryService`, `CategoryPolicy`. Refuses circular parents and parents from another department. A new slug or parent updates `category_path` of every subcategory. `category_key` is the first path and never changes. The department cannot change while subcategories or product families use the category |
| 8.3 | `[x]` | Activate, sort and safe delete | 2026-12-29 | An empty sort order places the category last. Delete is refused when subcategories or product families exist; the database refuses it too |
| 8.4 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Portal/CategoryManagementTest.php` |
| 8.5 | `[x]` | Drag-and-drop order | 2026-12-29 | `PUT /portal/categories/{category}/position`. Same code as 7.5. A category moves with its subcategories, under the same parent only; the parent is changed on the edit page |
| 8.6 | `[x]` | Rows per page: 10, 25, 50, 100 or a custom number | 2026-12-29 | Same code as 7.6 |

## 9. Brand Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 9.1 | `[x]` | List, search and pagination | 2026-12-29 | `/portal/brands`, `BrandController`, `resources/views/backend/brands/`. Search by name or slug, status filter, rows per page as in 7.6. Sorted by name: the schema has no sort order for brands, so there is no drag-and-drop |
| 9.2 | `[x]` | Create, edit and activate | 2026-12-29 | `BrandRequest`, `BrandPolicy`. An empty slug is made from the name. The website must start with http or https. The meaning of `brand_license` is not defined in the schema baseline; it is a free text field |
| 9.3 | `[x]` | Brand logo through media library | 2026-12-29 | On the add and edit pages, and in the brand list. A new logo replaces the old one. `BrandService::save()`, `Brand::logo()`. `brand_logo_img` is not used, see 13.4 |
| 9.4 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Portal/BrandManagementTest.php` |
| 9.5 | `[x]` | Safe delete rules | 2026-12-29 | `BrandService`. Refused when product families exist; the database refuses it too |

## 10. Product Family Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 10.1 | `[x]` | List with department, category, brand and status filters | 2026-12-29 | `/portal/products`, `ProductFamilyController`, `resources/views/backend/products/`. Search by name or slug, rows per page as in 7.6. A category also finds the families of its subcategories. Sorted by name: the schema has no sort order for families |
| 10.2 | `[x]` | Create and edit | 2026-12-29 | `ProductFamilyRequest`, `ProductFamilyService`, `ProductFamilyPolicy`. The service refuses a category from another department; the database does not check this, so save families through the service. Category and brand are optional. An empty slug is made from the name |
| 10.3 | `[x]` | Draft and published status rules | 2026-12-29 | `ProductStatus` has draft and published. A new family starts as a draft and can be published or made a draft again at any time, also without items. 16.5 must keep drafts out of the API |
| 10.4 | `[x]` | Multiple images per family | 2026-12-29 | `/portal/products/{family}/images`, see 13.5 |
| 10.5 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Portal/ProductFamilyManagementTest.php` |
| 10.6 | `[x]` | Safe delete rules | 2026-12-29 | `ProductFamilyService`. Refused when items exist; the database refuses it too |
| 10.7 | `[x]` | Single product page with sizes | 2026-12-29 | `/portal/products/{family}`, `resources/views/backend/products/show.blade.php` and `show/`, `app/Support/ProductPage.php`, `public/js/product-page.js`. Follows the owner's screenshot. Replaces the earlier edit page; `/edit` redirects to it. The product, each size and the images are saved without a page reload, through the existing routes. Staff see it read-only. Not in the database and left out: reviews, "View on website", and the blurred parts of the screenshot. Add to cart belongs to a customer page, which is not in scope. Tests: `tests/Feature/Portal/ProductPageTest.php` |
| 10.8 | `[x]` | Text editor for descriptions | 2026-12-29 | Owner decided: add it. `<x-backend::editor>`, `public/js/editor.js` (no library), on the product page and the add page. `app/Support/RichText.php` cleans the HTML with `symfony/html-sanitizer`. Migration `2026_12_29_000700_add_formatted_description_to_product_families_table.php`. The API has a new field `description_html`; `description` stays plain text. Save through `ProductFamilyService`, which keeps both the same |
| 10.9 | `[x]` | Product details and extra details on the product page and the add page | 2026-12-31 | Moved from the item pages, see 6.8. `resources/views/backend/products/_details.blade.php` and `_meta*.blade.php`, `ProductFamilyRequest`, `ProductFamilyService`. Up to 100 extra details per product |
| 10.10 | `[x]` | Country dropdown with search | 2026-12-31 | Owner request. Shows full country names, saves the two-letter code in `product_family_country`. `app/Support/Countries.php`, `<x-backend::searchable-select>` with Select2 4.2.0, on the product page and the add page. Migration `2026_12_31_000200_store_country_codes_in_product_families_table.php` changes known names to codes; other values stay and are shown with "(not in the list)". The API still sends the code. Tests: `tests/Feature/Portal/ProductPageTest.php` |

## 11. Product Item Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 11.1 | `[x]` | Item list within a family | 2026-12-29 | `/portal/products/{family}/items`, `ProductItemController`, `resources/views/backend/products/items/`. Opened from the item count in the product family list. Drag-and-drop order as in 7.5, rows per page as in 7.6 |
| 11.2 | `[x]` | Create and edit with size, pack, origin and strength fields | 2026-12-29 | `ProductItemRequest`, `ProductItemService`, `ProductItemPolicy`. Volumes are in ml, l or oz, the units named in `ProductSeeder.php`. The total volume of a pack is calculated when left empty, and refused when it does not match the pack. An empty web title is shown as the family name and size (`ProductItem::title()`); use the same method in 16.4. `product_item_gtin` is not on the form, see 12.2 |
| 11.3 | `[x]` | Item meta management | 2026-12-29 | "Extra details" on the item form, up to 50 per item. Text, list or JSON (`app/Enums/MetaValueType.php`). Names are saved like `serving_suggestion` and may repeat |
| 11.4 | `[x]` | Multiple images per item | 2026-12-29 | `/portal/products/{family}/items/{item}/images`, see 13.5 |
| 11.5 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Portal/ProductItemManagementTest.php` |
| 11.6 | `[x]` | Delete rules | 2026-12-29 | Deleting an item also deletes its barcodes and extra details; the page says so first |
| 11.7 | `[x]` | Read-only item page for Staff | 2026-12-31 | Staff see every field on the product page (10.7), since 10.9 also the extra details |

## 12. Barcode / UPC Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 12.1 | `[x]` | UPC/GTIN normalizer and check-digit validation | 2026-12-29 | `app/Services/Catalog/GtinNormalizer.php`, the name the supplied seeder expects. UPC-A, UPC-E, EAN-8, EAN-13 and GTIN-14 become one 14-digit GTIN. A missing check digit or leading zero is refused, not guessed. 8 digits starting with 0 are read as UPC-E. Use the same class in 16.1 |
| 12.2 | `[x]` | Add, edit and remove barcodes on an item | 2026-12-29 | `/portal/products/{family}/items/{item}/barcodes`, `ProductBarcodeController`, `ProductBarcodeRequest`, `ProductBarcodeService`, `ProductBarcodePolicy`. Owner decisions: one item per UPC/GTIN, checked in both tables; Admin changes, Staff views. The main barcode is `product_item_gtin`; save barcodes through the service, which keeps it in step. The first UPC/GTIN of the item itself becomes the main one. A store code has no GTIN and can repeat on other items. Kinds are `unit` and `case` (`app/Enums/BarcodeKind.php`). Codes entered here have the source `portal` |
| 12.3 | `[x]` | Portal barcode search | 2026-12-29 | `/portal/search`, `SearchController`, `app/Services/Catalog/PortalSearch.php`. A complete code is found in every form, or 4 digits or more of it. Also finds products and brands by name. Up to 25 results of each type |
| 12.4 | `[x]` | Unit and feature tests | 2026-12-29 | `tests/Unit/Catalog/GtinNormalizerTest.php`, `tests/Feature/Portal/BarcodeManagementTest.php`, `tests/Feature/Portal/PortalSearchTest.php` |
| 12.5 | `[x]` | Decide if a case barcode finds the item in the product API | 2026-12-29 | Owner decided: yes. The response says that the code is for a case. An item can have several barcodes |

## 13. Centralized Media Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 13.1 | `[x]` | Install Spatie Laravel Media Library | 2026-12-29 | `spatie/laravel-medialibrary` 11.25, migration `2026_12_29_000500_create_media_table.php`, `config/media-library.php`. Needs `php artisan storage:link` once per server |
| 13.2 | `[x]` | Define collections and conversions | 2026-12-29 | `app/Models/Concerns/HasImages.php` (`images` of families and items), `HasCatalogMedia.php` (`thumb` 300 px and `large` 1200 px, WebP), `logo` in `Brand`. Made during the upload, so no queue worker is needed. Files are deleted only after their record is deleted |
| 13.3 | `[x]` | Validate upload type and size | 2026-12-29 | `app/Support/ImageUpload.php`, `app/Rules/ReadableImage.php`. JPG, PNG and WebP by contents, no SVG or GIF; up to 10 MB, or the lower PHP limit of the server; up to 5000 by 5000 pixels; 10 per upload and 20 per product (`config/portal.php`). Damaged images are refused |
| 13.4 | `[x]` | Decide the `brand_logo_img` migration approach | 2026-12-29 | The column is kept but not read, filled or changed. No existing data had to be moved. Chosen under the project rule that media is the single source; the owner can still change it. Use `Brand::logo()` in module 17 |
| 13.5 | `[x]` | Upload, order and delete images in the portal | 2026-12-29 | `ProductFamilyImageController`, `ProductItemImageController`, `ImageService`, `ImageUploadRequest`, `resources/views/backend/products/images/`. Admin changes, Staff views. The first image is the main one. Drag-and-drop as in 7.5. Tests: `tests/Feature/Portal/ImageManagementTest.php` |
| 13.6 | `[-]` | Choose storage disk and stable public URLs | — | Local public disk for now; addresses use `APP_URL` and stay the same when a product is renamed. Change with `MEDIA_DISK`. The production disk needs hosting details (25.1) |
| 13.7 | `[x]` | Decide if an item without images shows those of its family in the API | 2026-12-29 | Not needed: item and family images are sent separately, so a website can choose |

## 14. API Client / Website Accounts

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 14.1 | `[x]` | Propose account fields, statuses and expiry rules | 2026-12-29 | Owner decided on 2026-12-29: the proposed fields and rules, with Super Admin and Admin managing websites and keys, and only a Super Admin deleting a website, also when its keys were used. See `KNOWLEDGE_BASE.md` section 5.10 |
| 14.2 | `[x]` | Migration and model | 2026-12-29 | `2026_12_29_000600_create_api_clients_table.php`, `2026_12_29_000610_create_api_keys_table.php`; `ApiClient`, `ApiKey`. `ApiClient::state()` gives Active, Not started, Expired or Suspended; only Active may use the API (15.3) |
| 14.3 | `[x]` | Portal list, create, edit, suspend | 2026-12-29 | `/portal/api-clients`, `ApiClientController`, `ApiClientRequest`, `ApiClientPolicy`, `resources/views/backend/api-clients/`. Permission `clients.manage` |
| 14.4 | `[x]` | Create and rotate credentials | 2026-12-29 | `ApiKeyController`, `ApiKeyService`. Stored as a SHA-256 hash and shown once. At most two working keys until 14.8. A cancelled key stays in the list |
| 14.5 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Portal/ApiClientManagementTest.php` |
| 14.6 | `[x]` | Labels for API keys | 2026-12-29 | Owner request. Migration `2026_12_29_000800_add_label_and_paused_at_to_api_keys_table.php`, `ApiKeyRequest`. Required for a new key; earlier keys show No label and keep working. `/portal/api-keys` lists the keys of all websites with live search by label, key start or website. `ApiKeyController`, `resources/views/backend/api-keys/`, `public/js/api-keys.js`. Tests: `tests/Feature/Portal/ApiKeyManagementTest.php` |
| 14.7 | `[x]` | Pause and resume API keys | 2026-12-29 | Owner request. `ApiKeyService::change()`, `ApiKeyStatus`, without a page reload. Each change is stored in `api_key_events` (migration `2026_12_29_000810_create_api_key_events_table.php`) and shown on the website's page. Paused keys counted toward the two keys a website could have, until 14.8 |
| 14.8 | `[x]` | Any number of API keys per website | 2026-12-29 | Owner request. The limit of two is removed from `ApiKeyService`. The website's page lists 25 keys per page |
| 14.9 | `[x]` | Delete API keys | 2026-12-29 | Owner request. Only a Super Admin, by the earlier owner rule for deleting. `ApiKeyService::delete()`. The key history keeps who deleted it: migration `2026_12_29_000900_keep_events_of_deleted_api_keys.php`. Cancel key moved to `POST .../keys/{key}/cancel`; `DELETE` now deletes |
| 14.10 | `[x]` | Show and copy full API keys | 2026-12-29 | Owner request; replaces showing a key once (14.4). Column `key_encrypted`, migration `2026_12_29_001000_add_key_encrypted_to_api_keys_table.php`. `ApiKey::fullKey()`, `ApiKeyService::reveal()`, route `api-clients.keys.reveal`. Each view or copy is in the key history. Keys from before this cannot be shown and keep working. Tests: `tests/Feature/Portal/ApiKeyManagementTest.php` |

## 15. API Authentication & Expiry Validation

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 15.1 | `[x]` | Propose the full API contract | 2026-12-29 | Approved by the owner on 2026-12-29. `KNOWLEDGE_BASE.md` section 12. Also decided 12.5, 13.7, 16.7, 19.5 and 20.1 |
| 15.2 | `[x]` | Authentication middleware | 2026-12-29 | `app/Http/Middleware/AuthenticateApiClient.php`. The `api` middleware group is in `bootstrap/app.php`. `last_used_at` is saved at most once a minute. Errors: `ApiException`, `ApiErrorRenderer` in `app/Exceptions/` |
| 15.3 | `[x]` | Check status and expiry on every request | 2026-12-29 | In the same middleware, with `ApiClient::state()` |
| 15.4 | `[x]` | Rate limiting per account | 2026-12-29 | Replaced by 15.7. Was 120 a minute per website, shared by its keys. Limiter `api` in `AppServiceProvider`, limit in `config/portal.php`. Uses `CACHE_STORE`, separate from the catalog cache switch of module 21 |
| 15.5 | `[x]` | Tests for missing, invalid, inactive and expired accounts | 2026-12-29 | `tests/Feature/Api/ApiAccessTest.php` |
| 15.6 | `[x]` | Refuse paused keys | 2026-12-29 | `AuthenticateApiClient`, new error code `key_paused` (403), also when the response is in the cache. Test: `tests/Feature/Api/ApiAccessTest.php` |
| 15.7 | `[x]` | Limits for each API key | 2026-12-29 | Owner request. Defaults for requests per minute, hour and day, timeout and payload on the Settings page (`options` table), custom limits in `api_keys` (migration `2026_12_29_001100_add_custom_limits_to_api_keys_table.php`). `EnforceApiLimits`, `ApiLimits`, `ApiLimit`. Every key is counted separately. New error codes `payload_too_large` and `timeout`. Tests: `ApiLimitsTest`, `ApiLimitsSettingsTest` |

## 16. Product API

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 16.1 | `[x]` | Single product, including UPC/GTIN lookup | 2026-12-29 | `/api/v1/products/{code}`, `Api/V1/ProductController`, `PublishedCatalog::matchCodes()` |
| 16.2 | `[x]` | Multiple products | 2026-12-29 | `?codes=` or `?ids=`, up to 100 |
| 16.3 | `[x]` | All products, paginated | 2026-12-29 | 50 per page, up to 100. Filters for department, category and brand |
| 16.4 | `[x]` | Response with family, item, department, category, brand and images | 2026-12-29 | `app/Http/Resources/Api/ProductResource.php` |
| 16.5 | `[x]` | Hide draft and inactive records | 2026-12-29 | `app/Services/Catalog/PublishedCatalog.php`. Start every API query there |
| 16.6 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Api/ProductApiTest.php` |
| 16.7 | `[x]` | Decide if products of an inactive brand are sent, and with or without the brand | 2026-12-29 | Owner decided: sent, without the brand |

## 17. Brand API

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 17.1 | `[x]` | Single brand | 2026-12-29 | `/api/v1/brands/{id}`, `Api/V1/BrandController`, `BrandResource` |
| 17.2 | `[x]` | Multiple records | 2026-12-29 | `?ids=`, up to 100 |
| 17.3 | `[x]` | All records, paginated | 2026-12-29 | 50 per page, up to 100 |
| 17.4 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Api/CatalogApiTest.php` |

## 18. Department API

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 18.1 | `[x]` | Single department | 2026-12-29 | `/api/v1/departments/{id}`, `Api/V1/DepartmentController`, `DepartmentResource` |
| 18.2 | `[x]` | Multiple records | 2026-12-29 | `?ids=`, up to 100 |
| 18.3 | `[x]` | All records, paginated | 2026-12-29 | 50 per page, up to 100 |
| 18.4 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Api/CatalogApiTest.php` |

## 19. Category API

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 19.1 | `[x]` | Single category | 2026-12-29 | `/api/v1/categories/{id}`, `Api/V1/CategoryController`, `CategoryResource` |
| 19.2 | `[x]` | Multiple records | 2026-12-29 | `?ids=`, up to 100 |
| 19.3 | `[x]` | All records, paginated | 2026-12-29 | 50 per page, up to 100 |
| 19.4 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Api/CatalogApiTest.php` |
| 19.5 | `[x]` | Decide if active subcategories of an inactive category or department are sent | 2026-12-29 | Owner decided: no. An inactive department or category also hides its subcategories and products |

## 20. API Request Logging

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 20.1 | `[x]` | Propose log columns and retention period | 2026-12-29 | Owner decided: 90 days, also after a website is deleted. `KNOWLEDGE_BASE.md` section 12.6 |
| 20.2 | `[x]` | Log every API request, including rejected ones | 2026-12-29 | `LogApiRequest`, `ApiRequestLog`, migration `2026_12_29_000620_create_api_request_logs_table.php`. Written after the response is sent. A key in the address is removed first |
| 20.3 | `[x]` | Portal log viewer with filters | 2026-12-29 | `/portal/api-logs`, `ApiRequestLogController`, `ApiRequestLogPolicy`, `app/Enums/ApiRequestResult.php`, `resources/views/backend/api-logs/`. Filters: website (also deleted and unknown), result, days in the portal timezone (`app/Support/PortalDay.php`), and search by address, key start or IP. The log is not counted, because it can hold millions of rows. Who may see it: 20.6 |
| 20.4 | `[x]` | Scheduled cleanup | 2026-12-29 | `model:prune` daily in `routes/console.php`. The server must run the scheduler (README) |
| 20.5 | `[x]` | Feature tests | 2026-12-29 | `tests/Feature/Api/ApiRequestLogTest.php` covers logging and cleanup, `tests/Feature/Portal/ApiRequestLogPageTest.php` the page |
| 20.6 | `[x]` | Confirm who may see the request log | 2026-12-29 | Owner confirmed: Super Admin and Admin, not Staff (`clients.manage`) |
| 20.7 | `[x]` | Date column with the time below it | 2026-12-29 | Owner request. `<x-backend::datetime stacked>`. The dashboard table keeps its one-line time |

## 21. Cache Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 21.1 | `[x]` | Config default: disabled | 2026-12-29 | `portal.cache` in `config/portal.php`, `PORTAL_CACHE_ENABLED` in `.env` |
| 21.2 | `[x]` | Portal switch stored in `options` | 2026-12-29 | `/portal/settings`, `SettingsController`, `resources/views/backend/settings/edit.blade.php`, `Option::values()` and `Option::store()` |
| 21.3 | `[x]` | Catalog cache with safe invalidation | 2026-12-29 | `app/Services/Catalog/CatalogCache.php`, used by `Api/V1/ApiController::cached()` after the account checks. Rules: `KNOWLEDGE_BASE.md` section 9. `portal:prune-cache` deletes expired responses every hour |
| 21.4 | `[x]` | Cache flush action | 2026-12-29 | Clear cache on the Settings page. Always shown, also when the cache is off (owner request) |
| 21.5 | `[x]` | Tests for enable, disable, flush and stale data | 2026-12-29 | `tests/Feature/Api/CatalogCacheTest.php`, `tests/Feature/Portal/SettingsTest.php` |
| 21.6 | `[x]` | Decide who may change settings and clear the cache | 2026-12-29 | Owner decided: Super Admin and Admin, not Staff. `settings.manage` in `RoleSeeder`. Existing databases need `php artisan db:seed` |
| 21.7 | `[x]` | One card for the cache, with "Keep data for (seconds)" | 2026-12-29 | Owner request. Default 86400 (`portal.cache.seconds`), was 60 minutes. Option `cache_seconds`, 1 to 31536000. Saving and clearing work without a page reload (`public/js/settings.js`). `portal:prune-cache` now also deletes cleared responses, because they could stay for a day |

## 22. Timezone Management

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 22.1 | `[x]` | Keep the application timezone in UTC | 2026-12-29 | Laravel default, `config/app.php`; `php artisan about` shows UTC |
| 22.2 | `[x]` | Config default for display: `America/Chicago` | 2026-12-29 | `portal.timezone` in `config/portal.php`, `PORTAL_TIMEZONE` in `.env` |
| 22.3 | `[x]` | Portal setting stored in `options` | 2026-12-29 | Timezone card on `/portal/settings`, `app/Support/PortalTimezone.php`, `TimezoneRequest`. Same access as the cache switch (`settings.manage`). Rules: `KNOWLEDGE_BASE.md` section 10 |
| 22.4 | `[x]` | Convert dates only for display | 2026-12-29 | `<x-backend::datetime>` shows UTC dates in the portal timezone; use it for every date. Calendar days (access dates, log filter) use the same timezone through `ApiClient::today()` and `PortalDay` |
| 22.5 | `[x]` | Tests including daylight saving changes | 2026-12-29 | `tests/Feature/Portal/TimezoneTest.php` |
| 22.6 | `[x]` | Manual UTC offset in the timezone dropdown | 2026-12-29 | Owner request. UTC-12:00 to UTC+14:00, to the minute, saved as `+05:30` in the same option. Saved without a page reload with jQuery: `public/js/settings.js`, `public/js/vendor/jquery-4.1.0.min.js`. Tests: `tests/Feature/Portal/TimezoneTest.php` |

## 23. Seeders & Demo Data

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 23.1 | `[x]` | Department, category and brand seeders | 2026-12-29 | `DepartmentSeeder`, `CategorySeeder`, `BrandSeeder`: 5 departments, 25 categories, 25 brands from `KNOWLEDGE_BASE.md` section 7. Part of `php artisan db:seed` |
| 23.2 | `[x]` | Integrate the supplied `ProductSeeder.php` | 2026-12-29 | `database/seeders/ProductSeeder.php`: 162 product families and 216 items, 6 products in each category and in Wine and THC. Fitted to the current tables, so store prices and stock, SEO fields and image paths are left out. Run `php artisan db:seed --class=ProductSeeder`; it is not part of `db:seed` and does nothing in production. Test: `tests/Feature/ProductSeederTest.php` |
| 23.3 | `[x]` | Barcode and item meta demo data | 2026-12-29 | Part of `ProductSeeder`. Test barcodes start with `20`, a range never given to real products, and have the source `seeder`. Descriptions start with `[Test data]` |
| 23.4 | `[x]` | Verify seeders can run repeatedly | 2026-12-29 | A second run adds nothing and keeps portal edits, except that a brand whose slug was changed, or a category moved to another department, is added again. Tests: `tests/Feature/CatalogSeederTest.php`, `tests/Feature/ProductSeederTest.php` |
| 23.5 | `[ ]` | Sample product images | — | The supplied seeder names image files that were not supplied |
| 23.6 | `[x]` | Sample users and roles seeder | 2026-12-29 | Owner request. `database/seeders/UserRoleSeeder.php`: runs `RoleSeeder`, then adds one user for each role and an inactive one, with the permissions from 5.2. Repeatable. The password is random and shown once in the terminal. Run `php artisan db:seed --class=UserRoleSeeder`; it is not part of `db:seed` and does nothing in production. Test: `tests/Feature/UserRoleSeederTest.php` |

## 24. Testing & Security

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 24.1 | `[x]` | Automated tests on every pull request | 2026-12-29 | `.github/workflows/tests.yml`: tests on SQLite and MySQL, code style and `composer audit`. Also after each merge and every Monday. The first run passed on both databases |
| 24.2 | `[x]` | Run tests on MySQL as well as SQLite | 2026-12-29 | All 495 tests pass on MySQL 8.0. On SQLite 492 pass and the 3 MySQL-only tests are skipped. GitHub runs both, see 24.1 |
| 24.3 | `[x]` | Role authorization coverage | 2026-12-29 | `tests/Feature/Portal/RoleAccessTest.php` requests every portal route as a guest, Staff, Admin and Super Admin. A new route fails the test until it is in its list. No gaps found |
| 24.4 | `[x]` | Upload, credential and log security review | 2026-12-29 | Found and fixed: the original photo, with its camera data and location, could be opened by changing the address of its smaller version. Originals are now on a private disk (`ImageService`, `MEDIA_ORIGINALS_DISK`); `portal:protect-originals` moves earlier ones. No problems found in sign-in, password reset, API keys, logs and upload checks. Followed by 24.7 and 24.8 |
| 24.5 | `[x]` | Dependency audit | 2026-12-29 | `composer audit` finds no known problems. Repeated by GitHub, see 24.1 |
| 24.6 | `[x]` | Security headers | 2026-12-29 | `app/Http/Middleware/SecurityHeaders.php`. No scripts, frames or forms of other websites. Tests: `tests/Feature/SecurityHeadersTest.php` |
| 24.7 | `[x]` | Limit API requests with a wrong key | 2026-12-29 | Owner decided: 60 a minute for each IP address, and the ones above it are not logged. `AuthenticateApiClient`, `portal.api.wrong_key_requests_per_minute`. A correct key from the same address keeps working. Test: `tests/Feature/Api/ApiAccessTest.php` |
| 24.8 | `[ ]` | Decide if the GitHub repository should be private | — | Waiting for the owner. It is public now. No passwords or keys were found in it or its history |

## 25. Deployment Preparation

| # | Status | Task | Completed | Notes, paths and dependencies |
|---|---|---|---|---|
| 25.1 | `[-]` | Confirm hosting, domain and database | — | The portal runs on the owner's server, and the owner runs commands there. `.env` and `composer.json` cannot be opened from outside. Still to confirm: the kind of hosting and database, and what `portal:check-server` shows there |
| 25.2 | `[-]` | Production environment checklist | — | `php artisan portal:check-server` checks it: `app/Support/ServerCheck.php`, `app/Console/Commands/CheckServer.php`. HSTS with `HSTS_SECONDS`, off by default (`SecurityHeaders`), and `TRUSTED_PROXIES` (`config/trustedproxy.php`). Tests: `tests/Feature/ServerCheckTest.php`, `tests/Feature/SecurityHeadersTest.php`. Waiting for the owner to run it on the live server |
| 25.3 | `[-]` | Queue worker, scheduler and storage link | — | No queue worker is needed: nothing uses the queue. The scheduler saves every minute that it ran (`scheduler_last_run` in `options`), and `portal:check-server` checks that and the storage link. Waiting for the owner to run it on the live server |
| 25.4 | `[x]` | Backup and restore procedure | 2026-12-29 | `bin/backup.sh`: database, images and `.env`, 14 days. Steps in `DEPLOYMENT.md` at the repository root. Backup and restore were done on a temporary MySQL 8.0 after deleting data and images: everything was back. The owner still has to turn it on in the server's cron |
| 25.5 | `[x]` | Deployment and rollback guide | 2026-12-29 | `DEPLOYMENT.md` at the repository root. The update steps moved there from the README |

## Session log

### 2026-12-29 — Project initialization
- Installed and verified Laravel 13.49.0 in `master-laravel/`.
- Added the root documentation and this checklist.
- No catalog, portal or API features were started.
- Next: resolve the template questions (3.2, 3.3), then complete the remaining Laravel setup (2.6 to 2.8).

### 2026-12-29 — Remaining Laravel setup
- Completed 2.6 to 2.8: separate route files, backend and frontend folders, explicit InnoDB and UTC database settings.
- No portal pages or API endpoints were added.
- Next: confirm the logo and catalog page designs (3.2, 3.3). The database decisions (6.1, 6.2) can be settled in parallel.

### 2026-12-29 — Admin template integration
- Completed 3.4 to 3.7: styles, layout, login and dashboard pages, and reusable components.
- Items 3.2 and 3.3 use working choices that the owner still needs to confirm.
- Next: module 4, starting with portal login and the first Super Admin.

### 2026-12-29 — Portal login and user management
- Completed 4.1 to 4.6, 5.1 and 22.2: sign-in, password reset, profile, user management, sign-in log, the three roles and the first Super Admin command.
- Modules 5.2 to 5.4 are in progress; Admin and Staff can only open the dashboard and their own profile for now.
- 34 tests pass on SQLite and on a temporary MySQL 8.0 server.
- Next: module 6. Its first steps (6.1, 6.2) need owner decisions.

### 2026-12-29 — Blade-only views
- Completed 2.9 to 2.11: portal moved to `/portal`, Vite and Node.js removed, Coming Soon page added.
- 35 tests pass on SQLite.
- Next: module 6. Its first steps (6.1, 6.2) still need owner decisions.

### 2026-12-29 — Catalog database and models
- Completed 6.1 to 6.7: 8 tables, 8 models, factories and tests.
- All 57 tests pass on a temporary MySQL 8.0 server; on SQLite 55 pass and the 2 MySQL-only tests are skipped.
- Next: department, category and brand seeders (23.1), then department management (module 7).

### 2026-12-29 — Reference lists and department management
- Completed 7.1 to 7.4 and 23.1: department, category and brand lists, and the department pages.
- All 69 tests pass on a temporary MySQL 8.0 server; on SQLite 67 pass and the 2 MySQL-only tests are skipped. Pages checked in a browser at 1440px and 390px.
- Owner decided catalog access: Admin edits, Staff views (5.2).
- Next: category management (module 8).

### 2026-12-29 — Category management
- Completed 8.1 to 8.4: category list, add, edit and delete pages with subcategories.
- All 85 tests pass on a temporary MySQL 8.0 server; on SQLite 83 pass and the 2 MySQL-only tests are skipped. Pages checked in a browser at 1440px and 390px.
- Added 19.5, an owner decision for the category API.
- Next: brand management (module 9). The logo part (9.3) needs the decision in 13.4.

### 2026-12-29 — Reordering and rows per page
- Completed 7.5, 7.6, 8.5 and 8.6 for the department and category lists.
- All 91 tests pass on a temporary MySQL 8.0 server; on SQLite 89 pass and the 2 MySQL-only tests are skipped. Checked in a browser with mouse, touch and keyboard.
- Next: brand management (module 9).

### 2026-12-29 — Brand management
- Completed 9.1, 9.2, 9.4 and 9.5: brand list, add, edit and delete pages. The logo (9.3) waits for module 13.
- All 101 tests pass on a temporary MySQL 8.0 server; on SQLite 99 pass and the 2 MySQL-only tests are skipped. Checked in a browser at 1440px and 390px.
- Added 16.7, an owner decision for the product API.
- Next: product family management (module 10).

### 2026-12-29 — Product family management
- Completed 10.1 to 10.3, 10.5 and 10.6: product family list, add, edit and delete pages. Images (10.4) wait for module 13.
- All 112 tests pass on a temporary MySQL 8.0 server; on SQLite 110 pass and the 2 MySQL-only tests are skipped. Checked in a browser at 1440px and 390px.
- Fixed a user list test that failed now and then because of a random email address.
- Next: product item management (module 11).

### 2026-12-29 — Product item management
- Completed 11.1 to 11.3, 11.5 and 11.6: item list, add, edit and delete pages with extra details. Images (11.4) wait for module 13.
- All 132 tests pass on a temporary MySQL 8.0 server; on SQLite 130 pass and the 2 MySQL-only tests are skipped. Checked in a browser at 1440px and 390px.
- Added 11.7, a read-only item page for Staff.
- Next: barcode and UPC management (module 12).

### 2026-12-29 — Barcode and UPC management
- Completed 12.1 to 12.4 and 3.9: barcode list, add, edit and delete pages, UPC/GTIN checks, and search in the top bar.
- All 188 tests pass on a temporary MySQL 8.0 server; on SQLite 186 pass and the 2 MySQL-only tests are skipped. Checked in a browser at 1440px and 390px.
- Added 12.5, an owner decision for the product API.
- Next: centralized media management (module 13). 13.4 and 13.6 need owner decisions.

### 2026-12-29 — Shared image library
- Completed 13.1 to 13.5, 9.3, 10.4 and 11.4: images of product families and items, and brand logos.
- All 205 tests pass on a temporary MySQL 8.0 server; on SQLite 202 pass and the 3 MySQL-only tests are skipped. Checked in a browser at 1440px and 390px with real files.
- Added 13.7, an owner decision for the product API. 13.6 waits for hosting details.
- Next: API client accounts (module 14). 14.1 needs owner approval.

### 2026-12-29 — Client website accounts
- Completed 14.1 to 14.5: client website list, add, edit, suspend and delete pages, and API keys.
- All 218 tests pass on a temporary MySQL 8.0 server; on SQLite 215 pass and the 3 MySQL-only tests are skipped. Checked in a browser at 1440px and 390px.
- The keys cannot be used yet, because there are no API endpoints. Existing databases need `php artisan migrate` and `php artisan db:seed`.
- Next: the API contract (15.1), which needs owner approval.

### 2026-12-29 — API for client websites
- The owner approved the API contract. Completed modules 15 to 19, 20.1, 20.2, 20.4, 12.5 and 13.7.
- All 284 tests pass on a temporary MySQL 8.0 server; on SQLite 281 pass and the 3 MySQL-only tests are skipped. Also checked with real requests to a running server on MySQL.
- Existing databases need `php artisan migrate`. The server needs the Laravel scheduler for the log cleanup.
- Next: the request log page in the portal (20.3).

### 2026-12-29 — Sample products
- Completed 23.2 to 23.4: a repeatable product seeder with product families, items, barcodes and extra details. Added 23.5 for sample images.
- All 289 tests pass on a temporary MySQL 8.0 server; on SQLite 286 pass and the 3 MySQL-only tests are skipped. Checked in a browser on MySQL.
- Sample products are published, so client websites receive them wherever they are added.
- Next: the request log page in the portal (20.3).

### 2026-12-29 — Single product page
- Completed 10.7: one page with the content, images and sizes of a product, saved without page reloads.
- All 298 tests: on SQLite 295 pass and the 3 MySQL-only tests are skipped. MySQL was not available in this session. Checked in a browser at 1640px, 1440px, 820px, 390px and 320px, as Admin and as Staff.
- No database changes. Added 10.8, an owner decision about formatted descriptions.
- Next: the request log page in the portal (20.3).

### 2026-12-29 — Text editor for descriptions
- Completed 10.8. Existing databases need `composer install` and `php artisan migrate`.
- All 302 tests: on SQLite 299 pass and the 3 MySQL-only tests are skipped. MySQL was not available in this session. Every tool, pasting, links and saving were checked in Chromium at 1640px and 390px.
- Next: the request log page in the portal (20.3).

### 2026-12-29 — Request log page
- Completed 20.3 and 20.5: the API request log in the portal, with filters. Added 20.6, an owner decision about access.
- All 313 tests pass on a temporary MySQL 8.0 server; on SQLite 310 pass and the 3 MySQL-only tests are skipped. This also covers 10.7 and 10.8, which had not run on MySQL before. Checked in a browser at 1440px, 1024px and 390px, and with 500,000 log rows on MySQL.
- No database changes.
- Next: cache management (module 21), starting with the settings page.

### 2026-12-29 — Settings page and cache
- Completed module 21 and 20.6: the Settings page, the catalog cache for the API with automatic clearing, and the Clear cache action. The cache is off by default.
- All 351 tests pass on a temporary MySQL 8.0 server; on SQLite 348 pass and the 3 MySQL-only tests are skipped. Checked in a browser at 1440px and 390px, and with real API requests on MySQL.
- No new migrations. Existing databases need `php artisan db:seed` to give Admin access to the Settings page.
- Next: the timezone setting on the same page (module 22).

### 2026-12-29 — Clear cache button always shown
- Changed 21.4: the button was hidden while the cache was off. No database changes.
- On SQLite 349 of the 352 tests pass and the 3 MySQL-only tests are skipped. Checked in a browser.
- Next: the timezone setting (module 22).

### 2026-12-29 — Timezone setting
- Completed module 22: the portal timezone is chosen on the Settings page and stored in `options`.
- All 371 tests pass on a temporary MySQL 8.0 server; on SQLite 368 pass and the 3 MySQL-only tests are skipped. Checked in a browser on MySQL at 1440px and 390px.
- No migrations and no new permissions.
- Next: the dashboard numbers (3.8).

### 2026-12-29 — Manual UTC offset
- Completed 22.6: the timezone dropdown also takes a manual UTC offset. No migrations.
- All 387 tests pass on a temporary MySQL 8.0 server; on SQLite 384 pass and the 3 MySQL-only tests are skipped. Checked in a browser on MySQL at 1440px and 390px.
- Next: the dashboard numbers (3.8).

### 2026-12-29 — Dashboard numbers
- Completed 3.8: the dashboard shows real numbers, the newest API requests and what needs attention. No migrations and no new permissions.
- All 395 tests pass on a temporary MySQL 8.0 server. Checked in a browser on MySQL at 1440px, 1200px, 800px and 390px, as Admin and Staff.

### 2026-12-29 — Live search on all lists
- Completed 3.10. No migrations and no new permissions.
- All 426 tests pass on a temporary MySQL 8.0 server; on SQLite 423 pass and the 3 MySQL-only tests are skipped. Checked in a browser on MySQL at 1440px and 390px, and with 500,000 log rows.

### 2026-12-29 — Sample users and roles seeder
- Completed 23.6: a repeatable seeder with a sample user for each role. No migrations and no new permissions.
- All 431 tests pass on a temporary MySQL 8.0 server; on SQLite 428 pass and the 3 MySQL-only tests are skipped. Ran the seeder twice on MySQL: the second run changed nothing.

### 2026-12-29 — Cache time, sign-in log cleanup and menu
- Completed 3.11, 4.8 to 4.10 and 21.7. No migrations and no new permissions.
- All 461 tests pass on a temporary MySQL 8.0 server; on SQLite 458 pass and the 3 MySQL-only tests are skipped. Checked in a browser on MySQL at 1720px and 390px.

### 2026-12-29 — API key labels, pausing and request log dates
- Completed 14.6, 14.7, 15.6 and 20.7. Existing databases need `php artisan migrate`. No new permissions.
- All 474 tests pass on a temporary MySQL 8.0 server; on SQLite 471 pass and the 3 MySQL-only tests are skipped. Checked in a browser on MySQL at 1440px and 390px, and with real API requests using a key from before the update.

### 2026-12-29 — Testing and security checks
- Completed 24.1 to 24.7. No migrations and no new permissions. After the update, run `php artisan portal:protect-originals` once.
- All 496 tests pass on a temporary MySQL 8.0 server; on SQLite 493 pass and the 3 MySQL-only tests are skipped. Checked 20 portal pages in a browser on MySQL: no page is broken by the new headers.
- Next: the owner's choice 24.8, then deployment preparation (25).

### 2026-12-29 — Update steps for the server
- `portal:protect-originals` stopped with a type error on the owner's server, because its configuration was cached before the update. It now says what to do, and the README has the update steps. No migrations.

### 2026-12-29 — Unlimited API keys and key deletion
- Completed 14.8 and 14.9. Existing databases need `php artisan migrate`. No new permissions.
- All 498 tests pass on a temporary MySQL 8.0 server; on SQLite 495 pass and the 3 MySQL-only tests are skipped. Checked in a browser on MySQL at 1440px and 390px, and with real API requests.

### 2026-12-29 — Show and copy API keys
- Completed 14.10. Existing databases need `php artisan migrate`. No new permissions.
- All 501 tests pass on a temporary MySQL 8.0 server; on SQLite 498 pass and the 3 MySQL-only tests are skipped. Checked in a browser on MySQL at 1440px and 390px: the full key was only in the answer of the reveal request, not in the page source, attributes, console or logs.

### 2026-12-29 — Limits for each API key
- Completed 15.7. Existing databases need `php artisan migrate`. No new permissions.
- All 516 tests pass on a temporary MySQL 8.0 server; on SQLite 512 pass and the 4 MySQL-only tests are skipped. Checked in a browser on MySQL at 1440px and 390px, and with 40 API requests at the same moment.

### 2026-12-29 — Deployment preparation
- Completed 25.4 and 25.5. 25.1 to 25.3 wait for the owner to run `php artisan portal:check-server` on the live server. No migrations and no new permissions.
- All 531 tests pass on a temporary MySQL 8.0 server; on SQLite 527 pass and the 4 MySQL-only tests are skipped. Restore, maintenance mode and the server check were tried with a running copy on MySQL.

### 2026-12-31 — Product details moved to the families
- Completed 6.8, 10.9 and 11.7. Existing databases need `php artisan migrate`; make a backup first and run `php artisan portal:list-changed-details` after it. No new permissions. Going back to an earlier version needs the backup.
- All 536 tests pass on a temporary MySQL 8.0 server; on SQLite 532 pass and the 4 MySQL-only tests are skipped. The sample catalog was added with the earlier version on MySQL and then migrated: the API sends exactly the same for all 216 products. Checked in a browser at 1440px and 390px.
- Next: the owner's choice 6.9.

### 2026-12-31 — Country dropdown
- Completed 10.10. Existing databases need `php artisan migrate`. No new permissions or routes.
- All 539 tests pass on a temporary MySQL 8.0 server; on SQLite 535 pass and the 4 MySQL-only tests are skipped. Checked in a browser at 1440px and 390px: search, save, reload, clear, errors, an older value and the read-only page for Staff.
- Next: the owner's choice 6.9.
