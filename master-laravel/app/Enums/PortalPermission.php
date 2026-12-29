<?php

namespace App\Enums;

enum PortalPermission: string
{
    case ManageUsers = 'users.manage';

    // Departments, categories, brands and products. Managing includes viewing.
    case ViewCatalog = 'catalog.view';
    case ManageCatalog = 'catalog.manage';
}
