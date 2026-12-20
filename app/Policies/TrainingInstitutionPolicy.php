<?php

namespace App\Policies;

use App\Models\TrainingInstitution;
use App\Models\User;
use App\Support\AccessScope;

class TrainingInstitutionPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, TrainingInstitution $trainingInstitution): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, TrainingInstitution $trainingInstitution): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, TrainingInstitution $trainingInstitution): bool
    {
        return $user->isRole('admin');
    }
}
