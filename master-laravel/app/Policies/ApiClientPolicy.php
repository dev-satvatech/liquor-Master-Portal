<?php

namespace App\Policies;

use App\Enums\PortalPermission;
use App\Models\ApiClient;
use App\Models\User;

/**
 * Also covers the API keys of a client website.
 * Super Admins pass every check through Gate::before in AppServiceProvider.
 */
class ApiClientPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageClients);
    }

    public function create(User $actor): bool
    {
        return $actor->can(PortalPermission::ManageClients);
    }

    public function update(User $actor, ApiClient $client): bool
    {
        return $actor->can(PortalPermission::ManageClients);
    }

    /**
     * Also deletes a single API key. Super Admin only (owner decision, 2026-12-29).
     */
    public function delete(User $actor, ApiClient $client): bool
    {
        return false;
    }
}
