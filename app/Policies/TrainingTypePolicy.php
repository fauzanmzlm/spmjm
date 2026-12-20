<?php

namespace App\Policies;

use App\Models\TrainingType;
use App\Models\User;
use App\Support\AccessScope;

class TrainingTypePolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, TrainingType $trainingType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, TrainingType $trainingType): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, TrainingType $trainingType): bool
    {
        return $user->isRole('admin');
    }
}
