<?php

namespace App\Policies;

use App\Models\NurseProfessionalQualification;
use App\Models\User;
use App\Support\AccessScope;

class NurseProfessionalQualificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin', 'nurse');
    }

    public function view(User $user, NurseProfessionalQualification $qualification): bool
    {
        return $qualification->nurse && AccessScope::canViewNurse($user, $qualification->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseProfessionalQualification $qualification): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseProfessionalQualification $qualification): bool
    {
        return $user->isRole('admin');
    }
}
