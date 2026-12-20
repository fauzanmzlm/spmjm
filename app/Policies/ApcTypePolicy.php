<?php

namespace App\Policies;

use App\Models\ApcType;
use App\Models\User;
use App\Support\AccessScope;

class ApcTypePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, ApcType $apcType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, ApcType $apcType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, ApcType $apcType): bool
    {
        return $user->isRole('admin');
    }
}
