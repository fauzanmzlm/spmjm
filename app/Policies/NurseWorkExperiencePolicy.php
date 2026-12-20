<?php

namespace App\Policies;

use App\Models\NurseWorkExperience;
use App\Models\User;
use App\Support\AccessScope;

class NurseWorkExperiencePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin', 'nurse');
    }

    public function view(User $user, NurseWorkExperience $workExperience): bool
    {
        return $workExperience->nurse && AccessScope::canViewNurse($user, $workExperience->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseWorkExperience $workExperience): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseWorkExperience $workExperience): bool
    {
        return AccessScope::canManageRecords($user);
    }
}
