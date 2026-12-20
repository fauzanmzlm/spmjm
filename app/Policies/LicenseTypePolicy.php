<?php

namespace App\Policies;

use App\Models\LicenseType;
use App\Models\User;
use App\Support\AccessScope;

class LicenseTypePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, LicenseType $licenseType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, LicenseType $licenseType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, LicenseType $licenseType): bool
    {
        return $user->isRole('admin');
    }
}
