<?php

namespace App\Policies;

use App\Models\StudyMode;
use App\Models\User;
use App\Support\AccessScope;

class StudyModePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, StudyMode $studyMode): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, StudyMode $studyMode): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, StudyMode $studyMode): bool
    {
        return $user->isRole('admin');
    }
}
