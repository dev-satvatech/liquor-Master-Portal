# Liquor Master Portal — Knowledge Base

## 1. Project overview

**Repository:** `liquor-Master-Portal`

**Purpose:** A centralized liquor master catalog service that provides product/catalog information to multiple client websites through an API. Product lookup is based on UPC/GTIN barcode information. The portal manages multiple client/site API accounts, their validity and expiry, and API request logs.

**Current phase:** Backend/admin portal and API only. The frontend is not part of the current implementation scope.

**Admin HTML template source:** `html template/Admin-panel` (relative to repository root, as stated in the supplied brief). Inspect the actual directory before copying or integrating assets.

## 2. API capabilities required

| Resource | Required retrieval modes | Product response relationships |
|---|---|---|
| Product | Single / Multiple / All | Product family, product item, department, category, brand, images |
| Brand | Single / Multiple / All | Include associated brand image/media where available |
| Department | Single / Multiple / All | — |
| Category | Single / Multiple / All | — |

The API serves multiple client websites. API accounts need validity/expiry checks. API requests must be logged.

The addresses, access rules, response format and limits were approved by the owner on 2026-12-29. See section 12.

## 3. Required code organization

| File type / concern | Destination |
|---|---|
| Backend portal Blade templates | `resources/views/backend/` |
| Backend portal controllers | `app/Http/Controllers/Backend/` |
| Future frontend Blade templates | `resources/views/frontend/` |
| Future frontend controllers | `app/Http/Controllers/Frontend/` |
| Portal route definitions | `routes/portal.php` (recommended dedicated file) |
| Frontend route definitions | `routes/frontend.php` (recommended dedicated file) |
| API route definitions | `routes/api.php` or a dedicated API route file registered by the app |

The route files must be registered with Laravel's routing bootstrap/provider mechanism appropriate to the installed Laravel version.

Suggested supporting locations (implementation organization, not explicitly mandated):
- `app/Models/` — Eloquent models.
- `app/Http/Requests/Backend/` — portal validation.
- `app/Http/Resources/Api/` — API response resources.
- `app/Services/` — catalog lookup, account validation, logging, and cache services.
- `database/migrations/` — schema.
- `database/seeders/` — reference and demo data.
- `tests/Feature/` — portal/API feature tests.

## 4. Roles and packages

Required roles:
- `Super Admin`
- `Admin`
- `Staff`

Required packages:
- Spatie Laravel Media Library.
- Spatie Laravel Permission.

The source brief does not specify detailed permission assignments. Define permissions explicitly and avoid assuming all three roles have identical access.

## 5. Database schema baseline

The following table definitions are supplied as the baseline. The original note does not show primary-key, index, foreign-key, or unique-constraint declarations; add these deliberately after validating the relationships and lookup rules.

All tables must use **InnoDB**, `utf8mb4`, and `utf8mb4_unicode_ci` where applicable.

### 5.1 `brands`

| Column | Type / rule |
|---|---|
| `brand_id` | `BIGINT UNSIGNED NOT NULL` |
| `brand_name` | `VARCHAR(255) NOT NULL` |
| `brand_slug` | `VARCHAR(255) NOT NULL` |
| `brand_is_active` | `TINYINT(1) NOT NULL DEFAULT 1` |
| `brand_since` | `SMALLINT UNSIGNED NULL`; year founded |
| `brand_website` | `VARCHAR(255) NULL` |
| `brand_short_description` | `VARCHAR(500) NULL` |
| `brand_description` | `TEXT NULL` |
| `brand_logo_img` | `VARCHAR(255) NULL` |
| `brand_license` | `TEXT NULL` |
| `brand_created_at` | `TIMESTAMP NULL` |
| `brand_updated_at` | `TIMESTAMP NULL` |

### 5.2 `categories`

