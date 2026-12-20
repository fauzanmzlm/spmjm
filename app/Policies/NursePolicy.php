<?php

namespace App\Policies;

use App\Models\Nurse;
use App\Models\User;
use App\Support\AccessScope;

class NursePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canSearchDirectory($user) || $user->isRole('nurse');
    }

    public function view(User $user, Nurse $nurse): bool
    {
        return AccessScope::canViewNurse($user, $nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, Nurse $nurse): bool
    {
        return AccessScope::canManageRecords($user) || ($user->isRole('nurse') && AccessScope::canViewNurse($user, $nurse));
    }

    public function delete(User $user, Nurse $nurse): bool
    {
        return $user->isRole('admin');
    }
}
