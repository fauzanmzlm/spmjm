<?php

namespace App\Policies;

use App\Models\Specialization;
use App\Models\User;
use App\Support\AccessScope;

class SpecializationPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, Specialization $specialization): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, Specialization $specialization): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, Specialization $specialization): bool
    {
        return $user->isRole('admin');
    }
}
