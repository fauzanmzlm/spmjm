<?php

namespace App\Policies;

use App\Models\State;
use App\Models\User;
use App\Support\AccessScope;

class StatePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, State $state): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, State $state): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, State $state): bool
    {
        return $user->isRole('admin');
    }
}
