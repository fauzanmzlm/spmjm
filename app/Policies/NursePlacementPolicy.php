<?php

namespace App\Policies;

use App\Models\NursePlacement;
use App\Models\User;
use App\Support\AccessScope;

class NursePlacementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin');
    }

    public function view(User $user, NursePlacement $placement): bool
    {
        return $placement->nurse && AccessScope::canViewNurse($user, $placement->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NursePlacement $placement): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NursePlacement $placement): bool
    {
        return $user->isRole('admin');
    }
}
