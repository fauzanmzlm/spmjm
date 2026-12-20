<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\User;
use App\Support\AccessScope;

class GradePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, Grade $grade): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, Grade $grade): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, Grade $grade): bool
    {
        return $user->isRole('admin');
    }
}
