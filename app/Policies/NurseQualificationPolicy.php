<?php

namespace App\Policies;

use App\Models\NurseQualification;
use App\Models\User;
use App\Support\AccessScope;

class NurseQualificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('matron', 'hr', 'auditor', 'admin', 'nurse');
    }

    public function view(User $user, NurseQualification $qualification): bool
    {
        return $qualification->nurse && AccessScope::canViewNurse($user, $qualification->nurse);
    }

    public function create(User $user): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function update(User $user, NurseQualification $qualification): bool
    {
        return AccessScope::canManageRecords($user);
    }

    public function delete(User $user, NurseQualification $qualification): bool
    {
        return $user->isRole('admin');
    }
}