| Column | Type / rule |
|---|---|
| `category_id` | `BIGINT UNSIGNED NOT NULL` |
| `department_id` | `BIGINT UNSIGNED NOT NULL` |
| `parent_category_id` | `BIGINT UNSIGNED NULL` |
| `category_name` | `VARCHAR(255) NOT NULL` |
| `category_slug` | `VARCHAR(255) NOT NULL` |
| `category_key` | `VARCHAR(255) NULL` |
| `category_path` | `VARCHAR(255) NOT NULL` |
| `category_sort_order` | `SMALLINT UNSIGNED NOT NULL DEFAULT 0` |
| `category_is_active` | `TINYINT(1) NOT NULL DEFAULT 1` |
| `category_short_description` | `VARCHAR(500) NULL` |
| `category_description` | `TEXT NULL` |
| `category_created_at` | `TIMESTAMP NULL` |
| `category_updated_at` | `TIMESTAMP NULL` |

### 5.3 `departments`

| Column | Type / rule |
|---|---|
| `department_id` | `BIGINT UNSIGNED NOT NULL` |
| `department_slug` | `VARCHAR(255) NOT NULL` |
| `department_key` | `VARCHAR(255) NULL` |
| `department_name` | `VARCHAR(255) NOT NULL` |
| `department_short_description` | `VARCHAR(500) NULL` |
| `department_description` | `TEXT NULL` |
| `department_sort_order` | `SMALLINT UNSIGNED NOT NULL DEFAULT 0` |
| `department_is_active` | `TINYINT(1) NOT NULL DEFAULT 1` |
| `department_created_at` | `TIMESTAMP NULL` |
| `department_updated_at` | `TIMESTAMP NULL` |

### 5.4 `options`

| Column | Type / rule |
|---|---|
| `option_id` | `BIGINT UNSIGNED NOT NULL` |
| `option_key` | `VARCHAR(191) NOT NULL` |
| `option_value` | `LONGTEXT NULL` |
| `option_created_at` | `TIMESTAMP NULL` |
| `option_updated_at` | `TIMESTAMP NULL` |

`scheduler_last_run` is not a setting: the scheduler saves there every minute that it ran, and `portal:check-server` reads it.

Use this for portal-managed options such as cache enablement and configured timezone unless a dedicated settings approach is chosen and documented.

### 5.5 `product_barcodes`

| Column | Type / rule |
|---|---|
| `product_barcode_id` | `BIGINT UNSIGNED NOT NULL` |
| `product_item_id` | `BIGINT UNSIGNED NOT NULL` |
| `product_barcode_code_raw` | `VARCHAR(32) NOT NULL` |
| `product_barcode_gtin14` | `VARCHAR(14) NULL` |
| `product_barcode_kind` | `VARCHAR(20) NOT NULL DEFAULT 'unit'` |
| `product_barcode_source` | `VARCHAR(30) NOT NULL DEFAULT 'bottlepos'` |
| `product_barcode_created_at` | `TIMESTAMP NULL` |
| `product_barcode_updated_at` | `TIMESTAMP NULL` |

### 5.6 `product_families`

| Column | Type / rule |
|---|---|
| `product_family_id` | `BIGINT UNSIGNED NOT NULL` |
| `department_id` | `BIGINT UNSIGNED NOT NULL` |
| `brand_id` | `BIGINT UNSIGNED NULL` |
| `category_id` | `BIGINT UNSIGNED NULL` |
| `product_family_name` | `VARCHAR(255) NOT NULL` |
| `product_family_slug` | `VARCHAR(255) NOT NULL` |
| `product_family_description` | `TEXT NULL`; plain text |
| `product_family_description_html` | `MEDIUMTEXT NULL`; the same text with formatting. Not in the supplied baseline, approved by the owner on 2026-12-29 |
| `product_family_tasting_notes` | `TEXT NULL` |
| `product_family_abv` | `DECIMAL(5,2) NULL` |
| `product_family_ibu` | `DECIMAL(5,1) NULL` |
| `product_family_thc_mg` | `DECIMAL(7,2) NULL` |
| `product_family_country` | `VARCHAR(100) NULL`. Two-letter country code (ISO 3166-1, and `XK` for Kosovo), such as `US`. `App\Support\Countries` has the names. An older value that is no known country stays until another country is chosen |
| `product_family_state` | `VARCHAR(100) NULL` |
| `product_family_region` | `VARCHAR(100) NULL` |
| `product_family_varietal` | `VARCHAR(100) NULL` |
| `product_family_style` | `VARCHAR(100) NULL` |
| `product_family_origin` | `VARCHAR(100) NULL` |
| `product_family_brewery` | `VARCHAR(100) NULL` |
| `product_family_subtype` | `VARCHAR(100) NULL` |
| `product_family_age_years` | `SMALLINT UNSIGNED NULL` |
| `product_family_locked_fields` | `JSON NULL`; list of field names. Added on owner request, 2026-12-31. Nothing uses it yet |
| `product_family_status` | `VARCHAR(20) NOT NULL DEFAULT 'draft'` |
| `product_family_created_at` | `TIMESTAMP NULL` |
| `product_family_updated_at` | `TIMESTAMP NULL` |

