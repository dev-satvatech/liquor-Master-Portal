<?php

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
    | Side menu
    |--------------------------------------------------------------------------
    |
    | An entry becomes a link as soon as its named route exists. Until then it
    | is shown as "Soon". "active" is the route name pattern to highlight.
    |
    */

    'navigation' => [
        'Overview' => [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'portal.dashboard', 'active' => 'portal.dashboard'],
        ],
        'Catalog' => [
            ['label' => 'Products', 'icon' => 'bottle', 'route' => 'portal.products.index', 'active' => 'portal.products.*'],
            ['label' => 'Departments', 'icon' => 'layers', 'route' => 'portal.departments.index', 'active' => 'portal.departments.*'],
            ['label' => 'Categories', 'icon' => 'categories', 'route' => 'portal.categories.index', 'active' => 'portal.categories.*'],
            ['label' => 'Brands', 'icon' => 'tag', 'route' => 'portal.brands.index', 'active' => 'portal.brands.*'],
        ],
        'API' => [
            ['label' => 'Client websites', 'icon' => 'globe', 'route' => 'portal.api-clients.index', 'active' => 'portal.api-clients.*'],
            ['label' => 'Request log', 'icon' => 'activity', 'route' => 'portal.api-logs.index', 'active' => 'portal.api-logs.*'],
        ],
        'System' => [
            ['label' => 'Users & roles', 'icon' => 'users', 'route' => 'portal.users.index', 'active' => 'portal.users.*'],
            ['label' => 'Settings', 'icon' => 'settings', 'route' => 'portal.settings.edit', 'active' => 'portal.settings.*'],
        ],
    ],

];
