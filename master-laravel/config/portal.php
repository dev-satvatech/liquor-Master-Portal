<?php

use App\Enums\PortalPermission;

return [

    /*
    |--------------------------------------------------------------------------
    | Branding
    |--------------------------------------------------------------------------
    |
    | Logo shown in the side menu and on the sign-in page, relative to the
    | public folder. Replace the file or point to another one.
    |
    */

    'logo' => env('PORTAL_LOGO', 'images/portal-logo.png'),

    /*
    |--------------------------------------------------------------------------
    | Display timezone
    |--------------------------------------------------------------------------
    |
    | Counts until a timezone is saved on the Settings page. Used to show dates
    | and for calendar days, such as the access dates of client websites. The
    | database always stores UTC. Read it with App\Support\PortalTimezone.
    |
    */

    'timezone' => env('PORTAL_TIMEZONE', 'America/Chicago'),

    /*
    |--------------------------------------------------------------------------
    | Images
    |--------------------------------------------------------------------------
    |
    | Limits for uploaded images. The PHP settings upload_max_filesize and
    | post_max_size of the server can be lower, and then those count.
    |
    | "originals_disk" keeps the uploaded files. It must not be public, because
    | a photo can contain the location where it was taken. The smaller versions
    | that websites get are on the public disk in config/media-library.php.
    |
    */

    'images' => [
        'originals_disk' => env('MEDIA_ORIGINALS_DISK', 'local'),
        'max_kilobytes' => 10240,
        'max_dimension' => 5000,
        'max_per_upload' => 10,
        'max_per_product' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | API for client websites
    |--------------------------------------------------------------------------
    |
    | Part of the approved API contract, see KNOWLEDGE_BASE.md section 12.
    | Every API key has limits and counters of its own. "limits" are the
    | defaults until they are saved on the Settings page. A key can have
    | custom limits. The names are the values of App\Enums\ApiLimit.
    |
    */

    'api' => [
        'limits' => [
            'requests_per_minute' => 120,
            // As many as 120 a minute allows, so these stop nothing until they are lowered.
            'requests_per_hour' => 7200,
            'requests_per_day' => 172800,
            'timeout_seconds' => 30,
            'max_payload_kb' => 1024,
        ],
        // For each IP address, with a missing, wrong or cancelled key.
        'wrong_key_requests_per_minute' => 60,
        'per_page' => 50,
        'max_per_page' => 100,
        'max_batch' => 100,
        'log_days' => 90,
    ],

    /*
    |--------------------------------------------------------------------------
    | Catalog cache
    |--------------------------------------------------------------------------
    |
    | Keeps catalog responses of the API. "enabled" counts until the switch on
    | the Settings page is saved for the first time, and so does "seconds", how
    | long a response is kept at most. Catalog changes clear the cache at once.
    |
    */

    'cache' => [
        'enabled' => env('PORTAL_CACHE_ENABLED', false),
        'seconds' => 86400,
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic cleanup of the sign-in logs
    |--------------------------------------------------------------------------
    |
    | These count until the cleanup is saved on the Settings page. "frequency"
    | is daily, weekly or monthly, "time" is in the portal timezone, and "days"
    | is how long a sign-in log is kept. See App\Support\LoginLogCleanup.
    |
    */

    'login_log_cleanup' => [
        'enabled' => false,
        'frequency' => 'monthly',
        'time' => '03:30',
        'days' => 365,
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTPS only (HSTS)
    |--------------------------------------------------------------------------
    |
    | How long browsers must refuse to open this address without HTTPS, in
    | seconds. 0 turns it off. Browsers remember it, so turn it on only when
    | the certificate is known to work and to renew itself.
    |
    */

    'hsts_seconds' => (int) env('HSTS_SECONDS', 0),

    /*
    |--------------------------------------------------------------------------
    | Side menu
    |--------------------------------------------------------------------------
    |
    | An entry becomes a link as soon as its named route exists. Until then it
    | is shown as "Soon". "active" is the route name pattern to highlight,
    | or a list of them.
    | "permission" hides the entry from users who do not have it. With a list,
    | one of them is enough.
    |
    */

    'navigation' => [
        'Overview' => [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'portal.dashboard', 'active' => 'portal.dashboard'],
        ],
        'Catalog' => [
            ['label' => 'Products', 'icon' => 'bottle', 'route' => 'portal.products.index', 'active' => 'portal.products.*', 'permission' => [PortalPermission::ViewCatalog->value, PortalPermission::ManageCatalog->value]],
            ['label' => 'Departments', 'icon' => 'layers', 'route' => 'portal.departments.index', 'active' => 'portal.departments.*', 'permission' => [PortalPermission::ViewCatalog->value, PortalPermission::ManageCatalog->value]],
            ['label' => 'Categories', 'icon' => 'categories', 'route' => 'portal.categories.index', 'active' => 'portal.categories.*', 'permission' => [PortalPermission::ViewCatalog->value, PortalPermission::ManageCatalog->value]],
            ['label' => 'Brands', 'icon' => 'tag', 'route' => 'portal.brands.index', 'active' => 'portal.brands.*', 'permission' => [PortalPermission::ViewCatalog->value, PortalPermission::ManageCatalog->value]],
        ],
        'API' => [
            ['label' => 'Client websites', 'icon' => 'globe', 'route' => 'portal.api-clients.index', 'active' => 'portal.api-clients.*', 'permission' => PortalPermission::ManageClients->value],
            ['label' => 'API keys', 'icon' => 'key', 'route' => 'portal.api-keys.index', 'active' => 'portal.api-keys.*', 'permission' => PortalPermission::ManageClients->value],
            ['label' => 'Request log', 'icon' => 'activity', 'route' => 'portal.api-logs.index', 'active' => 'portal.api-logs.*', 'permission' => PortalPermission::ManageClients->value],
        ],
        'System' => [
            ['label' => 'Users & roles', 'icon' => 'users', 'route' => 'portal.users.index', 'active' => ['portal.users.index', 'portal.users.create', 'portal.users.edit'], 'permission' => PortalPermission::ManageUsers->value],
            ['label' => 'Sign-in logs', 'icon' => 'sign-in', 'route' => 'portal.users.sign-ins', 'active' => 'portal.users.sign-ins', 'permission' => PortalPermission::ManageUsers->value],
            ['label' => 'Settings', 'icon' => 'settings', 'route' => 'portal.settings.edit', 'active' => 'portal.settings.*', 'permission' => PortalPermission::ManageSettings->value],
        ],
    ],

];