### 5.7 `product_items`

| Column | Type / rule |
|---|---|
| `product_item_id` | `BIGINT UNSIGNED NOT NULL` |
| `product_family_id` | `BIGINT UNSIGNED NOT NULL` |
| `product_item_gtin` | `VARCHAR(14) NULL` |
| `product_item_volume` | `DECIMAL(10,2) NULL` |
| `product_item_volume_unit` | `VARCHAR(5) NULL` |
| `product_item_single_volume` | `DECIMAL(10,2) NULL` |
| `product_item_single_volume_unit` | `VARCHAR(5) NULL` |
| `product_item_pack_count` | `SMALLINT UNSIGNED NOT NULL DEFAULT 1` |
| `product_item_pack_note` | `VARCHAR(100) NULL` |
| `product_item_container` | `VARCHAR(30) NULL` |
| `product_item_status` | `VARCHAR(20) NOT NULL DEFAULT 'draft'` |
| `product_item_sort_order` | `SMALLINT UNSIGNED NOT NULL DEFAULT 0` |
| `product_item_created_at` | `TIMESTAMP NULL` |
| `product_item_updated_at` | `TIMESTAMP NULL` |

### 5.8 `product_family_meta`

| Column | Type / rule |
|---|---|
| `product_family_meta_id` | `BIGINT UNSIGNED NOT NULL` |
| `product_family_id` | `BIGINT UNSIGNED NOT NULL` |
| `product_family_meta_key` | `VARCHAR(100) NOT NULL` |
| `product_family_meta_value` | `LONGTEXT NULL`, `utf8mb4_bin`, JSON validity check |

Until 2026-12-31 the details from `abv` to `age_years` and this table (as `product_item_meta`) belonged to the items, and items had a `product_item_web_title`. The owner asked to move them to the families and to remove the web title. How existing data was moved:
- A family got the first value found in its items: published items before drafts, then in the order of the list.
- A family got the extra details of all its items. One that several items shared is there once.
- `product_item_details_archive` keeps what a family does not show: `product_item_id`, `product_family_id` and `product_item_details` (JSON with the web title, every value that differed, and the extra details of an item when they were not those of the family). The application does not use it, except `php artisan portal:list-changed-details`, which lists the differences. Drop the table when it is no longer needed.

### 5.9 Relationship interpretation

The supplied columns indicate these intended relationships:
- A category belongs to a department.
- A category may have a parent category (self-referencing hierarchy).
- A product family belongs to a department and may belong to a brand and category.
- A product item belongs to a product family.
- A barcode belongs to a product item.
- Product family metadata belongs to a product family (owner request, 2026-12-31).

Unique rules (2026-12-29):
- `product_items.product_item_gtin` and `product_barcodes.product_barcode_gtin14` are unique: one product per UPC/GTIN (owner decision). Both may be empty.
- `product_item_gtin` is the main barcode of an item. It is one of the item's `product_barcodes` with the kind `unit`. No other item may use the same GTIN in either table.
- A GTIN is stored with 14 digits, including leading zeros.
- `product_barcode_code_raw` is indexed but not unique, because store codes without a GTIN can repeat.
- `department_slug`, `brand_slug`, `product_family_slug` and `option_key` are unique. `category_path` is unique within a department.
- Metadata keys may repeat on a product family.

Brands have no direct link to departments (owner decision, 2026-12-29). A brand is connected to a product family, and the product family is connected to a department. The department grouping of brands in section 7.3 is therefore reference only and is not stored.

### 5.10 Client websites and API keys

Not part of the supplied baseline. Approved by the owner on 2026-12-29.

