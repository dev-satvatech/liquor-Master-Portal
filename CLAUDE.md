# Claude Instructions — Liquor Master Portal

## Role and working approach
You are the implementation assistant for **Liquor Master Portal**, a new Laravel application in the `liquor-Master-Portal` repository. Build the backend/admin portal and API first. The public-facing frontend is not in scope yet, but keep the requested frontend directory and route separation ready.

Before changing code:
1. Inspect the existing repository structure, Laravel/PHP versions, installed packages, and the supplied admin HTML template.
2. Read `README.md` and `KNOWLEDGE_BASE.md` before each substantial task.
3. Reuse the existing template assets and conventions where practical; do not assume its file layout until inspected.
4. Do not overwrite or delete existing project work without checking it first.
5. Implement in small, testable stages. Run relevant migrations, seeders, tests, and static checks after changes.
6. If a requirement is ambiguous or conflicts with the current codebase, report the conflict and ask before making a consequential assumption.

## Project purpose
Build a centralized liquor catalog service that exposes product/catalog data to multiple client websites through an API. Products are identified/looked up using UPC/GTIN barcode data. The portal must support client API accounts with validity/expiry checks and API request logging.

## Required technology and architecture
- Laravel (confirm the installed version from the repository; do not assume).
- Spatie Laravel Media Library for centralized media management.
- Spatie Laravel Permission for roles and permissions.
- Laravel Blade only for frontend and backend views. Do not use React, Vite, or Node.js. CSS and JavaScript are plain files in `public/css` and `public/js`.
- The admin portal URL prefix is `/portal`.
- MySQL using InnoDB.
- Database timestamps are stored in UTC.
- Portal-configurable display/application timezone is stored in the database; default is `America/Chicago`, supplied by config.
- Cache support must be implemented but **disabled by default**. Provide a portal setting to enable/disable it. The default must also be controlled by configuration.
- Keep media centralized as the single source of truth. A product family and an individual product item can each have multiple images. Do not duplicate image files per client site.

## Required directory and route placement
Use these locations (relative to the Laravel application in `master-laravel/`):

| Concern | Required location |
|---|---|
| Admin/portal Blade views | `resources/views/backend/` |
| Admin/portal controllers | `app/Http/Controllers/Backend/` |
| Future frontend Blade views | `resources/views/frontend/` |
| Future frontend controllers | `app/Http/Controllers/Frontend/` |
| Portal routes | Separate route file, recommended `routes/portal.php` |
| Frontend routes | Separate route file, recommended `routes/frontend.php` |
| API routes | Separate route file, recommended `routes/api.php` or a dedicated API route file if the Laravel setup requires it |

Register custom route files correctly for the installed Laravel version. Avoid putting portal, frontend, and API routes together in one file.

## User roles
Use Spatie Permission. Required roles:
- Super Admin
- Admin
- Staff

Do not invent role permissions without a requirement. Establish a sensible permission structure and seed the three roles; document any proposed permission assignments for approval if they materially affect access.

## API scope
Implement API endpoints for:
- Get Product — single, multiple, and all; response includes related product family, product item, department, category, brand, and associated images.
- Get Brand — single, multiple, and all.
- Get Department — single, multiple, and all.
- Get Category — single, multiple, and all.

API access must be associated with client/site API accounts. Validate account status and validity/expiry on every protected request. Record API requests in a request log. Do not expose inactive/expired client accounts or unpublished/inactive catalog records unless a documented rule explicitly allows it.

The exact authentication mechanism, endpoint URLs, payload formats, rate limits, and API account fields are not specified in the source requirements. Do not silently invent a public contract. Propose a clear contract and request approval before locking it in.

## Data and schema rules
Use the table/column definitions in `KNOWLEDGE_BASE.md` as the supplied schema baseline. Preserve the supplied column names unless a migration plan is explicitly agreed. Add missing primary keys, indexes, unique constraints, and foreign keys where appropriate, but first validate relationship and uniqueness assumptions against the existing repository and data requirements.

Use explicit Eloquent `$table`, `$primaryKey`, timestamp-column mappings, and relationship definitions where the supplied names differ from Laravel conventions. Keep all tables InnoDB.

## Media rules
- Use Spatie Media Library collections/conversions.
- Product families and product items each support multiple images.
- Brand logo imagery should be migrated/represented consistently through the centralized media system. The supplied schema has `brand_logo_img`; decide how to maintain compatibility while migrating to media relations.
- API responses should return stable media URLs/metadata, not local filesystem paths.
- Validate uploads and protect against unsafe file types and oversized files.

## Seeders
Create dummy seeders for departments, categories, brands, product families, product items, barcodes, and any other required lookup/demo data. Use the exact sample department/category/brand content in `KNOWLEDGE_BASE.md` as the initial reference data.
- Make seeders repeatable/idempotent using stable slugs/keys and `updateOrCreate` or equivalent.
- Do not create fake production catalog claims. Clearly label demo data.
- `ProductSeeder.php` is referenced by the source note as “file attached”, but no separate ProductSeeder file was present in the supplied upload. Do not pretend to have inspected it; ask for it before reproducing its specific product records.

## Configuration and settings
- Add a config default for cache disabled and timezone `America/Chicago`.
- Persist portal setting changes in the `options` table or an appropriately documented settings service.
- Ensure database writes use UTC regardless of selected portal timezone.
- Apply the configured timezone only for presentation and explicitly timezone-aware business logic.
- Provide a cache flush action if cache is enabled; ensure toggling cache does not leave stale cached API/catalog responses.
- Avoid caching authenticated/account-specific API responses unless cache keys and invalidation safely include account and permission context.

## Security and quality
- Validate and authorize all portal actions.
- Protect API credentials; check them by hash, keep the full key only encrypted, and send it only after an authorized administrator asks for it (owner request, 2026-12-29).
- Enforce expiry/status server-side, not only in UI.
- Log request metadata safely; never log raw API secrets or sensitive authorization headers.
- Paginate admin lists and “multiple/all” API responses with documented limits.
- Add tests for expiry, inactive accounts, API authentication, request logging, UPC/GTIN lookup, media output, role authorization, and cache toggle behavior.
- Keep controllers thin; use Form Requests, policies/permissions, services, and API Resources where useful.
- Do not introduce unrelated frontend/storefront functionality.

## TODO maintenance (mandatory)
`TODO.md` in the repository root is the central checklist. Follow the maintenance rules at the top of that file in every development session.

## Completion report
For each task, report:
1. Files created/modified and their exact paths.
2. Database changes and migration names.
3. Routes/endpoints added.
4. Tests/commands run and results.
5. Any assumptions, open questions, or work not completed.
