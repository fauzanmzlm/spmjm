<?php

namespace App\Policies;

use App\Models\NurseAcademicQualification;
use App\Models\User;
use App\Support\AccessScope;

class NurseAcademicQualificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin', 'nurse');
    }

    public function view(User $user, NurseAcademicQualification $qualification): bool
    {
        return $qualification->nurse && AccessScope::canViewNurse($user, $qualification->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseAcademicQualification $qualification): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseAcademicQualification $qualification): bool
    {
        return $user->isRole('admin');
    }
}