`api_clients`: `id`, `name`, `website_url`, `contact_name`, `contact_email`, `notes`, `status` (`active` or `suspended`), `starts_on`, `ends_on`, `created_at`, `updated_at`. The contact fields and notes are optional.

`api_keys`: `id`, `api_client_id`, `label` (what the key is for; null for keys from before labels), `key_start` (first characters, to recognize the key), `key_hash` (SHA-256, unique), `key_encrypted` (the full key, encrypted with `APP_KEY`; null for cancelled keys and keys from before 2026-12-29), `requests_per_minute`, `requests_per_hour`, `requests_per_day`, `timeout_seconds`, `max_payload_kb` (custom limits; null uses the default), `last_used_at`, `paused_at` (set while the key is paused), `cancelled_at`, `created_at`, `updated_at`.

`api_key_events`: `id`, `api_client_id`, `api_key_id` (null after the key is deleted), `key_label`, `key_start`, `user_id`, `user_name`, `user_email`, `action` (`viewed`, `paused`, `resumed` or `deleted`), `created_at`. Who viewed (showed or copied), paused, resumed or deleted a key, and when. The label, name and email stay as they were. Deleted together with the website.

Rules:
- A website has access from the start of `starts_on` to the end of `ends_on`, in the portal timezone. These two are calendar dates, not UTC times.
- "Expired" and "Not started" follow from the dates and are not stored. A later end date renews the website.
- A suspended website has no access, whatever its dates are.
- A website sends its key from its own server in the `Authorization: Bearer` header.
- Super Admin and Admin can show and copy a full key (owner request, 2026-12-29; before, a key was shown only once). It is masked by default. Only `POST /portal/api-clients/{client}/keys/{key}/reveal` sends the full key, at most 30 times a minute for each user, and every time is recorded in `api_key_events`. Never put a full key in a view, session, log or error message.
- API requests are checked with `key_hash` only, so they do not depend on `APP_KEY`. The encrypted copy is only for showing the key. A key without a copy, or one encrypted with another `APP_KEY`, keeps working but cannot be shown. To replace it, create a new key, change the website to it and cancel the old one.
- A website can have any number of keys (owner request, 2026-12-29; before, at most two). A cancelled key never works again and stays in the list. A deleted key stops working at once and disappears from the list, but stays in the key history and the request log.
- A new key needs a label of up to 100 characters. Labels can be changed at any time and need not be unique.
- A paused key is refused on every request until it is resumed. The key and its label stay the same. Pausing, resuming and deleting are recorded in `api_key_events`.
- Every key has its own request counts (section 12.1). A key uses the default limits from Settings, except for the limits that were changed for that key. Super Admin and Admin change both.
- Super Admin and Admin manage websites and keys. Only a Super Admin can delete a website or a key, also when keys were used. Its keys are deleted with it. Staff has no access.

## 6. Media model

Use Spatie Media Library as the centralized media source of truth.
- Multiple images can be attached to each product family.
- Multiple images can be attached to each product item.
- Brand logo media should also be managed consistently through the media library.
- The `brand_logo_img` column stays in the table but is not used: the portal does not read, fill or change it. The logo is in the media library, and the API must take it from there (2026-12-29).
- API product payloads must include the relevant product-family and product-item images, plus brand image where available.

How it is stored (2026-12-29):
- Table `media` of the package. `model_type` is `product_family`, `product_item` or `brand`. The collection is `images` for products and `logo` for brands.
- One file per image, shared by every client website. The smaller versions are on one public disk (`MEDIA_DISK`). The uploaded original is on a private disk (`MEDIA_ORIGINALS_DISK`), because its public address could be worked out from theirs and a photo can contain the location where it was taken.
- Each image also has a `thumb` (up to 300 pixels) and a `large` (up to 1200 pixels) WebP version.
- The order is `order_column`. The first image is the main one.
- Allowed: JPG, PNG and WebP, up to 10 MB and 5000 by 5000 pixels, 20 per product family or item. The limits are in `config/portal.php`.
- The file name has a random part and does not change when the product is renamed, so its address is stable. Images of drafts are not listed anywhere public, but anyone with the address can open them.

## 7. Initial dummy reference data

### 7.1 Departments

Use these initial departments and descriptions:

