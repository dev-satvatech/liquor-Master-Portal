<?php

namespace App\Enums;

enum PortalPermission: string
{
    case ManageUsers = 'users.manage';

    // Departments, categories, brands and products. Managing includes viewing.
    case ViewCatalog = 'catalog.view';
    case ManageCatalog = 'catalog.manage';

    // Client websites and their API keys. Only a Super Admin can delete a website.
    case ManageClients = 'clients.manage';

    // Portal settings, such as the cache switch, and clearing the cache.
    case ManageSettings = 'settings.manage';
}
