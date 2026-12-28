<?php

namespace App\Policies;

use App\Models\Facility;
use App\Models\User;
use App\Support\AccessScope;

class FacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, Facility $facility): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, Facility $facility): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, Facility $facility): bool
    {
        return $user->isRole('admin') && ! $facility->quotaApplications()->exists();
    }
}