| Slug | Name | Short description |
|---|---|---|
| `wine` | Wine | Red, white, rosé and sparkling wines for everyday drinking and special occasions. |
| `spirits` | Spirits | Whiskey, vodka, tequila, rum, gin, brandy, liqueurs and more. |
| `beer` | Beer | Domestic, imported and craft beer, from lagers and IPAs to ciders, hard seltzers and kegs. |
| `thc` | THC | Hemp-derived THC beverages and seltzers. |
| `extras` | Extras | Mixers, soda, juice, ice, cups and gift bags to round out your order. |

### 7.2 Categories

Use the following department/category/description seed data:

**Beer**
- IPA — Hop-forward India pale ales, from hazy and juicy to crisp and bitter.
- Lager — Clean, crisp, easy-drinking lagers.
- Ale — Ales of every colour, from pale and amber to brown.
- Pilsner — Light, crisp pilsners with a clean finish.
- Stout — Dark, roasty stouts and porters.
- Wheat — Wheat beers, witbiers and hefeweizens.
- Cider — Hard ciders made from apples and other fruit.
- Hard Seltzer — Light, fruit-flavoured hard seltzers.
- Kegs — Kegs for parties and events.

**Extras**
- Mixers — Tonic, ginger beer, cocktail mixers and more.
- Soda & Water — Soft drinks, sparkling water and still water.
- Juice — Juices for mixing and drinking.
- Bitters & Syrups — Bitters, simple syrups and cocktail syrups.
- Ice — Bagged ice to keep everything cold.
- Cups & Glassware — Party cups and glassware.
- Gift Bags — Bottle bags and gift bags.

**Spirits**
- Whiskey — Bourbon, Tennessee whiskey, Scotch, rye and more.
- Vodka — Plain and flavoured vodkas.
- Tequila — Blanco, reposado and añejo tequilas.
- Mezcal — Smoky, agave-based mezcals.
- Rum — White, gold, dark and spiced rums.
- Gin — London dry and contemporary gins.
- Brandy — Brandy and cognac.
- Liqueur — Cream, fruit, herbal and coffee liqueurs.
- Sake — Japanese rice wine.

No category list was supplied for Wine or THC. Do not invent category records for them unless requested.

### 7.3 Brands

The supplied brand seed reference is grouped by department. Use the following exact values:

**Beer**
- `heineken`: Heineken; founded 1864; `https://www.heineken.com`; Dutch lager brand, founded by Gerard Adriaan Heineken in Amsterdam in 1864.
- `budweiser`: Budweiser; founded 1876; `https://www.budweiser.com`; American lager introduced by Adolphus Busch in St. Louis, Missouri, in 1876.
- `corona`: Corona; founded 1925; website not supplied; Mexican lager first brewed by Cervecería Modelo in Mexico City in 1925.
- `guinness`: Guinness; founded 1759; `https://www.guinness.com`; Irish stout brand, founded by Arthur Guinness at St. James's Gate, Dublin, in 1759.
- `stella-artois`: Stella Artois; founded 1926; `https://www.stellaartois.com`; Belgian pilsner from Leuven, first brewed as a Christmas beer in 1926.

**Wine**
- `barefoot`: Barefoot; founding year not supplied; `https://www.barefootwine.com`; California wine brand owned by E. & J. Gallo Winery.
- `yellow-tail`: [yellow tail]; founded 2001; `https://www.yellowtailwine.com`; Australian wine brand from Casella Family Brands in Yenda, New South Wales, launched in 2001.
- `josh-cellars`: Josh Cellars; founded 2007; `https://www.joshcellars.com`; California wine brand founded by Joseph Carr in 2007 and named after his father.
- `beringer`: Beringer; founded 1876; `https://www.beringer.com`; Napa Valley winery founded by Jacob and Frederick Beringer in St. Helena, California, in 1876.
- `robert-mondavi`: Robert Mondavi; founded 1966; website not supplied; Napa Valley winery founded by Robert Mondavi in Oakville, California, in 1966.

