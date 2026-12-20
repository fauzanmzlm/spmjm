<?php

namespace App\Policies;

use App\Models\AcademicQualification;
use App\Models\User;
use App\Support\AccessScope;

class AcademicQualificationPolicy
{
    public function viewAny(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function view(User $user, AcademicQualification $academicQualification): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function update(User $user, AcademicQualification $academicQualification): bool
    {
        return AccessScope::canManageSettings($user);
    }

    public function delete(User $user, AcademicQualification $academicQualification): bool
    {
        return $user->isRole('admin');
    }
}
