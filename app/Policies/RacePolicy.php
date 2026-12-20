<?php

namespace App\Policies;

use App\Models\Race;
use App\Models\User;
use App\Support\AccessScope;

class RacePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, Race $race): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, Race $race): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, Race $race): bool
    {
        return $user->isRole('admin');
    }
}