**THC**
- `cann`: Cann; founded 2019; `https://www.drinkcann.com`; Cannabis-infused social tonic brand, launched in 2019.
- `wynk`: Wynk; founding year and website not supplied; Brand of hemp-derived THC beverages.
- `cycling-frog`: Cycling Frog; founding year and website not supplied; Brand of hemp-derived THC beverages.
- `brez`: Brez; founding year and website not supplied; Brand of hemp-derived cannabinoid beverages.
- `uncle-arnies`: Uncle Arnie's; founding year and website not supplied; Brand of cannabis-infused beverages.

**Extras**
- `fever-tree`: Fever-Tree; founded 2005; `https://www.fever-tree.com`; British premium mixer brand founded by Charles Rolls and Tim Warrillow in 2005.
- `schweppes`: Schweppes; founded 1783; website not supplied; Mixer and soft drink brand, founded by Johann Jacob Schweppe in Geneva in 1783.
- `coca-cola`: Coca-Cola; founded 1886; `https://www.coca-cola.com`; Soft drink created by John Pemberton in Atlanta, Georgia, in 1886.
- `red-bull`: Red Bull; founded 1987; `https://www.redbull.com`; Austrian energy drink brand, launched in 1987.
- `san-pellegrino`: S.Pellegrino; founded 1899; `https://www.sanpellegrino.com`; Italian sparkling mineral water from San Pellegrino Terme, bottled since 1899.

**Spirits**
- `johnnie-walker`: Johnnie Walker; founded 1820; `https://www.johnniewalker.com`; Scotch whisky brand that traces its roots to John Walker's grocery in Kilmarnock, Scotland, in 1820.
- `jack-daniels`: Jack Daniel's; founded 1866; `https://www.jackdaniels.com`; Tennessee whiskey distilled in Lynchburg, Tennessee, since 1866.
- `absolut`: Absolut; founded 1979; `https://www.absolut.com`; Swedish vodka made in Åhus, launched in 1979.
- `bacardi`: Bacardi; founded 1862; `https://www.bacardi.com`; Rum brand founded by Facundo Bacardí Massó in Santiago de Cuba in 1862.
- `bombay-sapphire`: Bombay Sapphire; founded 1987; `https://www.bombaysapphire.com`; London dry gin launched in 1987 and distilled at Laverstoke Mill, England.

The brand seed reference maps each brand to a department slug. The department association should be stored through the brand's intended schema/model relationship only if such a relationship is designed; the supplied `brands` table itself does not contain a `department_id` column. Do not silently add one without documenting the schema decision.

## 8. Product seeder source status

The owner supplied `ProductSeeder.php` on 2026-12-29. It was written for another schema, so `database/seeders/ProductSeeder.php` keeps its structure, brand products, test barcodes and labels, and leaves out what this schema does not have: store prices and stock (`PosItem`), the SEO fields of a family, and image paths. The generic "Sample IPA 01" names were replaced with product types, such as "Sample West Coast IPA".

## 9. Cache requirements

- Cache implementation must be cache-ready.
- Default cache state is disabled, controlled by configuration.
- Portal settings must allow enabling/disabling cache.
- Store the runtime setting in the database (the `options` table is the supplied candidate).
- Provide a cache flush operation.
- Define invalidation for product, family, brand, category, department, media, and API account changes.
- Do not cache API output in a way that bypasses account validity/expiry or leaks data between client accounts.

How it works (2026-12-29), `app/Services/Catalog/CatalogCache.php`:
- Only successful catalog responses of the API are kept. They are the same for every website, so nothing about a website, key or user is in them. If a response ever depends on the website, the website must become part of the cache key.
- The key, status and dates of the website and the limits of the key are checked before the cache is used, and accounts are never cached. An account change therefore needs no clearing.
- Options: `cache_enabled` (`1` or `0`), `cache_seconds` (how long a response is kept at most, 1 to 31536000) and `cache_version` (random text). Without the first two, `portal.cache` in the config counts: off, and 86400 seconds.
- Clearing and saving the settings start a new `cache_version`, so a new time counts for every response at once. Older responses are never used again. With the `database` store, `portal:prune-cache` deletes them every hour.
- Every change to a department, category, brand, family, item, barcode, extra detail or image clears the cache after the database transaction, also when the cache is off. Code that changes these without model events, such as a bulk update or delete, must call `CatalogCache::catalogChanged()`.
- Super Admin and Admin (`settings.manage`) change settings and clear the cache (owner decision).

