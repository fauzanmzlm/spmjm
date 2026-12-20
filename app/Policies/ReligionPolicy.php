<?php

namespace App\Policies;

use App\Models\Religion;
use App\Models\User;
use App\Support\AccessScope;

class ReligionPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, Religion $religion): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, Religion $religion): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, Religion $religion): bool
    {
        return $user->isRole('admin');
    }
}
