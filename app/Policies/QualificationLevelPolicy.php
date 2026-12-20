<?php

namespace App\Policies;

use App\Models\QualificationLevel;
use App\Models\User;
use App\Support\AccessScope;

class QualificationLevelPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, QualificationLevel $qualificationLevel): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, QualificationLevel $qualificationLevel): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, QualificationLevel $qualificationLevel): bool
    {
        return $user->isRole('admin');
    }
}
