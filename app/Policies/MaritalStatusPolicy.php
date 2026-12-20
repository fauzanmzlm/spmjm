<?php

namespace App\Policies;

use App\Models\MaritalStatus;
use App\Models\User;
use App\Support\AccessScope;

class MaritalStatusPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, MaritalStatus $maritalStatus): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, MaritalStatus $maritalStatus): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, MaritalStatus $maritalStatus): bool
    {
        return $user->isRole('admin');
    }
}
