<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkField;
use App\Support\AccessScope;

class WorkFieldPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, WorkField $workField): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, WorkField $workField): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, WorkField $workField): bool
    {
        return $user->isRole('admin');
    }
}
