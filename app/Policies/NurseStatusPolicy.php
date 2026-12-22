<?php

namespace App\Policies;

use App\Models\NurseStatus;
use App\Models\User;
use App\Support\AccessScope;

class NurseStatusPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, NurseStatus $nurseStatus): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, NurseStatus $nurseStatus): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, NurseStatus $nurseStatus): bool
    {
        return $user->isRole('admin')
            && ! $nurseStatus->isSystem()
            && ! $nurseStatus->nurses()->exists();
    }
}