## 10. Timezone requirements

- Store all database timestamps in UTC.
- Portal timezone setting is stored in the database.
- Default timezone is `America/Chicago`, provided through configuration.
- Convert UTC timestamps to the configured timezone for portal display.
- Do not change database storage timezone when an administrator changes the display timezone.

How it works (2026-12-29), `app/Support/PortalTimezone.php`:
- Option: `timezone`, a name from PHP's timezone list, such as `America/Chicago`, or a manual offset, such as `+05:30` (owner request). Offsets go from `-12:00` to `+14:00`, to the minute, and have no daylight saving time. Without the option, or when the saved value is not valid, `portal.timezone` in the config counts.
- Code must use `app(PortalTimezone::class)->name()`, not the config value. It is read from the database once per request.
- Dates are shown with `<x-backend::datetime>`. To show the timezone itself, use `label()`, which writes an offset as `UTC+05:30`. API responses stay in UTC.
- The access dates of client websites and the day filter of the request log are calendar days in this timezone. A change of timezone moves the hour access starts and stops, from the next request on. The saved dates do not change.

## 11. Outstanding design decisions

These items are not defined by the supplied brief and need confirmation/design:
1. Resolved, see section 5.10: API account fields, API keys, expiry rules, and status values.
2. Resolved, see section 12.6: API request log and retention.
3. Resolved, see section 12: API addresses, versioning, pages and response format.
4. Resolved, see section 12.2: “multiple” and “all” retrieval, filters and page size.
5. Resolved, see section 12.3: draft and inactive records are never sent.
6. Resolved, see section 5.9: unique constraints for UPC/raw barcode/GTIN, slugs, and metadata keys.
7. Resolved, see section 5.9: brand-to-department association.
8. Resolved, see section 6: `brand_logo_img` is kept but not used.
9. Resolved, see section 8: records in `ProductSeeder.php`.
10. Detailed permissions for Super Admin, Admin, and Staff.

## 12. API contract, version 1

Approved by the owner on 2026-12-29. Client websites depend on it: fields may be added, but removing or renaming one needs `/api/v2`. The API is read-only.

### 12.1 Access
- Header `Authorization: Bearer <key>`, sent from the website's own server. Keys are not accepted in the address. Web pages of other sites cannot call the API (no CORS headers).
- Every request checks the key and the status and dates of the website (section 5.10).
- Limits are for each key, never shared, also not by keys of one website (owner request, 2026-12-29; before, 120 a minute for each website). `App\Http\Middleware\EnforceApiLimits`, `App\Enums\ApiLimit`:

  | Limit | Default until saved in Settings | Option | Above it |
  |---|---|---|---|
  | Requests per minute | 120 | `api_requests_per_minute` | 429 |
  | Requests per hour | 7200 | `api_requests_per_hour` | 429 |
  | Requests per day | 172800 | `api_requests_per_day` | 429 |
  | Request timeout | 30 seconds | `api_timeout_seconds` | 504 |
  | Request payload | 1024 KB | `api_max_payload_kb` | 413 |

- An interval starts with the first request in it, and the count starts again when it is over. Counters are in `CACHE_STORE` with the key id and the interval in their name. A request refused with 429 is not counted; other refused requests of a key with access are. Requests with a paused key are refused earlier and are not counted.
- The limits are read on every request, so a change counts from the next request on.
- Headers with every counted response: `X-RateLimit-Limit` and `X-RateLimit-Remaining` for the minute, and the same with `-Hour` and `-Day`. A 429 also has `Retry-After` (seconds) and `X-RateLimit-Reset` (Unix time).
- Timeout: MySQL stops a query that takes longer, no new query starts after the time is over, and PHP stops slow code. A request can therefore run somewhat longer than the timeout. When PHP stops the code, which is rare, the request is not in the request log. A lower limit of the web server counts first.
- 60 requests a minute for each IP address with a missing, wrong or cancelled key (added on 2026-12-29). After that they get `too_many_requests`. Requests with a correct key from the same address are not affected.

### 12.2 Addresses
All are `GET` and start with `/api/v1`.

| To get | Address |
|---|---|
| One product by UPC or GTIN | `/products/{code}` |
| Several products | `/products?codes=...` or `/products?ids=...`, separated by commas, up to 100 |
| All products | `/products`, optional filters `department`, `category` and `brand` with an id |
| One brand, department or category | `/brands/{id}`, `/departments/{id}`, `/categories/{id}` |
| Several | `/brands?ids=...`, `/departments?ids=...`, `/categories?ids=...`, up to 100 |
| All | `/brands`, `/departments`, `/categories` |

- `page` and `per_page` (50, up to 100) divide the "all" lists.
- A product is one product item. Barcodes belong to the item, never to the family. An item can have several barcodes, and each belongs to one item.
- A UPC-A, UPC-E, EAN or GTIN-14 finds the item in every form. A case barcode finds it too, and `matched` shows the kind `case`.
- Store codes are not a UPC or GTIN. They find nothing and are not in the response.
- A category filter includes its subcategories. The filters can be combined with each other, but not with `ids` or `codes`.

### 12.3 What is sent
- Only published items of a published family.
- An inactive department or category is not sent, and neither are its subcategories and products.
- An inactive brand is not sent. Its products are sent with `brand` null.
- The `brand_license` field and the original image files are not sent. An original photo can contain the location where it was taken.

### 12.4 Responses
- One record: `{"data": {...}}`. A list: `{"data": [...], "meta": {"page", "per_page", "total", "last_page"}}`. With `ids` or `codes`, `meta` also has `not_found`.
- Product: `id`, `title`, `gtin`, `barcodes` (`code`, `gtin`, `kind`), `matched` (`code`, `kind`; only when codes were used), `volume` and `single_volume` (`value`, `unit`), `pack_count`, `pack_note`, `container`, `abv`, `ibu`, `thc_mg`, `age_years`, `country`, `state`, `region`, `origin`, `varietal`, `style`, `brewery`, `subtype`, `details` (`name`, `value`), `images`, `family` (`id`, `name`, `slug`, `description`, `description_html`, `tasting_notes`, `images`), `department`, `category` and `brand` (`id`, `name`, `slug`; the brand also `logo`), `updated_at`.
- `abv` to `subtype` and `details` are the same for every item of a family since 2026-12-31, because they are stored in the family. They stay at the same place in the response. `title` is the family name and the size.
- `updated_at` is in UTC and is the last change of the item's or family's own fields. A change to only images, barcodes or extra details does not change it.
- `description` is plain text. `description_html` is the same text as HTML, added on 2026-12-29. It has only `h2`, `h3`, `p`, `br`, `strong`, `em`, `u`, `s`, `ul`, `ol`, `li`, `blockquote` and `a` with `href` (http, https or mailto). It is null when there is no description.
- Brand: `id`, `name`, `slug`, `founded`, `website`, `short_description`, `description`, `logo`.
- Department: `id`, `name`, `slug`, `key`, `short_description`, `description`, `sort_order`.
- Category: `id`, `name`, `slug`, `key`, `path`, `department_id`, `parent_category_id`, `short_description`, `description`, `sort_order`.
- Image or logo: `id`, `thumb_url`, `large_url`. Item and family images are separate, main image first.

### 12.5 Errors
Always `{"error": {"code", "message"}}`.

| Status | Code |
|---|---|
| 401 | `invalid_key` |
| 403 | `key_paused` (added on 2026-12-29), `access_suspended`, `access_expired`, `access_not_started` |
| 404 | `not_found` |
| 413 | `payload_too_large` (added on 2026-12-29) |
| 422 | `invalid_request` |
| 429 | `too_many_requests`, with a `Retry-After` header in seconds |
| 500 | `server_error` |
| 504 | `timeout` (added on 2026-12-29) |

### 12.6 Request log
- Table `api_request_logs`: `id`, `api_client_id`, `client_name`, `key_start`, `method`, `address`, `status`, `duration_ms`, `ip_address`, `created_at`.
- Refused requests are logged too, except the ones above the limit for wrong keys. A full key is never stored, also not when it was put in the address.
- Kept for 90 days, also after the website is deleted. The website name stays in the log.
- Shown in the portal at `/portal/api-logs` to users with `clients.manage`. Days in its filter are in the portal timezone.
